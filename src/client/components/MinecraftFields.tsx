import { Label, Select, Switch } from '@pterodactyl/sdk';
import type { MinecraftSettings, MinecraftSoftware } from '../api';

const CATEGORIES = { plugins: 'Plugins', mods: 'Mods', vanilla: 'Vanilla', proxy: 'Proxy' } as const;

export default function MinecraftFields({ software, value, onChange }: { software: MinecraftSoftware[]; value: MinecraftSettings | null; onChange: (value: MinecraftSettings) => void }) {
    const settings = value ?? { enabled: false, software: [], modpacks: true };
    const set = (changes: Partial<MinecraftSettings>) => onChange({ ...settings, ...changes });

    return (
        <div className='srvc:grid srvc:gap-3 srvc:rounded-sm srvc:border srvc:border-border srvc:p-3'>
            <Switch
                label='Guided Minecraft setup'
                description='For Minecraft eggs. Users pick the server software or a modpack, a version and world settings instead of egg variables.'
                checked={settings.enabled}
                onChange={(enabled) => set({ enabled })}
            />
            {settings.enabled && (
                <>
                    <div>
                        <Label htmlFor='srvc-mc-software'>Server software</Label>
                        <Select
                            id='srvc-mc-software'
                            multiple
                            placeholder='Everything except proxies'
                            value={settings.software}
                            onChange={(types) => set({ software: types.map(String) })}
                            groups={Object.entries(CATEGORIES)
                                .map(([category, label]) => ({ label, options: software.filter((item) => item.category === category).map((item) => ({ value: item.type, label: item.name })) }))
                                .filter((group) => group.options.length > 0)}
                        />
                        <p className='srvc:mt-1 srvc:text-xs srvc:text-muted-foreground'>Leave it empty to offer every server software except proxies.</p>
                    </div>
                    <Switch label='Offer modpacks' description='Users can also start from a modpack.' checked={settings.modpacks} onChange={(modpacks) => set({ modpacks })} />
                </>
            )}
        </div>
    );
}
