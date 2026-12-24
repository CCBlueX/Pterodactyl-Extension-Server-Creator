<?php

declare(strict_types=1);

namespace ServerCreator\Support;

/**
 * Checks a user's subdomain choice against the domains offered for a game.
 */
final class Subdomain
{
    /**
     * @param  list<array{id: int, name: string, automatic: bool, max_length?: int}>  $domains
     * @param  array{domain: int, name?: ?string}|null  $picked
     * @param  (callable(int, string): ?string)|null  $checkName
     */
    public static function problem(array $domains, ?array $picked, bool $required = false, ?callable $checkName = null): ?string
    {
        if ($picked === null) {
            return $required && $domains !== [] ? 'Choose a subdomain for your server.' : null;
        }

        $domain = self::domain($domains, $picked['domain']);

        if ($domain === null) {
            return 'That subdomain is not available for this game.';
        }

        if ($domain['automatic']) {
            return null;
        }

        $name = self::normalized($picked['name'] ?? null);

        if ($name === '') {
            return 'Enter a name for the subdomain.';
        }

        return $checkName === null ? null : $checkName($domain['id'], $name);
    }

    public static function normalized(?string $name): string
    {
        return mb_strtolower(mb_trim((string) $name));
    }

    /**
     * @param  list<array{id: int, name: string, automatic: bool, max_length?: int}>  $domains
     * @return array{id: int, name: string, automatic: bool, max_length?: int}|null
     */
    private static function domain(array $domains, int $id): ?array
    {
        foreach ($domains as $domain) {
            if ($domain['id'] === $id) {
                return $domain;
            }
        }

        return null;
    }
}
