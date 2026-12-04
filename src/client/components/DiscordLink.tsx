import { useEffect, useRef } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Button, LinkButton, httpErrorToHuman, toast, usePanelLocation, usePanelNavigate } from '@pterodactyl/sdk';
import { getOverview, keys, unlinkDiscord } from '../api';

const RESULTS: Record<string, [kind: 'success' | 'error', message: string]> = {
    linked: ['success', 'Discord linked. Your roles count toward your quota now.'],
    outside: ['success', 'Discord linked. Join the Discord server to get your roles.'],
    taken: ['error', 'This Discord account is already linked to another user.'],
    cancelled: ['error', 'Linking Discord was cancelled.'],
    unavailable: ['error', 'Linking Discord is not set up.'],
    failed: ['error', 'Discord could not be linked. Try again.'],
};

function useLinkResult() {
    const { search } = usePanelLocation();
    const navigate = usePanelNavigate();
    const result = (search as Record<string, unknown> | undefined)?.discord;
    const shown = useRef<unknown>(null);

    useEffect(() => {
        if (typeof result !== 'string' || shown.current === result) return;
        shown.current = result;
        const [kind, message] = RESULTS[result] ?? RESULTS.failed!;
        toast[kind](message);
        navigate({ extension: 'server-creator', screen: 'create', replace: true });
    }, [result, navigate]);
}

export default function DiscordLink({ className = '' }: { className?: string }) {
    const queryClient = useQueryClient();
    const overview = useQuery({ queryKey: keys.overview, queryFn: getOverview, staleTime: 30_000, retry: false });
    const unlinking = useMutation({
        mutationFn: unlinkDiscord,
        onSuccess: () => {
            toast.success('Discord unlinked.');
            queryClient.invalidateQueries({ queryKey: keys.overview });
        },
        onError: (error) => toast.error(httpErrorToHuman(error)),
    });
    useLinkResult();

    const discord = overview.data?.discord;

    if (!discord?.enabled) {
        return null;
    }

    return (
        <div className={`srvc:flex srvc:flex-wrap srvc:items-center srvc:gap-x-3 srvc:gap-y-2 srvc:text-sm ${className}`}>
            {discord.linked ? (
                <>
                    <span className='srvc:text-muted-foreground'>
                        Discord: <span className='srvc:text-foreground'>{discord.linked.username}</span>
                    </span>
                    <Button.Text size='xsmall' isLoading={unlinking.isPending} onClick={() => unlinking.mutate()}>
                        Unlink
                    </Button.Text>
                </>
            ) : (
                <>
                    <span className='srvc:text-muted-foreground'>Your Discord roles can give you more servers.</span>
                    <LinkButton size='xsmall' href='/extensions/server-creator/discord/link'>
                        Link Discord
                    </LinkButton>
                </>
            )}
        </div>
    );
}
