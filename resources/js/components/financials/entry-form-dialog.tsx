import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MoneyInput } from '@/components/ui/money-input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { FinancialFormOptions } from '@/types/financial';

interface EntryFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    options: FinancialFormOptions;
    /** Preselects a case (used from the case Hub) and hides the picker. */
    defaultCaseId?: number | null;
    lockCase?: boolean;
}

const NONE = 'none';

export function EntryFormDialog({ open, onOpenChange, options, defaultCaseId, lockCase }: EntryFormDialogProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm<{
        type: string;
        description: string;
        total_cents: number;
        installments_count: string;
        first_due_date: string;
        legal_case_id: string;
        person_id: string;
    }>({
        type: options.types[0]?.value ?? '',
        description: '',
        total_cents: 0,
        installments_count: '1',
        first_due_date: '',
        legal_case_id: defaultCaseId ? String(defaultCaseId) : '',
        person_id: '',
    });

    useEffect(() => {
        if (open) {
            reset();
            clearErrors();
            setData('legal_case_id', defaultCaseId ? String(defaultCaseId) : '');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('financials.store'), {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">Novo lançamento</DialogTitle>
                    <DialogDescription>Honorário, custa ou despesa — à vista ou parcelado.</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="type">Tipo</Label>
                        <Select value={data.type} onValueChange={(value) => setData('type', value)} disabled={processing}>
                            <SelectTrigger id="type">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.types.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.type} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="total_cents">Valor total</Label>
                            <MoneyInput
                                id="total_cents"
                                value={data.total_cents}
                                onChange={(cents) => setData('total_cents', cents)}
                                disabled={processing}
                                required
                            />
                            <InputError message={errors.total_cents} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="installments_count">Parcelas</Label>
                            <Input
                                id="installments_count"
                                type="number"
                                min={1}
                                max={60}
                                value={data.installments_count}
                                onChange={(e) => setData('installments_count', e.target.value)}
                                disabled={processing}
                                required
                            />
                            <InputError message={errors.installments_count} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="first_due_date">Vencimento da 1ª parcela</Label>
                        <Input
                            id="first_due_date"
                            type="date"
                            value={data.first_due_date}
                            onChange={(e) => setData('first_due_date', e.target.value)}
                            disabled={processing}
                            required
                        />
                        <InputError message={errors.first_due_date} />
                    </div>

                    {!lockCase && (
                        <div className="grid gap-2">
                            <Label htmlFor="legal_case_id">
                                Processo <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Select
                                value={data.legal_case_id || NONE}
                                onValueChange={(value) => setData('legal_case_id', value === NONE ? '' : value)}
                                disabled={processing}
                            >
                                <SelectTrigger id="legal_case_id">
                                    <SelectValue placeholder="Sem processo" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NONE}>Sem processo</SelectItem>
                                    {options.cases.map((option) => (
                                        <SelectItem key={option.id} value={String(option.id)}>
                                            {option.title}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.legal_case_id} />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="person_id">
                            Cliente <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <Select
                            value={data.person_id || NONE}
                            onValueChange={(value) => setData('person_id', value === NONE ? '' : value)}
                            disabled={processing}
                        >
                            <SelectTrigger id="person_id">
                                <SelectValue placeholder="Sem cliente" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={NONE}>Sem cliente</SelectItem>
                                {options.people.map((option) => (
                                    <SelectItem key={option.id} value={String(option.id)}>
                                        {option.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.person_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            Descrição <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <Input
                            id="description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="Ex.: Revisão de contrato de obra"
                            disabled={processing}
                        />
                        <InputError message={errors.description} />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Lançar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
