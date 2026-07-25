import { router, useForm } from '@inertiajs/react';
import { LoaderCircle, Plus, X } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { CaseParty, LegalCaseFormOptions } from '@/types/legal-case';

interface CasePartiesPanelProps {
    legalCaseUuid: string;
    parties: CaseParty[];
    options: LegalCaseFormOptions;
}

type AttachPartyForm = {
    [key: string]: string;
    person_id: string;
    role: string;
};

/** Aba "Partes" do Hub do processo (design 1c). */
export function CasePartiesPanel({ legalCaseUuid, parties, options }: CasePartiesPanelProps) {
    const { data, setData, post, processing, errors, reset } = useForm<AttachPartyForm>({
        person_id: '',
        role: options.party_roles.find((r) => r.value === 'defendant')?.value ?? options.party_roles[0]?.value ?? '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('cases.parties.store', legalCaseUuid), { preserveScroll: true, onSuccess: () => reset('person_id') });
    };

    const detach = (partyId: number) => {
        router.delete(route('cases.parties.destroy', [legalCaseUuid, partyId]), { preserveScroll: true });
    };

    return (
        <div className="grid gap-4">
            <form onSubmit={submit} className="border-border bg-card flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <div className="grid min-w-48 flex-1 gap-2">
                    <span className="text-muted-foreground text-xs font-medium">Pessoa</span>
                    <Select value={data.person_id} onValueChange={(v) => setData('person_id', v)} disabled={processing}>
                        <SelectTrigger>
                            <SelectValue placeholder="Selecione uma pessoa" />
                        </SelectTrigger>
                        <SelectContent>
                            {options.clients.map((person) => (
                                <SelectItem key={person.id} value={String(person.id)}>
                                    {person.short_name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.person_id} />
                </div>

                <div className="grid min-w-40 gap-2">
                    <span className="text-muted-foreground text-xs font-medium">Papel</span>
                    <Select value={data.role} onValueChange={(v) => setData('role', v)} disabled={processing}>
                        <SelectTrigger>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {options.party_roles.map((r) => (
                                <SelectItem key={r.value} value={r.value}>
                                    {r.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.role} />
                </div>

                <Button type="submit" disabled={processing || !data.person_id}>
                    {processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Plus className="size-4" />}
                    Vincular
                </Button>
            </form>

            {parties.length === 0 ? (
                <p className="text-muted-foreground text-sm">Nenhuma parte vinculada além do cliente.</p>
            ) : (
                <div className="grid gap-2">
                    {parties.map((party) => (
                        <div
                            key={party.id}
                            className="border-border bg-card flex items-center justify-between gap-3 rounded-xl border p-3"
                        >
                            <div className="min-w-0">
                                <p className="truncate font-medium">{party.person.short_name}</p>
                                <p className="text-muted-foreground truncate text-sm">
                                    {party.role_label}
                                    {party.person.document_formatted && <span className="font-mono"> · {party.person.document_formatted}</span>}
                                </p>
                            </div>
                            {!party.is_client && (
                                <Button variant="ghost" size="sm" onClick={() => detach(party.id)} aria-label="Remover parte">
                                    <X className="size-4" />
                                </Button>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
