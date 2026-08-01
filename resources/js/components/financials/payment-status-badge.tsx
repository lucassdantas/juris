import { cn } from '@/lib/utils';
import { PaymentStatus } from '@/types/financial';

interface PaymentStatusBadgeProps {
    status: PaymentStatus;
    label: string;
}

const COLORS: Record<PaymentStatus, string> = {
    paid: 'bg-deadline-ok',
    overdue: 'bg-deadline-danger',
    // "Aberto" is not yet urgent — a plain neutral dot, not a semáforo color.
    open: 'bg-muted-foreground/40',
};

/** Same dot + label shape as DeadlineBadge, for one visual language across the app. */
export function PaymentStatusBadge({ status, label }: PaymentStatusBadgeProps) {
    return (
        <span className="inline-flex items-center gap-1.5 text-sm">
            <span className={cn('size-2.5 shrink-0 rounded-full', COLORS[status])} aria-hidden />
            {label}
        </span>
    );
}
