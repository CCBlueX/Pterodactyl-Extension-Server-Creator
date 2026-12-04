import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { createExtensionTestHost } from '@pterodactyl/sdk/testing';
import * as api from '../api';
import { DEFAULT_WORLD } from '../lib/minecraft';
import CreateScreen from './CreateScreen';

const game = (minecraft: api.OfferedGame['minecraft']): api.OfferedGame => ({
    id: 1,
    egg_id: 1,
    egg: 'Paper',
    name: 'Minecraft',
    description: null,
    image: null,
    steam_app_id: null,
    artwork: null,
    docker_image: null,
    enabled: true,
    sort: 0,
    memory_min: 1024,
    memory_max: 4096,
    disk_min: 5120,
    disk_max: 20480,
    cpu_min: 100,
    cpu_max: 200,
    databases: 0,
    backups: 0,
    allocations: 0,
    ports: 1,
    port_variables: [],
    port_range: null,
    variables: [{ key: 'MINECRAFT_VERSION', name: 'Minecraft version', description: null, default: 'latest', required: true }],
    minecraft,
});

const limits: api.Limits = { servers: 2, memory: 8192, disk: 30720, cpu: 300, databases: 0, backups: 0, allocations: 0 };

vi.mock('../api', async (importOriginal) => ({
    ...(await importOriginal<typeof import('../api')>()),
    getOverview: vi.fn(),
    createServer: vi.fn(),
    getSoftware: vi.fn(),
    getSoftwareVersions: vi.fn(),
    searchModpacks: vi.fn(),
    getModpackVersions: vi.fn(),
}));

afterEach(() => {
    cleanup();
    vi.clearAllMocks();
});

function renderScreen(minecraft: api.OfferedGame['minecraft']) {
    vi.mocked(api.getOverview).mockResolvedValue({ quota: { limits, used: { ...limits, servers: 0 }, remaining: limits }, games: [game(minecraft)], servers: [] });
    vi.mocked(api.createServer).mockResolvedValue({ identifier: 'abcd1234' });
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc' });
    render(<CreateScreen />, { wrapper: host.Wrapper });

    return host;
}

test('a guided game asks for server software, version and world instead of egg variables', async () => {
    vi.mocked(api.getSoftware).mockResolvedValue([
        { type: 'PAPER', name: 'Paper', icon: 'https://s3.mcjars.app/icons/paper.png', category: 'plugins', featured: true, description: 'Fast, runs Bukkit plugins.' },
        { type: 'VANILLA', name: 'Vanilla', icon: 'https://s3.mcjars.app/icons/vanilla.png', category: 'vanilla', featured: true, description: null },
        { type: 'FABRIC', name: 'Fabric', icon: 'https://s3.mcjars.app/icons/fabric.png', category: 'mods', featured: false, description: 'Lightweight mod loader.' },
    ]);
    vi.mocked(api.getSoftwareVersions).mockResolvedValue([
        { id: '1.21.4', java: 21, supported: true, latest: true },
        { id: '1.21.3', java: 21, supported: true, latest: false },
    ]);
    const host = renderScreen({ software: true, modpacks: false, op: true });

    fireEvent.click(await screen.findByRole('button', { name: /Minecraft/ }));

    expect(screen.getByText('2. What do you want to run?')).toBeTruthy();
    expect(await screen.findByRole('button', { name: /^Paper/ })).toBeTruthy();
    expect(screen.getByText('Fast, runs Bukkit plugins.')).toBeTruthy();
    expect(screen.queryByRole('button', { name: /^Fabric/ })).toBeNull();
    expect(screen.queryByRole('tab', { name: 'Modpacks' })).toBeNull();
    expect(document.getElementById('srvc-var-MINECRAFT_VERSION')).toBeNull();

    fireEvent.click(screen.getByRole('button', { name: 'Show all server software (1 more)' }));
    expect(screen.getByText('Mods')).toBeTruthy();
    fireEvent.click(screen.getByRole('button', { name: /^Fabric/ }));
    fireEvent.click(screen.getByRole('button', { name: 'Show fewer' }));
    expect(screen.getByRole('button', { name: /^Fabric/ }).getAttribute('aria-pressed')).toBe('true');
    expect(screen.queryByRole('button', { name: /Show all server software/ })).toBeNull();

    fireEvent.click(screen.getByRole('button', { name: /^Paper/ }));
    expect(screen.queryByRole('button', { name: /^Fabric/ })).toBeNull();
    await vi.waitFor(() => expect(api.getSoftwareVersions).toHaveBeenCalledWith(1, 'PAPER'));

    fireEvent.click(screen.getByRole('radio', { name: 'Hard' }));
    fireEvent.click(screen.getByRole('radio', { name: /Creative/ }));
    fireEvent.change(screen.getByLabelText('Max players'), { target: { value: '10' } });
    fireEvent.change(screen.getByLabelText('Message of the day'), { target: { value: 'Welcome home' } });
    fireEvent.click(screen.getByRole('switch', { name: 'Whitelist' }));
    fireEvent.click(screen.getByRole('button', { name: 'More' }));
    fireEvent.change(screen.getByLabelText('Seed'), { target: { value: '12345' } });
    fireEvent.change(screen.getByLabelText('Your Minecraft name'), { target: { value: 'Notch' } });

    const create = screen.getByRole('button', { name: 'Create server' }) as HTMLButtonElement;
    expect(create.disabled).toBe(true);
    fireEvent.click(screen.getByRole('checkbox'));
    await vi.waitFor(() => expect(create.disabled).toBe(false));

    fireEvent.click(create);
    await vi.waitFor(() =>
        expect(api.createServer).toHaveBeenCalledWith({
            game: 1,
            name: 'Minecraft',
            memory: 1024,
            disk: 5120,
            cpu: 100,
            environment: {},
            minecraft: {
                software: { type: 'PAPER', version: '1.21.4' },
                world: { difficulty: 'hard', gamemode: 'creative', max_players: 10, motd: 'Welcome home', whitelist: true, hardcore: false, seed: '12345', level_type: 'minecraft:normal' },
                player: 'Notch',
                eula: true,
            },
        })
    );
    host.dispose();
});

