<?php

use App\Enums\TeamMemberStatus;
use App\Support\Team\TeamMemberStatusCalculator;
use Carbon\CarbonImmutable;

test('no linked user is sem acesso — the free "responsável" correspondent', function () {
    expect(TeamMemberStatusCalculator::statusFor(false, null, null))->toBe(TeamMemberStatus::SemAcesso);
});

test('a linked user who never accepted the invite is pendente', function () {
    expect(TeamMemberStatusCalculator::statusFor(true, null, null))->toBe(TeamMemberStatus::Pendente);
});

test('a linked user who accepted the invite and was never deactivated is ativo', function () {
    expect(TeamMemberStatusCalculator::statusFor(true, CarbonImmutable::now(), null))->toBe(TeamMemberStatus::Ativo);
});

test('deactivated wins over ativo', function () {
    expect(TeamMemberStatusCalculator::statusFor(true, CarbonImmutable::now(), CarbonImmutable::now()))
        ->toBe(TeamMemberStatus::Desativado);
});

test('deactivated wins even if the invite was never accepted — revoking access before day one still reads as desativado', function () {
    expect(TeamMemberStatusCalculator::statusFor(true, null, CarbonImmutable::now()))->toBe(TeamMemberStatus::Desativado);
});

test('no linked user overrides everything — sem acesso ignores stray timestamps', function () {
    // Defence in depth: if a caller somehow has timestamps without a user,
    // "sem acesso" still wins, matching the invariant that user_id is the
    // ground truth for whether access exists at all.
    expect(TeamMemberStatusCalculator::statusFor(false, CarbonImmutable::now(), CarbonImmutable::now()))
        ->toBe(TeamMemberStatus::SemAcesso);
});
