<?php

declare(strict_types=1);

namespace ServerCreator\Http;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Models\Game;
use ServerCreator\Services\MinecraftContent;
use ServerCreator\Services\MinecraftToolkit;
use ServerCreator\Support\Software;
use ServerCreator\Support\World;

final readonly class MinecraftSetup
{
    public const string PROJECT = '/^[\w.-]{1,96}$/';

    public const string VERSION = '/^[\w.+-]{1,96}$/';

    public function __construct(private MinecraftContent $content, private MinecraftToolkit $toolkit) {}

    /** @return array{software: array{type: string, version: string}|null, modpack: array{source: string, project: string, version: string}|null, world: array{difficulty: string, gamemode: string, max_players: int, motd: string, whitelist: bool, hardcore: bool, seed: string, level_type: string}, player: string|null} */
    public function validated(Request $request, Game $game): array
    {
        $minecraft = $request->validate([
            'minecraft' => ['required', 'array'],
            'minecraft.software' => ['nullable', 'array', 'required_without:minecraft.modpack', 'prohibits:minecraft.modpack'],
            'minecraft.software.type' => ['required_with:minecraft.software', 'string', 'regex:'.Software::TYPE],
            'minecraft.software.version' => ['required_with:minecraft.software', 'string', 'regex:'.self::VERSION],
            'minecraft.modpack' => ['nullable', 'array', 'required_without:minecraft.software'],
            'minecraft.modpack.source' => ['required_with:minecraft.modpack', 'string', Rule::in(($game->minecraft['modpacks'] ?? false) ? $this->content->modpackSources() : [])],
            'minecraft.modpack.project' => ['required_with:minecraft.modpack', 'string', 'regex:'.self::PROJECT],
            'minecraft.modpack.version' => ['required_with:minecraft.modpack', 'string', 'regex:'.self::VERSION],
            ...World::rules('minecraft.world'),
            'minecraft.player' => $this->toolkit->available() ? ['nullable', 'string', 'regex:/^[A-Za-z0-9_]{3,16}$/'] : ['prohibited'],
            'minecraft.eula' => ['required', 'accepted'],
        ], [
            'minecraft.eula.*' => 'Accept the Minecraft EULA to continue.',
            'minecraft.modpack.source.in' => 'Modpacks from this source cannot be picked for this game.',
            'minecraft.player.regex' => 'Enter a Minecraft name with 3 to 16 letters, digits or underscores.',
        ])['minecraft'];

        $software = $minecraft['software'] ?? null;
        $modpack = $minecraft['modpack'] ?? null;

        if ($software !== null) {
            throw_unless(in_array($software['type'], array_column($this->content->software($game->minecraft['software'] ?? []), 'type'), true), new CreatorException('This server software cannot be picked for this game.'));
            throw_unless(in_array($software['version'], array_column($this->content->versions($software['type']), 'id'), true), new CreatorException('This version does not exist.'));
        } else {
            throw_unless(in_array($modpack['version'], array_column($this->content->modpackVersions($modpack['source'], $modpack['project']), 'id'), true), new CreatorException('This modpack version does not exist.'));
        }

        return [
            'software' => $software === null ? null : ['type' => (string) $software['type'], 'version' => (string) $software['version']],
            'modpack' => $modpack === null ? null : ['source' => (string) $modpack['source'], 'project' => (string) $modpack['project'], 'version' => (string) $modpack['version']],
            'world' => World::normalized($minecraft['world']),
            'player' => isset($minecraft['player']) ? (string) $minecraft['player'] : null,
        ];
    }
}
