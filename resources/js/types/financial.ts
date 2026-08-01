/** Mirrors App\Http\Resources\FinancialEntryResource / FinancialInstallmentResource. */

export type FinancialEntryType = 'contractual_fee' | 'contingency_fee' | 'monthly_fee' | 'court_cost' | 'expense';
export type FinancialDirection = 'income' | 'expense';
export type PaymentStatus = 'open' | 'paid' | 'overdue';

export interface FinancialInstallment {
    uuid: string;
    number: number;
    due_date: string;
    amount_cents: number;
    paid_at: string | null;
    paid_amount_cents: number | null;
    status: PaymentStatus;
    status_label: string;
    paid_by?: string | null;
}

export interface FinancialEntry {
    uuid: string;
    type: FinancialEntryType;
    type_label: string;
    direction: FinancialDirection;
    description: string | null;
    total_cents: number;
    created_at: string | null;
    legal_case?: { uuid: string; title: string } | null;
    person?: { uuid: string; name: string } | null;
    installments?: FinancialInstallment[];
    created_by?: string | null;
}

export interface FinancialMonthlySummary {
    received_cents: number;
    receivable_cents: number;
    overdue_cents: number;
    expenses_cents: number;
}

export interface FinancialTypeOption {
    value: FinancialEntryType;
    label: string;
}

export interface FinancialCaseOption {
    id: number;
    uuid: string;
    title: string;
}

export interface FinancialPersonOption {
    id: number;
    uuid: string;
    name: string;
}

export interface FinancialFormOptions {
    types: FinancialTypeOption[];
    cases: FinancialCaseOption[];
    people: FinancialPersonOption[];
}

export interface FinancialFilters {
    tipo: string;
    situacao: string;
    processo: string;
    cliente: string;
}
