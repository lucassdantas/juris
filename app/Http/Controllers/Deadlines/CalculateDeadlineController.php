<?php

namespace App\Http\Controllers\Deadlines;

use App\Enums\DeadlineStartRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Deadlines\CalculateDeadlineRequest;
use App\Support\Deadlines\LegalTime;
use App\Support\Deadlines\WorkspaceHolidayProvider;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Turns "N dias úteis a partir de X" into a date, using the national calendar
 * plus THIS workspace's own holidays.
 *
 * It only calculates — nothing is persisted. The answer goes back to the event
 * form as a suggestion the lawyer confirms, together with the reasoning
 * (publicação, início da contagem, dias pulados) so he can check it.
 */
class CalculateDeadlineController extends Controller
{
    public function __invoke(CalculateDeadlineRequest $request, WorkspaceHolidayProvider $provider): JsonResponse
    {
        $data = $request->validated();

        $reference = CarbonImmutable::createFromFormat(
            'Y-m-d',
            $data['reference_date'],
            LegalTime::TIMEZONE,
        )->startOfDay();

        $rule = DeadlineStartRule::from($data['rule']);

        $computation = $provider
            ->calculatorFor($request->user()->workspace_id, $reference->year)
            ->compute($reference, (int) $data['days'], $rule, (bool) ($data['doubled'] ?? false));

        return response()->json([
            ...$computation->toArray(),
            'rule_label' => $rule->label(),
        ]);
    }
}
