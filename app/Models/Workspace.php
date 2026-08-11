<?php

namespace App\Models;

use App\Enums\WorkspaceBillingStatus;
use App\Enums\WorkspacePlan;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Billing\WorkspaceBillingStatusCalculator;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use Auditable, HasFactory, HasPublicUuid;

    protected $fillable = [
        'name',
        'plan',
        'trial_ends_at',
        'is_founding_partner',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'plan' => WorkspacePlan::class,
            'trial_ends_at' => 'datetime',
            'is_founding_partner' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Sem acesso vs. leitura vs. escrita travada — nunca gravado, ver
     * WorkspaceBillingStatusCalculator.
     */
    public function billingStatus(): WorkspaceBillingStatus
    {
        $subscription = $this->subscription;

        return WorkspaceBillingStatusCalculator::statusFor(
            isFoundingPartner: $this->is_founding_partner,
            trialEndsAt: $this->trial_ends_at,
            subscriptionCanceledAt: $subscription?->canceled_at,
            latestPaymentStatus: $subscription?->latestPayment()?->status,
            now: now(),
        );
    }
}
