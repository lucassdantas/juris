<?php

namespace App\Models;

use App\Enums\WorkspacePlan;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A assinatura de cobrança recorrente de um workspace no Asaas — no máximo
 * uma por workspace (trocar de plano atualiza esta linha, nunca cria outra).
 * `seats` é o fato local; SeatCounter recalcula o que deveria valer,
 * SyncSubscriptionSeats concilia os dois.
 */
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid;

    protected $fillable = [
        'plan',
        'seats',
        'gateway_customer_id',
        'gateway_subscription_id',
        'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'plan' => WorkspacePlan::class,
            'canceled_at' => 'datetime',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('due_date');
    }

    public function latestPayment(): ?SubscriptionPayment
    {
        return $this->payments()->first();
    }
}
