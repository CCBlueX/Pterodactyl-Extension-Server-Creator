import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { createExtensionTestHost } from '@pterodactyl/sdk/testing';
import * as api from '../api';
import AdminScreen from './AdminScreen';

const game = (id: number, name: string): api.Game => ({
    id,
    egg_id: id,
    egg: 'Egg',
    name,
    description: null,
    image: null,
    steam_app_id: null,
    artwork: null,
    docker_image: null,
    enabled: true,
    sort: id,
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
});

const admin = (games: api.Game[]): api.Admin => ({
    games,
    eggs: [{ id: 1, name: 'Egg', images: [] }],
    popular: [],
    quota: { servers: 0, memory: 0, disk: 0, cpu: 0, databases: 0, backups: 0, allocations: 0 },
    users: [],
    locations: { all: [], selected: [] },
    defaults: { automations: false, groups: null },
});

vi.mock('../api', async (importOriginal) => ({ ...(await importOriginal<typeof import('../api')>()), getAdmin: vi.fn(), orderGames: vi.fn() }));

afterEach(cleanup);

test('moves a game with Alt and an arrow key and saves the new order', async () => {
    vi.mocked(api.getAdmin).mockResolvedValue(admin([game(1, 'Paper'), game(2, 'Rust'), game(3, 'Valheim')]));
    vi.mocked(api.orderGames).mockResolvedValue(admin([game(2, 'Rust'), game(1, 'Paper'), game(3, 'Valheim')]));
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc' });
    render(<AdminScreen />, { wrapper: host.Wrapper });

    fireEvent.keyDown(await screen.findByLabelText(/^Paper, position 1 of 3/), { key: 'ArrowRight', altKey: true });

    await vi.waitFor(() => expect(api.orderGames).toHaveBeenCalledWith([2, 1, 3]));
    expect(await screen.findByLabelText(/^Paper, position 2 of 3/)).toBeTruthy();
    host.dispose();
});
