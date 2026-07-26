<?php

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documents');
});

/** A real PDF whose bytes are distinguishable, so we can tell versions apart. */
function pdfWith(string $marker, string $name = 'peticao.pdf'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'juris').'.pdf';
    file_put_contents($path, "%PDF-1.4\n% {$marker}\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");

    return new UploadedFile($path, $name, 'application/pdf', null, true);
}

test('uploading again creates v2 without touching v1', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfWith('primeira versao'),
        'title' => 'Petição inicial',
    ]);

    $document = Document::query()->sole();
    $first = $document->currentVersion;

    $this->actingAs($user)
        ->post(route('documents.versions.store', $document), ['file' => pdfWith('segunda versao')])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document->refresh()->load('versions');

    expect($document->versions)->toHaveCount(2)
        ->and($document->currentVersion->version)->toBe(2)
        // Two distinct files on disk: v1 was not overwritten.
        ->and($document->currentVersion->path)->not->toBe($first->path);

    Storage::disk('documents')->assertExists($first->path);
    Storage::disk('documents')->assertExists($document->currentVersion->path);
});

test('both versions stay downloadable, each with its own content', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfWith('primeira versao'),
        'title' => 'Petição inicial',
    ]);

    $document = Document::query()->sole();

    $this->actingAs($user)->post(route('documents.versions.store', $document), ['file' => pdfWith('segunda versao')]);

    $v1 = $this->actingAs($user)->get(route('documents.versions.download', [$document, 1]));
    $v2 = $this->actingAs($user)->get(route('documents.versions.download', [$document, 2]));
    $current = $this->actingAs($user)->get(route('documents.download', $document));

    expect($v1->streamedContent())->toContain('primeira versao')
        ->and($v2->streamedContent())->toContain('segunda versao')
        // "The document" means its latest version.
        ->and($current->streamedContent())->toContain('segunda versao');
});

test('a new version goes through the same file checks as the first', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfWith('primeira versao'),
        'title' => 'Petição inicial',
    ]);

    $document = Document::query()->sole();

    // An executable renamed to .pdf must not get in through the back door.
    $path = tempnam(sys_get_temp_dir(), 'juris').'.pdf';
    file_put_contents($path, "MZ\x90\x00\x03".str_repeat("\x00", 100).'This program cannot be run in DOS mode');

    $this->actingAs($user)
        ->post(route('documents.versions.store', $document), [
            'file' => new UploadedFile($path, 'v2.pdf', 'application/pdf', null, true),
        ])
        ->assertSessionHasErrors('file');

    expect(DocumentVersion::count())->toBe(1);
});

test("cannot add a version to another workspace's document", function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = Document::factory()->recycle($theirs->workspace)->standalone()->create();

    $this->actingAs($mine)
        ->post(route('documents.versions.store', $foreign), ['file' => pdfWith('invasao')])
        ->assertNotFound();

    expect(DocumentVersion::withoutGlobalScope('workspace')->count())->toBe(0);
});

test('a new version is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('documents.store'), [
        'file' => pdfWith('primeira versao'),
        'title' => 'Petição inicial',
    ]);

    $document = Document::query()->sole();

    $this->actingAs($user)->post(route('documents.versions.store', $document), ['file' => pdfWith('segunda versao')]);

    expect(AuditLog::query()->where('action', 'document_version.created')->count())->toBe(2);
});
