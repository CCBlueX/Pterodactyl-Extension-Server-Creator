<?php

declare(strict_types=1);

namespace ServerCreator\Support;

final readonly class Embed
{
    public const array EVENTS = ['created' => 'Server created', 'resized' => 'Server resized', 'switched' => 'Game switched', 'deleted' => 'Server deleted'];

    private const array COLORS = ['created' => 0x22C55E, 'resized' => 0x3B82F6, 'switched' => 0xF59E0B, 'deleted' => 0xEF4444];

    /**
     * @param  array{event: string, server: string, link: ?string, owner: string, game: ?string, previous_game?: ?string, resources: array{memory: int, disk: int, cpu: int}, previous?: array{memory: int, disk: int, cpu: int}, at: string}  $event
     * @return array<string, mixed>
     */
    public static function for(array $event): array
    {
        $previous = $event['previous'] ?? $event['resources'];
        $fields = [
            ['name' => 'Server', 'value' => $event['server'], 'inline' => true],
            ['name' => 'Owner', 'value' => $event['owner'], 'inline' => true],
            ['name' => 'Game', 'value' => self::change($event['previous_game'] ?? $event['game'] ?? 'Unknown', $event['game'] ?? 'Unknown'), 'inline' => true],
            ['name' => 'Memory', 'value' => self::change(self::mib($previous['memory']), self::mib($event['resources']['memory'])), 'inline' => true],
            ['name' => 'Disk', 'value' => self::change(self::mib($previous['disk']), self::mib($event['resources']['disk'])), 'inline' => true],
            ['name' => 'CPU', 'value' => self::change(self::cpu($previous['cpu']), self::cpu($event['resources']['cpu'])), 'inline' => true],
        ];

        $embed = ['title' => self::EVENTS[$event['event']], 'color' => self::COLORS[$event['event']], 'fields' => $fields, 'timestamp' => $event['at']];

        if ($event['link'] !== null) {
            $embed['url'] = $event['link'];
        }

        return ['username' => 'Server Creator', 'embeds' => [$embed], 'allowed_mentions' => ['parse' => []]];
    }

    private static function change(string $old, string $new): string
    {
        return $old === $new ? $new : "{$old} → {$new}";
    }

    private static function mib(int $mib): string
    {
        return match (true) {
            $mib === 0 => 'Unlimited',
            $mib < 1024 => "{$mib} MiB",
            $mib < 1024 * 1024 => self::number($mib / 1024).' GiB',
            default => self::number($mib / 1024 / 1024).' TiB',
        };
    }

    private static function cpu(int $percent): string
    {
        return $percent === 0 ? 'Unlimited' : self::number($percent / 100).($percent === 100 ? ' core' : ' cores');
    }

    private static function number(float $value): string
    {
        return mb_rtrim(mb_rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
