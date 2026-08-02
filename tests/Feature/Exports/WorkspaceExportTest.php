<?php

use App\Enums\FinancialEntryType;
use App\Enums\UserRole;
use App\Enums\WorkspaceExportStatus;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\User;
use App\Models\WorkspaceExport;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('exports');
    Storage::fake('documents');
});

/** Opens the real ZIP a completed export produced, for the test to inspect. */
function openExportZip(WorkspaceExport $export): ZipArchive
{
    $zip = new ZipArchive;
    $zip->open(Storage::disk('exports')->path($export->fresh()->path));

    return $zip;
}

test('an admin requesting an export gets a complete ZIP with every table and the real document files', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $case = LegalCase::factory()->recycle($admin->workspace)->create(['title' => 'Caso Delta']);
    Person::factory()->recycle($admin->workspace)->create(['name' => 'Cliente Teste']);

    $entry = FinancialEntry::factory()->recycle($admin->workspace)
        ->type(FinancialEntryType::ContractualFee)
        ->create(['legal_case_id' => $case->id]);
    FinancialInstallment::factory()->for($entry, 'entry')->recycle($admin->workspace)->create();

    $document = Document::factory()->recycle($admin->workspace)->create(['legal_case_id' => $case->id, 'title' => 'Contrato']);
    Storage::disk('documents')->put('fake/contrato.pdf', '%PDF-1.4 conteudo de verdade');
    DocumentVersion::factory()->for($document)->recycle($admin->workspace)->create([
        'path' => 'fake/contrato.pdf',
        'original_name' => 'contrato.pdf',
    ]);

    $this->actingAs($admin)
        ->post(route('exports.store'))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $export = WorkspaceExport::query()->sole();

    expect($export->status)->toBe(WorkspaceExportStatus::Ready)
        ->and($export->requested_by)->toBe($admin->id)
        ->and($export->size_bytes)->toBeGreaterThan(0)
        ->and($export->expires_at)->not->toBeNull();

    $zip = openExportZip($export);

    expect($zip->locateName('LEIA-ME.txt'))->not->toBeFalse()
        ->and($zip->locateName('dados/pessoas.csv'))->not->toBeFalse()
        ->and($zip->locateName('dados/pessoas.json'))->not->toBeFalse()
        ->and($zip->locateName('dados/processos.csv'))->not->toBeFalse()
        ->and($zip->locateName('dados/financeiro.csv'))->not->toBeFalse()
        ->and($zip->locateName('dados/documentos.csv'))->not->toBeFalse();

    expect($zip->getFromName('dados/pessoas.csv'))->toContain('Cliente Teste');
    expect($zip->getFromName('dados/processos.csv'))->toContain('Caso Delta');

    // The real bytes of the document, not just a metadata row.
    $documentEntry = collect(range(0, $zip->numFiles - 1))
        ->map(fn (int $i) => $zip->getNameIndex($i))
        ->first(fn (string $name) => str_starts_with($name, 'documentos/') && str_contains($name, 'contrato.pdf'));

    expect($documentEntry)->not->toBeNull();
    expect($zip->getFromName($documentEntry))->toContain('conteudo de verdade');

    $zip->close();
});

test('a lançamento financeiro appears in the export with the same shape as the CSV export', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $entry = FinancialEntry::factory()->recycle($admin->workspace)->standalone()
        ->type(FinancialEntryType::MonthlyFee)
        ->create(['description' => 'Mensalidade export']);
    FinancialInstallment::factory()->for($entry, 'entry')->recycle($admin->workspace)->amount(12345)->create();

    $this->actingAs($admin)->post(route('exports.store'));

    $zip = openExportZip(WorkspaceExport::query()->sole());
    $csv = $zip->getFromName('dados/financeiro.csv');
    $zip->close();

    // Raw cents on purpose here, unlike the human-facing CSV of fatia 9: this
    // export is for portability/re-import into another system, not reading.
    expect($csv)->toContain('Mensalidade export')
        ->and($csv)->toContain('12345');
});

