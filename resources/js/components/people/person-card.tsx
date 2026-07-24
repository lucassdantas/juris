import { Mail, Phone } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Person } from '@/types/person';

interface PersonCardProps {
    person: Person;
    onEdit: (person: Person) => void;
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter((part) => part.length > 2)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

/** One row of the people list (design 2c). */
export function PersonCard({ person, onEdit }: PersonCardProps) {
    return (
        <div className="border-border bg-card flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex min-w-0 items-center gap-3">
                <div className="bg-primary text-primary-foreground flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-medium">
                    {initials(person.name)}
                </div>
                <div className="min-w-0">
                    <p className="truncate font-medium">{person.name}</p>
                    <p className="text-muted-foreground truncate text-sm">
                        {person.document_formatted ? (
                            <span className="font-mono">
                                {person.document_label} {person.document_formatted}
                            </span>
                        ) : (
                            person.type_label
                        )}
                    </p>
                </div>
            </div>

            <div className="text-muted-foreground min-w-0 space-y-1 text-sm">
                {person.email && (
                    <p className="flex items-center gap-2 truncate">
                        <Mail className="size-3.5 shrink-0" />
                        {person.email}
                    </p>
                )}
                {person.phone && (
                    <p className="flex items-center gap-2 truncate">
                        <Phone className="size-3.5 shrink-0" />
                        {person.phone}
                        {person.main_contact && ` — ${person.main_contact}`}
                    </p>
                )}
            </div>

            <Button variant="ghost" onClick={() => onEdit(person)} className="shrink-0 self-start sm:self-auto">
                Ver ficha
            </Button>
        </div>
    );
}
