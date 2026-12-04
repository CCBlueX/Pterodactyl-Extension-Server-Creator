<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Closure;
use MinecraftContent\Content\ContentType;
use MinecraftContent\Plans\Planner;
use MinecraftContent\Plans\Plans;
use MinecraftContent\Platform\Platform;
use MinecraftContent\Sources\Filters;
use MinecraftContent\Sources\McJars;
use MinecraftContent\Sources\Sources;
use MinecraftContent\Support\Properties;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionJobProgress;
use RuntimeException;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Support\Software;
use Throwable;

final readonly class MinecraftContent
{
    public function available(): bool
    {
        return class_exists(Plans::class);
    }

    /**
     * @param  list<string>|null  $allowed
     * @return list<array{type: string, name: string, icon: string, category: 'plugins'|'mods'|'vanilla'|'proxy', featured: bool, description: string|null}>
     */
    public function software(?array $allowed = null): array
    {
        return $this->attempt(static fn (): array => Software::offered(app(McJars::class)->types(), $allowed));
    }

    /** @return list<array{id: string, java: int|null, supported: bool, latest: bool}> */
    public function versions(string $type): array
    {
        return $this->attempt(static fn (): array => Software::versions(app(McJars::class)->versions($type)));
    }

    /** @return list<string> */
    public function modpackSources(): array
    {
        return ['modrinth', 'ftb', ...($this->attempt(static fn (): bool => app(Sources::class)->curseForge->enabled()) ? ['curseforge'] : [])];
    }

    /** @return array{total: int, projects: list<array{id: string, name: string, description: string, icon: string|null, downloads: int, url: string|null}>} */
    public function modpacks(string $source, string $query, int $page): array
    {
        return $this->attempt(static function () use ($source, $query, $page): array {
            $result = app(Sources::class)->get($source)->search(ContentType::Modpack, self::platform(), new Filters(null, null), $query, $query === '' ? 'downloads' : 'relevance', $page);

            return ['total' => (int) $result['total'], 'projects' => array_map(static fn (array $project): array => [
                'id' => (string) $project['id'],
                'name' => (string) $project['name'],
                'description' => (string) $project['description'],
                'icon' => $project['icon'] ?? null,
                'downloads' => (int) $project['downloads'],
                'url' => $project['url'] ?? null,
            ], $result['projects'])];
        });
    }

    /** @return list<array{id: string, name: string, minecraft: list<string>, loaders: list<string>, date: string|null}> */
    public function modpackVersions(string $source, string $project): array
    {
        return $this->attempt(static fn (): array => array_map(static fn (array $version): array => [
            'id' => (string) $version['id'],
            'name' => (string) ($version['name'] ?: $version['number']),
            'minecraft' => array_values($version['game_versions']),
            'loaders' => array_values($version['loaders']),
            'date' => $version['published'] ?? null,
        ], app(Sources::class)->get($source)->versions(ContentType::Modpack, self::platform(), $project)));
    }

    /** @param array{software: array{type: string, version: string}|null, modpack: array{source: string, project: string, version: string}|null} $payload */
    public function start(Server $server, User $user, array $payload): string
    {
        return $this->attempt(static function () use ($server, $user, $payload): string {
            $planner = app(Planner::class);

            if ($payload['software'] !== null) {
                ['type' => $type, 'version' => $version] = $payload['software'];
                $build = collect(app(McJars::class)->builds($type, $version))->firstWhere('experimental', false)['id'] ?? null;

                return app(Plans::class)->start($server, $user, 'ext.minecraft-content.version', 'Installing '.ucfirst(mb_strtolower($type))." {$version}", $planner->version($type, $version, $build, 'keep', false, false));
            }

            ['source' => $source, 'project' => $project, 'version' => $version] = $payload['modpack'];
            $plan = $planner->modpack(self::platform(), $source, $project, $version, ['cleanup' => 'keep', 'backup' => false, 'start' => false]);

            return app(Plans::class)->start($server, $user, 'ext.minecraft-content.modpacks', $plan['label'], $plan['steps']);
        });
    }

    public function active(Server $server): ?string
    {
        return $this->attempt(static fn (): ?string => app(Plans::class)->active($server));
    }

    /** @return array{status: string, percent: int, message: string}|null */
    public function status(string $plan): ?array
    {
        return $this->attempt(static function () use ($plan): ?array {
            $snapshot = app(ExtensionJobProgress::class)->find(Plans::EXTENSION, $plan);

            return $snapshot === null ? null : ['status' => $snapshot->status, 'percent' => $snapshot->percent, 'message' => $snapshot->message];
        });
    }

    /** @param array<string, string> $changes */
    public function patchProperties(?string $contents, array $changes): string
    {
        return $this->attempt(static fn (): string => Properties::patch($contents ?? '', $changes));
    }

    /** @return array<string, string> */
    public function properties(string $contents): array
    {
        return $this->attempt(static fn (): array => Properties::parse($contents));
    }

    private static function platform(): Platform
    {
        return new Platform('vanilla', null);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function attempt(Closure $callback): mixed
    {
        if (! $this->available()) {
            throw new CreatorException('Minecraft Content is turned off.', 404);
        }

        try {
            return $callback();
        } catch (Throwable $exception) {
            if ($exception::class === RuntimeException::class && $exception->getMessage() !== '') {
                throw new CreatorException($exception->getMessage());
            }

            report($exception);
        }

        throw new CreatorException('Minecraft Content cannot reach its sources right now. Try again in a minute.', 502);
    }
}
