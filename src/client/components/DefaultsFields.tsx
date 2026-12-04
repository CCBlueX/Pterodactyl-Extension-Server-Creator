import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Button, Label, Select } from '@pterodactyl/sdk';
import { getAdmin, keys, searchScheduleServers, type GameInput } from '../api';

interface Props {
    value: GameInput;
    onChange: (changes: Partial<GameInput>) => void;
}

export default function DefaultsFields({ value, onChange }: Props) {
    const [query, setQuery] = useState('');
    const defaults = useQuery({ queryKey: keys.admin, queryFn: getAdmin }).data?.defaults;
    const servers = useQuery({ queryKey: keys.scheduleServers(query), queryFn: () => searchScheduleServers(query), enabled: !!defaults?.automations });
    const schedules = value.automations ?? [];

    if (!defaults || (!defaults.automations && !defaults.groups)) {
        return null;
    }

    return (
        <div className='srvc:grid srvc:gap-4'>
            {defaults.automations && (
                <div className='srvc:grid srvc:gap-2'>
                    <Label htmlFor='srvc-schedules'>Default schedules</Label>
                    <Select
                        id='srvc-schedules'
                        placeholder='Copy the schedules of a server'
                        searchPlaceholder='Server name'
                        emptyMessage='No server with schedules found.'
                        value={null}
                        onSearchChange={setQuery}
                        onChange={(selected) => {
                            const server = servers.data?.find((item) => item.id === Number(selected));
                            server && onChange({ automations: server.automations });
                        }}
                        options={(servers.data ?? []).map((server) => ({ value: server.id, label: `${server.name} (${server.automations.length})` }))}
                    />
                    {schedules.length > 0 && (
                        <ul className='srvc:grid srvc:gap-1'>
                            {schedules.map((schedule, index) => (
                                <li key={index} className='srvc:flex srvc:items-center srvc:justify-between srvc:gap-3 srvc:text-sm'>
                                    <span className='srvc:truncate srvc:text-foreground'>{schedule.name}</span>
                                    <Button.Danger size='xsmall' onClick={() => onChange({ automations: schedules.filter((_, other) => other !== index) })}>
                                        Remove
                                    </Button.Danger>
                                </li>
                            ))}
                        </ul>
                    )}
                    <p className='srvc:text-xs srvc:text-muted-foreground'>New servers of this game get these Automations schedules.</p>
                </div>
            )}
            {defaults.groups && (
                <div className='srvc:grid srvc:gap-2'>
                    <Label htmlFor='srvc-groups'>Server groups</Label>
                    <Select
                        id='srvc-groups'
                        multiple
                        placeholder='No groups'
                        value={value.groups ?? []}
                        onChange={(selected) => onChange({ groups: selected.map(Number) })}
                        options={defaults.groups.map((group) => ({ value: group.id, label: group.name }))}
                    />
                    <p className='srvc:text-xs srvc:text-muted-foreground'>New servers of this game join these groups, so their members get access right away.</p>
                </div>
            )}
        </div>
    );
}
