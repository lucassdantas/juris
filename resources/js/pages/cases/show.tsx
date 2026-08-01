import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

import { CaseDocumentsPanel } from '@/components/cases/case-documents-panel';
import { CaseEventsPanel } from '@/components/cases/case-events-panel';
import { CaseFinancialsPanel } from '@/components/cases/case-financials-panel';
import { CaseFormDialog } from '@/components/cases/case-form-dialog';
import { CaseMovementsPanel } from '@/components/cases/case-movements-panel';
import { CasePartiesPanel } from '@/components/cases/case-parties-panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DeadlineBadge } from '@/components/ui/deadline-badge';
import { cn } from '@/lib/utils';
import { formatCentsAsCurrency } from '@/lib/formatters';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { EventFormOptions } from '@/types/calendar';
import { Document, DocumentUploadRules } from '@/types/document';
import { FinancialEntry, FinancialFormOptions } from '@/types/financial';
import { LegalCase, LegalCaseFormOptions } from '@/types/legal-case';

interface CaseShowProps {
    legalCase: LegalCase;
    options: LegalCaseFormOptions;
    eventOptions: EventFormOptions;
    // A plain (non-paginated) Eloquent collection through a Resource has no
    // "data" wrapper over Inertia — only a paginator's does.
    documents: Document[];
    upload: DocumentUploadRules;
    financialEntries: FinancialEntry[];
    financialOptions: FinancialFormOptions;
    can_manage_financials: boolean;
}

type Tab = 'overview' | 'parties' | 'movements' | 'agenda' | 'documents' | 'financials';

const tabs: { value: Tab; label: string }[] = [
    { value: 'overview', label: 'Visão geral' },
    { value: 'parties', label: 'Partes' },
    { value: 'movements', label: 'Andamentos' },
    { value: 'agenda', label: 'Agenda & prazos' },
    { value: 'documents', label: 'Documentos' },
    { value: 'financials', label: 'Financeiro' },
];

export default function CaseShow({
    legalCase,
    options,
    eventOptions,
    documents,
    upload,
    financialEntries,
    financialOptions,
    can_manage_financials,
}: CaseShowProps) {
    const [tab, setTab] = useState<Tab>('overview');
    const [editing, setEditing] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Processos', href: '/processos' },
        { title: legalCase.title, href: `/processos/${legalCase.uuid}` },
    ];

    const archive = () => {
        if (confirm('Arquivar este processo? Ele sai da lista ativa, mas o histórico é preservado.')) {
            router.delete(route('cases.destroy', legalCase.uuid));
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={legalCase.title} />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="border-border bg-card flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="grid gap-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="font-serif text-2xl font-semibold">{legalCase.title}</h1>
                            <Badge variant={legalCase.status === 'active' ? 'default' : 'secondary'}>{legalCase.status_label}</Badge>
                        </div>
                        <p className="text-muted-foreground text-sm">
                            {legalCase.cnj_formatted ? (
                                <span className="font-mono">{legalCase.cnj_formatted}</span>
                            ) : (
                                'Pré-processual — sem número CNJ'
                            )}
                            {legalCase.court && ` · ${legalCase.court}`}
                        </p>
                        <p className="text-muted-foreground text-sm">
                            Cliente: {legalCase.client.short_name} · Responsável: {legalCase.responsible?.name ?? 'não definido'}
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        <DeadlineBadge state={legalCase.next_deadline?.state ?? null} label={legalCase.next_deadline?.label} />
                        <Button variant="secondary" onClick={() => setEditing(true)}>
                            Editar
                        </Button>
                        {legalCase.status !== 'archived' && (
                            <Button variant="ghost" onClick={archive}>
                                Arquivar
                            </Button>
                        )}
                    </div>
                </header>

                <div className="border-border bg-muted/40 inline-flex w-fit gap-1 rounded-lg border p-1">
                    {tabs.map((t) => (
                        <button
                            key={t.value}
                            type="button"
                            role="tab"
                            aria-selected={tab === t.value}
                            onClick={() => setTab(t.value)}
                            className={cn(
                                'rounded-md px-4 py-1.5 text-sm transition-colors',
                                tab === t.value ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {tab === 'overview' && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="border-border bg-card grid gap-3 rounded-xl border p-4">
                            <h2 className="text-sm font-semibold">Dados do processo</h2>
                            <dl className="grid gap-2 text-sm">
                                <div className="flex justify-between gap-4">
                                    <dt className="text-muted-foreground">Área</dt>
                                    <dd>
                                        {legalCase.area_label}
                                        {legalCase.area_detail && ` — ${legalCase.area_detail}`}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-4">
                                    <dt className="text-muted-foreground">Fase</dt>
                                    <dd>{legalCase.phase_label}</dd>
                                </div>
                                <div className="flex justify-between gap-4">
                                    <dt className="text-muted-foreground">Valor da causa</dt>
                                    <dd className="font-mono">{formatCentsAsCurrency(legalCase.claim_amount_cents) || '—'}</dd>
                                </div>
                            </dl>
                        </div>

                        {legalCase.description && (
                            <div className="border-border bg-card grid gap-2 rounded-xl border p-4">
                                <h2 className="text-sm font-semibold">Descrição</h2>
                                <p className="text-muted-foreground text-sm whitespace-pre-line">{legalCase.description}</p>
                            </div>
                        )}
                    </div>
                )}

                {tab === 'parties' && <CasePartiesPanel legalCaseUuid={legalCase.uuid} parties={legalCase.parties} options={options} />}

                {tab === 'movements' && <CaseMovementsPanel legalCaseUuid={legalCase.uuid} movements={legalCase.movements} />}

                {tab === 'agenda' && <CaseEventsPanel caseUuid={legalCase.uuid} events={legalCase.events} options={eventOptions} />}

                {tab === 'documents' && (
                    <CaseDocumentsPanel
                        caseUuid={legalCase.uuid}
                        cases={eventOptions.cases}
                        documents={documents}
                        upload={upload}
                    />
                )}

                {tab === 'financials' && (
                    <CaseFinancialsPanel
                        caseUuid={legalCase.uuid}
                        cases={eventOptions.cases}
                        entries={financialEntries}
                        options={financialOptions}
                        canManage={can_manage_financials}
                    />
                )}
            </div>

            <CaseFormDialog open={editing} onOpenChange={setEditing} options={options} legalCase={legalCase} />
        </AppLayout>
    );
}
