<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log de idempotência dos webhooks do Asaas — não é dado de tenant (o
 * workspace só se conhece depois de decodificar o payload), por isso não usa
 * BelongsToWorkspace. AsaasWebhookController grava aqui antes de processar
 * qualquer efeito; uma entrega repetida bate no `idempotency_key` único e é
 * ignorada.
 */
class BillingWebhookEvent extends Model
{
    protected $fillable = [
        'idempotency_key',
        'event_type',
        'payload',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
