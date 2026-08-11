<?php

namespace App\Services\Asaas;

/**
 * O que StartSubscriptionCheckout precisa gravar depois de criar a
 * assinatura no gateway.
 */
final readonly class SubscriptionCreated
{
    public function __construct(
        public string $subscriptionId,
        public ?string $checkoutUrl,
    ) {}
}
