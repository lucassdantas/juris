import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';

import { InviteDialog } from '@/components/team/invite-dialog';
import { TeamMemberCard } from '@/components/team/team-member-card';
import { TeamMemberFormDialog } from '@/components/team/team-member-form-dialog';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { RoleOption, TeamMember } from '@/types/team';

interface TeamIndexProps {
    members: TeamMember[];
    roles: RoleOption[];
    can_manage: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Equipe', href: '/equipe' }];

export default function TeamIndex({ members, roles, can_manage }: TeamIndexProps) {
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState<TeamMember | null>(null);
    const [inviting, setInviting] = useState<TeamMember | null>(null);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Equipe" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Equipe</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Responsáveis sem acesso são grátis e ilimitados. Convidar dá login ao sistema.
                        </p>
                    </div>

                    {can_manage && (
                        <Button onClick={() => setCreating(true)}>
                            <Plus className="size-4" />
                            Novo membro
                        </Button>
                    )}
                </header>

                {members.length === 0 ? (
                    <div className="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center">
                        <p>Nenhum membro cadastrado ainda.</p>
                        {can_manage && (
                            <Button variant="ghost" onClick={() => setCreating(true)} className="mt-2">
                                Cadastrar o primeiro
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-3">
                        {members.map((member) => (
                            <TeamMemberCard
                                key={member.uuid}
                                member={member}
                                roles={roles}
                                canManage={can_manage}
                                onEdit={setEditing}
                                onInvite={setInviting}
                            />
                        ))}
                    </div>
                )}
            </div>

            <TeamMemberFormDialog open={creating} onOpenChange={setCreating} roles={roles} />

            {/* Remonta a cada membro diferente: useForm só lê o `member`
                inicial uma vez, então trocar de editar A para editar B sem
                remontar deixaria os campos de A na tela. */}
            <TeamMemberFormDialog
                key={editing?.uuid ?? 'edit'}
                open={editing != null}
                onOpenChange={(open) => !open && setEditing(null)}
                roles={roles}
                member={editing}
            />

            <InviteDialog
                key={inviting?.uuid ?? 'invite'}
                open={inviting != null}
                onOpenChange={(open) => !open && setInviting(null)}
                roles={roles}
                member={inviting}
            />
        </AppLayout>
    );
}
