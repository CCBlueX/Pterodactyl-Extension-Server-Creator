import { afterEach, expect, test, vi } from 'vitest';
import { cleanup, render } from '@testing-library/react';
import * as sdk from '@pterodactyl/sdk';
import { createTestServer } from '@pterodactyl/sdk/testing';
import InstallWatch from './InstallWatch';

vi.mock('@pterodactyl/sdk', async (importOriginal) => ({ ...(await importOriginal<typeof import('@pterodactyl/sdk')>()), invalidateServerData: vi.fn(() => Promise.resolve()) }));

afterEach(() => {
    cleanup();
    vi.useRealTimers();
    vi.mocked(sdk.invalidateServerData).mockClear();
});

function server(skipScripts: boolean): sdk.SdkServer {
    const base = createTestServer({ owner: true });

    return { ...base, attributes: { ...base.attributes, status: 'installing', skip_scripts: skipScripts } };
}

test('refreshes a server whose install skips the egg script until it is installed', () => {
    vi.useFakeTimers();
    const installing = server(true);
    const view = render(<InstallWatch data={installing} />);

    vi.advanceTimersByTime(6000);
    expect(sdk.invalidateServerData).toHaveBeenCalledTimes(2);
    expect(sdk.invalidateServerData).toHaveBeenCalledWith(installing.attributes.identifier, ['server']);

    view.rerender(<InstallWatch data={{ ...installing, attributes: { ...installing.attributes, status: null } }} />);
    vi.advanceTimersByTime(6000);
    expect(sdk.invalidateServerData).toHaveBeenCalledTimes(2);
});

test('leaves installs that run the egg script to the console socket', () => {
    vi.useFakeTimers();
    render(<InstallWatch data={server(false)} />);

    vi.advanceTimersByTime(6000);
    expect(sdk.invalidateServerData).not.toHaveBeenCalled();
});