test('never leaks another workspace into the ZIP', function () {
    $mine = User::factory()->create(['role' => UserRole::Admin]);
    $theirs = User::factory()->create(['role' => UserRole::Admin]);

    Person::factory()->recycle($theirs->workspace)->create(['name' => 'Pessoa Sigilosa Alheia']);
    Person::factory()->recycle($mine->workspace)->create(['name' => 'Pessoa Minha']);

    $this->actingAs($mine)->post(route('exports.store'));

    $zip = openExportZip(WorkspaceExport::query()->where('requested_by', $mine->id)->sole());
    $csv = $zip->getFromName('dados/pessoas.csv');
    $zip->close();

    expect($csv)->toContain('Pessoa Minha')
        ->and($csv)->not->toContain('Pessoa Sigilosa Alheia');
});

test('a lawyer and an assistant cannot request a workspace export', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->post(route('exports.store'))
        ->assertForbidden();

    expect(WorkspaceExport::count())->toBe(0);
})->with([UserRole::Lawyer, UserRole::Assistant]);

test('a lawyer and an assistant cannot even view the exportações page', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('exports.index'))
        ->assertForbidden();
})->with([UserRole::Lawyer, UserRole::Assistant]);

test('an admin cannot download an export requested by a different admin', function () {
    // Same workspace, so the Policy denial is a plain 403 — 404 is reserved
    // for cross-tenant isolation, where the resource must look like it does
    // not exist at all. Here, the other admin knows exports exist; they are
    // just not theirs.
    $requester = User::factory()->create(['role' => UserRole::Admin]);
    $otherAdmin = User::factory()->create(['role' => UserRole::Admin, 'workspace_id' => $requester->workspace_id]);

    $this->actingAs($requester)->post(route('exports.store'));
    $export = WorkspaceExport::query()->sole();

    $this->actingAs($otherAdmin)
        ->get(route('exports.download', $export))
        ->assertForbidden();
});

test('cannot download an export from another workspace at all', function () {
    $mine = User::factory()->create(['role' => UserRole::Admin]);
    $theirs = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($theirs)->post(route('exports.store'));
    $foreignExport = WorkspaceExport::query()->sole();

    $this->actingAs($mine)
        ->get(route('exports.download', $foreignExport))
        ->assertNotFound();
});

test('an expired export can no longer be downloaded, even by the admin who requested it', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('exports.store'));
    $export = WorkspaceExport::query()->sole();
    $export->update(['expires_at' => now()->subHour()]);

    $this->actingAs($admin)
        ->get(route('exports.download', $export))
        ->assertNotFound();
});

test('a successful download works for the admin who requested it', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('exports.store'));
    $export = WorkspaceExport::query()->sole();

    $this->actingAs($admin)
        ->get(route('exports.download', $export))
        ->assertOk();
});

test('exports:prune deletes the file and the row once expired, and leaves valid ones alone', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('exports.store'));
    $stillValid = WorkspaceExport::query()->sole();

    $expired = WorkspaceExport::factory()->recycle($admin->workspace)->ready()->create();
    Storage::disk('exports')->put($expired->path, 'conteudo');
    $expired->update(['expires_at' => now()->subDay()]);

    $this->artisan('exports:prune')->assertSuccessful();

    expect(WorkspaceExport::find($expired->id))->toBeNull();
    Storage::disk('exports')->assertMissing($expired->path);

    expect(WorkspaceExport::find($stillValid->id))->not->toBeNull();
    Storage::disk('exports')->assertExists($stillValid->fresh()->path);
});

test('requesting and downloading an export are audited', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('exports.store'));
    $export = WorkspaceExport::query()->sole();
    $this->actingAs($admin)->get(route('exports.download', $export));

    expect(AuditLog::where('action', 'workspace_export.created')->exists())->toBeTrue();
});

test('requesting an export a second time within an hour is throttled', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('exports.store'))->assertRedirect();
    $this->actingAs($admin)->post(route('exports.store'))->assertStatus(429);
});

test('the exportações routes require authentication', function () {
    $this->get(route('exports.index'))->assertRedirect(route('login'));
    $this->post(route('exports.store'))->assertRedirect(route('login'));
});
