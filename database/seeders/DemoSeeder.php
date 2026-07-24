<?php

namespace Database\Seeders;

use App\Enums\PersonType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Models\Person;
use App\Models\User;
use App\Models\Workspace;
use Database\Factories\PersonFactory;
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

        $this->createTeam($workspace);
        $this->createPeople($workspace);
    }

    private function createTeam(Workspace $workspace): void
    {
        $team = [
            ['Marina Costa', 'marina@costalemos.adv.br', UserRole::Admin, 'OAB/RJ 145.230'],
            ['Paulo Lemos', 'paulo@costalemos.adv.br', UserRole::Lawyer, 'OAB/RJ 152.881'],
            ['Carla Nunes', 'carla@costalemos.adv.br', UserRole::Assistant, null],
        ];

        foreach ($team as [$name, $email, $role, $oab]) {
            User::query()->create([
                'workspace_id' => $workspace->id,
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'role' => $role,
                'oab_number' => $oab,
                'email_verified_at' => now(),
            ]);
        }
    }

    private function createPeople(Workspace $workspace): void
    {
        $companies = [
            ['Construtora Delta S.A.', 'Delta', 'juridico@delta.com.br', '(21) 3232-1100', 'Sônia Prado — gerente jurídica'],
            ['M. Ribeiro Alimentos ME', 'M. Ribeiro', 'marcelo@mribeiro.com.br', '(21) 98811-2044', null],
            ['Transportadora Iguaçu Ltda.', 'Iguaçu', 'diretoria@tiguacu.com.br', '(24) 3355-7788', null],
        ];

        foreach ($companies as [$name, $display, $email, $phone, $contact]) {
            Person::query()->create([
                'workspace_id' => $workspace->id,
                'type' => PersonType::Company,
                'name' => $name,
                'display_name' => $display,
                'document' => PersonFactory::fakeCnpj(),
                'email' => $email,
                'phone' => $phone,
                'main_contact' => $contact,
            ]);
        }

        $individuals = [
            ['Ricardo Fontes', 'rfontes@icloud.com', '(21) 98123-4455'],
            ['Lúcia Andrade', 'lucia.andrade@gmail.com', '(21) 99674-8830'],
            ['Dra. Helena Sales', 'helena.sales@adv.br', '(21) 99123-7788'],
        ];

        foreach ($individuals as [$name, $email, $phone]) {
            Person::query()->create([
                'workspace_id' => $workspace->id,
                'type' => PersonType::Individual,
                'name' => $name,
                'document' => PersonFactory::fakeCpf(),
                'email' => $email,
                'phone' => $phone,
            ]);
        }

        // Espólio: a client without a document, proving the field is optional.
        Person::query()->create([
            'workspace_id' => $workspace->id,
            'type' => PersonType::Individual,
            'name' => 'Espólio de J. Andrade',
            'main_contact' => 'Lúcia Andrade (inventariante)',
        ]);
    }
}
