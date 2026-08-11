<?php

namespace App\Actions\Billing;

use App\Models\Workspace;
use App\Services\Asaas\PaymentGateway;

class CancelSubscription
{
    public function __construct(private PaymentGateway $gateway) {}

    public function execute(Workspace $workspace): void
    {
        $subscription = $workspace->subscription;

        if ($subscription === null || $subscription->canceled_at !== null) {
            return;
        }

        if ($subscription->gateway_subscription_id !== null) {
            $this->gateway->cancelSubscription($subscription->gateway_subscription_id);
        }

        $subscription->update(['canceled_at' => now()]);
    }
}
