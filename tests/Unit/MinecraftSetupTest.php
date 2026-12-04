<?php

declare(strict_types=1);

namespace ServerCreator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ServerCreator\Support\Software;
use ServerCreator\Support\World;

final class MinecraftSetupTest extends TestCase
{
    private const array WORLD = [
        'difficulty' => 'easy',
        'gamemode' => 'creative',
        'max_players' => 12,
        'motd' => 'Hello',
        'whitelist' => true,
        'hardcore' => false,
        'seed' => '',
        'level_type' => 'minecraft:flat',
    ];

    public function test_world_becomes_server_properties(): void
    {
        $this->assertSame([
            'difficulty' => 'easy',
            'gamemode' => 'creative',
            'max-players' => '12',
            'motd' => 'Hello',
            'white-list' => 'true',
            'enforce-whitelist' => 'true',
            'hardcore' => 'false',
            'level-seed' => '',
            'level-type' => 'minecraft:flat',
        ], World::properties(self::WORLD));
    }

    public function test_hardcore_forces_hard_difficulty(): void
    {
        $properties = World::properties(['hardcore' => true, 'whitelist' => false] + self::WORLD);

        $this->assertSame('hard', $properties['difficulty']);
        $this->assertSame('true', $properties['hardcore']);
        $this->assertSame('false', $properties['white-list']);
        $this->assertSame('false', $properties['enforce-whitelist']);
    }

    public function test_normalized_fills_missing_text_and_keeps_one_line(): void
    {
        $world = World::normalized(['motd' => "Line\none", 'seed' => null, 'max_players' => '20', 'whitelist' => 0, 'hardcore' => 1] + self::WORLD);

        $this->assertSame('Line one', $world['motd']);
        $this->assertSame('', $world['seed']);
        $this->assertSame(20, $world['max_players']);
        $this->assertFalse($world['whitelist']);
        $this->assertTrue($world['hardcore']);
    }

    public function test_software_is_grouped_filtered_and_featured_first(): void
    {
        $type = static fn (string $id, string $name, array $categories, bool $deprecated = false): array => ['id' => $id, 'name' => $name, 'icon' => mb_strtolower($id).'.png', 'categories' => $categories, 'deprecated' => $deprecated];
        $types = [
            'VANILLA' => $type('VANILLA', 'Vanilla', []),
            'LEAF' => $type('LEAF', 'Leaf', ['plugins']),
            'PAPER' => $type('PAPER', 'Paper', ['plugins']),
            'FABRIC' => $type('FABRIC', 'Fabric', ['modded']),
            'ARCLIGHT' => $type('ARCLIGHT', 'Arclight', ['modded', 'plugins']),
            'VELOCITY' => $type('VELOCITY', 'Velocity', ['plugins', 'proxy']),
            'NANOLIMBO' => $type('NANOLIMBO', 'NanoLimbo', ['limbo']),
            'CANVAS' => $type('CANVAS', 'Canvas', ['plugins']),
            'WATERFALL' => $type('WATERFALL', 'Waterfall', ['plugins', 'proxy'], true),
        ];

        $offered = Software::offered($types);
        $this->assertSame(['PAPER', 'FABRIC', 'VANILLA', 'VELOCITY', 'ARCLIGHT', 'CANVAS', 'LEAF', 'NANOLIMBO'], array_column($offered, 'type'));
        $this->assertSame(['plugins', 'mods', 'vanilla', 'proxy', 'mods', 'plugins', 'plugins', 'proxy'], array_column($offered, 'category'));
        $this->assertSame(['PAPER', 'FABRIC', 'VANILLA', 'ARCLIGHT', 'CANVAS', 'LEAF'], array_column(Software::offered($types, []), 'type'));
        $this->assertSame(['VELOCITY'], array_column(Software::offered($types, ['VELOCITY', 'WATERFALL']), 'type'));
        $this->assertSame(
            ['type' => 'PAPER', 'name' => 'Paper', 'icon' => 'paper.png', 'category' => 'plugins', 'featured' => true, 'description' => 'Fast, and runs Bukkit and Paper plugins.'],
            Software::offered($types, ['PAPER'])[0],
        );
        $this->assertFalse(Software::offered($types, ['LEAF'])[0]['featured']);
        $this->assertNull(Software::offered($types, ['LEAF'])[0]['description']);
    }

    public function test_versions_drop_snapshots_unless_there_is_nothing_else(): void
    {
        $versions = [
            ['id' => '25w01a', 'type' => 'snapshot', 'java' => 21, 'supported' => true],
            ['id' => '1.21.4', 'type' => 'release', 'java' => 21, 'supported' => true],
            ['id' => '1.8.8', 'type' => 'release', 'java' => 8, 'supported' => false],
        ];

        $this->assertSame([
            ['id' => '1.21.4', 'java' => 21, 'supported' => true, 'latest' => true],
            ['id' => '1.8.8', 'java' => 8, 'supported' => false, 'latest' => false],
        ], Software::versions($versions));
        $this->assertSame(['3.4.0-SNAPSHOT'], array_column(Software::versions([['id' => '3.4.0-SNAPSHOT', 'type' => 'snapshot', 'java' => 17, 'supported' => true]]), 'id'));
    }
}
