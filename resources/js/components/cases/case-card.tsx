import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { DeadlineBadge } from '@/components/ui/deadline-badge';
import { LegalCaseListItem } from '@/types/legal-case';

interface CaseCardProps {
    legalCase: LegalCaseListItem;
}

/** One row of the case list (design 1b), with the deadline semáforo. */
export function CaseCard({ legalCase }: CaseCardProps) {
    return (
        <Link
            href={route('cases.show', legalCase.uuid)}
            className="border-border bg-card hover:border-accent flex flex-col gap-3 rounded-xl border p-4 transition-colors sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="min-w-0">
                <p className="truncate font-medium">{legalCase.title}</p>
                <p className="text-muted-foreground truncate text-sm">
                    {legalCase.cnj_formatted ? (
                        <span className="font-mono">{legalCase.cnj_formatted}</span>
                    ) : (
                        'Pré-processual — sem número CNJ'
                    )}
                    {' · '}
                    {legalCase.client.short_name}
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-2 sm:shrink-0">
                <Badge variant="secondary">{legalCase.area_label}</Badge>
                <Badge variant="outline">{legalCase.phase_label}</Badge>
                <Badge variant={legalCase.status === 'active' ? 'default' : 'secondary'}>{legalCase.status_label}</Badge>
                <DeadlineBadge state={legalCase.next_deadline?.state ?? null} label={legalCase.next_deadline?.label} />
            </div>
        </Link>
    );
}
