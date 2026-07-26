<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Holidays\CreateHoliday;
use App\Actions\Holidays\DeleteHoliday;
use App\Enums\HolidayScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Holidays\StoreHolidayRequest;
use App\Models\Holiday;
use App\Support\Deadlines\LegalTime;
use App\Support\Deadlines\NationalHolidays;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The office's holiday calendar — the part of the business-day count that only
 * the lawyer can know (state, municipal, court portarias).
 *
 * The national holidays are shown alongside, read-only, so the screen is the
 * whole truth about which days the system will skip. Seeing them is how the
 * lawyer notices something missing before a deadline is calculated wrong.
 */
class HolidayController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Holiday::class);

        $year = $this->resolveYear($request);

        $own = Holiday::query()
            ->affectingYears($year, $year)
            ->orderBy('date')
            ->get()
            ->map(fn (Holiday $holiday) => [
                'uuid' => $holiday->uuid,
                'date' => $holiday->dateIn($year)?->toDateString(),
                'name' => $holiday->name,
                'scope' => $holiday->scope->value,
                'scope_label' => $holiday->scope->label(),
                'recurs_annually' => $holiday->recurs_annually,
            ])
            ->filter(fn (array $row) => $row['date'] !== null)
            ->sortBy('date')
            ->values();

        $national = collect(NationalHolidays::forYear($year))
            ->map(fn (string $name, string $date) => ['date' => $date, 'name' => $name])
            ->values();

        return Inertia::render('settings/holidays', [
            'year' => $year,
            'years' => $this->selectableYears(),
            'national' => $national,
            'holidays' => $own,
            'scopes' => HolidayScope::options(),
            'can_manage' => $request->user()->can('create', Holiday::class),
        ]);
    }

    public function store(StoreHolidayRequest $request, CreateHoliday $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Feriado cadastrado.');
    }

    public function destroy(Holiday $holiday, DeleteHoliday $action): RedirectResponse
    {
        $this->authorize('delete', $holiday);

        $action->execute($holiday);

        return back()->with('success', 'Feriado removido.');
    }

    private function resolveYear(Request $request): int
    {
        $current = CarbonImmutable::now(LegalTime::TIMEZONE)->year;
        $requested = $request->integer('ano');

        return in_array($requested, $this->selectableYears(), true) ? $requested : $current;
    }

    /**
     * @return list<int>
     */
    private function selectableYears(): array
    {
        $current = CarbonImmutable::now(LegalTime::TIMEZONE)->year;

        return range($current - 1, $current + 2);
    }
}
