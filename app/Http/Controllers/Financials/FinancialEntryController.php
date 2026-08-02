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
use App\Queries\FinancialEntryFilter;
use App\Queries\MonthlyFinancialSummary;
use App\Support\Deadlines\LegalTime;
use App\Support\Financials\CsvExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialEntryController extends Controller
{
    public function index(Request $request, MonthlyFinancialSummary $summary): Response
    {
        $this->authorize('viewAny', FinancialEntry::class);

        [$year, $month] = $this->resolveMonth($request);
        $filters = $this->filtersFromRequest($request, $year, $month);

        $entries = FinancialEntryFilter::apply(
            FinancialEntry::query()->with(['installments', 'legalCase', 'person', 'createdBy']),
            $filters,
        )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('financials/index', [
            'summary' => $summary->forMonth($year, $month),
            'entries' => FinancialEntryResource::collection($entries),
            'year' => $year,
            'month' => $month,
            'filters' => [
                'tipo' => $filters['type'],
                'situacao' => $filters['situation'],
                'processo' => $filters['case_uuid'],
                'cliente' => $filters['person_uuid'],
            ],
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
     * The same filters as the screen, streamed straight to the response —
     * never written to disk, so there is no second file-download path to
     * protect the way documents' rota autenticada already has to be.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', FinancialEntry::class);

        [$year, $month] = $this->resolveMonth($request);
        $filters = $this->filtersFromRequest($request, $year, $month);

        $entries = FinancialEntryFilter::apply(
            FinancialEntry::query()->with(['installments', 'legalCase', 'person']),
            $filters,
        )->latest()->get();

        $filename = sprintf('financeiro-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($entries) {
            echo CsvExport::bom();
            echo CsvExport::line(['Processo', 'Cliente', 'Tipo', 'Parcela', 'Vencimento', 'Valor', 'Pago em', 'Situação']);

            foreach ($entries as $entry) {
                $process = $entry->legalCase?->cnjFormatted() ?? $entry->legalCase?->title ?? '';
                $client = $entry->person?->shortName() ?? '';
                $total = $entry->installments->count();

                foreach ($entry->installments as $installment) {
                    echo CsvExport::line([
                        $process,
                        $client,
                        $entry->type->label(),
                        "{$installment->number}/{$total}",
                        $installment->due_date->format('d/m/Y'),
                        number_format($installment->amount_cents / 100, 2, ',', '.'),
                        $installment->paid_at?->format('d/m/Y') ?? '',
                        $installment->status()->label(),
                    ]);
                }
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
     * @return array{type: string, situation: string, case_uuid: string, person_uuid: string, year: int, month: int}
     */
    private function filtersFromRequest(Request $request, int $year, int $month): array
    {
        return [
            'type' => $request->string('tipo')->value(),
            'situation' => $request->string('situacao')->value(),
            'case_uuid' => $request->string('processo')->value(),
            'person_uuid' => $request->string('cliente')->value(),
            'year' => $year,
            'month' => $month,
        ];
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
