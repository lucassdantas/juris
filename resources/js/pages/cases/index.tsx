import { Head, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';

import { CaseCard } from '@/components/cases/case-card';
import { CaseFilters, type CaseFilterValues } from '@/components/cases/case-filters';
import { CaseFormDialog } from '@/components/cases/case-form-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { LegalCaseFormOptions, LegalCaseListItem } from '@/types/legal-case';
import { Paginated } from '@/types/person';

interface CasesIndexProps {
    cases: Paginated<LegalCaseListItem>;
    filters: { busca: string | null; status: string | null; area: string | null; phase: string | null; responsible_id: string | null };
    options: LegalCaseFormOptions;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Processos', href: '/processos' }];

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Next/, '').trim();
}

export default function CasesIndex({ cases, filters, options }: CasesIndexProps) {
    const [search, setSearch] = useState(filters.busca ?? '');
    const [dialogOpen, setDialogOpen] = useState(false);
    const filterValues: CaseFilterValues = {
        status: filters.status ?? '',
        area: filters.area ?? '',
        phase: filters.phase ?? '',
        responsible_id: filters.responsible_id ?? '',
    };

    const applyFilters = (next: Partial<CaseFilterValues & { busca: string }>) => {
        router.get(
            route('cases.index'),
            { busca: search, ...filterValues, ...next },
            { preserveState: true, replace: true },
        );
    };

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        applyFilters({ busca: search });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Processos" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Processos</h1>
                        <p className="text-muted-foreground text-sm">
                            {cases.meta.total} {cases.meta.total === 1 ? 'processo' : 'processos'} neste escritório
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <form onSubmit={submitSearch} className="relative">
                            <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Título ou número CNJ…"
                                className="pl-9 sm:w-64"
                                aria-label="Buscar processos"
                            />
                        </form>
                        <Button onClick={() => setDialogOpen(true)}>
                            <Plus className="size-4" />
                            Novo processo
                        </Button>
                    </div>
                </header>

                <div className="flex flex-col gap-6 sm:flex-row">
                    <CaseFilters options={options} values={filterValues} onChange={(next) => applyFilters(next)} />

                    <div className="flex flex-1 flex-col gap-6">
                        {cases.data.length === 0 ? (
                            <div className="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center">
                                <p>{filters.busca ? 'Nenhum processo encontrado para esta busca.' : 'Nenhum processo cadastrado ainda.'}</p>
                                {!filters.busca && (
                                    <Button variant="ghost" onClick={() => setDialogOpen(true)} className="mt-2">
                                        Cadastrar o primeiro
                                    </Button>
                                )}
                            </div>
                        ) : (
                            <div className="grid gap-3">
                                {cases.data.map((legalCase) => (
                                    <CaseCard key={legalCase.uuid} legalCase={legalCase} />
                                ))}
                            </div>
                        )}

                        {cases.meta.last_page > 1 && (
                            <nav className="flex flex-wrap gap-1" aria-label="Paginação">
                                {cases.links.map((link, index) => (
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
                </div>
            </div>

            <CaseFormDialog open={dialogOpen} onOpenChange={setDialogOpen} options={options} />
        </AppLayout>
    );
}
