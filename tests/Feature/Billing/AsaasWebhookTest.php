<?php

use App\Enums\SubscriptionPaymentStatus;
use App\Models\BillingWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Workspace;

beforeEach(function () {
    config(['billing.asaas.webhook_token' => 'segredo-do-webhook']);
});

function postWebhook(array $payload, ?string $token = 'segredo-do-webhook')
{
    return test()->postJson(route('webhooks.asaas'), $payload, array_filter([
        'asaas-access-token' => $token,
    ]));
}

function confirmedPaymentPayload(string $subscriptionId, string $paymentId = 'pay_1'): array
{
    return [
        'event' => 'PAYMENT_CONFIRMED',
        'payment' => [
            'id' => $paymentId,
            'subscription' => $subscriptionId,
            'value' => 149.00,
            'status' => 'CONFIRMED',
            'dueDate' => '2026-08-10',
            'paymentDate' => '2026-08-09',
        ],
    ];
}

test('token errado é recusado', function () {
    postWebhook(confirmedPaymentPayload('sub_1'), 'token-invalido')->assertStatus(401);
});

test('sem token nenhum é recusado', function () {
    postWebhook(confirmedPaymentPayload('sub_1'), null)->assertStatus(401);
});

test('confirma o pagamento e reflete no status do workspace', function () {
    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->subDay()]);
    $subscription = Subscription::factory()->recycle($workspace)->create(['gateway_subscription_id' => 'sub_1']);

    postWebhook(confirmedPaymentPayload('sub_1'))->assertNoContent();

    $payment = SubscriptionPayment::query()->where('gateway_payment_id', 'pay_1')->first();
    expect($payment)->not->toBeNull()
        ->and($payment->status)->toBe(SubscriptionPaymentStatus::Confirmed)
        ->and($payment->workspace_id)->toBe($workspace->id)
        ->and($payment->amount_cents)->toBe(14900)
        ->and($workspace->fresh()->billingStatus()->value)->toBe('active');
});

test('reentrega do mesmo webhook não duplica nem reprocessa', function () {
    $workspace = Workspace::factory()->create();
    Subscription::factory()->recycle($workspace)->create(['gateway_subscription_id' => 'sub_1']);

    $payload = confirmedPaymentPayload('sub_1');

    postWebhook($payload)->assertNoContent();
    postWebhook($payload)->assertNoContent();

    expect(SubscriptionPayment::query()->where('gateway_payment_id', 'pay_1')->count())->toBe(1)
        ->and(BillingWebhookEvent::query()->count())->toBe(1);
});

test('assinatura desconhecida não quebra, só ignora', function () {
    postWebhook(confirmedPaymentPayload('sub_desconhecida'))->assertNoContent();

    expect(SubscriptionPayment::query()->count())->toBe(0);
});

test('pagamento atrasado trava a escrita do workspace', function () {
    config(['billing.enabled' => true]);

    $workspace = Workspace::factory()->create(['trial_ends_at' => now()->addDays(10)]);
    Subscription::factory()->recycle($workspace)->create(['gateway_subscription_id' => 'sub_1']);

    postWebhook([
        'event' => 'PAYMENT_OVERDUE',
        'payment' => [
            'id' => 'pay_overdue',
            'subscription' => 'sub_1',
            'value' => 149.00,
            'status' => 'OVERDUE',
            'dueDate' => '2026-07-10',
        ],
    ])->assertNoContent();

    expect($workspace->fresh()->billingStatus()->locksWrite())->toBeTrue();
});

test('atualização do mesmo pagamento (status novo) faz update, não cria outra linha', function () {
    $workspace = Workspace::factory()->create();
    Subscription::factory()->recycle($workspace)->create(['gateway_subscription_id' => 'sub_1']);

    postWebhook([
        'event' => 'PAYMENT_CREATED',
        'payment' => ['id' => 'pay_1', 'subscription' => 'sub_1', 'value' => 149.00, 'status' => 'PENDING', 'dueDate' => '2026-08-10'],
    ])->assertNoContent();

    postWebhook(confirmedPaymentPayload('sub_1'))->assertNoContent();

    $payments = SubscriptionPayment::query()->where('gateway_payment_id', 'pay_1')->get();
    expect($payments)->toHaveCount(1)
        ->and($payments->first()->status)->toBe(SubscriptionPaymentStatus::Confirmed);
});
