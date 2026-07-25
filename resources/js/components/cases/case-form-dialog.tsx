import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatCnj } from '@/lib/formatters';
import { LegalCase, LegalCaseFormOptions } from '@/types/legal-case';

interface CaseFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    options: LegalCaseFormOptions;
    /** Present when editing; absent when creating. */
    legalCase?: LegalCase | null;
}

type LegalCaseForm = {
    [key: string]: string;
    title: string;
    cnj_number: string;
    status: string;
    phase: string;
    area: string;
    area_detail: string;
    court: string;
    claim_amount_cents: string;
    client_id: string;
    responsible_id: string;
    description: string;
};

function initialValues(legalCase?: LegalCase | null, options?: LegalCaseFormOptions): LegalCaseForm {
    return {
        title: legalCase?.title ?? '',
        cnj_number: legalCase?.cnj_formatted ?? '',
        status: legalCase?.status ?? options?.statuses[0]?.value ?? '',
        phase: legalCase?.phase ?? options?.phases[0]?.value ?? '',
        area: legalCase?.area ?? options?.areas[0]?.value ?? '',
        area_detail: legalCase?.area_detail ?? '',
        court: legalCase?.court ?? '',
        claim_amount_cents: legalCase?.claim_amount_cents ? (legalCase.claim_amount_cents / 100).toFixed(2).replace('.', ',') : '',
        client_id: legalCase?.client ? String(legalCase.client.id) : '',
        responsible_id: legalCase?.responsible ? String(options?.team_members.find((tm) => tm.uuid === legalCase.responsible?.uuid)?.id ?? '') : '',
        description: legalCase?.description ?? '',
    };
}

/** Cadastro manual de processo (design 3a). O campo CNJ aqui só valida e
 * formata o número — a busca real no tribunal (design 2a) é da Fase 9. */
export function CaseFormDialog({ open, onOpenChange, options, legalCase }: CaseFormDialogProps) {
    const isEditing = Boolean(legalCase);
    const { data, setData, post, put, processing, errors, reset, clearErrors, transform } = useForm<LegalCaseForm>(
        initialValues(legalCase, options),
    );

    useEffect(() => {
        if (open) {
            setData(initialValues(legalCase, options));
            clearErrors();
        }
        // Values are reset when the dialog opens, not on every keystroke.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, legalCase?.uuid]);

    transform((data) => ({
        ...data,
        claim_amount_cents:
            data.claim_amount_cents === '' ? null : Math.round(Number(data.claim_amount_cents.replaceAll('.', '').replace(',', '.')) * 100),
        responsible_id: data.responsible_id === '' ? null : Number(data.responsible_id),
    }));

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        const onSuccess = () => {
            reset();
            onOpenChange(false);
        };

        if (isEditing && legalCase) {
            put(route('cases.update', legalCase.uuid), { onSuccess, preserveScroll: true });
        } else {
            post(route('cases.store'), { onSuccess, preserveScroll: true });
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">{isEditing ? 'Editar processo' : 'Novo processo'}</DialogTitle>
                    <DialogDescription>
                        Um processo pode ser pré-processual (sem número CNJ ainda) e ganhar o número depois, sem perder o histórico.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="title">Título</Label>
                        <Input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Ex.: Cobrança de aluguéis atrasados"
                            required
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="cnj_number">
                                Número CNJ <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="cnj_number"
                                value={data.cnj_number}
                                onChange={(e) => setData('cnj_number', formatCnj(e.target.value))}
                                placeholder="0000000-00.0000.0.00.0000"
                                className="font-mono"
                                disabled={processing}
                            />
                            <InputError message={errors.cnj_number} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="client_id">Cliente</Label>
                            <Select value={data.client_id} onValueChange={(v) => setData('client_id', v)} disabled={processing}>
                                <SelectTrigger id="client_id">
                                    <SelectValue placeholder="Selecione o cliente" />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.clients.map((person) => (
                                        <SelectItem key={person.id} value={String(person.id)}>
                                            {person.short_name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.client_id} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-2">
                            <Label htmlFor="status">Status</Label>
                            <Select value={data.status} onValueChange={(v) => setData('status', v)} disabled={processing}>
                                <SelectTrigger id="status">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.statuses.map((s) => (
                                        <SelectItem key={s.value} value={s.value}>
                                            {s.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.status} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phase">Fase</Label>
                            <Select value={data.phase} onValueChange={(v) => setData('phase', v)} disabled={processing}>
                                <SelectTrigger id="phase">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.phases.map((p) => (
                                        <SelectItem key={p.value} value={p.value}>
                                            {p.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.phase} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="area">Área</Label>
                            <Select value={data.area} onValueChange={(v) => setData('area', v)} disabled={processing}>
                                <SelectTrigger id="area">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.areas.map((a) => (
                                        <SelectItem key={a.value} value={a.value}>
                                            {a.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.area} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="responsible_id">
                                Responsável <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Select
                                value={data.responsible_id || 'none'}
                                onValueChange={(v) => setData('responsible_id', v === 'none' ? '' : v)}
                                disabled={processing}
                            >
                                <SelectTrigger id="responsible_id">
                                    <SelectValue placeholder="Selecione o responsável" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Sem responsável definido</SelectItem>
                                    {options.team_members.map((tm) => (
                                        <SelectItem key={tm.id} value={String(tm.id)}>
                                            {tm.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.responsible_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="court">
                                Vara / Tribunal <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="court"
                                value={data.court}
                                onChange={(e) => setData('court', e.target.value)}
                                placeholder="7ª Vara Cível — TJRJ"
                                disabled={processing}
                            />
                            <InputError message={errors.court} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="area_detail">
                                Detalhe da área <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="area_detail"
                                value={data.area_detail}
                                onChange={(e) => setData('area_detail', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.area_detail} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="claim_amount_cents">
                                Valor da causa (R$) <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="claim_amount_cents"
                                value={data.claim_amount_cents}
                                onChange={(e) => setData('claim_amount_cents', e.target.value.replace(/[^\d,]/g, ''))}
                                placeholder="1.500,00"
                                className="font-mono"
                                inputMode="decimal"
                                disabled={processing}
                            />
                            <InputError message={errors.claim_amount_cents} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            Descrição <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <textarea
                            id="description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            disabled={processing}
                            rows={3}
                            className="border-input bg-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Salvar processo
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
