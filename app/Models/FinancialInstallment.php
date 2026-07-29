<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Deadlines\LegalTime;
use App\Support\Financials\PaymentStatusCalculator;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Database\Factories\FinancialInstallmentFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Every centavo the office is owed or is paying, with a due date — even the
 * single installment of an à-vista lançamento. This is the one table the
 * monthly dashboard, the atraso count and the CSV export all scan.
 */
class FinancialInstallment extends Model
{
    /** @use HasFactory<FinancialInstallmentFactory> */
    use Auditable, BelongsToWorkspace, HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'financial_entry_id',
        'number',
        'due_date',
        'amount_cents',
        'paid_at',
        'paid_amount_cents',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Stored as a bare 'Y-m-d' string — same reasoning as Holiday::date():
     * the `date` cast writes a time component that Postgres truncates and
     * SQLite keeps, so the two engines would disagree on comparisons.
     */
    protected function dueDate(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => CarbonImmutable::parse($value)->startOfDay(),
            set: fn (mixed $value) => CarbonImmutable::parse($value)->toDateString(),
        );
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(FinancialEntry::class, 'financial_entry_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function amount(): Money
    {
        return Money::fromCents($this->amount_cents);
    }

    public function paidAmount(): ?Money
    {
        return $this->paid_amount_cents === null ? null : Money::fromCents($this->paid_amount_cents);
    }

    /**
     * Aberto/pago/atrasado, derived at the instant this is called — never a
     * stored column (PaymentStatusCalculator carries the full reasoning).
     */
    public function status(): PaymentStatus
    {
        return PaymentStatusCalculator::statusFor($this->due_date, $this->paid_at, CarbonImmutable::now(LegalTime::TIMEZONE));
    }
}
