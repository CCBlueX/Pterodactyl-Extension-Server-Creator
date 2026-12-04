import { useState } from 'react';
import type { OfferedGame } from '../../api';
import type { Platform } from '../../lib/minecraft';
import Modpacks from './Modpacks';
import Software from './Software';

type Tab = 'software' | 'modpacks';

export default function PlatformTabs({ game, offer, value, onChange }: { game: number; offer: NonNullable<OfferedGame['minecraft']>; value: Platform; onChange: (value: Platform) => void }) {
    const tabs = [...(offer.software ? [{ id: 'software' as const, label: 'Server software' }] : []), ...(offer.modpacks ? [{ id: 'modpacks' as const, label: 'Modpacks' }] : [])];
    const [active, setActive] = useState<Tab>(tabs[0]?.id ?? 'software');

    return (
        <div className='srvc:grid srvc:gap-4'>
            {tabs.length > 1 && (
                <div role='tablist' className='srvc:flex srvc:gap-2 srvc:border-b srvc:border-border srvc:text-sm'>
                    {tabs.map((tab) => (
                        <button
                            key={tab.id}
                            type='button'
                            role='tab'
                            aria-selected={tab.id === active}
                            onClick={() => {
                                setActive(tab.id);
                                tab.id !== active && onChange({});
                            }}
                            className={
                                tab.id === active
                                    ? 'srvc:whitespace-nowrap srvc:px-3 srvc:py-2 srvc:text-foreground srvc:shadow-navigation-active'
                                    : 'srvc:whitespace-nowrap srvc:px-3 srvc:py-2 srvc:text-muted-foreground srvc:transition-colors srvc:hover:text-foreground'
                            }
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            )}
            {active === 'software' ? (
                <Software game={game} value={value.software} onChange={(software) => onChange({ software })} />
            ) : (
                <Modpacks game={game} value={value.modpack} onChange={(modpack) => onChange({ modpack })} />
            )}
        </div>
    );
}
