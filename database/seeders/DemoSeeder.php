<?php

namespace Database\Seeders;

use App\Enums\CaseArea;
use App\Enums\CasePartyRole;
use App\Enums\CasePhase;
use App\Enums\PersonType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\CaseMovement;
use App\Models\CaseParty;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Workspace;
use Database\Factories\LegalCaseFactory;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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
        $workspace = Workspace::query()->create([
            'name' => 'Costa & Lemos Advogados',
            'plan' => WorkspacePlan::Office,
            'is_founding_partner' => true,
        ]);

        $team = $this->createTeam($workspace);
        $people = $this->createPeople($workspace);
        $this->createCases($workspace, $team, $people);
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
     */
    private function createCases(Workspace $workspace, array $team, array $people): void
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
