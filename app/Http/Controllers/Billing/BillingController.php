<?php

namespace App\Http\Controllers\Billing;

use App\Actions\Billing\CancelSubscription;
use App\Actions\Billing\ChangeSubscriptionPlan;
use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\WorkspacePlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\ChangePlanRequest;
use App\Http\Requests\Billing\SubscribeRequest;
use App\Http\Resources\SubscriptionPaymentResource;
use App\Models\Subscription;
use App\Support\Billing\SeatCounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingController extends Controller
{
    public function show(Request $request): Response
    {
        $this->authorize('view', Subscription::class);

        $workspace = $request->user()->workspace;
        $subscription = $workspace->subscription;
        $billingStatus = $workspace->billingStatus();

        return Inertia::render('billing/index', [
            'plan' => $workspace->plan->value,
            'plan_label' => $workspace->plan->label(),
            'plans' => collect(WorkspacePlan::cases())->map(fn (WorkspacePlan $plan) => [
                'value' => $plan->value,
                'label' => $plan->label(),
                'max_seats' => $plan->maxSeats(),
            ]),
            'seats_used' => SeatCounter::occupiedSeats($workspace),
            'status' => $billingStatus->value,
            'status_label' => $billingStatus->label(),
            'locks_write' => $billingStatus->locksWrite(),
            'is_founding_partner' => $workspace->is_founding_partner,
            'trial_ends_at' => $workspace->trial_ends_at?->toIso8601String(),
            'subscription' => $subscription === null ? null : [
                'plan' => $subscription->plan->value,
                'seats' => $subscription->seats,
                'canceled_at' => $subscription->canceled_at?->toIso8601String(),
            ],
            'payments' => SubscriptionPaymentResource::collection(
                $subscription?->payments()->limit(12)->get() ?? collect()
            ),
            'can_manage' => $request->user()->can('manage', Subscription::class),
            'prices' => [
                'individual_cents' => (int) config('billing.prices.individual_cents'),
                'office_seat_cents' => (int) config('billing.prices.office_seat_cents'),
            ],
        ]);
    }

    public function subscribe(SubscribeRequest $request, StartSubscriptionCheckout $action): SymfonyResponse
    {
        $checkoutUrl = $action->execute(
            $request->user()->workspace,
            WorkspacePlan::from($request->validated('plan')),
            $request->user(),
        );

        return Inertia::location($checkoutUrl);
    }

    public function changePlan(ChangePlanRequest $request, ChangeSubscriptionPlan $action): RedirectResponse
    {
        $action->execute($request->user()->workspace, WorkspacePlan::from($request->validated('plan')));

        return back()->with('success', 'Plano atualizado.');
    }

    public function cancel(Request $request, CancelSubscription $action): RedirectResponse
    {
        $this->authorize('manage', Subscription::class);

        $action->execute($request->user()->workspace);

        return back()->with('success', 'Assinatura cancelada.');
    }
}
