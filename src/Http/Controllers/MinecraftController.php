<?php

declare(strict_types=1);

namespace ServerCreator\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Pterodactyl\Enum\Permissions;
use Pterodactyl\Models\Server;
use ServerCreator\Http\MinecraftSetup;
use ServerCreator\Models\Game;
use ServerCreator\Models\Setup;
use ServerCreator\Services\MinecraftContent;

final class MinecraftController
{
    public function __construct(private readonly MinecraftContent $content) {}

    public function setup(Request $request, Server $server): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::WebsocketConnect->value, $server), 403);

        $setup = Setup::query()->find($server->id);
        $shown = $setup !== null && ($setup->step !== 'done' || $setup->updated_at->gt(now()->subMinutes(10)));

        return new JsonResponse(['setup' => $shown ? $setup->only(['step', 'percent', 'message', 'error']) : null]);
    }

    public function software(int $id): JsonResponse
    {
        return new JsonResponse(['software' => $this->offered($this->game($id))]);
    }

    public function versions(int $id, string $type): JsonResponse
    {
        abort_unless(in_array($type, array_column($this->offered($this->game($id)), 'type'), true), 404);

        return new JsonResponse(['versions' => $this->content->versions($type)]);
    }

    public function modpacks(Request $request, int $id): JsonResponse
    {
        $sources = $this->modpackSources($this->game($id));
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::in($sources)],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $source = $data['source'] ?? $sources[0];

        return new JsonResponse(['sources' => $sources, 'source' => $source] + $this->content->modpacks($source, (string) ($data['query'] ?? ''), (int) ($data['page'] ?? 1)));
    }

    public function modpackVersions(int $id, string $source, string $project): JsonResponse
    {
        abort_unless(in_array($source, $this->modpackSources($this->game($id)), true) && preg_match(MinecraftSetup::PROJECT, $project) === 1, 404);

        return new JsonResponse(['versions' => $this->content->modpackVersions($source, $project)]);
    }

    private function game(int $id): Game
    {
        $game = Game::query()->with('egg')->where('enabled', true)->findOrFail($id);
        abort_unless($game->isGuided(), 404);

        return $game;
    }

    /** @return list<array{type: string, name: string, icon: string, category: 'plugins'|'mods'|'vanilla'|'proxy', featured: bool, description: string|null}> */
    private function offered(Game $game): array
    {
        return $this->content->software($game->minecraft['software'] ?? []);
    }

    /** @return list<string> */
    private function modpackSources(Game $game): array
    {
        abort_unless($game->minecraft['modpacks'] ?? false, 404);

        return $this->content->modpackSources();
    }
}
