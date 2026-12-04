<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Minecraft\Services\UuidResolver;
use Minecraft\Support\PlayerLists;
use Throwable;

final readonly class MinecraftToolkit
{
    public function available(): bool
    {
        return class_exists(PlayerLists::class);
    }

    /**
     * @param  array<string, string>  $properties
     * @param  list<array<string, mixed>>  $ops
     * @param  list<array<string, mixed>>  $whitelist
     * @return array{ops: list<array<string, mixed>>, whitelist: list<array<string, mixed>>}|null
     */
    public function lists(string $player, array $properties, array $ops, array $whitelist): ?array
    {
        if (! $this->available()) {
            return null;
        }

        try {
            $uuid = app(UuidResolver::class)->resolve($player, [], $properties);

            return $uuid === null ? null : [
                'ops' => PlayerLists::put($ops, PlayerLists::operatorEntry($uuid, $player, (int) ($properties['op-permission-level'] ?? 4)), 'uuid'),
                'whitelist' => PlayerLists::put($whitelist, PlayerLists::whitelistEntry($uuid, $player), 'uuid'),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
