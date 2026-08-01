import { formatCentsAsCurrency } from '@/lib/formatters';
import { FinancialMonthlySummary } from '@/types/financial';

interface SummaryCardsProps {
    summary: FinancialMonthlySummary;
}

function Card({ label, cents, tone, hint }: { label: string; cents: number; tone: string; hint?: string }) {
    return (
        <div className="border-border bg-card rounded-xl border p-4">
            <p className="text-muted-foreground text-sm">{label}</p>
            <p className={`mt-1 font-mono text-2xl font-semibold ${tone}`}>{formatCentsAsCurrency(cents)}</p>
            {hint && <p className="text-muted-foreground mt-1 text-xs">{hint}</p>}
        </div>
    );
}

/** The financeiro dashboard's four numbers — see MonthlyFinancialSummary for how each is computed. */
export function SummaryCards({ summary }: SummaryCardsProps) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card label="Recebido" cents={summary.received_cents} tone="text-deadline-ok" hint="pago no mês" />
            <Card label="A receber" cents={summary.receivable_cents} tone="" hint="vence no mês" />
            <Card label="Em atraso" cents={summary.overdue_cents} tone="text-deadline-danger" hint="qualquer mês" />
            <Card label="Despesas do mês" cents={summary.expenses_cents} tone="" />
        </div>
    );
}
