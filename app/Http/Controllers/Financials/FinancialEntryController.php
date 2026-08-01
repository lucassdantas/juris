<?php

namespace App\Http\Controllers\Financials;

use App\Actions\Financials\CreateFinancialEntry;
use App\Actions\Financials\DeleteFinancialEntry;
use App\Actions\Financials\UpdateFinancialEntry;
use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Financials\StoreFinancialEntryRequest;
use App\Http\Requests\Financials\UpdateFinancialEntryRequest;
use App\Http\Resources\FinancialEntryResource;
use App\Models\FinancialEntry;
use App\Models\LegalCase;
use App\Models\Person;
use App\Queries\MonthlyFinancialSummary;
use App\Support\Deadlines\LegalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinancialEntryController extends Controller
{
    public function index(Request $request, MonthlyFinancialSummary $summary): Response
    {
        $this->authorize('viewAny', FinancialEntry::class);

        [$year, $month] = $this->resolveMonth($request);

        $type = $request->string('tipo')->value();
        $situation = $request->string('situacao')->value();
        $caseUuid = $request->string('processo')->value();
        $personUuid = $request->string('cliente')->value();

        $entries = FinancialEntry::query()
            ->with(['installments', 'legalCase', 'person', 'createdBy'])
            ->whereHas('installments', fn (Builder $q) => $q->whereYear('due_date', $year)->whereMonth('due_date', $month))
            ->when($type !== '', fn (Builder $q) => $q->where('type', $type))
            ->when($caseUuid !== '', fn (Builder $q) => $q->whereHas('legalCase', fn (Builder $q2) => $q2->where('uuid', $caseUuid)))
            ->when($personUuid !== '', fn (Builder $q) => $q->whereHas('person', fn (Builder $q2) => $q2->where('uuid', $personUuid)))
            ->when($situation !== '', fn (Builder $q) => match ($situation) {
                'paid' => $q->whereHas('installments', fn (Builder $q2) => $q2->whereNotNull('paid_at')),
                'open' => $q->whereHas('installments', fn (Builder $q2) => $q2->whereNull('paid_at')->where('due_date', '>=', now(LegalTime::TIMEZONE)->toDateString())),
                'overdue' => $q->whereHas('installments', fn (Builder $q2) => $q2->whereNull('paid_at')->where('due_date', '<', now(LegalTime::TIMEZONE)->toDateString())),
                default => $q,
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('financials/index', [
            'summary' => $summary->forMonth($year, $month),
            'entries' => FinancialEntryResource::collection($entries),
            'year' => $year,
            'month' => $month,
            'filters' => ['tipo' => $type, 'situacao' => $situation, 'processo' => $caseUuid, 'cliente' => $personUuid],
            'options' => $this->formOptions(),
            'can_manage' => in_array($request->user()->role, [UserRole::Admin, UserRole::Lawyer], true),
        ]);
    }

    public function store(StoreFinancialEntryRequest $request, CreateFinancialEntry $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Lançamento registrado.');
    }

    public function update(UpdateFinancialEntryRequest $request, FinancialEntry $financial_entry, UpdateFinancialEntry $action): RedirectResponse
    {
        $action->execute($financial_entry, $request->validated());

        return back()->with('success', 'Lançamento atualizado.');
    }

    public function destroy(FinancialEntry $financial_entry, DeleteFinancialEntry $action): RedirectResponse
    {
        $this->authorize('delete', $financial_entry);

        $action->execute($financial_entry);

        return back()->with('success', 'Lançamento removido.');
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveMonth(Request $request): array
    {
        $now = CarbonImmutable::now(LegalTime::TIMEZONE);
        $year = $request->integer('ano', $now->year);
        $month = $request->integer('mes', $now->month);

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return [$now->year, $now->month];
        }

        return [$year, $month];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => FinancialEntryType::options(),
            'cases' => LegalCase::query()
                ->orderBy('title')
                ->get(['id', 'uuid', 'title'])
                ->map(fn (LegalCase $case) => ['id' => $case->id, 'uuid' => $case->uuid, 'title' => $case->title]),
            'people' => Person::query()
                ->orderBy('name')
                ->get(['id', 'uuid', 'name', 'display_name'])
                ->map(fn (Person $person) => ['id' => $person->id, 'uuid' => $person->uuid, 'name' => $person->shortName()]),
        ];
    }
}
