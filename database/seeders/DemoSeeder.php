<?php

namespace Database\Seeders;

use App\Actions\Billing\StartSubscriptionCheckout;
use App\Actions\Deadlines\SendDailyDeadlineDigests;
use App\Actions\Documents\CreateDocument;
use App\Actions\Documents\StoreDocumentVersion;
use App\Actions\Financials\CreateFinancialEntry;
use App\Actions\Financials\RegisterPayment;
use App\Actions\Team\CreateTeamMember;
use App\Actions\Team\InviteTeamMember;
use App\Enums\CalendarEventType;
use App\Enums\CaseArea;
use App\Enums\CasePartyRole;
use App\Enums\CasePhase;
use App\Enums\FinancialEntryType;
use App\Enums\HolidayScope;
use App\Enums\PersonType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\CalendarEvent;
use App\Models\CaseMovement;
use App\Models\CaseParty;
use App\Models\Holiday;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\SubscriptionPayment;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Database\Factories\LegalCaseFactory;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Development scenario mirroring the redesign mockups (Costa & Lemos, the
 * Delta case, and so on) so screens can be judged with realistic data.
 *
 * Never run in production — see DatabaseSeeder.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Defence in depth: DatabaseSeeder already refuses to call this class in
        // production, but resetDocumentsDisk() deletes real files, so this class
        // guards itself too against `db:seed --class=DemoSeeder` run directly.
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder nunca roda em produção.');
        }

        $this->resetDocumentsDisk();

        $workspace = Workspace::query()->create([
            'name' => 'Costa & Lemos Advogados',
            'plan' => WorkspacePlan::Office,
            'is_founding_partner' => true,
        ]);

        $team = $this->createTeam($workspace);
        $marina = User::query()->where('workspace_id', $workspace->id)->where('name', 'Marina Costa')->sole();
        $this->createExtraTeamStates($marina);
        $this->createSubscription($workspace, $marina);
        $people = $this->createPeople($workspace);
        $cases = $this->createCases($workspace, $team, $people);
        $this->createEvents($workspace, $team, $cases);
        $this->createHolidays($workspace, $marina);
        $this->createDocuments($cases, $marina);
        $this->createFinancialEntries($cases, $people, $marina);

        // Seed the sino + digest so the bell already has content on first login.
        app(SendDailyDeadlineDigests::class)->execute();
    }

    /**
     * Each `migrate:fresh --seed` mints a fresh workspace UUID, so the previous
     * run's document folders would otherwise pile up as orphans forever. The
     * database was just recreated, so nothing points at what gets deleted here.
     */
    private function resetDocumentsDisk(): void
    {
        foreach (Storage::disk('documents')->directories() as $directory) {
            Storage::disk('documents')->deleteDirectory($directory);
        }
    }

    /**
     * @return array<string, TeamMember> keyed by user name
     */
    private function createTeam(Workspace $workspace): array
    {
        $members = [
            ['Marina Costa', 'marina@costalemos.adv.br', UserRole::Admin, 'OAB/RJ 145.230'],
            ['Paulo Lemos', 'paulo@costalemos.adv.br', UserRole::Lawyer, 'OAB/RJ 152.881'],
            ['Carla Nunes', 'carla@costalemos.adv.br', UserRole::Assistant, null],
        ];

        $team = [];

        foreach ($members as [$name, $email, $role, $oab]) {
            $user = User::query()->create([
                'workspace_id' => $workspace->id,
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'role' => $role,
                'oab_number' => $oab,
                'email_verified_at' => now(),
            ]);

            $teamMember = $this->withWorkspace(new TeamMember([
                'user_id' => $user->id,
                'name' => $name,
                'oab_number' => $oab,
                'email' => $email,
            ]), $workspace);
            $teamMember->save();

            $team[$name] = $teamMember;
        }

        return $team;
    }

    /**
     * Os três de createTeam() já cobrem "ativo". Aqui entram os outros dois
     * estados que a tela de Equipe (Fase 6) mostra: um correspondente
     * "responsável sem acesso" (grátis, sem login) e um convite ainda
     * pendente — através das Actions reais, mesmo caminho que o formulário
     * usa, para o cenário exercitar o código de verdade.
     */
    private function createExtraTeamStates(User $marina): void
    {
        Auth::login($marina);

        try {
            app(CreateTeamMember::class)->execute([
                'name' => 'Ricardo Fontes',
                'oab_number' => 'OAB/SP 88.410',
                'title' => 'Correspondente em São Paulo',
            ]);

            app(InviteTeamMember::class)->execute(null, [
                'name' => 'Juliana Prado',
                'email' => 'juliana@costalemos.adv.br',
                'role' => UserRole::Assistant->value,
            ], $marina);
        } finally {
            Auth::logout();
        }
    }

    /**
     * Assinatura Escritório em dia, pelo caminho real (StartSubscriptionCheckout,
     * FakePaymentGateway já que não há ASAAS_API_KEY em dev). O escritório é
     * founding partner, então nada trava mesmo sem isto — é só pra tela
     * "Plano e cobrança" não nascer vazia na demonstração.
     */
    private function createSubscription(Workspace $workspace, User $marina): void
    {
        Auth::login($marina);

        try {
            app(StartSubscriptionCheckout::class)->execute($workspace, WorkspacePlan::Office, $marina);
        } finally {
            Auth::logout();
        }

        $subscription = $workspace->subscription()->sole();

        SubscriptionPayment::factory()
            ->recycle($workspace)
            ->for($subscription, 'subscription')
            ->confirmed()
            ->create(['due_date' => $this->startOfThisMonth()]);
    }

    /**
     * @return array<string, Person> keyed by short display name
     */
    private function createPeople(Workspace $workspace): array
    {
        $people = [];

        $companies = [
            ['Construtora Delta S.A.', 'Delta', 'juridico@delta.com.br', '(21) 3232-1100', 'Sônia Prado — gerente jurídica'],
            ['M. Ribeiro Alimentos ME', 'M. Ribeiro', 'marcelo@mribeiro.com.br', '(21) 98811-2044', null],
            ['Transportadora Iguaçu Ltda.', 'Iguaçu', 'diretoria@tiguacu.com.br', '(24) 3355-7788', null],
        ];

        foreach ($companies as [$name, $display, $email, $phone, $contact]) {
            $person = $this->withWorkspace(new Person([
                'type' => PersonType::Company,
                'name' => $name,
                'display_name' => $display,
                'document' => PersonFactory::fakeCnpj(),
                'email' => $email,
                'phone' => $phone,
                'main_contact' => $contact,
            ]), $workspace);
            $person->save();

            $people[$display] = $person;
        }

        $individuals = [
            ['Ricardo Fontes', 'rfontes@icloud.com', '(21) 98123-4455'],
            ['Lúcia Andrade', 'lucia.andrade@gmail.com', '(21) 99674-8830'],
            ['Dra. Helena Sales', 'helena.sales@adv.br', '(21) 99123-7788'],
        ];

        foreach ($individuals as [$name, $email, $phone]) {
            $person = $this->withWorkspace(new Person([
                'type' => PersonType::Individual,
                'name' => $name,
                'document' => PersonFactory::fakeCpf(),
                'email' => $email,
                'phone' => $phone,
            ]), $workspace);
            $person->save();

            $people[$name] = $person;
        }

        // Espólio: a client without a document, proving the field is optional.
        $espolio = $this->withWorkspace(new Person([
            'type' => PersonType::Individual,
            'name' => 'Espólio de J. Andrade',
            'main_contact' => 'Lúcia Andrade (inventariante)',
        ]), $workspace);
        $espolio->save();
        $people['Espólio de J. Andrade'] = $espolio;

        return $people;
    }

    /**
     * @param  array<string, TeamMember>  $team
     * @param  array<string, Person>  $people
     * @return array<string, LegalCase>
     */
    private function createCases(Workspace $workspace, array $team, array $people): array
    {
        $delta = $this->createCase($workspace, [
            'title' => 'Construtora Delta S.A. — Revisão de contrato de obra',
            'cnj_number' => LegalCaseFactory::fakeCnj(),
            'status' => 'active',
            'phase' => CasePhase::Discovery,
            'area' => CaseArea::Civil,
            'court' => '7ª Vara Cível — TJRJ',
            'claim_amount_cents' => 18_500_000,
            'responsible_id' => $team['Marina Costa']->id,
            'client_id' => $people['Delta']->id,
        ]);
        $this->attachParty($workspace, $delta, $people['Delta'], CasePartyRole::Client, isClient: true);
        $this->attachParty($workspace, $delta, $people['Dra. Helena Sales'], CasePartyRole::OpposingCounsel);
        $this->addMovement($workspace, $delta, '-18 days', 'Petição inicial protocolada');
        $this->addMovement($workspace, $delta, '-5 days', 'Audiência de conciliação', 'Sem acordo entre as partes.');

        $ribeiro = $this->createCase($workspace, [
            'title' => 'M. Ribeiro Alimentos — Rescisão trabalhista',
            'cnj_number' => LegalCaseFactory::fakeCnj(),
            'status' => 'active',
            'phase' => CasePhase::Initial,
            'area' => CaseArea::Labor,
            'responsible_id' => $team['Paulo Lemos']->id,
            'client_id' => $people['M. Ribeiro']->id,
        ]);
        $this->attachParty($workspace, $ribeiro, $people['M. Ribeiro'], CasePartyRole::Client, isClient: true);
        $this->attachParty($workspace, $ribeiro, $people['Ricardo Fontes'], CasePartyRole::Plaintiff);
        $this->addMovement($workspace, $ribeiro, '-3 days', 'Contestação protocolada');

        $iguacu = $this->createCase($workspace, [
            'title' => 'Transportadora Iguaçu — Consultoria contratual',
            'cnj_number' => null,
            'status' => 'active',
            'phase' => CasePhase::PreLitigation,
            'area' => CaseArea::Civil,
            'responsible_id' => $team['Marina Costa']->id,
            'client_id' => $people['Iguaçu']->id,
        ]);
        $this->attachParty($workspace, $iguacu, $people['Iguaçu'], CasePartyRole::Client, isClient: true);

        return ['Delta' => $delta, 'Ribeiro' => $ribeiro, 'Iguaçu' => $iguacu];
    }

    /**
     * Agenda events chosen so the semáforo shows all three states on the case
     * list — Ribeiro red (overdue), Iguaçu amber (≤7d), Delta green (>7d) —
     * plus a fulfilled deadline (proves it drops out) and a standalone reminder.
     *
     * @param  array<string, TeamMember>  $team
     * @param  array<string, LegalCase>  $cases
     */
    private function createEvents(Workspace $workspace, array $team, array $cases): void
    {
        $marina = $team['Marina Costa'];

        // Ribeiro → RED: an overdue réplica plus a contestação due today.
        $this->addEvent($workspace, $cases['Ribeiro'], CalendarEventType::FatalDeadline, 'Réplica — prazo fatal', $this->at(-2), $marina);
        $this->addEvent($workspace, $cases['Ribeiro'], CalendarEventType::FatalDeadline, 'Contestação — prazo fatal', $this->at(0), $marina);

        // Iguaçu → AMBER: a parecer due in five days.
        $this->addEvent($workspace, $cases['Iguaçu'], CalendarEventType::FatalDeadline, 'Entregar parecer contratual', $this->at(5), $marina);

        // Delta → GREEN: only a hearing more than a week away, plus a fulfilled
        // deadline in the past (must NOT color the case).
        $this->addEvent($workspace, $cases['Delta'], CalendarEventType::Hearing, 'Audiência de instrução', $this->at(10, '14:30:00'), $marina);
        $this->addEvent($workspace, $cases['Delta'], CalendarEventType::FatalDeadline, 'Juntada de documentos', $this->at(-1), $marina, completedWhen: $this->at(-1, '10:00:00'));

        // Standalone reminder — lives in the agenda, never colors a case.
        $this->addEvent($workspace, null, CalendarEventType::Reminder, 'Ligar para a cliente Delta', $this->at(2, '09:00:00'), $marina);
    }

    private function addEvent(Workspace $workspace, ?LegalCase $case, CalendarEventType $type, string $title, string $startsAt, TeamMember $assigned, ?string $completedWhen = null): void
    {
        $event = $this->withWorkspace(new CalendarEvent([
            'legal_case_id' => $case?->id,
            'type' => $type,
            'title' => $title,
            'starts_at' => $startsAt,
            'completed_at' => $completedWhen,
            'assigned_to' => $assigned->id,
            'created_by' => $assigned->user_id,
        ]), $workspace);
        $event->save();
    }

    /**
     * A São Paulo wall-clock string N days from today at a given time.
     */
    private function at(int $daysFromToday, string $time = '23:59:59'): string
    {
        return CarbonImmutable::now('America/Sao_Paulo')
            ->addDays($daysFromToday)
            ->setTimeFromTimeString($time)
            ->toDateTimeString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCase(Workspace $workspace, array $attributes): LegalCase
    {
        $legalCase = $this->withWorkspace(new LegalCase($attributes), $workspace);
        $legalCase->save();

        return $legalCase;
    }

    private function attachParty(Workspace $workspace, LegalCase $legalCase, Person $person, CasePartyRole $role, bool $isClient = false): void
    {
        $party = $this->withWorkspace(new CaseParty([
            'legal_case_id' => $legalCase->id,
            'person_id' => $person->id,
            'role' => $role,
            'is_client' => $isClient,
        ]), $workspace);
        $party->save();
    }

    private function addMovement(Workspace $workspace, LegalCase $legalCase, string $when, string $title, ?string $description = null): void
    {
        $movement = $this->withWorkspace(new CaseMovement([
            'legal_case_id' => $legalCase->id,
            'occurred_on' => now()->modify($when),
            'title' => $title,
            'description' => $description,
        ]), $workspace);
        $movement->save();
    }

    /**
     * Two office holidays, so Configurações → Feriados shows real effect on the
     * business-day count instead of "só os nacionais e o recesso". Dates chosen
     * away from any national holiday and from the forensic recess (20/12–20/01),
     * so they don't collide with the manual acceptance script in como-validar.md.
     */
    private function createHolidays(Workspace $workspace, User $createdBy): void
    {
        $holidays = [
            ['2020-03-01', 'Aniversário da cidade do Rio de Janeiro', HolidayScope::Municipal, true],
            ['2026-09-18', 'Suspensão de expediente — mutirão de conciliação do TJRJ', HolidayScope::Court, false],
        ];

        foreach ($holidays as [$date, $name, $scope, $recursAnnually]) {
            $holiday = $this->withWorkspace(new Holiday([
                'date' => $date,
                'name' => $name,
                'scope' => $scope,
                'recurs_annually' => $recursAnnually,
                'created_by' => $createdBy->id,
            ]), $workspace);
            $holiday->save();
        }
    }

    /**
     * Real bytes on disk, not orphan rows: goes through the same
     * CreateDocument/StoreDocumentVersion Actions the upload form uses, so the
     * scenario exercises the real path (private disk, random on-disk name,
     * checksum) instead of faking database rows. Needs an authenticated user
     * because BelongsToWorkspace's and Auditable's hooks read Auth::user().
     *
     * @param  array<string, LegalCase>  $cases
     */
    private function createDocuments(array $cases, User $actingUser): void
    {
        Auth::login($actingUser);

        try {
            $createDocument = app(CreateDocument::class);
            $storeVersion = app(StoreDocumentVersion::class);

            $contract = $createDocument->execute([
                'legal_case_id' => $cases['Delta']->id,
                'title' => 'Contrato de honorários advocatícios',
                'description' => 'Contrato inicial firmado com a Construtora Delta S.A.',
                'is_template' => false,
            ], $this->fakeUpload('contrato-honorarios-delta.pdf', 'Contrato de honorários — Construtora Delta S.A.'), $actingUser);

            // Second version of the same document, so the version history has
            // something real to show — the v1 stays downloadable underneath.
            $storeVersion->execute(
                $contract,
                $this->fakeUpload('contrato-honorarios-delta-v2.pdf', 'Contrato de honorários — Construtora Delta S.A. (aditivo de valor)'),
                $actingUser,
            );

            $createDocument->execute([
                'legal_case_id' => $cases['Delta']->id,
                'title' => 'Procuração ad judicia',
                'description' => null,
                'is_template' => false,
            ], $this->fakeUpload('procuracao-delta.pdf', 'Procuração ad judicia — Construtora Delta S.A.'), $actingUser);

            $createDocument->execute([
                'legal_case_id' => $cases['Ribeiro']->id,
                'title' => 'Petição inicial',
                'description' => null,
                'is_template' => false,
            ], $this->fakeUpload('peticao-inicial-ribeiro.pdf', 'Petição inicial — M. Ribeiro Alimentos ME'), $actingUser);

            $createDocument->execute([
                'legal_case_id' => null,
                'title' => 'Modelo — Procuração ad judicia',
                'description' => 'Modelo padrão do escritório para novos clientes.',
                'is_template' => true,
            ], $this->fakeUpload('modelo-procuracao.pdf', 'Modelo de procuração ad judicia'), $actingUser);

            $createDocument->execute([
                'legal_case_id' => null,
                'title' => 'Modelo — Contrato de honorários',
                'description' => 'Modelo padrão de contrato de honorários contratuais.',
                'is_template' => true,
            ], $this->fakeUpload('modelo-contrato-honorarios.pdf', 'Modelo de contrato de honorários'), $actingUser);
        } finally {
            Auth::logout();
        }
    }

    /**
     * One of each FinancialEntryType, through the real Actions (same
     * transaction, same Money::allocate split as the form), so the dashboard
     * of the demo workspace shows real money in all three states — recebido
     * (Delta's first parcela), a receber (the open ones) and, most
     * importantly, em atraso (Ribeiro, red on the dashboard, echoing the
     * overdue prazo the same client already shows on the semáforo).
     *
     * Dates are anchored to the START of the current calendar month (not to
     * "today") and only ever offset forward by a few days — so the demo
     * dashboard shows every card with real money on the FIRST viewing no
     * matter which day of the month `migrate:fresh --seed` happens to run,
     * including the 28th of February.
     *
     * @param  array<string, LegalCase>  $cases
     * @param  array<string, Person>  $people
     */
    private function createFinancialEntries(array $cases, array $people, User $actingUser): void
    {
        Auth::login($actingUser);

        try {
            $createEntry = app(CreateFinancialEntry::class);
            $registerPayment = app(RegisterPayment::class);

            // Delta: honorário contratual em 3x. A 1ª parcela venceu e foi
            // paga no primeiro dia do mês corrente — sempre no passado (ou
            // hoje), nunca no futuro, então "Recebido" nunca fica zerado.
            $contractualFee = $createEntry->execute([
                'type' => FinancialEntryType::ContractualFee->value,
                'description' => 'Honorários contratuais — revisão de contrato de obra',
                'total_cents' => 900_000,
                'installments_count' => 3,
                'first_due_date' => $this->startOfThisMonth(),
                'legal_case_id' => $cases['Delta']->id,
                'person_id' => $people['Delta']->id,
            ], $actingUser);

            $firstInstallment = $contractualFee->installments->firstWhere('number', 1);
            $registerPayment->execute($firstInstallment, ['paid_at' => $this->startOfThisMonth()], $actingUser);

            // Delta: honorário de êxito, à vista, em aberto.
            $createEntry->execute([
                'type' => FinancialEntryType::ContingencyFee->value,
                'description' => 'Honorário de êxito — a definir ao final do processo',
                'total_cents' => 1_500_000,
                'installments_count' => 1,
                'first_due_date' => $this->inThisMonth(25),
                'legal_case_id' => $cases['Delta']->id,
                'person_id' => $people['Delta']->id,
            ], $actingUser);

            // Iguaçu: mensalidade de consultoria, à vista, em aberto.
            $createEntry->execute([
                'type' => FinancialEntryType::MonthlyFee->value,
                'description' => 'Mensalidade — consultoria contratual',
                'total_cents' => 250_000,
                'installments_count' => 1,
                'first_due_date' => $this->inThisMonth(10),
                'legal_case_id' => $cases['Iguaçu']->id,
                'person_id' => $people['Iguaçu']->id,
            ], $actingUser);

            // M. Ribeiro: parcela vencida ONTEM e nunca paga — precisa ser
            // estritamente anterior a hoje (não "startOfThisMonth", que
            // empataria com hoje exatamente no dia 1 e ficaria "aberto" em
            // vez de "atrasado") para o vermelho do dashboard e do card "Em
            // atraso", que ignora o mês navegado de propósito (ver
            // MonthlyFinancialSummary).
            $createEntry->execute([
                'type' => FinancialEntryType::ContractualFee->value,
                'description' => 'Honorários contratuais — rescisão trabalhista',
                'total_cents' => 180_000,
                'installments_count' => 1,
                'first_due_date' => CarbonImmutable::now('America/Sao_Paulo')->subDay()->toDateString(),
                'legal_case_id' => $cases['Ribeiro']->id,
                'person_id' => $people['M. Ribeiro']->id,
            ], $actingUser);

            // Delta: custas processuais repassadas ao cliente, em aberto.
            $createEntry->execute([
                'type' => FinancialEntryType::CourtCost->value,
                'description' => 'Custas de distribuição e diligências',
                'total_cents' => 45_000,
                'installments_count' => 1,
                'first_due_date' => $this->inThisMonth(18),
                'legal_case_id' => $cases['Delta']->id,
                'person_id' => $people['Delta']->id,
            ], $actingUser);

            // Despesa do escritório, sem processo nem cliente — sai só no
            // cartão "Despesas do mês", nunca em recebido ou a receber.
            $createEntry->execute([
                'type' => FinancialEntryType::Expense->value,
                'description' => 'Aluguel do escritório',
                'total_cents' => 320_000,
                'installments_count' => 1,
                'first_due_date' => $this->inThisMonth(5),
            ], $actingUser);
        } finally {
            Auth::logout();
        }
    }

    /** The 1st of the current São Paulo calendar month — always today or in the past. */
    private function startOfThisMonth(): string
    {
        return CarbonImmutable::now('America/Sao_Paulo')->startOfMonth()->toDateString();
    }

    /**
     * A date within the current calendar month, N days after its 1st — safe
     * for any N up to 27, so it lands inside every month, February included.
     */
    private function inThisMonth(int $daysFromStart): string
    {
        return CarbonImmutable::now('America/Sao_Paulo')->startOfMonth()->addDays($daysFromStart)->toDateString();
    }

    /**
     * A syntactically minimal but real PDF (finfo detects it as application/pdf
     * from its actual bytes, same as a real upload would) — not a text file
     * renamed, and not junk bytes with a fake MIME override.
     */
    private function fakeUpload(string $filename, string $title): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, $this->fakePdfContent($title));
    }

    private function fakePdfContent(string $title): string
    {
        $stream = "{$title}\nGerado pelo cenario de demonstracao do Juris.";

        return "%PDF-1.4\n%".bin2hex(random_bytes(4))."\n"
            .'1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj'."\n"
            .'2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj'."\n"
            .'3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R>>endobj'."\n"
            .'4 0 obj<</Length '.strlen($stream).">>\nstream\n{$stream}\nendstream\nendobj\n"
            .'trailer<</Root 1 0 R>>'."\n%%EOF";
    }

    /**
     * workspace_id can't come from mass assignment here: the trait's
     * auto-fill hook needs an authenticated user, and a seeder has none.
     *
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @return TModel
     */
    private function withWorkspace(Model $model, Workspace $workspace): Model
    {
        $model->workspace()->associate($workspace);

        return $model;
    }
}
