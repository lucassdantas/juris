import { router } from '@inertiajs/react';
import { Copy, Download, FileText, History, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Document } from '@/types/document';

interface DocumentCardProps {
    document: Document;
    /** Hidden inside a case Hub, where the case is already the context. */
    showCase?: boolean;
    onDelete?: (document: Document) => void;
    /** Opens the version history. */
    onOpenVersions?: (document: Document) => void;
    /** Only on templates: copy into a case. */
    onUseTemplate?: (document: Document) => void;
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export function DocumentCard({ document, showCase = true, onDelete, onOpenVersions, onUseTemplate }: DocumentCardProps) {
    const version = document.current_version;
    const versionCount = document.versions?.length ?? 0;

    return (
        <article className="border-border hover:border-accent/40 flex items-center gap-4 rounded-xl border p-4 transition-colors">
            <FileText className="text-muted-foreground size-5 shrink-0" aria-hidden />

            <div className="min-w-0 flex-1">
                <h3 className="truncate font-medium">{document.title}</h3>

                <p className="text-muted-foreground truncate text-sm">
                    {version && (
                        <>
                            <span className="font-mono">{version.original_name}</span>
                            <span> · {formatBytes(version.size_bytes)}</span>
                            {version.version > 1 && <span> · v{version.version}</span>}
                        </>
                    )}
                    {showCase && document.legal_case && <span> · {document.legal_case.title}</span>}
                </p>

                {document.description && <p className="text-muted-foreground mt-1 truncate text-xs">{document.description}</p>}
            </div>

            <div className="flex shrink-0 items-center gap-1">
                {onUseTemplate && (
                    <Button variant="secondary" size="sm" onClick={() => onUseTemplate(document)}>
                        <Copy className="size-4" />
                        Usar modelo
                    </Button>
                )}

                {onOpenVersions && (
                    <Button variant="ghost" size="sm" onClick={() => onOpenVersions(document)}>
                        <History className="size-4" />
                        {versionCount > 1 ? `${versionCount} versões` : 'Versões'}
                    </Button>
                )}

                <Button variant="ghost" size="sm" asChild aria-label={`Baixar ${document.title}`}>
                    {/* A plain anchor, not an Inertia visit: the response is a
                        file, not a page — Inertia would choke on it. */}
                    <a href={route('documents.download', document.uuid)}>
                        <Download className="size-4" />
                    </a>
                </Button>

                {onDelete && (
                    <Button
                        variant="ghost"
                        size="sm"
                        aria-label={`Remover ${document.title}`}
                        onClick={() => onDelete(document)}
                    >
                        <Trash2 className="size-4" />
                    </Button>
                )}
            </div>
        </article>
    );
}

/** Removal goes through the authenticated route; the Policy decides. */
export function deleteDocument(document: Document) {
    router.delete(route('documents.destroy', document.uuid), { preserveScroll: true });
}
