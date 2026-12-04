import type { MinecraftInput, MinecraftWorld } from '../api';

export type Platform = Pick<MinecraftInput, 'software' | 'modpack'>;

export interface WorldDraft {
    world: MinecraftWorld;
    player: string;
    eula: boolean;
}

export const DEFAULT_WORLD: WorldDraft = {
    world: { difficulty: 'easy', gamemode: 'survival', max_players: 20, motd: 'A Minecraft Server', whitelist: false, hardcore: false, seed: '', level_type: 'minecraft:normal' },
    player: '',
    eula: false,
};

export const isPlayerName = (name: string) => /^[A-Za-z0-9_]{3,16}$/.test(name);

export function isReady(platform: Platform, draft: WorldDraft, op: boolean): boolean {
    const { max_players, motd, seed } = draft.world;
    const picked = platform.software ? platform.software.version !== '' : !!platform.modpack?.version;

    return picked && draft.eula && Number.isInteger(max_players) && max_players >= 1 && max_players <= 1000 && motd.length <= 59 && seed.length <= 64 && (!op || draft.player.trim() === '' || isPlayerName(draft.player.trim()));
}

export function minecraftInput(platform: Platform, draft: WorldDraft, op: boolean): MinecraftInput {
    return { ...platform, world: draft.world, player: op && draft.player.trim() !== '' ? draft.player.trim() : null, eula: true };
}
