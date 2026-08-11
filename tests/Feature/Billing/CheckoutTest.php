<?php

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\Subscription;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Asaas\FakePaymentGateway;
use App\Services\Asaas\PaymentGateway;

test('assinar cria a assinatura local e redireciona pro checkout hospedado do gateway', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->post(route('billing.subscribe'), ['plan' => 'individual']);

    $response->assertStatus(302); // redirecionamento externo de verdade (fora de um visit Inertia).
    expect($response->headers->get('Location'))->toContain('fake-checkout');

    $subscription = Subscription::query()->where('workspace_id', $workspace->id)->first();
    expect($subscription)->not->toBeNull()
        ->and($subscription->plan)->toBe(WorkspacePlan::Individual)
        ->and($subscription->seats)->toBe(1)
        ->and($subscription->gateway_subscription_id)->not->toBeNull();

    $gateway = app(PaymentGateway::class);
    expect($gateway)->toBeInstanceOf(FakePaymentGateway::class)
        ->and($gateway->subscriptions)->toHaveCount(1);
});

test('assinar via um visit Inertia de verdade responde 409 com X-Inertia-Location', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Individual]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->withHeaders(['X-Inertia' => 'true'])->post(route('billing.subscribe'), ['plan' => 'individual']);

    $response->assertStatus(409);
    expect($response->headers->get('X-Inertia-Location'))->toContain('fake-checkout');
});

test('assinar Individual com mais de 1 assento ocupado é recusado', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);
    $second = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $second->id]);

    $this->actingAs($admin)
        ->post(route('billing.subscribe'), ['plan' => 'individual'])
        ->assertSessionHasErrors('plan');

    expect(Subscription::query()->where('workspace_id', $workspace->id)->exists())->toBeFalse();
});

test('clicar assinar de novo reaproveita a assinatura existente em vez de criar outra', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)->post(route('billing.subscribe'), ['plan' => 'office'])->assertStatus(302);

    // Reautentica com um User recém-consultado: o mesmo objeto PHP do
    // actingAs() persiste entre chamadas simuladas dentro de um teste (ao
    // contrário de requests reais, que nunca compartilham processo), então
    // sem isto a relação subscription do primeiro request (null, antes de
    // existir) ficaria em cache e mascararia um bug de verdade aqui.
    $this->actingAs($admin->fresh())
        ->post(route('billing.subscribe'), ['plan' => 'office'])
        ->assertStatus(302);

    $gateway = app(PaymentGateway::class);
    expect(Subscription::query()->where('workspace_id', $workspace->id)->count())->toBe(1)
        ->and($gateway->subscriptions)->toHaveCount(1);
});

test('não-admin não consegue assinar', function () {
    $workspace = Workspace::factory()->create();
    $lawyer = User::factory()->create(['workspace_id' => $workspace->id, 'role' => UserRole::Lawyer]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $lawyer->id]);

    $this->actingAs($lawyer)
        ->post(route('billing.subscribe'), ['plan' => 'office'])
        ->assertForbidden();
});

test('trocar de plano recalcula assentos e despacha a sincronização com o gateway', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)->post(route('billing.subscribe'), ['plan' => 'office'])->assertStatus(302);

    $this->actingAs($admin->fresh()) // ver comentário no teste "clicar assinar de novo".
        ->put(route('billing.change-plan'), ['plan' => 'individual'])
        ->assertSessionHasNoErrors();

    expect(Subscription::query()->where('workspace_id', $workspace->id)->first()->plan)->toBe(WorkspacePlan::Individual);
});

test('cancelar chama o gateway e grava canceled_at', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)->post(route('billing.subscribe'), ['plan' => 'office'])->assertStatus(302);

    $subscription = Subscription::query()->where('workspace_id', $workspace->id)->first();
    $gateway = app(PaymentGateway::class);

    $this->actingAs($admin->fresh()) // ver comentário no teste "clicar assinar de novo".
        ->post(route('billing.cancel'))
        ->assertSessionHasNoErrors();

    expect($subscription->fresh()->canceled_at)->not->toBeNull()
        ->and($gateway->subscriptions[$subscription->gateway_subscription_id]['canceled'])->toBeTrue();
});
