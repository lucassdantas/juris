import { Head, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';

import { DocumentCard, deleteDocument } from '@/components/documents/document-card';
import { DocumentUploadDialog } from '@/components/documents/document-upload-dialog';
import { DocumentVersionsDialog } from '@/components/documents/document-versions-dialog';
import { UseTemplateDialog } from '@/components/documents/use-template-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Document, DocumentCaseOption, DocumentUploadRules } from '@/types/document';
import { Paginated } from '@/types/person';

interface DocumentsIndexProps {
    documents: Paginated<Document>;
    filters: { busca: string | null; processo: string | null; aba: 'recentes' | 'modelos' };
    cases: DocumentCaseOption[];
    upload: DocumentUploadRules;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Documentos', href: '/documentos' }];

const ALL = 'all';

/**
 * Laravel ships pagination labels containing HTML entities. Rendering them as
 * text (never as markup) keeps the list free of an injection vector.
 */
function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Next/, '').trim();
}

export default function DocumentsIndex({ documents, filters, cases, upload }: DocumentsIndexProps) {
    const [search, setSearch] = useState(filters.busca ?? '');
    const [uploading, setUploading] = useState(false);
    const [versionsOf, setVersionsOf] = useState<Document | null>(null);
    const [templateInUse, setTemplateInUse] = useState<Document | null>(null);

    const navigate = (params: Record<string, string>) => {
        router.get(
            route('documents.index'),
            { busca: search, processo: filters.processo ?? '', aba: filters.aba, ...params },
            { preserveState: true, replace: true },
        );
    };

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        navigate({});
    };

    const isTemplates = filters.aba === 'modelos';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Documentos" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Documentos</h1>
                        <p className="text-muted-foreground text-sm">
                            {documents.meta.total} {documents.meta.total === 1 ? 'arquivo' : 'arquivos'}
                            {isTemplates ? ' em modelos' : ' neste escritório'}
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <form onSubmit={submitSearch} className="relative">
                            <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Nome do documento…"
                                className="pl-9 sm:w-64"
                                aria-label="Buscar documentos"
                            />
                        </form>
                        <Button onClick={() => setUploading(true)}>
                            <Plus className="size-4" />
                            Enviar documento
                        </Button>
                    </div>
                </header>

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <nav className="border-border flex gap-1 border-b" aria-label="Abas de documentos">
                        {(
                            [
                                { value: 'recentes', label: 'Recentes' },
                                { value: 'modelos', label: 'Modelos' },
                            ] as const
                        ).map((item) => (
                            <button
                                key={item.value}
                                type="button"
                                onClick={() => navigate({ aba: item.value })}
                                className={cn(
                                    'border-b-2 px-3 py-2 text-sm transition-colors',
                                    filters.aba === item.value
                                        ? 'border-accent text-foreground font-medium'
                                        : 'text-muted-foreground border-transparent',
                                )}
                            >
                                {item.label}
                            </button>
                        ))}
                    </nav>

                    {!isTemplates && (
                        <Select
                            value={filters.processo || ALL}
                            onValueChange={(value) => navigate({ processo: value === ALL ? '' : value })}
                        >
                            <SelectTrigger className="sm:w-72" aria-label="Filtrar por processo">
                                <SelectValue placeholder="Todos os processos" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos os processos</SelectItem>
                                {cases.map((option) => (
                                    <SelectItem key={option.uuid} value={option.uuid}>
                                        {option.title}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                </div>

                {documents.data.length === 0 ? (
                    <div className="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center">
                        <p>
                            {filters.busca
                                ? 'Nenhum documento encontrado para esta busca.'
                                : isTemplates
                                  ? 'Nenhum modelo guardado ainda.'
                                  : 'Nenhum documento enviado ainda.'}
                        </p>
                        {!filters.busca && (
                            <Button variant="ghost" onClick={() => setUploading(true)} className="mt-2">
                                Enviar o primeiro
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-3">
                        {documents.data.map((document) => (
                            <DocumentCard
                                key={document.uuid}
                                document={document}
                                onDelete={deleteDocument}
                                onOpenVersions={setVersionsOf}
                                onUseTemplate={isTemplates ? setTemplateInUse : undefined}
                            />
                        ))}
                    </div>
                )}

                {documents.meta.last_page > 1 && (
                    <nav className="flex flex-wrap gap-1" aria-label="Paginação">
                        {documents.links.map((link, index) => (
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

            <DocumentUploadDialog open={uploading} onOpenChange={setUploading} cases={cases} rules={upload} />

            <DocumentVersionsDialog
                open={versionsOf !== null}
                onOpenChange={(open) => !open && setVersionsOf(null)}
                document={versionsOf}
                rules={upload}
            />

            <UseTemplateDialog
                open={templateInUse !== null}
                onOpenChange={(open) => !open && setTemplateInUse(null)}
                template={templateInUse}
                cases={cases}
            />
        </AppLayout>
    );
}
