<?php

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\User;
use Carbon\CarbonImmutable;

function installmentFor(User $user, int $amountCents = 10000): FinancialInstallment
{
    $entry = FinancialEntry::factory()->recycle($user->workspace)->standalone()->create();

    return FinancialInstallment::factory()
        ->for($entry, 'entry')
        ->recycle($user->workspace)
        ->amount($amountCents)
        ->create();
}

test('registering a baixa marks the installment paid at the full contracted amount by default', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $installment = installmentFor($lawyer, 10000);

    $this->actingAs($lawyer)
        ->post(route('financials.installments.pay', $installment), [])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $installment->refresh();

    expect($installment->paid_at)->not->toBeNull()
        ->and($installment->paid_amount_cents)->toBe(10000)
        ->and($installment->paid_by)->toBe($lawyer->id)
        ->and($installment->status())->toBe(PaymentStatus::Paid);
});

test('a baixa can carry a different paid amount (juros or desconto) without touching what was contracted', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $installment = installmentFor($lawyer, 10000);

    $this->actingAs($lawyer)->post(route('financials.installments.pay', $installment), [
        'paid_at' => '2026-08-05',
        'paid_amount_cents' => 10500, // paid with juros de mora
    ]);

    $installment->refresh();

    expect($installment->amount_cents)->toBe(10000) // unchanged
        ->and($installment->paid_amount_cents)->toBe(10500)
        ->and($installment->paid_at->toDateString())->toBe('2026-08-05');
});

test('undoing a baixa clears the payment and the status reflects the due date again', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $installment = installmentFor($lawyer);
    $installment->update(['paid_at' => now(), 'paid_amount_cents' => $installment->amount_cents, 'paid_by' => $lawyer->id]);

    $this->actingAs($lawyer)
        ->post(route('financials.installments.undo', $installment))
        ->assertRedirect();

    $installment->refresh();

    expect($installment->paid_at)->toBeNull()
        ->and($installment->paid_amount_cents)->toBeNull()
        ->and($installment->paid_by)->toBeNull();
});

test('an installment becomes overdue on its own at the date boundary, no job required', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $installment = installmentFor($lawyer);
    $installment->update(['due_date' => '2026-07-25']);

    $this->travelTo(CarbonImmutable::parse('2026-07-25 23:00:00', 'America/Sao_Paulo'));
    expect($installment->fresh()->status())->toBe(PaymentStatus::Open);

    $this->travelTo(CarbonImmutable::parse('2026-07-26 00:30:00', 'America/Sao_Paulo'));
    expect($installment->fresh()->status())->toBe(PaymentStatus::Overdue);
});

test('an assistant cannot register or undo a baixa', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $installment = installmentFor($assistant);

    $this->actingAs($assistant)
        ->post(route('financials.installments.pay', $installment), [])
        ->assertForbidden();

    expect($installment->fresh()->paid_at)->toBeNull();

    $installment->update(['paid_at' => now(), 'paid_amount_cents' => $installment->amount_cents]);

    $this->actingAs($assistant)
        ->post(route('financials.installments.undo', $installment))
        ->assertForbidden();

    expect($installment->fresh()->paid_at)->not->toBeNull();
});

test('cannot reach an installment from another workspace', function () {
    $mine = User::factory()->create(['role' => UserRole::Lawyer]);
    $theirs = User::factory()->create(['role' => UserRole::Lawyer]);

    $foreign = installmentFor($theirs);

    $this->actingAs($mine)
        ->post(route('financials.installments.pay', $foreign), [])
        ->assertNotFound();

    expect($foreign->fresh()->paid_at)->toBeNull();
});

test('registering a baixa is audited', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);
    $installment = installmentFor($lawyer);

    $this->actingAs($lawyer)->post(route('financials.installments.pay', $installment), []);

    $audit = AuditLog::query()->where('action', 'financial_installment.updated')->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->new_values)->toHaveKey('paid_at');
});
