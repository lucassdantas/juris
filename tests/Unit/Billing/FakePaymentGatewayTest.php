<?php

use App\Enums\WorkspacePlan;
use App\Services\Asaas\FakePaymentGateway;
use App\ValueObjects\Money;

test('cria cliente e assinatura, e devolve um link de checkout', function () {
    $gateway = new FakePaymentGateway;

    $customerId = $gateway->findOrCreateCustomer('workspace-uuid', 'Escritório Teste', 'contato@teste.dev');
    $created = $gateway->createSubscription($customerId, WorkspacePlan::Office, 2, Money::fromCents(29_800), 'workspace-uuid');

    expect($created->subscriptionId)->not->toBeEmpty()
        ->and($created->checkoutUrl)->toContain($created->subscriptionId)
        ->and($gateway->checkoutUrlFor($created->subscriptionId))->toBe($created->checkoutUrl);
});

test('atualizar assentos muda o valor guardado, sem criar outra assinatura', function () {
    $gateway = new FakePaymentGateway;
    $created = $gateway->createSubscription('cus_1', WorkspacePlan::Office, 2, Money::fromCents(29_800), 'workspace-uuid');

    $gateway->updateSubscriptionSeats($created->subscriptionId, 3, Money::fromCents(44_700));

    expect($gateway->subscriptions[$created->subscriptionId]['seats'])->toBe(3)
        ->and($gateway->subscriptions)->toHaveCount(1);
});

test('cancelar remove o link de checkout', function () {
    $gateway = new FakePaymentGateway;
    $created = $gateway->createSubscription('cus_1', WorkspacePlan::Individual, 1, Money::fromCents(8_900), 'workspace-uuid');

    $gateway->cancelSubscription($created->subscriptionId);

    expect($gateway->checkoutUrlFor($created->subscriptionId))->toBeNull();
});
