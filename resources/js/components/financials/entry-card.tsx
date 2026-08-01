import { router } from '@inertiajs/react';
import { RotateCcw, Trash2 } from 'lucide-react';

import { PaymentStatusBadge } from '@/components/financials/payment-status-badge';
import { Button } from '@/components/ui/button';
import { formatCentsAsCurrency } from '@/lib/formatters';
import { FinancialEntry, FinancialInstallment } from '@/types/financial';

interface EntryCardProps {
    entry: FinancialEntry;
    canManage: boolean;
    onDelete?: (entry: FinancialEntry) => void;
}

function formatDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' });
}

export function registerPayment(installment: FinancialInstallment) {
    router.post(route('financials.installments.pay', installment.uuid), {}, { preserveScroll: true });
}

export function undoPayment(installment: FinancialInstallment) {
    router.post(route('financials.installments.undo', installment.uuid), {}, { preserveScroll: true });
}

export function deleteEntry(entry: FinancialEntry) {
    if (confirm('Remover este lançamento e todas as suas parcelas?')) {
        router.delete(route('financials.destroy', entry.uuid), { preserveScroll: true });
    }
}

export function EntryCard({ entry, canManage, onDelete }: EntryCardProps) {
    const installments = entry.installments ?? [];

    return (
        <article className="border-border rounded-xl border p-4">
            <div className="flex items-start justify-between gap-4">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="font-medium">{entry.type_label}</h3>
                        <span className="text-muted-foreground text-xs">{entry.direction === 'expense' ? 'Saída' : 'Entrada'}</span>
                    </div>

                    <p className="text-muted-foreground truncate text-sm">
                        {entry.legal_case && <span>{entry.legal_case.title}</span>}
                        {entry.legal_case && entry.person && <span> · </span>}
                        {entry.person && <span>{entry.person.name}</span>}
                    </p>

                    {entry.description && <p className="text-muted-foreground mt-1 text-xs">{entry.description}</p>}
                </div>

                <div className="shrink-0 text-right">
                    <p className="font-mono text-lg">{formatCentsAsCurrency(entry.total_cents)}</p>
                    <p className="text-muted-foreground text-xs">
                        {installments.length} {installments.length === 1 ? 'parcela' : 'parcelas'}
                    </p>
                </div>
            </div>

            {installments.length > 0 && (
                <ul className="divide-border mt-3 divide-y border-t pt-2">
                    {installments.map((installment) => (
                        <li key={installment.uuid} className="flex items-center justify-between gap-3 py-2 text-sm">
                            <div className="flex min-w-0 items-center gap-3">
                                <span className="text-muted-foreground w-16 shrink-0 font-mono text-xs">
                                    {installment.number}/{installments.length}
                                </span>
                                <span className="font-mono">{formatDate(installment.due_date)}</span>
                                <span className="font-mono">{formatCentsAsCurrency(installment.amount_cents)}</span>
                                <PaymentStatusBadge status={installment.status} label={installment.status_label} />
                            </div>

                            {canManage && (
                                <div className="shrink-0">
                                    {installment.status === 'paid' ? (
                                        <Button variant="ghost" size="sm" onClick={() => undoPayment(installment)}>
                                            <RotateCcw className="size-4" />
                                            Desfazer baixa
                                        </Button>
                                    ) : (
                                        <Button variant="secondary" size="sm" onClick={() => registerPayment(installment)}>
                                            Dar baixa
                                        </Button>
                                    )}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {canManage && onDelete && (
                <div className="mt-3 flex justify-end border-t pt-2">
                    <Button variant="ghost" size="sm" aria-label={`Remover ${entry.type_label}`} onClick={() => onDelete(entry)}>
                        <Trash2 className="size-4" />
                        Remover lançamento
                    </Button>
                </div>
            )}
        </article>
    );
}
