import { cn } from '@/lib/utils';
import { WorkspaceBillingStatus } from '@/types/billing';

interface BillingStatusBadgeProps {
    status: WorkspaceBillingStatus;
    label: string;
}

const COLORS: Record<WorkspaceBillingStatus, string> = {
    founding_partner: 'bg-deadline-ok',
    active: 'bg-deadline-ok',
    // Temporário por natureza — mesmo amarelo do "convite pendente" da
    // Equipe, um estado que pede atenção mas ainda não é um problema.
    trialing: 'bg-deadline-warning',
    past_due: 'bg-deadline-danger',
    trial_expired: 'bg-deadline-danger',
    canceled: 'bg-deadline-danger',
};

/** Same dot + label shape as TeamMemberStatusBadge/PaymentStatusBadge, one visual language para todo o app. */
export function BillingStatusBadge({ status, label }: BillingStatusBadgeProps) {
    return (
        <span className="inline-flex items-center gap-1.5 text-sm">
            <span className={cn('size-2.5 shrink-0 rounded-full', COLORS[status])} aria-hidden />
            {label}
        </span>
    );
}
