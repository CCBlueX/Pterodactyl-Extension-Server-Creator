import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Button, Dialog, PanelLink, Select, ServerError, Spinner, TitledGreyBox, httpErrorToHuman, toast } from '@pterodactyl/sdk';
import { deleteRoleQuota, getDiscordRoles, keys, saveRoleQuota, type DiscordRoles as Roles, type Limits } from '../api';
import { formatMiB } from '../lib/resources';
import QuotaFields from './QuotaFields';

const NONE: Limits = { servers: 0, memory: 0, disk: 0, cpu: 0, databases: 0, backups: 0, allocations: 0 };

export default function DiscordRoles() {
    const queryClient = useQueryClient();
    const data = useQuery({ queryKey: keys.discordRoles, queryFn: getDiscordRoles });
    const [editing, setEditing] = useState<{ id: string; name: string; limits: Limits } | null>(null);
    const [removing, setRemoving] = useState<{ id: string; name: string } | null>(null);

    const update = (result: Roles) => queryClient.setQueryData(keys.discordRoles, result);
    const onError = (error: unknown) => toast.error(httpErrorToHuman(error));
    const saving = useMutation({ mutationFn: () => saveRoleQuota(editing!.id, editing!.limits), onSuccess: (result) => (update(result), setEditing(null), toast.success('Role quota saved.')), onError });
    const removal = useMutation({ mutationFn: (id: string) => deleteRoleQuota(id), onSuccess: (result) => (update(result), setRemoving(null)), onError });

    if (!data.data) {
        return <TitledGreyBox title='Discord roles'>{data.isError ? <ServerError message={httpErrorToHuman(data.error)} onRetry={() => data.refetch()} /> : <Spinner centered />}</TitledGreyBox>;
    }

    const { configured, roles, quotas, error } = data.data;
    const names = new Map(roles.map((role) => [role.id, role.name]));
    const free = roles.filter((role) => !quotas.some((quota) => quota.role_id === role.id));

    return (
        <TitledGreyBox title='Discord roles'>
            {!configured ? (
                <p className='srvc:text-sm srvc:text-muted-foreground'>
                    Set the Discord bot token and server ID under{' '}
                    <PanelLink destination={{ to: '/panel/extensions' }} className='srvc:text-foreground srvc:hover:underline'>
                        Admin, Extensions, Server Creator
                    </PanelLink>
                    .
                </p>
            ) : (
                <>
                    <p className='srvc:mb-4 srvc:text-sm srvc:text-muted-foreground'>Users who link Discord get the highest limit of the default quota and each of their roles.</p>
                    {error && <p className='srvc:mb-4 srvc:text-sm srvc:text-destructive'>{error}</p>}
                    {quotas.length === 0 ? (
                        <p className='srvc:mb-4 srvc:text-sm srvc:text-muted-foreground'>No role has a quota yet.</p>
                    ) : (
                        <ul className='srvc:mb-4 srvc:grid srvc:gap-2'>
                            {quotas.map((quota) => {
                                const name = names.get(quota.role_id) ?? quota.name;

                                return (
                                    <li key={quota.role_id} className='srvc:flex srvc:items-center srvc:justify-between srvc:gap-3 srvc:text-sm'>
                                        <span className='srvc:truncate srvc:text-foreground'>{name}</span>
                                        <span className='srvc:flex srvc:shrink-0 srvc:items-center srvc:gap-2'>
                                            <span className='srvc:text-muted-foreground'>
                                                {quota.limits.servers} servers · {formatMiB(quota.limits.memory)}
                                            </span>
                                            <Button.Text size='xsmall' onClick={() => setEditing({ id: quota.role_id, name, limits: quota.limits })}>
                                                Edit
                                            </Button.Text>
                                            <Button.Danger size='xsmall' onClick={() => setRemoving({ id: quota.role_id, name })}>
                                                Remove
                                            </Button.Danger>
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                    <Select
                        id='srvc-add-role'
                        value={null}
                        placeholder='Give a role a quota'
                        disabled={free.length === 0}
                        options={free.map((role) => ({ value: role.id, label: role.name }))}
                        onChange={(value) => setEditing({ id: String(value), name: names.get(String(value)) ?? '', limits: NONE })}
                    />
                </>
            )}

            {editing && (
                <Dialog open onClose={() => setEditing(null)} title={`Quota for ${editing.name}`} preventExternalClose={saving.isPending}>
                    <QuotaFields prefix='srvc-role' value={editing.limits} onChange={(limits) => setEditing({ ...editing, limits })} />
                    <Dialog.Footer>
                        <Button.Text className='srvc:w-full srvc:sm:w-auto' disabled={saving.isPending} onClick={() => setEditing(null)}>
                            Cancel
                        </Button.Text>
                        <Button className='srvc:w-full srvc:sm:w-auto' isLoading={saving.isPending} onClick={() => saving.mutate()}>
                            Save
                        </Button>
                    </Dialog.Footer>
                </Dialog>
            )}
            <Dialog.Confirm open={removing !== null} onClose={() => setRemoving(null)} title={`Remove the quota of ${removing?.name}?`} confirm='Remove' pending={removal.isPending} onConfirmed={() => removing && removal.mutate(removing.id)}>
                Users with this role keep the default quota and the quotas of their other roles.
            </Dialog.Confirm>
        </TitledGreyBox>
    );
}
