import { useEffect } from 'react';
import { invalidateServerData, type SdkServer } from '@pterodactyl/sdk';

export default function InstallWatch({ data: server }: { data: SdkServer }) {
    const { identifier, status, skip_scripts } = server.attributes;
    const waiting = status === 'installing' && skip_scripts;

    useEffect(() => {
        if (!waiting) {
            return;
        }

        const timer = setInterval(() => void invalidateServerData(identifier, ['server']), 3000);

        return () => clearInterval(timer);
    }, [waiting, identifier]);

    return null;
}
