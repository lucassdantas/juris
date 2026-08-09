<?php

namespace App\Http\Controllers\LegalCases;

use App\Actions\LegalCases\ArchiveLegalCase;
use App\Actions\LegalCases\CreateLegalCase;
use App\Actions\LegalCases\UpdateLegalCase;
use App\Enums\CaseArea;
use App\Enums\CasePartyRole;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\LegalCases\StoreLegalCaseRequest;
use App\Http\Requests\LegalCases\UpdateLegalCaseRequest;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\FinancialEntryResource;
use App\Http\Resources\LegalCaseListResource;
use App\Http\Resources\LegalCaseResource;
use App\Http\Resources\PersonResource;
use App\Http\Resources\TeamMemberResource;
use App\Models\Document;
use App\Models\FinancialEntry;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\TeamMember;
use App\Support\Calendar\EventFormOptions;
use App\Support\Documents\AllowedUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LegalCaseController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LegalCase::class);

        $search = $request->string('busca')->trim()->value();

        $legalCases = LegalCase::query()
            ->with(['client', 'responsible', 'nextDeadline'])
            ->search($search)
            ->filter($request->only(['status', 'area', 'phase', 'responsible_id']))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('cases/index', [
            'cases' => LegalCaseListResource::collection($legalCases),
            'filters' => $request->only(['busca', 'status', 'area', 'phase', 'responsible_id']),
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StoreLegalCaseRequest $request, CreateLegalCase $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Processo cadastrado.');
    }

    public function show(Request $request, LegalCase $legal_case): Response
    {
        $this->authorize('view', $legal_case);

        $legal_case->load(['client', 'responsible', 'parties.person', 'nextDeadline', 'movements' => function ($query) {
            $query->orderByDesc('occurred_on');
        }, 'events' => function ($query) {
            $query->with('assignedTo')->orderBy('starts_at');
        }]);

        $documents = Document::query()
            ->with(['currentVersion', 'versions'])
            ->where('legal_case_id', $legal_case->id)
            ->latest()
            ->get();

        $financialEntries = FinancialEntry::query()
            ->with('installments')
            ->where('legal_case_id', $legal_case->id)
            ->latest()
            ->get();

        return Inertia::render('cases/show', [
            'legalCase' => new LegalCaseResource($legal_case),
            'options' => $this->formOptions(),
            'eventOptions' => EventFormOptions::build(),
            'documents' => DocumentResource::collection($documents),
            'upload' => [
                'extensions' => AllowedUploads::extensions(),
                'max_kilobytes' => AllowedUploads::MAX_KILOBYTES,
            ],
            'financialEntries' => FinancialEntryResource::collection($financialEntries),
            'financialOptions' => [
                'types' => FinancialEntryType::options(),
                'cases' => [],
                'people' => Person::query()
                    ->orderBy('name')
                    ->get(['id', 'uuid', 'name', 'display_name'])
                    ->map(fn (Person $person) => ['id' => $person->id, 'uuid' => $person->uuid, 'name' => $person->shortName()]),
            ],
            'can_manage_financials' => in_array($request->user()->role, [UserRole::Admin, UserRole::Lawyer], true),
        ]);
    }

    public function update(UpdateLegalCaseRequest $request, LegalCase $legal_case, UpdateLegalCase $action): RedirectResponse
    {
        $action->execute($legal_case, $request->validated());

        return back()->with('success', 'Processo atualizado.');
    }

    public function destroy(LegalCase $legal_case, ArchiveLegalCase $action): RedirectResponse
    {
        $this->authorize('archive', $legal_case);

        $action->execute($legal_case);

        return redirect()->route('cases.index')->with('success', 'Processo arquivado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'statuses' => collect(CaseStatus::cases())->map(fn (CaseStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'phases' => collect(CasePhase::cases())->map(fn (CasePhase $p) => ['value' => $p->value, 'label' => $p->label()]),
            'areas' => collect(CaseArea::cases())->map(fn (CaseArea $a) => ['value' => $a->value, 'label' => $a->label()]),
            'clients' => PersonResource::collection(Person::query()->orderBy('name')->get()),
            'team_members' => TeamMemberResource::collection(TeamMember::query()->with('user')->orderBy('name')->get()),
            'party_roles' => collect(CasePartyRole::cases())->map(fn (CasePartyRole $r) => ['value' => $r->value, 'label' => $r->label()]),
        ];
    }
}
