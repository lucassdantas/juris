import { Plus } from 'lucide-react';
import { useState } from 'react';

import { deleteEntry, EntryCard } from '@/components/financials/entry-card';
import { EntryFormDialog } from '@/components/financials/entry-form-dialog';
import { Button } from '@/components/ui/button';
import { formatCentsAsCurrency } from '@/lib/formatters';
import { FinancialEntry, FinancialFormOptions } from '@/types/financial';

interface CaseFinancialsPanelProps {
    caseUuid: string;
    /** Case list from the event form options — the only place the numeric id
     *  is exposed, since the Hub itself only knows the case by uuid. */
    cases: { id: number; uuid: string; title: string }[];
    entries: FinancialEntry[];
    options: FinancialFormOptions;
    canManage: boolean;
}

/** The "Financeiro" tab of the case Hub — lançamentos already tied to this case. */
export function CaseFinancialsPanel({ caseUuid, cases, entries, options, canManage }: CaseFinancialsPanelProps) {
    const [creating, setCreating] = useState(false);
    const caseId = cases.find((option) => option.uuid === caseUuid)?.id ?? null;

    let contractedCents = 0;
    let receivedCents = 0;
    let openCents = 0;

    for (const entry of entries) {
        for (const installment of entry.installments ?? []) {
            contractedCents += installment.amount_cents;

            if (installment.status === 'paid') {
                receivedCents += installment.paid_amount_cents ?? installment.amount_cents;
            } else {
                openCents += installment.amount_cents;
            }
        }
    }

    return (
        <div className="grid gap-4">
            <div className="flex items-center justify-between">
                <h2 className="font-serif text-xl">Financeiro do processo</h2>
                {canManage && (
                    <Button size="sm" onClick={() => setCreating(true)}>
                        <Plus className="size-4" />
                        Novo lançamento
                    </Button>
                )}
            </div>

            {entries.length > 0 && (
                <div className="grid grid-cols-3 gap-3">
                    <div className="border-border bg-card rounded-lg border p-3">
                        <p className="text-muted-foreground text-xs">Total contratado</p>
                        <p className="font-mono text-lg">{formatCentsAsCurrency(contractedCents)}</p>
                    </div>
                    <div className="border-border bg-card rounded-lg border p-3">
                        <p className="text-muted-foreground text-xs">Recebido</p>
                        <p className="text-deadline-ok font-mono text-lg">{formatCentsAsCurrency(receivedCents)}</p>
                    </div>
                    <div className="border-border bg-card rounded-lg border p-3">
                        <p className="text-muted-foreground text-xs">Em aberto</p>
                        <p className="font-mono text-lg">{formatCentsAsCurrency(openCents)}</p>
                    </div>
                </div>
            )}

            {entries.length === 0 ? (
                <p className="border-border text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                    Nenhum lançamento neste processo ainda.
                </p>
            ) : (
                <div className="grid gap-3">
                    {entries.map((entry) => (
                        <EntryCard key={entry.uuid} entry={entry} canManage={canManage} onDelete={deleteEntry} />
                    ))}
                </div>
            )}

            <EntryFormDialog open={creating} onOpenChange={setCreating} options={options} defaultCaseId={caseId} lockCase />
        </div>
    );
}
