import { cn } from '@/lib/utils';
import { TeamMemberStatus } from '@/types/team';

interface TeamMemberStatusBadgeProps {
    status: TeamMemberStatus;
    label: string;
}

const COLORS: Record<TeamMemberStatus, string> = {
    ativo: 'bg-deadline-ok',
    desativado: 'bg-deadline-danger',
    pendente: 'bg-deadline-warning',
    // "Sem acesso" não é um problema — é o estado normal de um
    // correspondente grátis, um ponto neutro como "aberto" no financeiro.
    sem_acesso: 'bg-muted-foreground/40',
};

/** Same dot + label shape as DeadlineBadge/PaymentStatusBadge, one visual language for todo o app. */
export function TeamMemberStatusBadge({ status, label }: TeamMemberStatusBadgeProps) {
    return (
        <span className="inline-flex items-center gap-1.5 text-sm">
            <span className={cn('size-2.5 shrink-0 rounded-full', COLORS[status])} aria-hidden />
            {label}
        </span>
    );
}
