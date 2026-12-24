<?php

declare(strict_types=1);

namespace ServerCreator;

use Pterodactyl\Contracts\Backups\RestoresBackupStatuses;
use Pterodactyl\Contracts\Servers\ChangesServerEgg;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;
use ServerCreator\Jobs\EggListener;
use ServerCreator\Jobs\RestoreListener;
use ServerCreator\Services\Discord;
use ServerCreator\Support\Embed;

class ServerCreatorProvider extends ExtensionProvider
{
    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->loadExtensionMigrations();

        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('allow_resize', 'allow_resize', true, ['boolean'])
                ->label('Users can resize their servers')
                ->help('Within their quota and the limits of the game.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('allow_switch', 'allow_switch', true, ['boolean'])
                ->label('Users can switch the game of their servers')
                ->help('To any enabled game, within their quota. The server gets the egg, limits and ports of the new game.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('allow_delete', 'allow_delete', false, ['boolean'])
                ->label('Users can delete their servers')
                ->help('Only servers they created themselves. Deleting cannot be undone.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('require_subdomain', 'require_subdomain', false, ['boolean'])
                ->label('Require a subdomain when creating a server')
                ->help('When the Subdomains extension offers domains for the chosen game, users must pick a subdomain before creating a server.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('discord_webhook', 'discord_webhook', null, ['nullable', 'string', 'max:500', 'regex:#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/webhooks/\d+/[\w-]+$#'])
                ->label('Discord webhook')
                ->help('Posts a message to this Discord channel webhook when users change their servers. To stop the messages, untick every event below.')
                ->tab('Discord')
                ->secret(),
            ExtensionSettingDefinition::make('discord_events', 'discord_events', array_keys(Embed::EVENTS), [])
                ->label('Webhook events')
                ->tab('Discord')
                ->multiselect(array_map(static fn (string $value, string $label): array => ['value' => $value, 'label' => $label], array_keys(Embed::EVENTS), Embed::EVENTS)),
            ExtensionSettingDefinition::make('discord_client_id', 'discord_client_id', null, ['nullable', 'string', 'regex:/^\d{17,20}$/'])
                ->label('Discord application client ID')
                ->help('From the OAuth2 page of your application in the Discord developer portal. Add '.Discord::redirectUrl().' as a redirect there. With the four Discord fields set, users can link their Discord account and admins can give Discord roles a quota.')
                ->tab('Discord'),
            ExtensionSettingDefinition::make('discord_client_secret', 'discord_client_secret', null, ['nullable', 'string', 'max:255'])
                ->label('Discord application client secret')
                ->tab('Discord')
                ->secret(),
            ExtensionSettingDefinition::make('discord_bot_token', 'discord_bot_token', null, ['nullable', 'string', 'max:255'])
                ->label('Discord bot token')
                ->help('The bot of the same application. It reads the roles of linked users, so it must be a member of your Discord server.')
                ->tab('Discord')
                ->secret(),
            ExtensionSettingDefinition::make('discord_guild_id', 'discord_guild_id', null, ['nullable', 'string', 'regex:/^\d{17,20}$/'])
                ->label('Discord server ID')
                ->help('Right-click the server in Discord with developer mode on, then Copy Server ID.')
                ->tab('Discord'),
        ]));
        $this->registerAuthenticatedWebRoutes($this->extensionPath('routes', 'web.php'));

        $this->wrapAction(RestoresBackupStatuses::class, static fn (RestoresBackupStatuses $inner): RestoresBackupStatuses => new RestoreListener($inner));
        $this->wrapAction(ChangesServerEgg::class, static fn (ChangesServerEgg $inner): ChangesServerEgg => new EggListener($inner));
    }
}
