<?php

use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;

test('a página mostra plano, assentos, status e histórico de pagamentos', function () {
    $workspace = Workspace::factory()->create(['plan' => WorkspacePlan::Office, 'is_founding_partner' => true]);
    $admin = User::factory()->create(['workspace_id' => $workspace->id]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $admin->id]);

    $subscription = Subscription::factory()->recycle($workspace)->plan(WorkspacePlan::Office)->seats(1)->create();
    SubscriptionPayment::factory()->recycle($workspace)->for($subscription, 'subscription')->confirmed()->create();

    $this->actingAs($admin)
        ->get(route('billing.show'))
        ->assertOk()
        ->assertInertia(
            fn ($page) => $page
                ->component('billing/index')
                ->where('status', 'founding_partner')
                ->where('seats_used', 1)
                ->where('can_manage', true)
                ->has('payments', 1)
        );
});

test('advogado sem gerência vê a página mas can_manage é falso', function () {
    $workspace = Workspace::factory()->create();
    $lawyer = User::factory()->create(['workspace_id' => $workspace->id, 'role' => UserRole::Lawyer]);
    TeamMember::factory()->recycle($workspace)->create(['user_id' => $lawyer->id]);

    $this->actingAs($lawyer)
        ->get(route('billing.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can_manage', false));
});

test('isolamento de tenant: histórico de pagamentos de outro workspace nunca aparece', function () {
    $mine = User::factory()->create();
    TeamMember::factory()->recycle($mine->workspace)->create(['user_id' => $mine->id]);

    $theirs = User::factory()->create();
    $theirSubscription = Subscription::factory()->recycle($theirs->workspace)->create();
    SubscriptionPayment::factory()->recycle($theirs->workspace)->for($theirSubscription, 'subscription')->create();

    $this->actingAs($mine)
        ->get(route('billing.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('payments', 0));
});
