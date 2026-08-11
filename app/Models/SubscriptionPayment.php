<?php

namespace App\Models;

use App\Enums\SubscriptionPaymentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\ValueObjects\Money;
use Database\Factories\SubscriptionPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma cobrança individual da assinatura, espelhando o que o Asaas relata via
 * webhook. `gateway_payment_id` é a chave de idempotência: o
 * AsaasWebhookController sempre faz updateOrCreate por ela, nunca insere às
 * cegas.
 */
class SubscriptionPayment extends Model
{
    /** @use HasFactory<SubscriptionPaymentFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid;

    protected $fillable = [
        'subscription_id',
        'gateway_payment_id',
        'status',
        'amount_cents',
        'due_date',
        'paid_at',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionPaymentStatus::class,
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function amount(): Money
    {
        return Money::fromCents($this->amount_cents);
    }
}
