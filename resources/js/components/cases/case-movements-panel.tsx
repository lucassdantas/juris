import { router, useForm } from '@inertiajs/react';
import { LoaderCircle, Plus, Trash2 } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CaseMovement } from '@/types/legal-case';

interface CaseMovementsPanelProps {
    legalCaseUuid: string;
    movements: CaseMovement[];
}

type AddMovementForm = {
    [key: string]: string;
    occurred_on: string;
    title: string;
    description: string;
};

/** Aba "Andamentos" do Hub do processo: linha do tempo manual (design 1c). */
export function CaseMovementsPanel({ legalCaseUuid, movements }: CaseMovementsPanelProps) {
    const { data, setData, post, processing, errors, reset } = useForm<AddMovementForm>({
        occurred_on: new Date().toISOString().slice(0, 10),
        title: '',
        description: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('cases.movements.store', legalCaseUuid), { preserveScroll: true, onSuccess: () => reset('title', 'description') });
    };

    const remove = (movementId: number) => {
        router.delete(route('cases.movements.destroy', [legalCaseUuid, movementId]), { preserveScroll: true });
    };

    return (
        <div className="grid gap-4">
            <form onSubmit={submit} className="border-border bg-card grid gap-3 rounded-xl border p-4">
                <div className="grid gap-4 sm:grid-cols-[10rem_1fr]">
                    <div className="grid gap-2">
                        <Label htmlFor="occurred_on">Data</Label>
                        <Input
                            id="occurred_on"
                            type="date"
                            value={data.occurred_on}
                            onChange={(e) => setData('occurred_on', e.target.value)}
                            max={new Date().toISOString().slice(0, 10)}
                            disabled={processing}
                        />
                        <InputError message={errors.occurred_on} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="movement_title">Título</Label>
                        <Input
                            id="movement_title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Ex.: Audiência de conciliação"
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="movement_description">
                        Descrição <span className="text-muted-foreground">(opcional)</span>
                    </Label>
                    <textarea
                        id="movement_description"
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        disabled={processing}
                        rows={2}
                        className="border-input bg-background placeholder:text-muted-foreground focus-visible:ring-ring flex w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                    />
                    <InputError message={errors.description} />
                </div>

                <Button type="submit" disabled={processing || !data.title} className="w-fit">
                    {processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Plus className="size-4" />}
                    Registrar andamento
                </Button>
            </form>

            {movements.length === 0 ? (
                <p className="text-muted-foreground text-sm">Nenhum andamento registrado ainda.</p>
            ) : (
                <ol className="grid gap-3">
                    {movements.map((movement) => (
                        <li key={movement.id} className="border-border bg-card flex items-start justify-between gap-3 rounded-xl border p-4">
                            <div className="min-w-0">
                                <p className="text-muted-foreground font-mono text-xs">
                                    {new Date(`${movement.occurred_on}T00:00:00`).toLocaleDateString('pt-BR')}
                                </p>
                                <p className="font-medium">{movement.title}</p>
                                {movement.description && <p className="text-muted-foreground text-sm">{movement.description}</p>}
                                {movement.author && <p className="text-muted-foreground text-xs">registrado por {movement.author}</p>}
                            </div>
                            {movement.source === 'manual' && (
                                <Button variant="ghost" size="sm" onClick={() => remove(movement.id)} aria-label="Remover andamento">
                                    <Trash2 className="size-4" />
                                </Button>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </div>
    );
}
