/** Mirrors App\Http\Resources\PersonResource. */

export type PersonType = 'individual' | 'company';

export interface PersonAddress {
    zip: string | null;
    street: string | null;
    number: string | null;
    complement: string | null;
    district: string | null;
    city: string | null;
    state: string | null;
}

export interface Person {
    /** Same-workspace picker use only (e.g. choosing a case's client) — never in URLs. */
    id: number;
    uuid: string;
    type: PersonType;
    type_label: string;
    name: string;
    display_name: string | null;
    short_name: string;
    document: string | null;
    document_formatted: string | null;
    document_label: string;
    email: string | null;
    phone: string | null;
    main_contact: string | null;
    notes: string | null;
    address: PersonAddress;
}

export interface PersonTypeOption {
    value: PersonType;
    label: string;
    document_label: string;
}

/** Shape produced by Laravel's paginated API resources. */
export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        per_page: number;
        to: number | null;
        total: number;
    };
}
