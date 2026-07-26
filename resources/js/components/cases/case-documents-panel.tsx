import { Plus } from 'lucide-react';
import { useState } from 'react';

import { DocumentCard, deleteDocument } from '@/components/documents/document-card';
import { DocumentUploadDialog } from '@/components/documents/document-upload-dialog';
import { DocumentVersionsDialog } from '@/components/documents/document-versions-dialog';
import { Button } from '@/components/ui/button';
import { Document, DocumentCaseOption, DocumentUploadRules } from '@/types/document';

interface CaseDocumentsPanelProps {
    caseUuid: string;
    /** Case list from the event form options — the only place the numeric id
     *  is exposed, since the Hub itself only knows the case by uuid. */
    cases: DocumentCaseOption[];
    documents: Document[];
    upload: DocumentUploadRules;
}

/** The "Documentos" tab of the case Hub — uploads already tied to this case. */
export function CaseDocumentsPanel({ caseUuid, cases, documents, upload }: CaseDocumentsPanelProps) {
    const [uploading, setUploading] = useState(false);
    const [versionsOf, setVersionsOf] = useState<Document | null>(null);
    const caseId = cases.find((option) => option.uuid === caseUuid)?.id ?? null;

    return (
        <div className="grid gap-4">
            <div className="flex items-center justify-between">
                <h2 className="font-serif text-xl">Documentos do processo</h2>
                <Button size="sm" onClick={() => setUploading(true)}>
                    <Plus className="size-4" />
                    Enviar documento
                </Button>
            </div>

            {documents.length === 0 ? (
                <p className="border-border text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                    Nenhum documento neste processo ainda.
                </p>
            ) : (
                <div className="grid gap-3">
                    {documents.map((document) => (
                        <DocumentCard
                            key={document.uuid}
                            document={document}
                            showCase={false}
                            onDelete={deleteDocument}
                            onOpenVersions={setVersionsOf}
                        />
                    ))}
                </div>
            )}

            <DocumentUploadDialog
                open={uploading}
                onOpenChange={setUploading}
                cases={[]}
                rules={upload}
                defaultCaseId={caseId}
                lockCase
            />

            <DocumentVersionsDialog
                open={versionsOf !== null}
                onOpenChange={(open) => !open && setVersionsOf(null)}
                document={versionsOf}
                rules={upload}
            />
        </div>
    );
}
