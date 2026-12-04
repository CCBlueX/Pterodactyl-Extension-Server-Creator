import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, render, screen } from '@testing-library/react';
import { createExtensionTestHost, createTestServer } from '@pterodactyl/sdk/testing';
import * as api from '../api';
import SetupProgress from './SetupProgress';

vi.mock('../api', async (importOriginal) => ({ ...(await importOriginal<typeof import('../api')>()), getSetup: vi.fn() }));

afterEach(cleanup);

function mount(setup: api.Setup | null) {
    vi.mocked(api.getSetup).mockResolvedValue(setup);
    const server = createTestServer({ owner: true });
    const host = createExtensionTestHost({ extensionId: 'server-creator', prefix: 'srvc', server });
    const view = render(<SetupProgress data={server} />, { wrapper: host.Wrapper });

    return { host, view };
}

test('shows the step, progress and message of a running setup', async () => {
    const { host } = mount({ step: 'installing', percent: 40, message: 'Downloading Paper 1.21.4', error: null });

    expect(await screen.findByText('Installing')).toBeTruthy();
    expect(screen.getByText('40%')).toBeTruthy();
    expect(screen.getByText(/Downloading Paper 1\.21\.4/)).toBeTruthy();
    host.dispose();
});

test('shows the error of a failed setup', async () => {
    const { host } = mount({ step: 'failed', percent: 60, message: 'Writing server.properties', error: 'The server did not install in time.' });

    expect(await screen.findByText('Setup failed')).toBeTruthy();
    expect(screen.getByText('The server did not install in time.')).toBeTruthy();
    expect(screen.queryByText('60%')).toBeNull();
    host.dispose();
});

test('renders nothing without a setup', async () => {
    const { host, view } = mount(null);

    await vi.waitFor(() => expect(api.getSetup).toHaveBeenCalled());
    expect(view.container.textContent).toBe('');
    host.dispose();
});
