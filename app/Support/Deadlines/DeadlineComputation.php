<?php

namespace App\Support\Deadlines;

use App\Enums\DeadlineStartRule;
use Carbon\CarbonImmutable;

/**
 * The full reasoning of a business-day count, not just the answer.
 *
 * The intermediate dates and the list of skipped days exist so the lawyer can
 * AUDIT the result on screen instead of trusting it. A calculated deadline is a
 * suggestion he confirms — the safety net against a wrong holiday table is that
 * the wrong day is visible, not that we promise there isn't one.
 *
 * @phpstan-type SkippedDay array{date: string, reason: string}
 */
final readonly class DeadlineComputation
{
    /**
     * @param  list<array{date: string, reason: string}>  $skipped
     */
    public function __construct(
        public CarbonImmutable $reference,
        public DeadlineStartRule $rule,
        public CarbonImmutable $publicationDate,
        public CarbonImmutable $countingStartsOn,
        public CarbonImmutable $dueOn,
        public int $requestedDays,
        public int $effectiveDays,
        public bool $doubled,
        public array $skipped,
    ) {}

    /**
     * Shape consumed by the deadline wizard in the event form.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'reference' => $this->reference->toDateString(),
            'rule' => $this->rule->value,
            'publication_date' => $this->publicationDate->toDateString(),
            'counting_starts_on' => $this->countingStartsOn->toDateString(),
            'due_on' => $this->dueOn->toDateString(),
            'requested_days' => $this->requestedDays,
            'effective_days' => $this->effectiveDays,
            'doubled' => $this->doubled,
            'skipped' => $this->skipped,
        ];
    }
}
