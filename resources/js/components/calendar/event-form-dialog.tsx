import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect, useState } from 'react';

import { DeadlineWizard } from '@/components/calendar/deadline-wizard';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { CalendarEvent, EventFormOptions } from '@/types/calendar';

interface EventFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    options: EventFormOptions;
    /** Present when editing; absent when creating. */
    event?: CalendarEvent | null;
    /** Preselects a case (used from the case Hub). */
    defaultCaseId?: number | null;
}

type EventForm = {
    [key: string]: string;
    type: string;
    title: string;
    date: string;
    time: string;
    end_time: string;
    legal_case_id: string;
    assigned_to: string;
    location: string;
    notes: string;
};

const NONE = 'none';

function initialValues(options: EventFormOptions, event?: CalendarEvent | null, defaultCaseId?: number | null): EventForm {
    const caseId =
        (event?.legal_case ? options.cases.find((c) => c.uuid === event.legal_case?.uuid)?.id : undefined) ?? defaultCaseId ?? '';
    const memberId = event?.assigned_to ? options.team_members.find((m) => m.uuid === event.assigned_to?.uuid)?.id : undefined;

    return {
        type: event?.type ?? options.types[0]?.value ?? 'fatal_deadline',
        title: event?.title ?? '',
        date: event?.starts_on ?? '',
        time: event?.starts_time ?? '',
        end_time: event?.ends_time ?? '',
        legal_case_id: caseId === '' ? '' : String(caseId),
        assigned_to: memberId ? String(memberId) : '',
        location: event?.location ?? '',
        notes: event?.notes ?? '',
    };
}

/** Create/edit an agenda event. Reused by Meu Dia, the weekly agenda and the
 * case Hub. A fatal deadline with no time is stored as 23:59:59 (São Paulo). */
export function EventFormDialog({ open, onOpenChange, options, event, defaultCaseId }: EventFormDialogProps) {
    const isEditing = Boolean(event);
    const [showWizard, setShowWizard] = useState(false);
    const { data, setData, post, put, processing, errors, reset, clearErrors, transform } = useForm<EventForm>(
        initialValues(options, event, defaultCaseId),
    );

    useEffect(() => {
        if (open) {
            setData(initialValues(options, event, defaultCaseId));
            clearErrors();
            setShowWizard(false);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, event?.uuid]);

    transform((data) => ({
        ...data,
        time: data.time === '' ? null : data.time,
        end_time: data.end_time === '' ? null : data.end_time,
        legal_case_id: data.legal_case_id === '' ? null : Number(data.legal_case_id),
        assigned_to: data.assigned_to === '' ? null : Number(data.assigned_to),
    }));

    const submit: FormEventHandler = (formEvent) => {
        formEvent.preventDefault();

        const onSuccess = () => {
            reset();
            onOpenChange(false);
        };

        if (isEditing && event) {
            put(route('events.update', event.uuid), { onSuccess, preserveScroll: true });
        } else {
            post(route('events.store'), { onSuccess, preserveScroll: true });
        }
    };

    const isFatal = data.type === 'fatal_deadline';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">{isEditing ? 'Editar compromisso' : 'Novo compromisso'}</DialogTitle>
                    <DialogDescription>
                        Prazos fatais e audiências acendem o semáforo. Sem horário, um prazo fatal vale até as 23:59 do dia.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="type">Tipo</Label>
                            <Select value={data.type} onValueChange={(v) => setData('type', v)} disabled={processing}>
                                <SelectTrigger id="type">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.types.map((t) => (
                                        <SelectItem key={t.value} value={t.value}>
                                            {t.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.type} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="legal_case_id">
                                Processo <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Select
                                value={data.legal_case_id || NONE}
                                onValueChange={(v) => setData('legal_case_id', v === NONE ? '' : v)}
                                disabled={processing}
                            >
                                <SelectTrigger id="legal_case_id">
                                    <SelectValue placeholder="Sem processo" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NONE}>Sem processo</SelectItem>
                                    {options.cases.map((c) => (
                                        <SelectItem key={c.id} value={String(c.id)}>
                                            {c.title}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.legal_case_id} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="title">Título</Label>
                        <Input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Ex.: Contestação — prazo fatal"
                            required
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>

                    {isFatal && (
                        <div className="grid gap-3">
                            {!showWizard && (
                                <button
                                    type="button"
                                    onClick={() => setShowWizard(true)}
                                    className="text-muted-foreground hover:text-foreground justify-self-start text-sm underline underline-offset-4"
                                >
                                    Não sei a data — calcular em dias úteis
                                </button>
                            )}

                            {showWizard && (
                                <DeadlineWizard
                                    onApply={(date) => {
                                        setData('date', date);
                                        setShowWizard(false);
                                    }}
                                />
                            )}
                        </div>
                    )}

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-2">
                            <Label htmlFor="date">Data</Label>
                            <Input id="date" type="date" value={data.date} onChange={(e) => setData('date', e.target.value)} required disabled={processing} />
                            <InputError message={errors.date ?? errors.starts_at} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="time">
                                Hora <span className="text-muted-foreground">{isFatal ? '(23:59)' : '(opc.)'}</span>
                            </Label>
                            <Input id="time" type="time" value={data.time} onChange={(e) => setData('time', e.target.value)} disabled={processing} />
                            <InputError message={errors.time} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="end_time">
                                Término <span className="text-muted-foreground">(opc.)</span>
                            </Label>
                            <Input
                                id="end_time"
                                type="time"
                                value={data.end_time}
                                onChange={(e) => setData('end_time', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.end_time ?? errors.ends_at} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="assigned_to">
                                Responsável <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Select
                                value={data.assigned_to || NONE}
                                onValueChange={(v) => setData('assigned_to', v === NONE ? '' : v)}
                                disabled={processing}
                            >
                                <SelectTrigger id="assigned_to">
                                    <SelectValue placeholder="Sem responsável" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NONE}>Sem responsável</SelectItem>
                                    {options.team_members.map((m) => (
                                        <SelectItem key={m.id} value={String(m.id)}>
                                            {m.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.assigned_to} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="location">
                                Local <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="location"
                                value={data.location}
                                onChange={(e) => setData('location', e.target.value)}
                                placeholder="Fórum, sala, link…"
                                disabled={processing}
                            />
                            <InputError message={errors.location} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">
                            Observações <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <textarea
                            id="notes"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            disabled={processing}
                            rows={3}
                            className="border-input bg-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                        />
                        <InputError message={errors.notes} />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Salvar compromisso
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
