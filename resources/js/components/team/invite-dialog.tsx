import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { RoleOption, TeamMember } from '@/types/team';

interface InviteDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    roles: RoleOption[];
    /** O "responsável sem acesso" sendo promovido. */
    member: TeamMember | null;
}

/** Promove um responsável sem acesso existente — mesmo convite por trás, só que ligado a um team_member_id em vez de criar uma linha nova. */
export function InviteDialog({ open, onOpenChange, roles, member }: InviteDialogProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm<{
        team_member_id: number | null;
        email: string;
        role: string;
    }>({
        team_member_id: member?.id ?? null,
        email: member?.email ?? '',
        role: roles[0]?.value ?? '',
    });

    useEffect(() => {
        if (open) {
            reset();
            clearErrors();
            setData((current) => ({ ...current, team_member_id: member?.id ?? null, email: member?.email ?? '' }));
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, member]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('team.invite'), {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">Convidar {member?.name}</DialogTitle>
                    <DialogDescription>Um e-mail com o link para definir a senha é enviado agora.</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="invite-email">E-mail</Label>
                        <Input
                            id="invite-email"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            disabled={processing}
                            required
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="invite-role">Papel</Label>
                        <Select value={data.role} onValueChange={(value) => setData('role', value)} disabled={processing}>
                            <SelectTrigger id="invite-role">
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

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Enviar convite
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
