<?php

declare(strict_types=1);

namespace ServerCreator\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Models\Server;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Models\Setup;
use ServerCreator\Panel\Panel;
use ServerCreator\Services\MinecraftContent;
use ServerCreator\Services\MinecraftToolkit;
use ServerCreator\Support\World;
use Throwable;

final class SetUpMinecraft implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 50;

    public function __construct(public int $server)
    {
        $this->onQueue('standard');
    }

    public function handle(Panel $panel, MinecraftContent $content, MinecraftToolkit $toolkit): void
    {
        $lock = Cache::lock("ext:server-creator:setup:{$this->server}", 60);

        if (! $lock->get()) {
            return;
        }

        try {
            $setup = Setup::query()->with(['server', 'user'])->find($this->server);

            if ($setup === null || in_array($setup->step, ['done', 'failed'], true)) {
                return;
            }

            try {
                $next = $this->step($setup, $panel, $content, $toolkit);
            } catch (CreatorException $exception) {
                $this->fail($setup, $exception->getMessage());

                return;
            } catch (Throwable $exception) {
                report($exception);
                $this->fail($setup, 'Something went wrong while setting up the server. Ask an administrator.');

                return;
            }

            if ($next !== null) {
                self::dispatch($setup->server_id)->delay(now()->addSeconds($next));
            }
        } finally {
            $lock->release();
        }
    }

    public function failed(?Throwable $exception): void
    {
        Setup::query()->whereKey($this->server)->whereNotIn('step', ['done', 'failed'])->update(['step' => 'failed', 'error' => 'Setting up the server took too long. Ask an administrator.']);
    }

    /** @return list<array<string, mixed>> */
    private static function list(Panel $panel, Server $server, string $name): array
    {
        $list = json_decode((string) $panel->readFile($server, $name), true);

        return is_array($list) ? array_values(array_filter($list, is_array(...))) : [];
    }

    private function step(Setup $setup, Panel $panel, MinecraftContent $content, MinecraftToolkit $toolkit): ?int
    {
        $server = $setup->server;

        switch ($setup->step) {
            case 'waiting':
                throw_if($server->status === Server::STATUS_INSTALL_FAILED, new CreatorException('The server could not be installed. Ask an administrator.'));

                if (! $server->isInstalled()) {
                    throw_if($setup->created_at->lt(now()->subMinutes(30)), new CreatorException('The server took too long to install. Ask an administrator.'));

                    return 10;
                }

                $setup->update(['step' => 'installing', 'percent' => 10, 'message' => 'Installing the server software.']);

                return 1;

            case 'installing':
                if ($setup->plan === null) {
                    $setup->update(['plan' => '']);
                    $setup->update(['plan' => $content->start($server, $setup->user, $setup->payload)]);

                    return 5;
                }

                if ($setup->plan === '') {
                    $active = $content->active($server) ?? throw new CreatorException('Installing the server software was interrupted. Install it from the Version tab.');
                    $setup->update(['plan' => $active]);
                }

                $status = $content->status($setup->plan) ?? throw new CreatorException('Installing the server software stopped. Install it from the Version tab.');

                if ($status['status'] === 'failed') {
                    throw new CreatorException(mb_substr($status['message'] ?: 'Installing the server software failed.', 0, 1000));
                }

                if ($status['status'] === 'running') {
                    $setup->update(['percent' => 10 + intdiv($status['percent'] * 75, 100), 'message' => mb_substr($status['message'], 0, 1000)]);

                    return 5;
                }

                $setup->update(['step' => 'configuring', 'percent' => 85, 'message' => 'Writing the server settings.']);

                return 1;

            case 'configuring':
                $payload = $setup->payload;
                $properties = $content->patchProperties($panel->readFile($server, 'server.properties'), World::properties($payload['world']));
                $panel->writeFile($server, 'eula.txt', "eula=true\n");
                $panel->writeFile($server, 'server.properties', $properties);

                if ($payload['player'] !== null) {
                    $payload['note'] = $this->addPlayer($server, $payload['player'], $payload['world']['whitelist'], $content->properties($properties), $panel, $toolkit);
                }

                rescue(static fn () => $panel->enableInstallScripts($server));
                $setup->update(['step' => 'starting', 'percent' => 95, 'message' => 'Starting the server.', 'payload' => $payload]);

                return 1;

            case 'starting':
                $setup->update(['step' => 'done', 'percent' => 100, 'message' => mb_trim('Your server is ready. '.($setup->payload['note'] ?? ''))]);

                try {
                    $panel->start($server);
                } catch (Throwable $exception) {
                    report($exception);

                    throw new CreatorException('Everything is set up, but the server did not start. Start it from the console.');
                }

                return null;
        }

        return null;
    }

    /**
     * @param  array<string, string>  $properties
     */
    private function addPlayer(Server $server, string $player, bool $whitelist, array $properties, Panel $panel, MinecraftToolkit $toolkit): ?string
    {
        if (! $toolkit->available()) {
            return "{$player} was not made an operator because the Minecraft Toolkit is turned off.";
        }

        $lists = $toolkit->lists($player, $properties, self::list($panel, $server, 'ops.json'), $whitelist ? self::list($panel, $server, 'whitelist.json') : []);

        if ($lists === null) {
            return "{$player} was not made an operator because their Minecraft account was not found.";
        }

        $panel->writeFile($server, 'ops.json', json_encode($lists['ops'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        if ($whitelist) {
            $panel->writeFile($server, 'whitelist.json', json_encode($lists['whitelist'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        return null;
    }

    private function fail(Setup $setup, string $error): void
    {
        $setup->update(['step' => 'failed', 'message' => 'Setting up the server failed.', 'error' => mb_substr($error, 0, 1000)]);
    }
}
