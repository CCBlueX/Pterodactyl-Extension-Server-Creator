import { useEffect, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Badge, Button, Label, Select, ServerError, Spinner, httpErrorToHuman } from '@pterodactyl/sdk';
import { getSoftware, getSoftwareVersions, minecraftKeys, type MinecraftInput } from '../../api';

const GROUPS = [
    { id: 'plugins', label: 'Plugins' },
    { id: 'mods', label: 'Mods' },
    { id: 'vanilla', label: 'Vanilla' },
    { id: 'proxy', label: 'Proxy' },
] as const;

type Value = NonNullable<MinecraftInput['software']>;

export default function Software({ game, value, onChange }: { game: number; value: Value | undefined; onChange: (value: Value) => void }) {
    const software = useQuery({ queryKey: minecraftKeys.software(game), queryFn: () => getSoftware(game), staleTime: Infinity });
    const type = value?.type ?? null;
    const versions = useQuery({ queryKey: minecraftKeys.software(game, type ?? ''), queryFn: () => getSoftwareVersions(game, type!), enabled: type !== null, staleTime: 300_000 });
    const [all, setAll] = useState(false);

    useEffect(() => {
        const latest = versions.data?.find((item) => item.latest) ?? versions.data?.[0];
        type && latest && !versions.data!.some((item) => item.id === value?.version) && onChange({ type, version: latest.id });
    }, [versions.data]);

    if (software.isError) {
        return <ServerError title='Could not load the server software' message={httpErrorToHuman(software.error)} onRetry={() => software.refetch()} />;
    }

    if (!software.data) {
        return <Spinner centered />;
    }

    const featured = software.data.some((item) => item.featured);
    const hidden = software.data.filter((item) => !item.featured && item.type !== type).length;
    const shown = software.data.filter((item) => all || !featured || item.featured || item.type === type);

    return (
        <div className='srvc:grid srvc:gap-5'>
            {GROUPS.map((group) => {
                const items = shown.filter((item) => item.category === group.id);

                return (
                    items.length > 0 && (
                        <div key={group.id}>
                            <h3 className='srvc:mb-2 srvc:text-xs srvc:uppercase srvc:tracking-wide srvc:text-muted-foreground'>{group.label}</h3>
                            <div className='srvc:grid srvc:grid-cols-1 srvc:gap-2 srvc:sm:grid-cols-2 srvc:lg:grid-cols-3'>
                                {items.map((item) => (
                                    <button
                                        key={item.type}
                                        type='button'
                                        aria-pressed={item.type === type}
                                        onClick={() => item.type !== type && onChange({ type: item.type, version: '' })}
                                        className={`srvc:flex srvc:min-w-0 srvc:items-center srvc:gap-3 srvc:rounded-sm srvc:border-2 srvc:bg-card srvc:p-3 srvc:text-left srvc:transition-colors ${item.type === type ? 'srvc:border-primary' : 'srvc:border-transparent srvc:hover:border-border'}`}
                                    >
                                        <img alt='' src={item.icon} loading='lazy' className='srvc:h-10 srvc:w-10 srvc:shrink-0' />
                                        <span className='srvc:min-w-0'>
                                            <span className='srvc:block srvc:truncate srvc:text-sm srvc:font-medium srvc:text-foreground'>{item.name}</span>
                                            {item.description && <span className='srvc:line-clamp-2 srvc:text-xs srvc:text-muted-foreground'>{item.description}</span>}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </div>
                    )
                );
            })}
            {featured && (all || hidden > 0) && (
                <div>
                    <Button.Text size='small' aria-expanded={all} onClick={() => setAll(!all)}>
                        {all ? 'Show fewer' : `Show all server software (${hidden} more)`}
                    </Button.Text>
                </div>
            )}
            {type && (
                <div className='srvc:sm:max-w-xs'>
                    <Label htmlFor='srvc-mc-version'>Version</Label>
                    {versions.isError ? (
                        <ServerError title='Could not load the versions' message={httpErrorToHuman(versions.error)} onRetry={() => versions.refetch()} />
                    ) : (
                        <Select
                            id='srvc-mc-version'
                            value={value?.version || null}
                            disabled={!versions.data}
                            onChange={(version) => onChange({ type, version: String(version) })}
                            options={(versions.data ?? []).map((item) => ({
                                value: item.id,
                                textLabel: item.id,
                                label: (
                                    <span className='srvc:flex srvc:flex-wrap srvc:items-center srvc:gap-1.5'>
                                        {item.id}
                                        {item.latest && <Badge tone='success'>Latest</Badge>}
                                        {item.java && <Badge tone='neutral'>Java {item.java}</Badge>}
                                    </span>
                                ),
                            }))}
                        />
                    )}
                </div>
            )}
        </div>
    );
}
