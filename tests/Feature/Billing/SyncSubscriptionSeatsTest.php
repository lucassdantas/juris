<?php

use App\Actions\Billing\SyncSubscriptionSeats;
use App\Jobs\SyncSubscriptionSeatsWithGateway;
use App\Models\Subscription;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Asaas\FakePaymentGateway;
use App\Services\Asaas\PaymentGateway;
use Illuminate\Support\Facades\Bus;

test('sem assinatura, não faz nada', function () {
    Bus::fake();

    $workspace = Workspace::factory()->create();
    User::factory()->create(['workspace_id' => $workspace->id]);

    app(SyncSubscriptionSeats::class)->execute($workspace);

    Bus::assertNothingDispatched();
});

test('com assinatura ainda sem checkout, atualiza o fato local — quem decide não chamar o gateway é o job', function () {
    Bus::fake();

    $workspace = Workspace::factory()->create();
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);
    $subscription = Subscription::factory()->recycle($workspace)->pendingCheckout()->seats(0)->create();

    app(SyncSubscriptionSeats::class)->execute($workspace);

    expect($subscription->fresh()->seats)->toBe(1);
});

test('assinatura sem checkout: o job despachado não chama o gateway ao rodar', function () {
    $workspace = Workspace::factory()->create();
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);
    $subscription = Subscription::factory()->recycle($workspace)->pendingCheckout()->seats(0)->create();

    app(SyncSubscriptionSeats::class)->execute($workspace);

    // Sem Bus::fake aqui — QUEUE_CONNECTION=sync em teste, o job já rodou de
    // verdade. Se ele tivesse tentado chamar o gateway sem
    // gateway_subscription_id, o Fake teria uma assinatura fantasma.
    $gateway = app(PaymentGateway::class);
    expect($gateway)->toBeInstanceOf(FakePaymentGateway::class)
        ->and($gateway->subscriptions)->toBeEmpty();
});

test('com assinatura já checkada, despacha o job de sincronização depois do commit', function () {
    Bus::fake();

    $workspace = Workspace::factory()->create();
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);
    $secondAdmin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $secondAdmin->id]);
    $subscription = Subscription::factory()->recycle($workspace)->seats(1)->create();

    app(SyncSubscriptionSeats::class)->execute($workspace);

    expect($subscription->fresh()->seats)->toBe(2);

    Bus::assertDispatched(SyncSubscriptionSeatsWithGateway::class, fn ($job) => $job->subscription->is($subscription));
});

test('assentos iguais não gera nenhum trabalho', function () {
    Bus::fake();

    $workspace = Workspace::factory()->create();
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);
    Subscription::factory()->recycle($workspace)->seats(1)->create();

    app(SyncSubscriptionSeats::class)->execute($workspace);

    Bus::assertNothingDispatched();
});