test('the modpack tab searches and sends the picked pack', async () => {
    vi.mocked(api.getSoftware).mockResolvedValue([]);
    vi.mocked(api.searchModpacks).mockResolvedValue({
        sources: ['modrinth', 'ftb'],
        source: 'modrinth',
        total: 1,
        projects: [{ id: 'atm10', name: 'All the Mods 10', description: 'Everything at once.', icon: null, downloads: 1_200_000, url: null }],
    });
    vi.mocked(api.getModpackVersions).mockResolvedValue([
        { id: 'v2', name: '2.0', minecraft: ['1.21.1'], loaders: ['neoforge'], date: null },
        { id: 'v1', name: '1.0', minecraft: ['1.21.1'], loaders: ['neoforge'], date: null },
    ]);
    const host = renderScreen({ software: true, modpacks: true, op: false });

    fireEvent.click(await screen.findByRole('button', { name: /Minecraft/ }));
    fireEvent.click(screen.getByRole('tab', { name: 'Modpacks' }));
    fireEvent.change(screen.getByLabelText('Search modpacks'), { target: { value: 'atm' } });
    await vi.waitFor(() => expect(api.searchModpacks).toHaveBeenCalledWith(1, { query: 'atm', source: '', page: 1 }));

    expect(screen.getByText('1.2M downloads')).toBeTruthy();
    fireEvent.click(screen.getByRole('button', { name: /All the Mods 10/ }));
    await vi.waitFor(() => expect(api.getModpackVersions).toHaveBeenCalledWith(1, 'modrinth', 'atm10'));
    expect(screen.queryByLabelText('Your Minecraft name')).toBeNull();

    fireEvent.click(screen.getByRole('checkbox'));
    const create = screen.getByRole('button', { name: 'Create server' }) as HTMLButtonElement;
    await vi.waitFor(() => expect(create.disabled).toBe(false));
    fireEvent.click(create);
    await vi.waitFor(() =>
        expect(api.createServer).toHaveBeenCalledWith(
            expect.objectContaining({ environment: {}, minecraft: { modpack: { source: 'modrinth', project: 'atm10', version: 'v2' }, world: DEFAULT_WORLD.world, player: null, eula: true } })
        )
    );
    host.dispose();
});

test('a game without guided setup keeps the egg variables form', async () => {
    const host = renderScreen(null);

    fireEvent.click(await screen.findByRole('button', { name: /Minecraft/ }));

    expect((screen.getByLabelText(/Minecraft version/) as HTMLInputElement).value).toBe('latest');
    expect(screen.queryByText(/What do you want to run/)).toBeNull();
    expect(screen.queryByRole('checkbox')).toBeNull();
    expect(api.getSoftware).not.toHaveBeenCalled();
    host.dispose();
});
