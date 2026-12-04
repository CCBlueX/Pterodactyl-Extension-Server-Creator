# Server Creator for Pterodactyl

[![Release](https://img.shields.io/github/v/release/CCBlueX/Pterodactyl-Extension-Server-Creator?style=flat-square)](https://github.com/CCBlueX/Pterodactyl-Extension-Server-Creator/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/CCBlueX/Pterodactyl-Extension-Server-Creator/total?style=flat-square)](https://github.com/CCBlueX/Pterodactyl-Extension-Server-Creator/releases)
[![Pterodactyl](https://img.shields.io/badge/Pterodactyl-2.0-0e4688?style=flat-square)](https://pterodactyl.io)
[![License](https://img.shields.io/github/license/CCBlueX/Pterodactyl-Extension-Server-Creator?style=flat-square)](LICENSE)

Let users create their own servers within a quota, and duplicate servers in one click.

![Create a server](docs/screenshots/create.png)

## Install

1. Download `server-creator-<version>.pteroext` from the [latest release](https://github.com/CCBlueX/Pterodactyl-Extension-Server-Creator/releases/latest).
2. Install and enable it under **Admin → Extensions**.
3. Under **Admin → Server Creator**, add a game (or pick one under **Popular games**) and give users a quota.

## Features

- **Game picker**: users pick a game, then size it with sliders in GiB and cores, or click the size to type it. Shows what's left and marks a recommended size. Drag games into the order users see.
- **Popular games**: Counter-Strike 2, Valheim, Terraria, Palworld, Project Zomboid and more come with sizes and artwork. Missing eggs are imported from the Pterodactyl egg catalog.
- **Guided Minecraft setup**: with [Minecraft Content](https://github.com/CCBlueX/Pterodactyl-Extension-Minecraft-Content) enabled, users pick Paper, Fabric, NeoForge or another server software, or a modpack from Modrinth, FTB or CurseForge, then set difficulty, game mode, players and their own operator name instead of egg variables. The server starts ready to join.
- **Games with several ports**: a game can give each server as many ports in a row as it needs and write the extra ones into egg variables.
- **Port ranges**: limit a game to ports such as `25565-25600`, so each game gets its own ports on a shared node.
- **Quotas**: limit servers, memory, disk, CPU, databases, backups and ports, for everyone, per user or per Discord role.
- **Subdomains**: with the [Subdomains](https://github.com/CCBlueX/Pterodactyl-Extension-Subdomains) extension enabled, users pick a subdomain while creating the server.
- **Discord**: a webhook posts new, resized, switched and deleted servers. Users link Discord so their roles raise their quota.
- **Game defaults**: new servers of a game get its [Automations](https://github.com/CCBlueX/Pterodactyl-Extension-Automations) schedules and join its [Server Groups](https://github.com/CCBlueX/Pterodactyl-Extension-Server-Groups).
- **Resources page**: owners resize, switch to another game and delete (opt-in) on their server's Resources page. A switch brings the new game's egg, limits and ports, and egg changes from other extensions keep the game and ports in step.
- **Safe placement**: new servers only go to nodes with room, in the locations you choose.
- **Duplicate**: copy any server from its admin page, optionally with all its files.

![Guided Minecraft setup](docs/screenshots/minecraft.png)

![World settings](docs/screenshots/world.png)

![Modpacks](docs/screenshots/modpacks.png)

![Ready to join](docs/screenshots/ready.png)

![Resources page](docs/screenshots/resources.png)

![Admin games and quotas](docs/screenshots/admin.png)

Users only see the **Create server** button once their quota allows at least one server. The default quota is 0.

## Discord

1. Create an application in the [Discord developer portal](https://discord.com/developers/applications) and add `https://<your panel>/extensions/server-creator/discord/callback` as an OAuth2 redirect.
2. Invite its bot to your Discord server.
3. Fill in the **Discord** tab under **Admin → Extensions → Server Creator**, then give roles a quota under **Admin → Server Creator**.

---

Inspired by the Pelican plugins User Creatable Servers, User Game Server Creator, Egg Images and Duplicate Server.
