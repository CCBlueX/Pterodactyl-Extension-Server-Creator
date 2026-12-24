<?php

declare(strict_types=1);

namespace ServerCreator\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Http\MinecraftSetup;
use ServerCreator\Http\Presenter;
use ServerCreator\Models\Game;
use ServerCreator\Models\OwnedServer;
use ServerCreator\Services\Quotas;
use ServerCreator\Services\Roles;
use ServerCreator\Services\ServerManager;
use ServerCreator\Services\Subdomains;
use ServerCreator\Settings;

final class ClientController
{
    public function __construct(private readonly Quotas $quotas, private readonly ServerManager $manager, private readonly Subdomains $subdomains, private readonly Roles $roles, private readonly Settings $settings) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $summary = $this->quotas->summary($user);
        $games = $summary['limits']['servers'] > 0 ? Game::query()->with('egg')->where('enabled', true)->orderBy('sort')->orderBy('name')->get() : new Collection;
        $domains = $this->subdomains->domains($games->map(static fn (Game $game): int => (int) $game->egg_id)->all());

        return new JsonResponse([
            'quota' => $summary,
            'games' => $games->map(static function (Game $game) use ($domains): array {
                $minecraft = Presenter::guided($game);

                return ['minecraft' => $minecraft] + Presenter::game($game, $minecraft === null) + ['domains' => $domains[(int) $game->egg_id] ?? []];
            }),
            'servers' => OwnedServer::query()->with(['server' => static fn ($query) => $query->without('allocation')->select(['id', 'uuidShort', 'name']), 'game:id,name'])->where('user_id', $user->id)->get()->map(static fn (OwnedServer $owned): array => [
                'identifier' => $owned->server->uuidShort,
                'name' => $owned->server->name,
                'game' => $owned->game?->name,
            ]),
            'discord' => $this->roles->status($user),
            'require_subdomain' => $this->settings->requireSubdomain(),
        ]);
    }

    public function store(Request $request, MinecraftSetup $setup): JsonResponse
    {
        $data = $request->validate([
            'game' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:1', 'max:191'],
            'memory' => ['required', 'integer', 'min:0'],
            'disk' => ['required', 'integer', 'min:0'],
            'cpu' => ['required', 'integer', 'min:0'],
            'environment' => ['present', 'array'],
            'environment.*' => ['nullable', 'string', 'max:1000'],
            'subdomain' => ['nullable', 'array'],
            'subdomain.domain' => ['required_with:subdomain', 'integer'],
            'subdomain.name' => ['nullable', 'string', 'max:253'],
        ]);

        $game = Game::query()->with('egg')->where('enabled', true)->findOrFail($data['game']);
        $subdomain = isset($data['subdomain']['domain']) ? $data['subdomain'] : null;
        $minecraft = $game->isGuided() ? $setup->validated($request, $game) : null;

        if (($problem = $this->subdomains->problem((int) $game->egg_id, $subdomain === null ? null : (int) $subdomain['domain'], $subdomain['name'] ?? null, $this->settings->requireSubdomain())) !== null) {
            throw new CreatorException($problem);
        }

        $server = $this->manager->create($request->user(), $game, [
            'name' => $data['name'],
            'memory' => (int) $data['memory'],
            'disk' => (int) $data['disk'],
            'cpu' => (int) $data['cpu'],
            'environment' => array_map(strval(...), array_filter($data['environment'], static fn ($value): bool => $value !== null)),
        ] + ($minecraft === null ? [] : ['minecraft' => $minecraft]));

        return new JsonResponse(['identifier' => $server->uuidShort] + ($subdomain === null ? [] : $this->subdomains->create($server, (int) $subdomain['domain'], $subdomain['name'] ?? null)), 201);
    }
}
