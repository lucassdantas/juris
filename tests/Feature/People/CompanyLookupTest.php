<?php

use App\Models\User;
use App\Services\CompanyData\BrasilApiCompanyDataProvider;
use App\Services\CompanyData\CompanyData;
use App\Services\CompanyData\CompanyDataProvider;
use App\Services\CompanyData\FakeCompanyDataProvider;
use App\ValueObjects\Cnpj;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('returns registry data for a valid cnpj', function () {
    $this->swap(CompanyDataProvider::class, (new FakeCompanyDataProvider)->for(
        '11222333000181',
        new CompanyData(legalName: 'Construtora Delta S.A.', tradeName: 'Delta', city: 'Rio de Janeiro'),
    ));

    $this->postJson(route('people.company-lookup'), ['cnpj' => '11.222.333/0001-81'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Construtora Delta S.A.')
        ->assertJsonPath('data.display_name', 'Delta')
        ->assertJsonPath('data.address_city', 'Rio de Janeiro');
});

test('rejects an invalid cnpj without calling the provider', function (string $cnpj) {
    Http::preventStrayRequests();

    $this->postJson(route('people.company-lookup'), ['cnpj' => $cnpj])
        ->assertStatus(422);
})->with([
    'digito errado' => '11.222.333/0001-82',
    'um cpf' => '529.982.247-25',
    'texto' => 'abc',
]);

test('reports a company that does not exist', function () {
    $this->swap(CompanyDataProvider::class, (new FakeCompanyDataProvider)->failUnknown());

    $this->postJson(route('people.company-lookup'), ['cnpj' => '11.222.333/0001-81'])
        ->assertNotFound();
});

test('guests cannot use the lookup', function () {
    auth()->logout();

    $this->postJson(route('people.company-lookup'), ['cnpj' => '11.222.333/0001-81'])
        ->assertUnauthorized();
});

test('the brasilapi adapter maps the payload into company data', function () {
    Http::fake([
        'brasilapi.com.br/*' => Http::response([
            'razao_social' => 'Construtora Delta S.A.',
            'nome_fantasia' => 'Delta',
            'email' => 'juridico@delta.com.br',
            'cep' => '20040001',
            'logradouro' => 'Avenida Rio Branco',
            'numero' => '100',
            'bairro' => 'Centro',
            'municipio' => 'Rio de Janeiro',
            'uf' => 'RJ',
        ]),
    ]);

    $company = app(BrasilApiCompanyDataProvider::class)->findByCnpj(new Cnpj('11222333000181'));

    expect($company)->not->toBeNull()
        ->and($company->legalName)->toBe('Construtora Delta S.A.')
        ->and($company->tradeName)->toBe('Delta')
        ->and($company->state)->toBe('RJ');
});

test('an unreachable provider returns null instead of breaking the form', function () {
    Http::fake(['brasilapi.com.br/*' => Http::response(status: 500)]);

    expect(app(BrasilApiCompanyDataProvider::class)->findByCnpj(new Cnpj('11222333000181')))
        ->toBeNull();
});
