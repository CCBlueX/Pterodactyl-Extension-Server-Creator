<?php

declare(strict_types=1);

namespace ServerCreator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ServerCreator\Services\Subdomains;
use ServerCreator\Support\Subdomain;

final class SubdomainTest extends TestCase
{
    private const array DOMAINS = [
        ['id' => 7, 'name' => 'serv.example.com', 'automatic' => false, 'max_length' => 63],
        ['id' => 8, 'name' => 'auto.example.com', 'automatic' => true, 'max_length' => 63],
    ];

    public function test_optional_mode_allows_skipping_a_subdomain(): void
    {
        $this->assertNull(Subdomain::problem(self::DOMAINS, null, false));
        $this->assertNull(Subdomain::problem([], null, false));
    }

    public function test_required_mode_rejects_a_missing_subdomain_when_domains_are_offered(): void
    {
        $this->assertSame('Choose a subdomain for your server.', Subdomain::problem(self::DOMAINS, null, true));
    }

    public function test_required_mode_allows_creation_when_no_domains_are_offered(): void
    {
        $this->assertNull(Subdomain::problem([], null, true));
        $this->assertNull((new Subdomains)->problem(1, null, null, true));
    }

    public function test_ineligible_domains_are_rejected_whether_required_or_not(): void
    {
        $this->assertSame('That subdomain is not available for this game.', Subdomain::problem(self::DOMAINS, ['domain' => 99, 'name' => 'survival'], false));
        $this->assertSame('That subdomain is not available for this game.', Subdomain::problem(self::DOMAINS, ['domain' => 99, 'name' => 'survival'], true));
        $this->assertSame('That subdomain is not available for this game.', Subdomain::problem([], ['domain' => 7, 'name' => 'survival'], true));
        $this->assertSame('That subdomain is not available for this game.', (new Subdomains)->problem(1, 7, 'survival', true));
    }

    public function test_automatic_domains_need_no_name_and_skip_name_checks(): void
    {
        $checked = false;
        $checker = static function () use (&$checked): ?string {
            $checked = true;

            return 'should not run';
        };

        foreach ([false, true] as $required) {
            $this->assertNull(Subdomain::problem(self::DOMAINS, ['domain' => 8, 'name' => null], $required, $checker));
            $this->assertNull(Subdomain::problem(self::DOMAINS, ['domain' => 8], $required, $checker));
            $this->assertNull(Subdomain::problem(self::DOMAINS, ['domain' => 8, 'name' => ''], $required, $checker));
        }

        $this->assertFalse($checked);
    }

    public function test_typed_domains_reject_empty_names_before_checking_records(): void
    {
        $checked = false;
        $checker = static function () use (&$checked): ?string {
            $checked = true;

            return null;
        };

        foreach ([false, true] as $required) {
            $this->assertSame('Enter a name for the subdomain.', Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => null], $required, $checker));
            $this->assertSame('Enter a name for the subdomain.', Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => ''], $required, $checker));
            $this->assertSame('Enter a name for the subdomain.', Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => '   '], $required, $checker));
        }

        $this->assertFalse($checked);
    }

    public function test_typed_domains_normalize_names_and_return_checker_problems(): void
    {
        $seen = [];
        $ok = static function (int $domain, string $name) use (&$seen): ?string {
            $seen[] = [$domain, $name];

            return null;
        };

        $this->assertNull(Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => '  Survival  '], true, $ok));
        $this->assertSame([[7, 'survival']], $seen);

        $taken = static fn (int $domain, string $name): string => "{$name}.serv.example.com is already taken.";
        $this->assertSame('survival.serv.example.com is already taken.', Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => 'Survival'], true, $taken));
        $this->assertSame('survival.serv.example.com is already taken.', Subdomain::problem(self::DOMAINS, ['domain' => 7, 'name' => 'Survival'], false, $taken));
    }
}
