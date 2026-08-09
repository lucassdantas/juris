/** Mirrors App\Http\Resources\TeamMemberResource. */

export type TeamMemberStatus = 'sem_acesso' | 'pendente' | 'ativo' | 'desativado';
export type UserRole = 'admin' | 'lawyer' | 'assistant';

export interface TeamMember {
    id: number;
    uuid: string;
    name: string;
    oab_number: string | null;
    email: string | null;
    phone: string | null;
    title: string | null;
    status: TeamMemberStatus;
    status_label: string;
    role: UserRole | null;
    role_label: string | null;
    invited_at: string | null;
}

export interface RoleOption {
    value: UserRole;
    label: string;
}
