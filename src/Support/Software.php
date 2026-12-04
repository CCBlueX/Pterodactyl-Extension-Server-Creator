<?php

declare(strict_types=1);

namespace ServerCreator\Support;

final class Software
{
    public const string TYPE = '/^[A-Z_]{2,32}$/';

    public const array FEATURED = [
        'PAPER' => 'Fast, and runs Bukkit and Paper plugins.',
        'PURPUR' => 'Paper with many extra settings.',
        'FOLIA' => 'Paper spread over many CPU cores, for very large servers.',
        'SPIGOT' => 'The classic plugin server.',
        'FABRIC' => 'Light mods that update quickly.',
        'NEOFORGE' => 'Big mods for newer versions.',
        'FORGE' => 'The classic mod loader.',
        'QUILT' => 'Runs most Fabric mods.',
        'VANILLA' => 'Plain Minecraft without plugins or mods.',
        'VELOCITY' => 'A modern proxy that links servers.',
        'BUNGEECORD' => 'The classic proxy.',
    ];

    /**
     * @param  array<string, array{id: string, name: string, icon: string, categories: list<string>, deprecated: bool}>  $types
     * @param  list<string>|null  $allowed
     * @return list<array{type: string, name: string, icon: string, category: 'plugins'|'mods'|'vanilla'|'proxy', featured: bool, description: string|null}>
     */
    public static function offered(array $types, ?array $allowed = null): array
    {
        $offered = [];

        foreach ($types as $type) {
            $category = self::category($type['categories']);

            if ($type['deprecated'] || ($allowed === [] && $category === 'proxy') || ($allowed !== null && $allowed !== [] && ! in_array($type['id'], $allowed, true))) {
                continue;
            }

            $offered[] = [
                'type' => $type['id'],
                'name' => $type['name'],
                'icon' => $type['icon'],
                'category' => $category,
                'featured' => isset(self::FEATURED[$type['id']]),
                'description' => self::FEATURED[$type['id']] ?? null,
            ];
        }

        $order = array_flip(array_keys(self::FEATURED));
        usort($offered, static fn (array $a, array $b): int => [$order[$a['type']] ?? PHP_INT_MAX, $a['name']] <=> [$order[$b['type']] ?? PHP_INT_MAX, $b['name']]);

        return $offered;
    }

    /**
     * @param  list<array{id: string, type: string, java: int|null, supported: bool}>  $versions
     * @return list<array{id: string, java: int|null, supported: bool, latest: bool}>
     */
    public static function versions(array $versions): array
    {
        $releases = array_values(array_filter($versions, static fn (array $version): bool => $version['type'] !== 'snapshot'));

        return array_map(static fn (array $version, int $index): array => [
            'id' => $version['id'],
            'java' => $version['java'],
            'supported' => $version['supported'],
            'latest' => $index === 0,
        ], $releases ?: $versions, array_keys($releases ?: $versions));
    }

    /**
     * @param  list<string>  $categories
     * @return 'plugins'|'mods'|'vanilla'|'proxy'
     */
    private static function category(array $categories): string
    {
        return match (true) {
            in_array('proxy', $categories, true), in_array('limbo', $categories, true) => 'proxy',
            in_array('modded', $categories, true) => 'mods',
            in_array('plugins', $categories, true) => 'plugins',
            default => 'vanilla',
        };
    }
}
