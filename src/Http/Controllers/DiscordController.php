<?php

declare(strict_types=1);

namespace ServerCreator\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Models\DiscordAccount;
use ServerCreator\Services\Discord;

final readonly class DiscordController
{
    private const string STATE = 'ext-server-creator.discord-state';

    public function __construct(private Discord $discord) {}

    public function link(Request $request): RedirectResponse
    {
        if (! $this->discord->canLink()) {
            return $this->back('unavailable');
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE, $state);

        return new RedirectResponse($this->discord->authorizeUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull(self::STATE);

        if (! is_string($state) || ! hash_equals($state, (string) $request->query('state'))) {
            return $this->back('failed');
        }

        if ($request->query('error') !== null || ! is_string($request->query('code'))) {
            return $this->back('cancelled');
        }

        if (! $this->discord->canLink()) {
            return $this->back('unavailable');
        }

        try {
            $discordUser = $this->discord->user((string) $request->query('code'));
            $roles = $this->discord->memberRoles($discordUser['id']);
        } catch (CreatorException $exception) {
            Log::warning("Server Creator could not link a Discord account: {$exception->getMessage()}");

            return $this->back('failed');
        }

        $user = $request->user();

        if (DiscordAccount::query()->where('discord_id', $discordUser['id'])->whereKeyNot($user->id)->exists()) {
            return $this->back('taken');
        }

        try {
            DiscordAccount::query()->updateOrCreate(['user_id' => $user->id], [
                'discord_id' => $discordUser['id'],
                'username' => $discordUser['username'],
                'roles' => $roles ?? [],
                'read_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->back('taken');
        }

        return $this->back($roles === null ? 'outside' : 'linked');
    }

    public function unlink(Request $request): Response
    {
        DiscordAccount::query()->whereKey($request->user()->id)->delete();

        return new Response(status: 204);
    }

    private function back(string $result): RedirectResponse
    {
        return new RedirectResponse('/account/new-server?discord='.$result);
    }
}
