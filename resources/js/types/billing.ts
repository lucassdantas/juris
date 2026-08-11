/** Mirrors App\Http\Controllers\Billing\BillingController::show and SubscriptionPaymentResource. */

export type WorkspacePlanValue = 'individual' | 'office';
export type WorkspaceBillingStatus = 'founding_partner' | 'trialing' | 'active' | 'past_due' | 'trial_expired' | 'canceled';
export type SubscriptionPaymentStatus = 'pending' | 'confirmed' | 'overdue' | 'refunded';

export interface PlanOption {
    value: WorkspacePlanValue;
    label: string;
    max_seats: number | null;
}

export interface SubscriptionSummary {
    plan: WorkspacePlanValue;
    seats: number;
    canceled_at: string | null;
}

export interface SubscriptionPayment {
    uuid: string;
    status: SubscriptionPaymentStatus;
    status_label: string;
    amount_formatted: string;
    due_date: string;
    paid_at: string | null;
}

export interface BillingPageProps {
    plan: WorkspacePlanValue;
    plan_label: string;
    plans: PlanOption[];
    seats_used: number;
    status: WorkspaceBillingStatus;
    status_label: string;
    locks_write: boolean;
    is_founding_partner: boolean;
    trial_ends_at: string | null;
    subscription: SubscriptionSummary | null;
    payments: SubscriptionPayment[];
    can_manage: boolean;
    prices: {
        individual_cents: number;
        office_seat_cents: number;
    };
}
