<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use ServerCreator\Models\Game;

final readonly class Defaults
{
    public function __construct(private Automations $automations, private ServerGroups $groups) {}

    /** @return array{automations: bool, groups: list<array{id: int, name: string}>|null} */
    public function options(): array
    {
        return ['automations' => $this->automations->available(), 'groups' => $this->groups->groups()];
    }

    /**
     * @return array{automations?: list<array<string, mixed>>, groups?: list<int>}
     */
    public function validated(Request $request): array
    {
        return array_filter([
            'automations' => $this->automations->available() && $request->has('automations') ? $this->automations->normalized($request->input('automations') ?? []) : null,
            'groups' => $this->groups->available() && $request->has('groups') ? $this->groups->normalized($request->input('groups') ?? []) : null,
        ], static fn (?array $value): bool => $value !== null);
    }

    public function apply(Server $server, Game $game): void
    {
        $this->automations->copy($server, $game->automations ?? []);
        $this->groups->join($server, $game->groups ?? []);
    }
}
