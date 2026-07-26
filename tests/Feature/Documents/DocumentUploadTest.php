<?php

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documents');
});

/** A real PDF: the bytes matter, because the MIME is read from them. */
function pdfFile(string $name = 'contrato.pdf'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'juris').'.pdf';
    file_put_contents($path, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");

    return new UploadedFile($path, $name, 'application/pdf', null, true);
}

test('uploads a document and records its first version', function () {
    $user = User::factory()->create();
    $case = LegalCase::factory()->recycle($user->workspace)->create();

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => pdfFile(),
            'title' => 'Contrato de honorários',
            'legal_case_id' => $case->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document = Document::query()->sole();
    $version = DocumentVersion::query()->sole();

    expect($document->title)->toBe('Contrato de honorários')
        ->and($document->legal_case_id)->toBe($case->id)
        ->and($document->workspace_id)->toBe($user->workspace_id)
        ->and($document->created_by)->toBe($user->id)
        ->and($version->version)->toBe(1)
        ->and($version->original_name)->toBe('contrato.pdf')
        ->and($version->mime_type)->toBe('application/pdf')
        ->and($version->checksum)->toHaveLength(64)
        ->and($version->workspace_id)->toBe($user->workspace_id);

    Storage::disk('documents')->assertExists($version->path);
});

test('the stored file never carries the name the user gave it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfFile('petição inicial (versão final).pdf'),
        'title' => 'Petição',
    ]);

    $version = DocumentVersion::query()->sole();

    // Random name inside UUID folders: no traversal, no collisions, and a
    // neighbour's file cannot be guessed by name.
    expect($version->path)->not->toContain('petição')
        ->and($version->path)->not->toContain('versão')
        ->and($version->path)->toStartWith($user->workspace->uuid.'/')
        ->and($version->path)->toEndWith('.pdf')
        // The original name survives only as data, for the download header.
        ->and($version->original_name)->toBe('petição inicial (versão final).pdf');
});

test('a file name that tries to escape the folder cannot', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfFile('../../../.env.pdf'),
        'title' => 'Tentativa',
    ]);

    $version = DocumentVersion::query()->sole();

    expect($version->path)->not->toContain('..')
        ->and($version->original_name)->toBe('.env.pdf'); // basename only

    Storage::disk('documents')->assertExists($version->path);
});

test('rejects a file whose content does not match its extension', function () {
    $user = User::factory()->create();

    // An executable renamed to .pdf — the classic upload attack. The MIME is
    // read from the bytes, so the disguise does not work.
    $path = tempnam(sys_get_temp_dir(), 'juris').'.pdf';
    file_put_contents($path, "MZ\x90\x00\x03".str_repeat("\x00", 100).'This program cannot be run in DOS mode');
    $disguised = new UploadedFile($path, 'contrato.pdf', 'application/pdf', null, true);

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $disguised, 'title' => 'Malicioso'])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0)
        ->and(DocumentVersion::count())->toBe(0);
});

test('rejects a php script even when renamed to a permitted extension', function () {
    $user = User::factory()->create();

    $path = tempnam(sys_get_temp_dir(), 'juris').'.pdf';
    file_put_contents($path, "<?php system(\$_GET['cmd']); ?>");
    $webshell = new UploadedFile($path, 'inocente.pdf', 'application/pdf', null, true);

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => $webshell, 'title' => 'Webshell'])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('rejects an extension outside the whitelist', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('backup.zip', 10, 'application/zip'),
            'title' => 'Arquivo',
        ])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('rejects a file over the size limit', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('enorme.pdf', 25000, 'application/pdf'),
            'title' => 'Grande demais',
        ])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('rejects an upload with no title and one with no file', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('documents.store'), ['file' => pdfFile()])
        ->assertSessionHasErrors('title');

    $this->actingAs($user)
        ->post(route('documents.store'), ['title' => 'Sem arquivo'])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

test('refuses to attach a document to a case of another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->post(route('documents.store'), [
            'file' => pdfFile(),
            'title' => 'Invasão',
            'legal_case_id' => $foreignCase->id,
        ])
        ->assertSessionHasErrors('legal_case_id');

    expect(Document::count())->toBe(0);
});

test('uploading is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfFile(),
        'title' => 'Contrato',
    ]);

    expect(AuditLog::query()->where('action', 'document.created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'document_version.created')->exists())->toBeTrue();
});
