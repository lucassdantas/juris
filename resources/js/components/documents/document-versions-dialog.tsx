import { useForm } from '@inertiajs/react';
import { Download, LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { formatBytes } from '@/components/documents/document-card';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Document, DocumentUploadRules } from '@/types/document';

interface DocumentVersionsDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    document: Document | null;
    rules: DocumentUploadRules;
}

function when(iso: string | null): string {
    return iso ? new Date(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
}

/**
 * The history of a document. Uploading here does not replace anything: it adds
 * the next version and every older one stays downloadable — in a legal system
 * "the version we filed last month" is often what has to be proved.
 */
export function DocumentVersionsDialog({ open, onOpenChange, document, rules }: DocumentVersionsDialogProps) {
    const { setData, post, processing, errors, reset, progress } = useForm<{ file: File | null }>({ file: null });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (!document) {
            return;
        }

        post(route('documents.versions.store', document.uuid), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const versions = document?.versions ?? [];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">{document?.title}</DialogTitle>
                    <DialogDescription>
                        {versions.length} {versions.length === 1 ? 'versão' : 'versões'}. Enviar um arquivo novo cria a próxima versão — as
                        anteriores continuam disponíveis.
                    </DialogDescription>
                </DialogHeader>

                <ul className="divide-border divide-y">
                    {versions.map((version) => (
                        <li key={version.version} className="flex items-center justify-between gap-4 py-2">
                            <div className="min-w-0">
                                <p className="text-sm">
                                    <span className="font-medium">v{version.version}</span>
                                    <span className="text-muted-foreground"> · {when(version.uploaded_at)}</span>
                                </p>
                                <p className="text-muted-foreground truncate text-xs">
                                    <span className="font-mono">{version.original_name}</span> · {formatBytes(version.size_bytes)}
                                    {version.uploaded_by && ` · ${version.uploaded_by}`}
                                </p>
                            </div>

                            {document && (
                                <Button variant="ghost" size="sm" asChild aria-label={`Baixar versão ${version.version}`}>
                                    {/* Plain anchor: the response is a file, not a page. */}
                                    <a href={route('documents.versions.download', [document.uuid, version.version])}>
                                        <Download className="size-4" />
                                    </a>
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>

                <form onSubmit={submit} className="border-border grid gap-3 border-t pt-4">
                    <Label htmlFor="new-version">Enviar nova versão</Label>
                    <Input
                        id="new-version"
                        type="file"
                        accept={rules.extensions.map((extension) => `.${extension}`).join(',')}
                        onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                        disabled={processing}
                    />
                    <InputError message={errors.file} />

                    {progress && (
                        <div className="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                            <div className="bg-accent h-full transition-all" style={{ width: `${progress.percentage ?? 0}%` }} />
                        </div>
                    )}

                    <div>
                        <Button type="submit" size="sm" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Enviar versão
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
