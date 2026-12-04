<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use ServerCreator\Jobs\NotifyDiscord;
use ServerCreator\Settings;

final readonly class Webhook
{
    public function __construct(private Settings $settings) {}

    /** @return array{memory: int, disk: int, cpu: int} */
    public static function resources(Server $server): array
    {
        return ['memory' => (int) $server->memory, 'disk' => (int) $server->disk, 'cpu' => (int) $server->cpu];
    }

    public function created(User $user, Server $server, ?string $game): void
    {
        $this->send('created', $user, $server, ['game' => $game]);
    }

    /** @param array{memory: int, disk: int, cpu: int} $previous */
    public function resized(User $user, Server $server, ?string $game, array $previous): void
    {
        $this->send('resized', $user, $server, ['game' => $game, 'previous' => $previous]);
    }

    /** @param array{memory: int, disk: int, cpu: int} $previous */
    public function switched(User $user, Server $server, ?string $previousGame, string $game, array $previous): void
    {
        $this->send('switched', $user, $server, ['game' => $game, 'previous_game' => $previousGame, 'previous' => $previous]);
    }

    public function deleted(User $user, Server $server, ?string $game): void
    {
        $this->send('deleted', $user, $server, ['game' => $game, 'link' => null]);
    }

    /** @param array<string, mixed> $details */
    private function send(string $event, User $user, Server $server, array $details): void
    {
        if ($this->settings->discordWebhook() === null || ! in_array($event, $this->settings->discordEvents(), true)) {
            return;
        }

        NotifyDiscord::dispatch($details + [
            'event' => $event,
            'server' => $server->name,
            'link' => mb_rtrim((string) config('app.url'), '/').'/server/'.$server->uuidShort,
            'owner' => $user->username,
            'resources' => self::resources($server),
            'at' => now()->toIso8601String(),
        ]);
    }
}
