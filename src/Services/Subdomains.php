<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Pterodactyl\Models\Server;
use RuntimeException;
use ServerCreator\Support\Subdomain;
use Subdomains\Models\Domain;
use Subdomains\Models\Record;
use Subdomains\Records\Manager;
use Subdomains\Settings;
use Subdomains\Support\Blacklist;
use Subdomains\Support\Limits;
use Throwable;

final readonly class Subdomains
{
    /**
     * @param  list<int>  $eggs
     * @return array<int, list<array{id: int, name: string, automatic: bool, max_length: int}>>
     */
    public function domains(array $eggs): array
    {
        if (! class_exists(Manager::class)) {
            return [];
        }

        try {
            $settings = app(Settings::class);

            if (Limits::isFull(0, $settings->defaultLimit())) {
                return [];
            }

            $domains = Domain::query()->where('enabled', true)->orderBy('name')->get();
            $result = [];

            foreach (array_unique($eggs) as $egg) {
                $result[$egg] = ! $settings->allowsEgg($egg) ? [] : $domains->filter(static fn (Domain $domain): bool => $domain->allowsEgg($egg))->map(static fn (Domain $domain): array => [
                    'id' => $domain->id,
                    'name' => $domain->name,
                    'automatic' => $domain->naming()->isAutomatic(),
                    'max_length' => $domain->naming()->maxLength(),
                ])->values()->all();
            }

            return $result;
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }

    public function problem(int $egg, ?int $domain, ?string $name, bool $required = false): ?string
    {
        if ($domain === null && ! $required) {
            return null;
        }

        $domains = $this->domains([$egg])[$egg] ?? [];
        $picked = $domain === null ? null : ['domain' => $domain, 'name' => $name];

        return Subdomain::problem($domains, $picked, $required, static function (int $id, string $normalized) use ($required): ?string {
            try {
                $record = Domain::query()->findOrFail($id);

                if ($record->naming()->isAutomatic()) {
                    return null;
                }

                $settings = app(Settings::class);
                $hostname = $record->naming()->hostname($normalized);

                return match (true) {
                    ($reason = $record->naming()->problem($normalized) ?? Blacklist::reason($normalized, $settings->reservedNames(), $settings->reservedPatterns())) !== null => $reason,
                    Record::query()->where('domain_id', $record->id)->where('name', $normalized)->exists() => "{$hostname} is already taken.",
                    Domain::query()->where('name', $hostname)->exists() => "{$hostname} is reserved.",
                    default => null,
                };
            } catch (Throwable $exception) {
                report($exception);

                return $required
                    ? 'Subdomains cannot be checked right now. Try again in a moment.'
                    : 'Subdomains cannot be checked right now. Create the server without one and add it later.';
            }
        });
    }

    /**
     * @return array{hostname: string}|array{subdomain_error: string}
     */
    public function create(Server $server, int $domain, ?string $name): array
    {
        try {
            $domain = Domain::query()->findOrFail($domain);
            $record = app(Manager::class)->create($server, $domain, $domain->naming()->isAutomatic() ? null : Subdomain::normalized($name));

            return ['hostname' => $record->hostname()];
        } catch (RuntimeException $exception) {
            return ['subdomain_error' => $exception->getMessage()];
        } catch (Throwable $exception) {
            report($exception);

            return ['subdomain_error' => 'Something went wrong.'];
        }
    }
}
