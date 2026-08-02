import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Download, Plus } from 'lucide-react';
import { useState } from 'react';

import { deleteEntry, EntryCard } from '@/components/financials/entry-card';
import { EntryFormDialog } from '@/components/financials/entry-form-dialog';
import { SummaryCards } from '@/components/financials/summary-cards';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { FinancialEntry, FinancialFilters, FinancialFormOptions, FinancialMonthlySummary } from '@/types/financial';
import { Paginated } from '@/types/person';

interface FinancialsIndexProps {
    summary: FinancialMonthlySummary;
    entries: Paginated<FinancialEntry>;
    year: number;
    month: number;
    filters: FinancialFilters;
    options: FinancialFormOptions;
    can_manage: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Financeiro', href: '/financeiro' }];

const ALL = 'all';

const MONTH_NAMES = [
    'Janeiro',
    'Fevereiro',
    'Março',
    'Abril',
    'Maio',
    'Junho',
    'Julho',
    'Agosto',
    'Setembro',
    'Outubro',
    'Novembro',
    'Dezembro',
];

const SITUATIONS = [
    { value: 'open', label: 'Em aberto' },
    { value: 'paid', label: 'Pago' },
    { value: 'overdue', label: 'Atrasado' },
];

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Next/, '').trim();
}

export default function FinancialsIndex({ summary, entries, year, month, filters, options, can_manage }: FinancialsIndexProps) {
    const [creating, setCreating] = useState(false);

    const navigate = (params: Record<string, string | number>) => {
        router.get(
            route('financials.index'),
            { ano: year, mes: month, ...filters, ...params },
            { preserveState: true, replace: true },
        );
    };

    const changeMonth = (delta: number) => {
        const date = new Date(year, month - 1 + delta, 1);
        navigate({ ano: date.getFullYear(), mes: date.getMonth() + 1 });
    };

    const goToToday = () => {
        const now = new Date();
        navigate({ ano: now.getFullYear(), mes: now.getMonth() + 1 });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Financeiro" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Financeiro</h1>
                        <div className="mt-1 flex items-center gap-2">
                            <Button variant="ghost" size="sm" onClick={() => changeMonth(-1)} aria-label="Mês anterior">
                                <ChevronLeft className="size-4" />
                            </Button>
                            <span className="text-muted-foreground min-w-36 text-center text-sm capitalize">
                                {MONTH_NAMES[month - 1]} de {year}
                            </span>
                            <Button variant="ghost" size="sm" onClick={() => changeMonth(1)} aria-label="Próximo mês">
                                <ChevronRight className="size-4" />
                            </Button>
                            <Button variant="ghost" size="sm" onClick={goToToday}>
                                Hoje
                            </Button>
                        </div>
                    </div>

                    {can_manage && (
                        <div className="flex gap-2">
                            <Button variant="secondary" asChild>
                                {/* A plain anchor, not an Inertia visit: the
                                    response is a file, not a page. */}
                                <a href={route('financials.export', { ano: year, mes: month, ...filters })}>
                                    <Download className="size-4" />
                                    Exportar CSV
                                </a>
                            </Button>
                            <Button onClick={() => setCreating(true)}>
                                <Plus className="size-4" />
                                Novo lançamento
                            </Button>
                        </div>
                    )}
                </header>

                <SummaryCards summary={summary} />

                <div className="flex flex-wrap gap-2">
                    <Select value={filters.tipo || ALL} onValueChange={(value) => navigate({ tipo: value === ALL ? '' : value })}>
                        <SelectTrigger className="w-48" aria-label="Filtrar por tipo">
                            <SelectValue placeholder="Todos os tipos" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Todos os tipos</SelectItem>
                            {options.types.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select value={filters.situacao || ALL} onValueChange={(value) => navigate({ situacao: value === ALL ? '' : value })}>
                        <SelectTrigger className="w-40" aria-label="Filtrar por situação">
                            <SelectValue placeholder="Toda situação" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Toda situação</SelectItem>
                            {SITUATIONS.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select value={filters.processo || ALL} onValueChange={(value) => navigate({ processo: value === ALL ? '' : value })}>
                        <SelectTrigger className="w-56" aria-label="Filtrar por processo">
                            <SelectValue placeholder="Todos os processos" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Todos os processos</SelectItem>
                            {options.cases.map((option) => (
                                <SelectItem key={option.uuid} value={option.uuid}>
                                    {option.title}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select value={filters.cliente || ALL} onValueChange={(value) => navigate({ cliente: value === ALL ? '' : value })}>
                        <SelectTrigger className="w-56" aria-label="Filtrar por cliente">
                            <SelectValue placeholder="Todos os clientes" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>Todos os clientes</SelectItem>
                            {options.people.map((option) => (
                                <SelectItem key={option.uuid} value={option.uuid}>
                                    {option.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {entries.data.length === 0 ? (
                    <div className="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center">
                        <p>Nenhum lançamento neste mês.</p>
                        {can_manage && (
                            <Button variant="ghost" onClick={() => setCreating(true)} className="mt-2">
                                Lançar o primeiro
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-3">
                        {entries.data.map((entry) => (
                            <EntryCard key={entry.uuid} entry={entry} canManage={can_manage} onDelete={deleteEntry} />
                        ))}
                    </div>
                )}

                {entries.meta.last_page > 1 && (
                    <nav className="flex flex-wrap gap-1" aria-label="Paginação">
                        {entries.links.map((link, index) => (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'ghost'}
                                size="sm"
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            >
                                {paginationLabel(link.label)}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>

            <EntryFormDialog open={creating} onOpenChange={setCreating} options={options} />
        </AppLayout>
    );
}
