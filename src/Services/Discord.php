<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Settings;

final readonly class Discord
{
    private const string API = 'https://discord.com/api/v10';

    public function __construct(private Settings $settings) {}

    public static function redirectUrl(): string
    {
        return mb_rtrim((string) config('app.url'), '/').'/extensions/server-creator/discord/callback';
    }

    public function canLink(): bool
    {
        return $this->settings->discordClientId() !== null && $this->settings->discordClientSecret() !== null && $this->canReadRoles();
    }

    public function canReadRoles(): bool
    {
        return $this->settings->discordBotToken() !== null && $this->settings->discordGuildId() !== null;
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://discord.com/oauth2/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->settings->discordClientId(),
            'scope' => 'identify',
            'state' => $state,
            'redirect_uri' => self::redirectUrl(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{id: string, username: string} */
    public function user(string $code): array
    {
        $token = $this->call(fn () => Http::asForm()
            ->withBasicAuth((string) $this->settings->discordClientId(), (string) $this->settings->discordClientSecret())
            ->timeout(10)->connectTimeout(5)->withoutRedirecting()->acceptJson()
            ->post(self::API.'/oauth2/token', ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::redirectUrl()]));

        $user = $this->call(fn () => $this->http()->withToken((string) $token->json('access_token'))->get(self::API.'/users/@me'));

        if (! is_string($user->json('id')) || ! is_string($user->json('username'))) {
            throw new CreatorException('Discord sent an unexpected answer.', 502);
        }

        return ['id' => $user->json('id'), 'username' => mb_substr($user->json('username'), 0, 64)];
    }

    /** @return list<string>|null */
    public function memberRoles(string $discordId): ?array
    {
        $response = $this->call(fn () => $this->bot()->get(self::API."/guilds/{$this->guild()}/members/{$discordId}"), allowMissing: true);

        if ($response->status() === 404) {
            return null;
        }

        return [...array_values(array_filter((array) $response->json('roles'), is_string(...))), $this->guild()];
    }

    /** @return list<array{id: string, name: string}> */
    public function roles(): array
    {
        $roles = (array) $this->call(fn () => $this->bot()->get(self::API."/guilds/{$this->guild()}/roles"))->json();
        usort($roles, static fn (array $a, array $b): int => ($b['position'] ?? 0) <=> ($a['position'] ?? 0));

        return array_map(static fn (array $role): array => ['id' => (string) $role['id'], 'name' => (string) $role['name']], $roles);
    }

    private function guild(): string
    {
        return $this->settings->discordGuildId() ?? throw new CreatorException('Set the Discord server ID under Admin, Extensions, Server Creator.');
    }

    private function bot(): PendingRequest
    {
        $token = $this->settings->discordBotToken() ?? throw new CreatorException('Set the Discord bot token under Admin, Extensions, Server Creator.');

        return $this->http()->withHeader('Authorization', "Bot {$token}");
    }

    private function http(): PendingRequest
    {
        return Http::timeout(5)->connectTimeout(3)->withoutRedirecting()->acceptJson()->withUserAgent('DiscordBot (https://github.com/CCBlueX/Pterodactyl-Extension-Server-Creator, 1)');
    }

    /** @param callable(): Response $request */
    private function call(callable $request, bool $allowMissing = false): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new CreatorException('Discord could not be reached. Try again later.', 502);
        }

        if ($response->successful() || ($allowMissing && $response->status() === 404 && in_array($response->json('code'), [10007, 10013], true))) {
            return $response;
        }

        throw new CreatorException(match ($response->status()) {
            400 => 'Discord refused the request. Check the client ID, client secret and the redirect URL.',
            401 => 'Discord refused the credentials. Check the client secret and bot token under Admin, Extensions, Server Creator.',
            403 => 'The bot has no access to the Discord server. Invite it to the server first.',
            404 => 'Discord does not know this server. Check the Discord server ID under Admin, Extensions, Server Creator.',
            429 => 'Discord is rate limiting requests. Try again in a minute.',
            default => "Discord answered with HTTP {$response->status()}.",
        }, 502);
    }
}
