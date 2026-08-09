import { router } from '@inertiajs/react';
import { Mail, MoreVertical, RotateCcw, Trash2, UserMinus } from 'lucide-react';

import { TeamMemberStatusBadge } from '@/components/team/status-badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { RoleOption, TeamMember } from '@/types/team';

interface TeamMemberCardProps {
    member: TeamMember;
    roles: RoleOption[];
    canManage: boolean;
    onEdit: (member: TeamMember) => void;
    onInvite: (member: TeamMember) => void;
}

export function resendInvite(member: TeamMember) {
    router.post(route('team.resend-invite', member.uuid), {}, { preserveScroll: true });
}

export function deactivate(member: TeamMember) {
    if (confirm(`Desativar o acesso de ${member.name}? O cadastro e o histórico dele continuam intactos.`)) {
        router.post(route('team.deactivate', member.uuid), {}, { preserveScroll: true });
    }
}

export function reactivate(member: TeamMember) {
    router.post(route('team.reactivate', member.uuid), {}, { preserveScroll: true });
}

export function remove(member: TeamMember) {
    if (confirm(`Remover ${member.name} da equipe?`)) {
        router.delete(route('team.destroy', member.uuid), { preserveScroll: true });
    }
}

export function changeRole(member: TeamMember, role: string) {
    router.put(route('team.change-role', member.uuid), { role }, { preserveScroll: true });
}

export function TeamMemberCard({ member, roles, canManage, onEdit, onInvite }: TeamMemberCardProps) {
    return (
        <article className="border-border flex items-center justify-between gap-4 rounded-xl border p-4">
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <h3 className="font-medium">{member.name}</h3>
                    <TeamMemberStatusBadge status={member.status} label={member.status_label} />
                </div>
                <p className="text-muted-foreground truncate text-sm">
                    {member.title && <span>{member.title}</span>}
                    {member.title && member.oab_number && <span> · </span>}
                    {member.oab_number && <span>{member.oab_number}</span>}
                    {member.email && <span> · {member.email}</span>}
                </p>
            </div>

            <div className="flex shrink-0 items-center gap-2">
                {member.status === 'ativo' && canManage && (
                    <Select value={member.role ?? undefined} onValueChange={(value) => changeRole(member, value)}>
                        <SelectTrigger className="w-40" aria-label={`Papel de ${member.name}`}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {roles.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}

                {member.status !== 'ativo' && member.role_label && <span className="text-muted-foreground text-sm">{member.role_label}</span>}

                {canManage && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="ghost" size="icon" aria-label={`Mais ações para ${member.name}`}>
                                <MoreVertical className="size-4" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem onClick={() => onEdit(member)}>Editar</DropdownMenuItem>

                            {member.status === 'sem_acesso' && (
                                <DropdownMenuItem onClick={() => onInvite(member)}>
                                    <Mail className="size-4" />
                                    Convidar
                                </DropdownMenuItem>
                            )}

                            {member.status === 'pendente' && (
                                <DropdownMenuItem onClick={() => resendInvite(member)}>
                                    <Mail className="size-4" />
                                    Reenviar convite
                                </DropdownMenuItem>
                            )}

                            {(member.status === 'ativo' || member.status === 'pendente') && (
                                <DropdownMenuItem onClick={() => deactivate(member)} className="text-destructive focus:text-destructive">
                                    <UserMinus className="size-4" />
                                    Desativar acesso
                                </DropdownMenuItem>
                            )}

                            {member.status === 'desativado' && (
                                <DropdownMenuItem onClick={() => reactivate(member)}>
                                    <RotateCcw className="size-4" />
                                    Reativar acesso
                                </DropdownMenuItem>
                            )}

                            {member.status === 'sem_acesso' && (
                                <DropdownMenuItem onClick={() => remove(member)} className="text-destructive focus:text-destructive">
                                    <Trash2 className="size-4" />
                                    Remover
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </article>
    );
}
