import { cn } from '@/lib/utils';
import { PersonType, PersonTypeOption } from '@/types/person';

interface PersonTypeToggleProps {
    types: PersonTypeOption[];
    value: PersonType;
    onChange: (type: PersonType) => void;
    disabled?: boolean;
}

/** Segmented control for "Pessoa física / Pessoa jurídica" (design 4a). */
export function PersonTypeToggle({ types, value, onChange, disabled }: PersonTypeToggleProps) {
    return (
        <div className="grid gap-2">
            <span className="text-sm font-medium">Tipo</span>
            <div className="border-border bg-muted/40 inline-flex w-fit gap-1 rounded-lg border p-1">
                {types.map((type) => (
                    <button
                        key={type.value}
                        type="button"
                        onClick={() => onChange(type.value)}
                        disabled={disabled}
                        aria-pressed={value === type.value}
                        className={cn(
                            'rounded-md px-4 py-1.5 text-sm transition-colors',
                            value === type.value ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {type.label}
                    </button>
                ))}
            </div>
        </div>
    );
}
