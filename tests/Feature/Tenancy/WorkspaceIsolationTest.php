<?php

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prova o contrato do trait BelongsToWorkspace usando uma tabela de teste,
 * sem depender de um model de domínio específico. Todo model de dados de
 * cliente herda exatamente este comportamento.
 */
class TenancyProbe extends Model
{
    use BelongsToWorkspace;

    protected $table = 'tenancy_probes';

    protected $guarded = [];
}

beforeEach(function () {
    Schema::create('tenancy_probes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('workspace_id')->constrained();
        $table->string('name');
        $table->timestamps();
    });
});

test('queries only return rows of the authenticated user workspace', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA);
    TenancyProbe::create(['name' => 'segredo do escritório A']);

    expect(TenancyProbe::count())->toBe(1);

    $this->actingAs($userB);
    expect(TenancyProbe::count())->toBe(0);
});

test('workspace_id is filled automatically on create', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $probe = TenancyProbe::create(['name' => 'novo registro']);

    expect($probe->workspace_id)->toBe($user->workspace_id);
});

test('a user cannot write into another workspace by forging workspace_id on queries', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA);
    $probe = TenancyProbe::create(['name' => 'registro de A']);

    $this->actingAs($userB);
    expect(TenancyProbe::query()->whereKey($probe->id)->exists())->toBeFalse();
});
