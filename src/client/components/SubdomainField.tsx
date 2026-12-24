import { useState } from 'react';
import { Input, Label, Select } from '@pterodactyl/sdk';
import type { Domain, SubdomainInput } from '../api';

export default function SubdomainField({
    domains,
    value,
    onChange,
    required = false,
}: {
    domains: Domain[];
    value: SubdomainInput | null;
    onChange: (value: SubdomainInput | null) => void;
    required?: boolean;
}) {
    const [touched, setTouched] = useState(false);
    const domain = domains.find((item) => item.id === value?.domain);
    const empty = required && domain !== undefined && !domain.automatic && (value?.name ?? '').trim() === '';

    return (
        <div>
            <Label htmlFor='srvc-subdomain'>
                Subdomain
                {required && ' *'}
            </Label>
            <Select
                id='srvc-subdomain'
                value={domain?.id ?? 0}
                onChange={(id) => {
                    const picked = domains.find((item) => item.id === Number(id));
                    if (picked) {
                        setTouched(false);
                        onChange({ domain: picked.id, name: picked.automatic ? null : '' });
                    } else if (!required) {
                        onChange(null);
                    }
                }}
                options={[...(required ? [] : [{ value: 0, label: 'No subdomain' }]), ...domains.map((item) => ({ value: item.id, label: item.name }))]}
            />
            {domain?.automatic && <p className='srvc:mt-2 srvc:text-xs srvc:text-muted-foreground'>The name is picked automatically.</p>}
            {domain && !domain.automatic && (
                <>
                    <div className='srvc:mt-2 srvc:flex srvc:items-center srvc:gap-2'>
                        <Input
                            id='srvc-subdomain-name'
                            aria-label='Subdomain name'
                            className='srvc:min-w-0 srvc:flex-1'
                            maxLength={domain.max_length}
                            required={required}
                            $hasError={touched && empty}
                            value={value?.name ?? ''}
                            onBlur={() => setTouched(true)}
                            onChange={(event) => {
                                setTouched(true);
                                onChange({ domain: domain.id, name: event.currentTarget.value });
                            }}
                        />
                        <span className='srvc:min-w-0 srvc:text-sm srvc:break-all srvc:text-muted-foreground'>.{domain.name}</span>
                    </div>
                    {empty && <p className={`srvc:mt-1 srvc:text-xs ${touched ? 'srvc:text-destructive' : 'srvc:text-muted-foreground'}`}>Enter a name for the subdomain.</p>}
                </>
            )}
        </div>
    );
}
