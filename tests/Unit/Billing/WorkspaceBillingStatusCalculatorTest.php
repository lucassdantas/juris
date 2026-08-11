<?php

use App\Enums\SubscriptionPaymentStatus;
use App\Enums\WorkspaceBillingStatus;
use App\Support\Billing\WorkspaceBillingStatusCalculator;
use Carbon\CarbonImmutable;

function billingStatusFor(
    bool $isFoundingPartner = false,
    ?CarbonImmutable $trialEndsAt = null,
    ?CarbonImmutable $canceledAt = null,
    ?SubscriptionPaymentStatus $latestPaymentStatus = null,
): WorkspaceBillingStatus {
    return WorkspaceBillingStatusCalculator::statusFor(
        $isFoundingPartner,
        $trialEndsAt,
        $canceledAt,
        $latestPaymentStatus,
        CarbonImmutable::parse('2026-08-10 10:00:00'),
    );
}

test('founding partner overrides everything', function () {
    expect(billingStatusFor(
        isFoundingPartner: true,
        trialEndsAt: CarbonImmutable::parse('2020-01-01'),
        canceledAt: CarbonImmutable::now(),
        latestPaymentStatus: SubscriptionPaymentStatus::Overdue,
    ))->toBe(WorkspaceBillingStatus::FoundingPartner);
});

test('trial still running with no confirmed payment is trialing', function () {
    expect(billingStatusFor(trialEndsAt: CarbonImmutable::parse('2026-08-20')))
        ->toBe(WorkspaceBillingStatus::Trialing);
});

test('trial in the past with no payment at all is trial expired', function () {
    expect(billingStatusFor(trialEndsAt: CarbonImmutable::parse('2026-08-01')))
        ->toBe(WorkspaceBillingStatus::TrialExpired);
});

test('no trial ever set (legacy workspace) with no payment is trial expired', function () {
    expect(billingStatusFor(trialEndsAt: null))->toBe(WorkspaceBillingStatus::TrialExpired);
});

test('confirmed payment is active, even past the trial deadline', function () {
    expect(billingStatusFor(
        trialEndsAt: CarbonImmutable::parse('2026-08-01'),
        latestPaymentStatus: SubscriptionPaymentStatus::Confirmed,
    ))->toBe(WorkspaceBillingStatus::Active);
});

test('overdue payment is past due even while the trial window would still be open', function () {
    expect(billingStatusFor(
        trialEndsAt: CarbonImmutable::parse('2026-08-20'),
        latestPaymentStatus: SubscriptionPaymentStatus::Overdue,
    ))->toBe(WorkspaceBillingStatus::PastDue);
});

test('refunded payment locks the same as overdue', function () {
    expect(billingStatusFor(latestPaymentStatus: SubscriptionPaymentStatus::Refunded))
        ->toBe(WorkspaceBillingStatus::PastDue);
});

test('canceled subscription wins over a confirmed past payment', function () {
    expect(billingStatusFor(
        canceledAt: CarbonImmutable::now(),
        latestPaymentStatus: SubscriptionPaymentStatus::Confirmed,
    ))->toBe(WorkspaceBillingStatus::Canceled);
});

test('locksWrite is true only for past due, trial expired and canceled', function () {
    expect(WorkspaceBillingStatus::FoundingPartner->locksWrite())->toBeFalse()
        ->and(WorkspaceBillingStatus::Trialing->locksWrite())->toBeFalse()
        ->and(WorkspaceBillingStatus::Active->locksWrite())->toBeFalse()
        ->and(WorkspaceBillingStatus::PastDue->locksWrite())->toBeTrue()
        ->and(WorkspaceBillingStatus::TrialExpired->locksWrite())->toBeTrue()
        ->and(WorkspaceBillingStatus::Canceled->locksWrite())->toBeTrue();
});
