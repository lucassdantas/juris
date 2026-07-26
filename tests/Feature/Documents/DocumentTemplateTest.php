<?php

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documents');
});

/** A template with real bytes on the fake disk. */
function templateWithFile(User $owner, string $title = 'Procuração padrão'): Document
{
    $template = Document::factory()->recycle($owner->workspace)->template()->titled($title)->create();

    $path = "{$owner->workspace->uuid}/{$template->uuid}/".fake()->uuid().'.pdf';
    Storage::disk('documents')->put($path, 'conteudo do modelo');

    DocumentVersion::factory()->recycle($owner->workspace)->create([
        'document_id' => $template->id,
        'version' => 1,
        'disk' => 'documents',
        'path' => $path,
        'original_name' => 'procuracao.pdf',
        'checksum' => hash('sha256', 'conteudo do modelo'),
    ]);

    return $template->fresh();
}

test('templates live in their own tab, away from the case files', function () {
    $user = User::factory()->create();

    Document::factory()->recycle($user->workspace)->template()->titled('Procuração padrão')->create();
    Document::factory()->recycle($user->workspace)->standalone()->titled('Contrato assinado')->create();

    $this->actingAs($user)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('documents.data', 1)->where('documents.data.0.title', 'Contrato assinado'));

    $this->actingAs($user)
        ->get(route('documents.index', ['aba' => 'modelos']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('documents.data', 1)->where('documents.data.0.title', 'Procuração padrão'));
});

test('using a template creates a new document in the case with its own file', function () {
    $user = User::factory()->create();
    $template = templateWithFile($user);
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)
        ->post(route('documents.use-template', $template), ['legal_case_id' => $case->id])
        ->assertRedirect(route('cases.show', $case));

    $copy = Document::query()->where('is_template', false)->sole();

    expect($copy->legal_case_id)->toBe($case->id)
        ->and($copy->title)->toBe('Procuração padrão')
        ->and($copy->is_template)->toBeFalse()
        ->and($copy->currentVersion->version)->toBe(1)
        // A COPY of the bytes, not the same path: editing the copy later must
        // never reach back into the template.
        ->and($copy->currentVersion->path)->not->toBe($template->currentVersion->path);

    Storage::disk('documents')->assertExists($copy->currentVersion->path);
    Storage::disk('documents')->assertExists($template->currentVersion->path);

    expect(Storage::disk('documents')->get($copy->currentVersion->path))->toBe('conteudo do modelo');
});

test('the copy can be renamed at the moment it is created', function () {
    $user = User::factory()->create();
    $template = templateWithFile($user);
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)->post(route('documents.use-template', $template), [
        'legal_case_id' => $case->id,
        'title' => 'Procuração — João da Silva',
    ]);

    expect(Document::query()->where('is_template', false)->sole()->title)->toBe('Procuração — João da Silva');
});

test('a template of another workspace cannot be used', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignTemplate = templateWithFile($theirs);
    $myCase = LegalCase::factory()->recycle($mine->workspace)->create();

    $this->actingAs($mine)
        ->post(route('documents.use-template', $foreignTemplate), ['legal_case_id' => $myCase->id])
        ->assertNotFound();

    expect(Document::query()->count())->toBe(0);
});

test('a template cannot be copied into a case of another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $template = templateWithFile($mine);
    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('documents.use-template', $template), ['legal_case_id' => $foreignCase->id])
        ->assertSessionHasErrors('legal_case_id');

    expect(Document::query()->where('is_template', false)->count())->toBe(0);
});

test('a document that is not a template cannot be used as one', function () {
    $user = User::factory()->create();

    $notATemplate = Document::factory()->recycle($user->workspace)->standalone()->create();
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)
        ->post(route('documents.use-template', $notATemplate), ['legal_case_id' => $case->id])
        ->assertNotFound();
});

test('using a template requires choosing a case', function () {
    $user = User::factory()->create();
    $template = templateWithFile($user);

    $this->actingAs($user)
        ->post(route('documents.use-template', $template), [])
        ->assertSessionHasErrors('legal_case_id');
});
