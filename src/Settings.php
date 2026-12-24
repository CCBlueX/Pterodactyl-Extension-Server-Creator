<?php

declare(strict_types=1);

namespace ServerCreator;

use Pterodactyl\Services\Extensions\ExtensionSettingsRegistry;
use ServerCreator\Support\Embed;

final readonly class Settings
{
    public function __construct(private ExtensionSettingsRegistry $registry) {}

    public function allowDelete(): bool
    {
        return (bool) ($this->registry->get('server-creator')?->get('allow_delete') ?? false);
    }

    public function allowResize(): bool
    {
        return (bool) ($this->registry->get('server-creator')?->get('allow_resize') ?? true);
    }

    public function allowSwitch(): bool
    {
        return (bool) ($this->registry->get('server-creator')?->get('allow_switch') ?? true);
    }

    public function requireSubdomain(): bool
    {
        return (bool) ($this->registry->get('server-creator')?->get('require_subdomain') ?? false);
    }

    public function discordWebhook(): ?string
    {
        return $this->text('discord_webhook');
    }

    /** @return list<string> */
    public function discordEvents(): array
    {
        $events = $this->registry->get('server-creator')?->get('discord_events');

        return is_array($events) ? $events : array_keys(Embed::EVENTS);
    }

    public function discordClientId(): ?string
    {
        return $this->text('discord_client_id');
    }

    public function discordClientSecret(): ?string
    {
        return $this->text('discord_client_secret');
    }

    public function discordBotToken(): ?string
    {
        return $this->text('discord_bot_token');
    }

    public function discordGuildId(): ?string
    {
        return $this->text('discord_guild_id');
    }

    private function text(string $key): ?string
    {
        $value = $this->registry->get('server-creator')?->get($key);

        return is_string($value) && mb_trim($value) !== '' ? mb_trim($value) : null;
    }
}
