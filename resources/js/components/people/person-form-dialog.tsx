import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect, useState } from 'react';

import InputError from '@/components/input-error';
import { PersonTypeToggle } from '@/components/people/person-type-toggle';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDocument, formatPhone, onlyDigits } from '@/lib/formatters';
import { postJson } from '@/lib/http';
import { Person, PersonType, PersonTypeOption } from '@/types/person';

/** Subset of App\Services\CompanyData\CompanyData used to prefill the form. */
interface CompanyLookupResult {
    name: string | null;
    display_name: string | null;
    email: string | null;
    phone: string | null;
}

interface PersonFormDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    types: PersonTypeOption[];
    /** Present when editing; absent when creating. */
    person?: Person | null;
}

type PersonForm = {
    [key: string]: string;
    type: PersonType;
    name: string;
    display_name: string;
    document: string;
    email: string;
    phone: string;
    main_contact: string;
};

function initialValues(person?: Person | null): PersonForm {
    return {
        type: person?.type ?? 'company',
        name: person?.name ?? '',
        display_name: person?.display_name ?? '',
        document: person?.document_formatted ?? '',
        email: person?.email ?? '',
        phone: person?.phone ?? '',
        main_contact: person?.main_contact ?? '',
    };
}

export function PersonFormDialog({ open, onOpenChange, types, person }: PersonFormDialogProps) {
    const isEditing = Boolean(person);
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm<PersonForm>(initialValues(person));
    const [lookupState, setLookupState] = useState<'idle' | 'loading' | 'notFound'>('idle');

    useEffect(() => {
        if (open) {
            setData(initialValues(person));
            clearErrors();
            setLookupState('idle');
        }
        // Values are reset when the dialog opens, not on every keystroke.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, person?.uuid]);

    const isCompany = data.type === 'company';
    const documentLabel = types.find((type) => type.value === data.type)?.document_label ?? 'Documento';

    const changeType = (type: PersonType) => {
        // The document belongs to the type; keeping it across a switch would
        // guarantee a validation error.
        setData({ ...data, type, document: '' });
        clearErrors('document');
    };

    const fillFromRegistry = async () => {
        setLookupState('loading');

        try {
            const { data: company } = await postJson<{ data: CompanyLookupResult }>(route('people.company-lookup'), {
                cnpj: data.document,
            });

            setData({
                ...data,
                name: company.name ?? data.name,
                display_name: company.display_name ?? data.display_name,
                email: company.email ?? data.email,
                phone: company.phone ? formatPhone(company.phone) : data.phone,
            });
            setLookupState('idle');
        } catch {
            setLookupState('notFound');
        }
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        const onSuccess = () => {
            reset();
            onOpenChange(false);
        };

        if (isEditing && person) {
            put(route('people.update', person.uuid), { onSuccess, preserveScroll: true });
        } else {
            post(route('people.store'), { onSuccess, preserveScroll: true });
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">{isEditing ? 'Editar pessoa' : 'Nova pessoa'}</DialogTitle>
                    <DialogDescription>
                        O papel (cliente, parte contrária, perito…) é definido ao vincular a pessoa a cada processo — a mesma pessoa pode
                        exercer papéis diferentes.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <PersonTypeToggle types={types} value={data.type} onChange={changeType} disabled={processing} />

                    <div className="grid gap-2">
                        <Label htmlFor="document">{documentLabel}</Label>
                        <div className="flex gap-2">
                            <Input
                                id="document"
                                value={data.document}
                                onChange={(e) => setData('document', formatDocument(e.target.value, data.type))}
                                placeholder={isCompany ? '12.345.678/0001-90' : '123.456.789-00'}
                                disabled={processing}
                                className="font-mono"
                            />
                            {isCompany && (
                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={fillFromRegistry}
                                    disabled={processing || lookupState === 'loading' || onlyDigits(data.document).length !== 14}
                                >
                                    {lookupState === 'loading' && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    Preencher pela Receita
                                </Button>
                            )}
                        </div>
                        <InputError message={errors.document} />
                        {lookupState === 'notFound' && (
                            <p className="text-muted-foreground text-sm">CNPJ não encontrado na base pública — preencha manualmente.</p>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="name">{isCompany ? 'Razão social' : 'Nome completo'}</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                                disabled={processing}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="display_name">
                                Nome de exibição <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="display_name"
                                value={data.display_name}
                                onChange={(e) => setData('display_name', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.display_name} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="email">E-mail</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                disabled={processing}
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">Telefone</Label>
                            <Input
                                id="phone"
                                value={data.phone}
                                onChange={(e) => setData('phone', formatPhone(e.target.value))}
                                disabled={processing}
                            />
                            <InputError message={errors.phone} />
                        </div>
                    </div>

                    {isCompany && (
                        <div className="grid gap-2">
                            <Label htmlFor="main_contact">
                                Contato principal <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Input
                                id="main_contact"
                                value={data.main_contact}
                                onChange={(e) => setData('main_contact', e.target.value)}
                                placeholder="Sônia Prado — gerente jurídica"
                                disabled={processing}
                            />
                            <InputError message={errors.main_contact} />
                        </div>
                    )}

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Salvar pessoa
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
