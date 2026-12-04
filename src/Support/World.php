<?php

declare(strict_types=1);

namespace ServerCreator\Support;

final class World
{
    public const array DIFFICULTIES = ['peaceful', 'easy', 'normal', 'hard'];

    public const array GAMEMODES = ['survival', 'creative', 'adventure', 'spectator'];

    public const array LEVEL_TYPES = ['minecraft:normal', 'minecraft:flat', 'minecraft:large_biomes', 'minecraft:amplified'];

    /** @return array<string, list<string>> */
    public static function rules(string $prefix): array
    {
        return [
            $prefix => ['required', 'array'],
            "{$prefix}.difficulty" => ['required', 'string', 'in:'.implode(',', self::DIFFICULTIES)],
            "{$prefix}.gamemode" => ['required', 'string', 'in:'.implode(',', self::GAMEMODES)],
            "{$prefix}.max_players" => ['required', 'integer', 'min:1', 'max:1000'],
            "{$prefix}.motd" => ['present', 'nullable', 'string', 'max:59'],
            "{$prefix}.whitelist" => ['required', 'boolean'],
            "{$prefix}.hardcore" => ['required', 'boolean'],
            "{$prefix}.seed" => ['present', 'nullable', 'string', 'max:64'],
            "{$prefix}.level_type" => ['required', 'string', 'in:'.implode(',', self::LEVEL_TYPES)],
        ];
    }

    /**
     * @param  array<string, mixed>  $world
     * @return array{difficulty: string, gamemode: string, max_players: int, motd: string, whitelist: bool, hardcore: bool, seed: string, level_type: string}
     */
    public static function normalized(array $world): array
    {
        return [
            'difficulty' => (string) $world['difficulty'],
            'gamemode' => (string) $world['gamemode'],
            'max_players' => (int) $world['max_players'],
            'motd' => str_replace(["\r", "\n"], ' ', (string) ($world['motd'] ?? '')),
            'whitelist' => (bool) $world['whitelist'],
            'hardcore' => (bool) $world['hardcore'],
            'seed' => (string) ($world['seed'] ?? ''),
            'level_type' => (string) $world['level_type'],
        ];
    }

    /**
     * @param  array{difficulty: string, gamemode: string, max_players: int, motd: string, whitelist: bool, hardcore: bool, seed: string, level_type: string}  $world
     * @return array<string, string>
     */
    public static function properties(array $world): array
    {
        $whitelist = $world['whitelist'] ? 'true' : 'false';

        return [
            'difficulty' => $world['hardcore'] ? 'hard' : $world['difficulty'],
            'gamemode' => $world['gamemode'],
            'max-players' => (string) $world['max_players'],
            'motd' => $world['motd'],
            'white-list' => $whitelist,
            'enforce-whitelist' => $whitelist,
            'hardcore' => $world['hardcore'] ? 'true' : 'false',
            'level-seed' => $world['seed'],
            'level-type' => $world['level_type'],
        ];
    }
}
