import { useQuery } from '@tanstack/react-query';
import { Alert, ProgressBar, type SdkServer } from '@pterodactyl/sdk';
import { getSetup, minecraftKeys, type Setup } from '../api';

const STEPS: Record<Setup['step'], string> = {
    waiting: 'Waiting for the install',
    installing: 'Installing',
    configuring: 'Setting up the world',
    starting: 'Starting',
    done: 'Ready',
    failed: 'Setup failed',
};

export default function SetupProgress({ data: server }: { data: SdkServer }) {
    const id = server.attributes.identifier;
    const setup = useQuery({
        queryKey: minecraftKeys.setup(id),
        queryFn: () => getSetup(id),
        retry: false,
        refetchInterval: (query) => (query.state.data && query.state.data.step !== 'done' && query.state.data.step !== 'failed' ? 3000 : false),
    }).data;

    if (!setup) {
        return null;
    }

    if (setup.step === 'failed') {
        return (
            <Alert type='danger' title={STEPS.failed} className='srvc:mb-4'>
                {setup.error ?? setup.message}
            </Alert>
        );
    }

    return (
        <div role='status' className='srvc:mb-4 srvc:rounded-sm srvc:bg-card srvc:p-3 srvc:shadow-md'>
            <div className='srvc:flex srvc:items-center srvc:justify-between srvc:gap-4 srvc:text-sm'>
                <span className='srvc:min-w-0 srvc:break-words srvc:text-foreground'>
                    <span className='srvc:font-medium'>{STEPS[setup.step]}</span>
                    {setup.message && <span className='srvc:text-muted-foreground'> · {setup.message}</span>}
                </span>
                <span className='srvc:shrink-0 srvc:font-mono srvc:text-xs srvc:text-muted-foreground'>{setup.percent}%</span>
            </div>
            <ProgressBar className='srvc:mt-2' value={setup.percent} tone={setup.step === 'done' ? 'success' : 'accent'} label='Minecraft setup' />
        </div>
    );
}
