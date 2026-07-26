/** Mirrors App\Http\Resources\DocumentResource. */

export interface DocumentVersion {
    version: number;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    uploaded_at: string | null;
    uploaded_by: string | null;
}

export interface Document {
    uuid: string;
    title: string;
    description: string | null;
    is_template: boolean;
    created_at: string | null;
    /** Loaded on the listing; the version that "is" the document today. */
    current_version?: DocumentVersion | null;
    /** Loaded only where the version history is shown. */
    versions?: DocumentVersion[];
    legal_case?: { uuid: string; title: string } | null;
    created_by?: string | null;
}

export interface DocumentUploadRules {
    extensions: string[];
    max_kilobytes: number;
}

export interface DocumentCaseOption {
    id: number;
    uuid: string;
    title: string;
}
