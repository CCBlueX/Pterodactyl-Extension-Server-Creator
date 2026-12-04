import { useEffect, useState } from 'react';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle, Input, Label, NamedIcon, Pagination, Select, ServerError, Spinner, httpErrorToHuman } from '@pterodactyl/sdk';
import { getModpackVersions, minecraftKeys, searchModpacks, type MinecraftInput, type Modpack } from '../../api';

type Value = NonNullable<MinecraftInput['modpack']>;

const SOURCES: Record<string, string> = { modrinth: 'Modrinth', ftb: 'FTB', curseforge: 'CurseForge' };
const compact = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });

export default function Modpacks({ game, value, onChange }: { game: number; value: Value | undefined; onChange: (value: Value) => void }) {
    const [input, setInput] = useState('');
    const [query, setQuery] = useState('');
    const [source, setSource] = useState('');
    const [page, setPage] = useState(1);
    const [picked, setPicked] = useState<Modpack | null>(null);

    useEffect(() => {
        const timeout = setTimeout(() => {
            setQuery(input.trim());
            setPage(1);
        }, 350);

        return () => clearTimeout(timeout);
    }, [input]);

    const results = useQuery({ queryKey: minecraftKeys.modpacks(game, source, query, page), queryFn: () => searchModpacks(game, { query, source, page }), placeholderData: keepPreviousData });
    const project = picked && value?.project === picked.id ? picked : null;
    const versions = useQuery({
        queryKey: minecraftKeys.modpack(game, value?.source ?? '', project?.id ?? ''),
        queryFn: () => getModpackVersions(game, value!.source, project!.id),
        enabled: project !== null,
        staleTime: 300_000,
    });

    useEffect(() => {
        const newest = versions.data?.[0];
        project && newest && !versions.data!.some((item) => item.id === value?.version) && onChange({ source: value!.source, project: project.id, version: newest.id });
    }, [versions.data]);

    const total = results.data?.total ?? 0;
    const pick = (item: Modpack) => {
        setPicked(item);
        onChange({ source: results.data!.source, project: item.id, version: '' });
    };

    return (
        <div className='srvc:grid srvc:gap-4'>
            <div className='srvc:grid srvc:gap-2 srvc:sm:grid-cols-[minmax(0,1fr)_12rem]'>
                <Input placeholder='Search modpacks...' aria-label='Search modpacks' value={input} onChange={(event) => setInput(event.currentTarget.value)} />
                <div>
                    <Label htmlFor='srvc-mc-source' className='srvc:sr-only'>
                        Source
                    </Label>
                    <Select
                        id='srvc-mc-source'
                        value={results.data?.source ?? null}
                        disabled={(results.data?.sources.length ?? 0) < 2}
                        onChange={(next) => {
                            setSource(String(next));
                            setPage(1);
                        }}
                        options={(results.data?.sources ?? []).map((name) => ({ value: name, label: SOURCES[name] ?? name }))}
                    />
                </div>
            </div>

            {project && (
                <div className='srvc:flex srvc:flex-col srvc:gap-3 srvc:rounded-sm srvc:bg-sunken srvc:p-3 srvc:sm:flex-row srvc:sm:items-end'>
                    <div className='srvc:flex srvc:min-w-0 srvc:flex-1 srvc:items-center srvc:gap-3'>
                        <ProjectIcon src={project.icon} size={40} />
                        <div className='srvc:min-w-0'>
                            <p className='srvc:truncate srvc:font-medium srvc:text-foreground'>{project.name}</p>
                            <p className='srvc:text-xs srvc:text-muted-foreground'>Installs its own server software and mods.</p>
                        </div>
                    </div>
                    <div className='srvc:sm:w-72'>
                        <Label htmlFor='srvc-mc-modpack-version'>Version</Label>
                        {versions.isError ? (
                            <p className='srvc:text-sm srvc:text-destructive'>{httpErrorToHuman(versions.error)}</p>
                        ) : (
                            <Select
                                id='srvc-mc-modpack-version'
                                value={value?.version || null}
                                disabled={!versions.data}
                                onChange={(version) => onChange({ ...value!, version: String(version) })}
                                options={(versions.data ?? []).map((item) => ({
                                    value: item.id,
                                    textLabel: item.name,
                                    label: (
                                        <span className='srvc:flex srvc:flex-col'>
                                            <span>{item.name}</span>
                                            <span className='srvc:text-xs srvc:text-muted-foreground'>{[item.minecraft.join(', '), item.loaders.join(', ')].filter(Boolean).join(' · ')}</span>
                                        </span>
                                    ),
                                }))}
                            />
                        )}
                    </div>
                </div>
            )}

            {results.isError ? (
                <ServerError title='Could not search' message={httpErrorToHuman(results.error)} onRetry={() => results.refetch()} />
            ) : !results.data ? (
                <Spinner centered />
            ) : results.data.projects.length === 0 ? (
                <Empty size='compact'>
                    <EmptyHeader>
                        <EmptyMedia variant='icon'>
                            <NamedIcon name='search-x' />
                        </EmptyMedia>
                        <EmptyTitle>Nothing found</EmptyTitle>
                        <EmptyDescription>Try another search or source.</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            ) : (
                <Pagination
                    onPageSelect={setPage}
                    data={{
                        data: results.data.projects,
                        meta: { pagination: { total, count: results.data.projects.length, per_page: 20, current_page: page, total_pages: Math.max(1, Math.ceil(total / 20)) } },
                    }}
                >
                    {({ items }) => (
                        <div className={`srvc:grid srvc:grid-cols-1 srvc:gap-2 srvc:lg:grid-cols-2 ${results.isPlaceholderData ? 'srvc:opacity-60' : ''}`}>
                            {items.map((item) => (
                                <button
                                    key={item.id}
                                    type='button'
                                    aria-pressed={item.id === project?.id}
                                    onClick={() => pick(item)}
                                    className={`srvc:flex srvc:min-w-0 srvc:gap-3 srvc:rounded-sm srvc:border-2 srvc:bg-card srvc:p-3 srvc:text-left srvc:transition-colors ${item.id === project?.id ? 'srvc:border-primary' : 'srvc:border-transparent srvc:hover:border-border'}`}
                                >
                                    <ProjectIcon src={item.icon} size={48} />
                                    <span className='srvc:min-w-0 srvc:flex-1'>
                                        <span className='srvc:block srvc:truncate srvc:font-semibold srvc:text-foreground'>{item.name}</span>
                                        <span className='srvc:block srvc:text-xs srvc:text-muted-foreground'>{compact.format(item.downloads)} downloads</span>
                                        <span className='srvc:mt-1 srvc:line-clamp-2 srvc:text-sm srvc:text-muted-foreground'>{item.description}</span>
                                    </span>
                                </button>
                            ))}
                        </div>
                    )}
                </Pagination>
            )}
        </div>
    );
}

function ProjectIcon({ src, size }: { src: string | null; size: number }) {
    const [failed, setFailed] = useState(false);

    return src && !failed ? (
        <img alt='' src={src} width={size} height={size} loading='lazy' referrerPolicy='no-referrer' onError={() => setFailed(true)} className='srvc:shrink-0 srvc:rounded-md srvc:object-cover' />
    ) : (
        <span style={{ width: size, height: size }} className='srvc:inline-flex srvc:shrink-0 srvc:items-center srvc:justify-center srvc:rounded-md srvc:bg-sunken srvc:text-muted-foreground'>
            <NamedIcon name='package' size={20} />
        </span>
    );
}
