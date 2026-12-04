<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Automations\Models\Automation;
use Automations\Panel\Panel;
use Automations\Settings;
use Automations\Support\Steps;
use Automations\Support\Targets;
use Automations\Support\Trigger;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Pterodactyl\Models\Server;
use Throwable;

final readonly class Automations
{
    public function available(): bool
    {
        return class_exists(Automation::class);
    }

    /**
     * @return list<array{id: int, name: string, automations: list<array<string, mixed>>}>
     */
    public function servers(string $query): array
    {
        $servers = Server::query()->without('allocation')
            ->whereIn('id', Automation::query()->select('server_id'))
            ->when($query !== '', static fn ($builder) => $builder->where('name', 'like', "%{$query}%"))
            ->orderBy('name')
            ->limit(25)
            ->get(['id', 'name']);
        $automations = Automation::query()->whereIn('server_id', $servers->pluck('id'))->orderBy('name')->orderBy('id')->get()->groupBy('server_id');

        return $servers->map(static fn (Server $server): array => [
            'id' => $server->id,
            'name' => $server->name,
            'automations' => $automations->get($server->id, collect())->map(static fn (Automation $automation): array => [
                'name' => $automation->name,
                'enabled' => $automation->enabled,
                'skip_offline' => $automation->skip_offline,
                'trigger' => $automation->trigger,
                'steps' => $automation->steps,
            ])->values()->all(),
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function normalized(mixed $automations): array
    {
        if (! is_array($automations) || ! array_is_list($automations) || count($automations) > Automation::LIMIT) {
            throw ValidationException::withMessages(['automations' => 'A game can have up to '.Automation::LIMIT.' schedules.']);
        }

        try {
            return array_map(fn (mixed $automation): array => $this->shaped($automation, true), $automations);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['automations' => $exception->getMessage()]);
        }
    }

    /** @param list<array<string, mixed>> $automations */
    public function copy(Server $server, array $automations): void
    {
        if ($automations === [] || ! $this->available()) {
            return;
        }

        try {
            $players = app(Panel::class)->supportsPlayers($server);
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        foreach (array_slice($automations, 0, Automation::LIMIT) as $automation) {
            try {
                $row = new Automation(['server_id' => $server->id] + $this->shaped($automation, $players));
                $row->next_run_at = $row->nextRun();
                $row->save();
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * @return array{name: string, enabled: bool, skip_offline: bool, trigger: array<string, mixed>, steps: list<array<string, mixed>>}
     *
     * @throws InvalidArgumentException
     */
    private function shaped(mixed $automation, bool $players): array
    {
        $name = is_array($automation) && is_string($automation['name'] ?? null) ? mb_trim($automation['name']) : '';

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Every schedule needs a name of up to 100 characters.');
        }

        try {
            return [
                'name' => $name,
                'enabled' => (bool) ($automation['enabled'] ?? true),
                'skip_offline' => (bool) ($automation['skip_offline'] ?? false),
                'trigger' => Trigger::fromArray($automation['trigger'] ?? null)->toArray(),
                'steps' => Steps::normalize($automation['steps'] ?? null, $players, static fn (string $url): ?string => Targets::problem($url, app(Settings::class)->allowPrivateTargets())),
            ];
        } catch (InvalidArgumentException $exception) {
            throw new InvalidArgumentException("{$name}: {$exception->getMessage()}");
        }
    }
}
