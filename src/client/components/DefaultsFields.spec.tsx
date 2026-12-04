import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { createExtensionTestHost } from '@pterodactyl/sdk/testing';
import * as api from '../api';
import DefaultsFields from './DefaultsFields';

vi.mock('../api', async (importOriginal) => ({ ...(await importOriginal<typeof import('../api')>()), getAdmin: vi.fn(), searchScheduleServers: vi.fn() }));

afterEach(() => {
    cleanup();
    vi.clearAllMocks();
});

const admin = (defaults: api.Admin['defaults']) => ({ defaults }) as api.Admin;
const schedule = (name: string): api.Schedule => ({ name, enabled: true, skip_offline: false, trigger: { type: 'daily', time: '04:00', timezone: 'UTC' }, steps: [{ type: 'command', command: 'save-all' }] });
const input = { automations: [schedule('Restart'), schedule('Backup')], groups: [] } as unknown as api.GameInput;

test('removes one stored schedule and keeps the others', async () => {
    vi.mocked(api.getAdmin).mockResolvedValue(admin({ automations: true, groups: [{ id: 1, name: 'Staff' }] }));
    vi.mocked(api.searchScheduleServers).mockResolvedValue([]);
    const onChange = vi.fn();
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc' });
    render(<DefaultsFields value={input} onChange={onChange} />, { wrapper: host.Wrapper });

    fireEvent.click((await screen.findAllByRole('button', { name: 'Remove' }))[0]);

    expect(onChange).toHaveBeenCalledWith({ automations: [schedule('Backup')] });
    expect(screen.getByLabelText('Server groups')).toBeTruthy();
    host.dispose();
});

test('shows nothing when neither Automations nor Server Groups is enabled', async () => {
    vi.mocked(api.getAdmin).mockResolvedValue(admin({ automations: false, groups: null }));
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc' });
    const { container } = render(<DefaultsFields value={input} onChange={vi.fn()} />, { wrapper: host.Wrapper });

    await vi.waitFor(() => expect(api.getAdmin).toHaveBeenCalled());
    expect(container.textContent).toBe('');
    expect(api.searchScheduleServers).not.toHaveBeenCalled();
    host.dispose();
});
