import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { createExtensionTestHost } from '@pterodactyl/sdk/testing';
import * as api from '../api';
import DiscordLink from './DiscordLink';

const limits: api.Limits = { servers: 0, memory: 0, disk: 0, cpu: 0, databases: 0, backups: 0, allocations: 0 };
const overview = (discord: api.Overview['discord']): api.Overview => ({ quota: { limits, used: limits, remaining: limits }, games: [], servers: [], discord });

vi.mock('../api', async (importOriginal) => ({ ...(await importOriginal<typeof import('../api')>()), getOverview: vi.fn(), unlinkDiscord: vi.fn() }));

afterEach(cleanup);

function renderLink() {
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc' });
    render(<DiscordLink />, { wrapper: host.Wrapper });

    return host;
}

test('offers unlinked users to link Discord with a full page link', async () => {
    vi.mocked(api.getOverview).mockResolvedValue(overview({ enabled: true, linked: null }));
    const host = renderLink();

    expect(await screen.findByText('Your Discord roles can give you more servers.')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Link Discord' }).getAttribute('href')).toBe('/extensions/server-creator/discord/link');
    host.dispose();
});

test('shows the linked account and unlinks it', async () => {
    vi.mocked(api.getOverview).mockResolvedValue(overview({ enabled: true, linked: { username: 'steve' } }));
    vi.mocked(api.unlinkDiscord).mockResolvedValue(undefined as never);
    const host = renderLink();

    expect(await screen.findByText('steve')).toBeTruthy();
    expect(screen.queryByRole('link', { name: 'Link Discord' })).toBeNull();

    fireEvent.click(screen.getByRole('button', { name: 'Unlink' }));
    await vi.waitFor(() => expect(api.unlinkDiscord).toHaveBeenCalled());
    host.dispose();
});
