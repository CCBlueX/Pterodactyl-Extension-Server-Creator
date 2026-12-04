<?php

declare(strict_types=1);

namespace ServerCreator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ServerCreator\Support\Embed;

final class EmbedTest extends TestCase
{
    private const array EVENT = [
        'event' => 'created',
        'server' => 'Survival',
        'link' => 'https://panel.example.com/server/abcd1234',
        'owner' => 'steve',
        'game' => 'Paper',
        'resources' => ['memory' => 2048, 'disk' => 10240, 'cpu' => 150],
        'at' => '2026-12-04T10:00:00+00:00',
    ];

    public function test_a_created_server_links_to_it_and_never_pings(): void
    {
        $body = Embed::for(self::EVENT);
        $embed = $body['embeds'][0];

        $this->assertSame(['parse' => []], $body['allowed_mentions']);
        $this->assertSame('Server created', $embed['title']);
        $this->assertSame('https://panel.example.com/server/abcd1234', $embed['url']);
        $this->assertSame('2026-12-04T10:00:00+00:00', $embed['timestamp']);
        $this->assertSame(
            ['Server' => 'Survival', 'Owner' => 'steve', 'Game' => 'Paper', 'Memory' => '2 GiB', 'Disk' => '10 GiB', 'CPU' => '1.5 cores'],
            array_column($embed['fields'], 'value', 'name'),
        );
    }

    public function test_a_resize_shows_old_and_new_sizes(): void
    {
        $embed = Embed::for(['event' => 'resized', 'previous' => ['memory' => 1024, 'disk' => 10240, 'cpu' => 100]] + self::EVENT)['embeds'][0];
        $fields = array_column($embed['fields'], 'value', 'name');

        $this->assertSame('Server resized', $embed['title']);
        $this->assertSame('1 GiB → 2 GiB', $fields['Memory']);
        $this->assertSame('10 GiB', $fields['Disk']);
        $this->assertSame('1 core → 1.5 cores', $fields['CPU']);
    }

    public function test_a_switch_shows_both_games(): void
    {
        $embed = Embed::for(['event' => 'switched', 'previous_game' => 'Paper', 'game' => 'Rust'] + self::EVENT)['embeds'][0];

        $this->assertSame('Game switched', $embed['title']);
        $this->assertSame('Paper → Rust', array_column($embed['fields'], 'value', 'name')['Game']);
    }

    public function test_a_deleted_server_has_no_link(): void
    {
        $embed = Embed::for(['event' => 'deleted', 'link' => null, 'game' => null] + self::EVENT)['embeds'][0];

        $this->assertSame('Server deleted', $embed['title']);
        $this->assertArrayNotHasKey('url', $embed);
        $this->assertSame('Unknown', array_column($embed['fields'], 'value', 'name')['Game']);
    }
}
