import { Head, router, useForm } from '@inertiajs/react';
import { LoaderCircle, Trash2 } from 'lucide-react';
import { FormEventHandler } from 'react';

import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { Holiday } from '@/types/calendar';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Feriados', href: '/settings/feriados' }];

interface NationalHoliday {
    date: string;
    name: string;
}

interface HolidaysPageProps {
    year: number;
    years: number[];
    national: NationalHoliday[];
    holidays: Holiday[];
    scopes: { value: string; label: string }[];
    can_manage: boolean;
}

function longDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: 'long',
        weekday: 'short',
    });
}

export default function Holidays({ year, years, national, holidays, scopes, can_manage }: HolidaysPageProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        date: '',
        name: '',
        scope: scopes[0]?.value ?? 'municipal',
        recurs_annually: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('holidays.store'), { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Feriados" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Feriados do escritório"
                        description="Os dias que o cálculo de prazo em dias úteis vai pular. Os feriados nacionais já entram sozinhos — aqui você cadastra os estaduais, municipais e as suspensões de expediente do seu tribunal."
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="year">Ano</Label>
                        <Select
                            value={String(year)}
                            onValueChange={(value) => router.get(route('holidays.index'), { ano: value }, { preserveScroll: true })}
                        >
                            <SelectTrigger id="year" className="w-40">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {years.map((option) => (
                                    <SelectItem key={option} value={String(option)}>
                                        {option}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    {can_manage && (
                        <form onSubmit={submit} className="border-border grid gap-4 rounded-lg border p-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="date">Data</Label>
                                    <Input
                                        id="date"
                                        type="date"
                                        value={data.date}
                                        onChange={(e) => setData('date', e.target.value)}
                                        required
                                        disabled={processing}
                                    />
                                    <InputError message={errors.date} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="scope">Abrangência</Label>
                                    <Select value={data.scope} onValueChange={(value) => setData('scope', value)} disabled={processing}>
                                        <SelectTrigger id="scope">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {scopes.map((scope) => (
                                                <SelectItem key={scope.value} value={scope.value}>
                                                    {scope.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.scope} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Nome</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    placeholder="Ex.: Aniversário da cidade"
                                    required
                                    disabled={processing}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="flex items-start gap-2">
                                <Checkbox
                                    id="recurs_annually"
                                    checked={data.recurs_annually}
                                    onCheckedChange={(checked) => setData('recurs_annually', checked === true)}
                                    disabled={processing}
                                />
                                <Label htmlFor="recurs_annually" className="text-sm leading-tight font-normal">
                                    Repete todo ano nesta mesma data
                                    <span className="text-muted-foreground block">
                                        Marque para datas fixas (aniversário da cidade); deixe em branco para uma suspensão pontual.
                                    </span>
                                </Label>
                            </div>

                            <div>
                                <Button type="submit" disabled={processing}>
                                    {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    Cadastrar feriado
                                </Button>
                            </div>
                        </form>
                    )}

                    <section className="space-y-3">
                        <h3 className="font-serif text-lg">Feriados do escritório em {year}</h3>

                        {holidays.length === 0 ? (
                            <p className="text-muted-foreground text-sm">
                                Nenhum feriado próprio cadastrado para {year}. O cálculo usa só os nacionais e o recesso.
                            </p>
                        ) : (
                            <ul className="divide-border divide-y">
                                {holidays.map((holiday) => (
                                    <li key={holiday.uuid} className="flex items-center justify-between gap-4 py-2">
                                        <div className="min-w-0">
                                            <span className="font-mono text-sm">{longDate(holiday.date)}</span>
                                            <span className="mx-2">·</span>
                                            <span className="text-sm">{holiday.name}</span>
                                            <span className="text-muted-foreground block text-xs">
                                                {holiday.scope_label}
                                                {holiday.recurs_annually && ' · repete todo ano'}
                                            </span>
                                        </div>

                                        {can_manage && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Remover ${holiday.name}`}
                                                onClick={() =>
                                                    router.delete(route('holidays.destroy', holiday.uuid), { preserveScroll: true })
                                                }
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="space-y-3">
                        <h3 className="font-serif text-lg">Feriados nacionais em {year}</h3>
                        <p className="text-muted-foreground text-sm">
                            Calculados pelo sistema, incluindo os móveis (Carnaval, Sexta-feira Santa, Corpus Christi). Não precisam ser
                            cadastrados. O recesso forense de 20/12 a 20/01 também é considerado automaticamente.
                        </p>

                        <ul className="divide-border divide-y">
                            {national.map((holiday) => (
                                <li key={holiday.date} className="flex items-center gap-2 py-2 text-sm">
                                    <span className="font-mono">{longDate(holiday.date)}</span>
                                    <span>·</span>
                                    <span className="text-muted-foreground">{holiday.name}</span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
