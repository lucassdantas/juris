<?php

use App\Enums\PaymentStatus;

test('every status has a pt-BR label', function () {
    foreach (PaymentStatus::cases() as $status) {
        expect($status->label())->toBeString()->not->toBeEmpty();
    }
});

test('labels read as the three states the financeiro dashboard shows', function () {
    expect(PaymentStatus::Open->label())->toBe('Em aberto')
        ->and(PaymentStatus::Paid->label())->toBe('Pago')
        ->and(PaymentStatus::Overdue->label())->toBe('Atrasado');
});
