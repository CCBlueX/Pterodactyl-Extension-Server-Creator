import { useState } from 'react';
import { Button, Checkbox, Input, Label, NamedIcon, Select, Switch } from '@pterodactyl/sdk';
import type { MinecraftWorld } from '../../api';
import { isPlayerName, type WorldDraft } from '../../lib/minecraft';

const DIFFICULTIES: { value: MinecraftWorld['difficulty']; label: string }[] = [
    { value: 'peaceful', label: 'Peaceful' },
    { value: 'easy', label: 'Easy' },
    { value: 'normal', label: 'Normal' },
    { value: 'hard', label: 'Hard' },
];

const GAMEMODES: { value: MinecraftWorld['gamemode']; label: string; icon: string; description: string }[] = [
    { value: 'survival', label: 'Survival', icon: 'sword', description: 'Gather, build and stay alive.' },
    { value: 'creative', label: 'Creative', icon: 'blocks', description: 'Unlimited blocks and flying.' },
    { value: 'adventure', label: 'Adventure', icon: 'map', description: 'Explore without breaking blocks.' },
    { value: 'spectator', label: 'Spectator', icon: 'eye', description: 'Fly through everything and watch.' },
];

const LEVEL_TYPES: { value: MinecraftWorld['level_type']; label: string }[] = [
    { value: 'minecraft:normal', label: 'Normal' },
    { value: 'minecraft:flat', label: 'Flat' },
    { value: 'minecraft:large_biomes', label: 'Large biomes' },
    { value: 'minecraft:amplified', label: 'Amplified' },
];

export default function World({ value, onChange, op }: { value: WorldDraft; onChange: (value: WorldDraft) => void; op: boolean }) {
    const [more, setMore] = useState(false);
    const { world } = value;
    const set = (changes: Partial<MinecraftWorld>) => onChange({ ...value, world: { ...world, ...changes } });
    const player = value.player.trim();

    return (
        <div className='srvc:grid srvc:gap-5'>
            <div>
                <Label id='srvc-mc-difficulty'>Difficulty</Label>
                <div role='radiogroup' aria-labelledby='srvc-mc-difficulty' className='srvc:grid srvc:grid-cols-2 srvc:gap-2 srvc:sm:grid-cols-4'>
                    {DIFFICULTIES.map((item) => (
                        <button
                            key={item.value}
                            type='button'
                            role='radio'
                            aria-checked={world.difficulty === item.value}
                            onClick={() => set({ difficulty: item.value })}
                            className={`srvc:rounded-sm srvc:border srvc:px-3 srvc:py-2 srvc:text-sm srvc:transition-colors ${world.difficulty === item.value ? 'srvc:border-primary srvc:bg-primary/10 srvc:text-foreground' : 'srvc:border-border srvc:text-muted-foreground srvc:hover:bg-sunken'}`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>
            <div>
                <Label id='srvc-mc-gamemode'>Game mode</Label>
                <div role='radiogroup' aria-labelledby='srvc-mc-gamemode' className='srvc:grid srvc:gap-2 srvc:sm:grid-cols-2'>
                    {GAMEMODES.map((item) => (
                        <button
                            key={item.value}
                            type='button'
                            role='radio'
                            aria-checked={world.gamemode === item.value}
                            onClick={() => set({ gamemode: item.value })}
                            className={`srvc:flex srvc:items-center srvc:gap-3 srvc:rounded-sm srvc:border srvc:p-3 srvc:text-left srvc:transition-colors ${world.gamemode === item.value ? 'srvc:border-primary srvc:bg-primary/10' : 'srvc:border-border srvc:hover:bg-sunken'}`}
                        >
                            <NamedIcon name={item.icon} size={20} className='srvc:shrink-0 srvc:text-muted-foreground' />
                            <span className='srvc:min-w-0'>
                                <span className='srvc:block srvc:text-sm srvc:font-medium srvc:text-foreground'>{item.label}</span>
                                <span className='srvc:block srvc:text-xs srvc:text-muted-foreground'>{item.description}</span>
                            </span>
                        </button>
                    ))}
                </div>
            </div>
            <div className='srvc:grid srvc:gap-4 srvc:sm:grid-cols-[8rem_minmax(0,1fr)]'>
                <div>
                    <Label htmlFor='srvc-mc-max-players'>Max players</Label>
                    <Input
                        id='srvc-mc-max-players'
                        type='number'
                        min={1}
                        max={1000}
                        value={world.max_players}
                        $hasError={!(world.max_players >= 1 && world.max_players <= 1000)}
                        onChange={(event) => set({ max_players: Number(event.currentTarget.value) })}
                    />
                </div>
                <div>
                    <Label htmlFor='srvc-mc-motd'>Message of the day</Label>
                    <Input id='srvc-mc-motd' maxLength={59} value={world.motd} onChange={(event) => set({ motd: event.currentTarget.value })} />
                </div>
            </div>
            <div className='srvc:grid srvc:gap-3'>
                <Switch label='Whitelist' description='Only players on the whitelist can join.' checked={world.whitelist} onChange={(whitelist) => set({ whitelist })} />
                <Switch label='Hardcore' description='One life. The difficulty stays on hard.' checked={world.hardcore} onChange={(hardcore) => set({ hardcore })} />
            </div>
            <div>
                <Button.Text size='small' aria-expanded={more} onClick={() => setMore(!more)}>
                    <NamedIcon name={more ? 'chevron-down' : 'chevron-right'} size={16} />
                    More
                </Button.Text>
                {more && (
                    <div className='srvc:mt-3 srvc:grid srvc:gap-4 srvc:sm:grid-cols-2'>
                        <div>
                            <Label htmlFor='srvc-mc-seed'>Seed</Label>
                            <Input id='srvc-mc-seed' placeholder='Random' maxLength={64} value={world.seed} onChange={(event) => set({ seed: event.currentTarget.value })} />
                        </div>
                        <div>
                            <Label htmlFor='srvc-mc-level-type'>World type</Label>
                            <Select id='srvc-mc-level-type' value={world.level_type} onChange={(level_type) => set({ level_type: level_type as MinecraftWorld['level_type'] })} options={LEVEL_TYPES} />
                        </div>
                    </div>
                )}
            </div>
            {op && (
                <div>
                    <Label htmlFor='srvc-mc-player'>Your Minecraft name</Label>
                    <Input id='srvc-mc-player' maxLength={16} autoComplete='off' value={value.player} $hasError={player !== '' && !isPlayerName(player)} onChange={(event) => onChange({ ...value, player: event.currentTarget.value })} />
                    <p className='srvc:mt-1 srvc:text-xs srvc:text-muted-foreground'>You become operator{world.whitelist ? ' and are on the whitelist' : ''}. Leave it empty to skip.</p>
                </div>
            )}
            <label className='srvc:flex srvc:items-center srvc:gap-2 srvc:text-sm srvc:text-foreground'>
                <Checkbox checked={value.eula} onChange={(eula) => onChange({ ...value, eula })} />
                <span>
                    I accept the{' '}
                    <a href='https://www.minecraft.net/eula' target='_blank' rel='noreferrer' className='srvc:text-primary srvc:underline'>
                        Minecraft EULA
                    </a>
                </span>
            </label>
        </div>
    );
}
