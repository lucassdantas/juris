import { Head, router, useForm } from '@inertiajs/react';
import { Download, LoaderCircle } from 'lucide-react';
import { useEffect } from 'react';

import HeadingSmall from '@/components/heading-small';
import { formatBytes } from '@/components/documents/document-card';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type BreadcrumbItem } from '@/types';

type ExportStatus = 'queued' | 'processing' | 'ready' | 'failed';

interface WorkspaceExportItem {
    uuid: string;
    status: ExportStatus;
    status_label: string;
    size_bytes: number | null;
    error: string | null;
    requested_at: string;
    expires_at: string | null;
    expired: boolean;
}

interface DataExportProps {
    exports: WorkspaceExportItem[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Meus dados', href: '/settings/exportacoes' }];

function formatDateTime(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function hoursRemaining(iso: string): number {
    return Math.max(0, Math.ceil((new Date(iso).getTime() - Date.now()) / (1000 * 60 * 60)));
}

export default function DataExport({ exports }: DataExportProps) {
    const { post, processing } = useForm();

    const pending = exports.some((item) => item.status === 'queued' || item.status === 'processing');

    // Enquanto houver uma exportação em andamento, atualiza sozinho — o sino
    // e o e-mail avisam de qualquer forma, isto só evita um F5 manual.
    useEffect(() => {
        if (!pending) {
            return;
        }

        const interval = setInterval(() => router.reload({ only: ['exports'] }), 5000);

        return () => clearInterval(interval);
    }, [pending]);

    const submit = () => {
        post(route('exports.store'), { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Meus dados" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Meus dados"
                        description="Baixe uma cópia completa dos dados do escritório a qualquer momento — pessoas, processos, andamentos, agenda, financeiro e os arquivos dos documentos."
                    />

                    <div>
                        <Button onClick={submit} disabled={processing || pending}>
                            {(processing || pending) && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Solicitar exportação
                        </Button>
                        <p className="text-muted-foreground mt-2 text-xs">
                            Uma exportação por hora. Fica disponível por 72 horas depois de pronta.
                        </p>
                    </div>

                    <section className="space-y-3">
                        <h3 className="font-serif text-lg">Exportações recentes</h3>

                        {exports.length === 0 ? (
                            <p className="text-muted-foreground text-sm">Nenhuma exportação solicitada ainda.</p>
                        ) : (
                            <ul className="divide-border divide-y">
                                {exports.map((item) => (
                                    <li key={item.uuid} className="flex items-center justify-between gap-4 py-3">
                                        <div className="min-w-0">
                                            <p className="text-sm">
                                                {formatDateTime(item.requested_at)}
                                                {item.size_bytes !== null && <span className="text-muted-foreground"> · {formatBytes(item.size_bytes)}</span>}
                                            </p>
                                            <p className="text-muted-foreground text-xs">
                                                {item.status_label}
                                                {item.status === 'ready' && !item.expired && item.expires_at && (
                                                    <> · disponível por mais {hoursRemaining(item.expires_at)}h</>
                                                )}
                                                {item.status === 'ready' && item.expired && <> · expirada</>}
                                                {item.status === 'failed' && item.error && <> · {item.error}</>}
                                            </p>
                                        </div>

                                        {item.status === 'ready' && !item.expired && (
                                            <Button variant="secondary" size="sm" asChild>
                                                {/* Anchor simples: a resposta é um arquivo, não uma página Inertia. */}
                                                <a href={route('exports.download', item.uuid)}>
                                                    <Download className="size-4" />
                                                    Baixar
                                                </a>
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
