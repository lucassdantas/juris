import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { RoleOption, TeamMember } from '@/types/team';

interface TeamMemberFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    roles: RoleOption[];
    /** Presente = editando; ausente = cadastrando alguém novo. */
    member?: TeamMember | null;
}

/**
 * Um diálogo só, dois caminhos no servidor: cadastrar um "responsável sem
 * acesso" (team.store) ou já convidar quem está sendo cadastrado
 * (team.invite, quando "Dar acesso ao sistema" está marcado). Promover
 * alguém que já existe é o InviteDialog, não este.
 */
export function TeamMemberFormDialog({ open, onOpenChange, roles, member }: TeamMemberFormDialogProps) {
    const editing = member != null;
    const hasAccess = member != null && member.status !== 'sem_acesso';

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm<{
        name: string;
        oab_number: string;
        phone: string;
        title: string;
        email: string;
        grant_access: boolean;
        role: string;
    }>({
        name: member?.name ?? '',
        oab_number: member?.oab_number ?? '',
        phone: member?.phone ?? '',
        title: member?.title ?? '',
        email: member?.email ?? '',
        grant_access: false,
        role: roles[0]?.value ?? '',
    });

    useEffect(() => {
        if (open) {
            reset();
            clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        const onSuccess = () => onOpenChange(false);

        if (editing) {
            put(route('team.update', member.uuid), { preserveScroll: true, onSuccess });
            return;
        }

        if (data.grant_access) {
            post(route('team.invite'), { preserveScroll: true, onSuccess });
            return;
        }

        post(route('team.store'), { preserveScroll: true, onSuccess });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">{editing ? 'Editar membro' : 'Novo membro da equipe'}</DialogTitle>
                    <DialogDescription>
                        {editing ? 'Dados de cadastro.' : 'Um responsável sem acesso é grátis. Marque abaixo para já convidar por e-mail.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="name">Nome</Label>
                        <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} disabled={processing} required />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="oab_number">
                                OAB <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="oab_number"
                                value={data.oab_number}
                                onChange={(e) => setData('oab_number', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.oab_number} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">
                                Telefone <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} disabled={processing} />
                            <InputError message={errors.phone} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="title">
                            Cargo <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <Input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Ex.: Correspondente, Estagiário"
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>

                    {!editing && (
                        <div className="grid gap-2 space-y-3">
                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="grant_access"
                                    checked={data.grant_access}
                                    onCheckedChange={(checked) => setData('grant_access', checked === true)}
                                    disabled={processing}
                                />
                                <Label htmlFor="grant_access">Dar acesso ao sistema (enviar convite por e-mail)</Label>
                            </div>

                            {data.grant_access && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">E-mail</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            disabled={processing}
                                            required
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="role">Papel</Label>
                                        <Select value={data.role} onValueChange={(value) => setData('role', value)} disabled={processing}>
                                            <SelectTrigger id="role">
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
                                        <InputError message={errors.role} />
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {editing && !hasAccess && (
                        <div className="grid gap-2">
                            <Label htmlFor="email">
                                E-mail <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.email} />
                        </div>
                    )}

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            {editing ? 'Salvar' : 'Cadastrar'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
