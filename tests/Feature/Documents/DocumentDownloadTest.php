<?php

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documents');
});

/** A document whose bytes really exist on the fake disk. */
function documentWithFile(User $owner, string $contents = 'conteudo do arquivo', string $name = 'contrato.pdf'): Document
{
    $document = Document::factory()->recycle($owner->workspace)->standalone()->create();

    $path = "{$owner->workspace->uuid}/{$document->uuid}/".fake()->uuid().'.pdf';
    Storage::disk('documents')->put($path, $contents);

    DocumentVersion::factory()->recycle($owner->workspace)->create([
        'document_id' => $document->id,
        'version' => 1,
        'disk' => 'documents',
        'path' => $path,
        'original_name' => $name,
    ]);

    return $document->fresh();
}

test('downloads the current version with the original file name', function () {
    $user = User::factory()->create();
    $document = documentWithFile($user, 'conteudo do contrato', 'contrato assinado.pdf');

    $response = $this->actingAs($user)->get(route('documents.download', $document));

    $response->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename="contrato assinado.pdf"')
        // A browser must never sniff an upload into something executable.
        ->assertHeader('x-content-type-options', 'nosniff');

    expect($response->streamedContent())->toBe('conteudo do contrato');
});

test("cannot download another workspace's document", function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = documentWithFile($theirs, 'segredo do outro escritório');

    // The global scope makes it unreachable — 404, never 403, and never bytes.
    $this->actingAs($mine)
        ->get(route('documents.download', $foreign))
        ->assertNotFound();

    $this->actingAs($mine)
        ->get(route('documents.versions.download', [$foreign, 1]))
        ->assertNotFound();
});

test('downloading requires authentication', function () {
    $user = User::factory()->create();
    $document = documentWithFile($user);

    $this->get(route('documents.download', $document))->assertRedirect(route('login'));
});

test('a version of another document cannot be reached through this one', function () {
    $user = User::factory()->create();

    $mine = documentWithFile($user, 'meu arquivo');
    $other = documentWithFile($user, 'outro arquivo');

    // Both have a version 1; scoped binding must keep them apart, and the
    // content proves which file actually came back.
    $response = $this->actingAs($user)->get(route('documents.versions.download', [$mine, 1]));

    expect($response->streamedContent())->toBe('meu arquivo')
        ->and($other->currentVersion->version)->toBe(1);
});

test('asking for a version that does not exist is a 404, not an empty file', function () {
    $user = User::factory()->create();
    $document = documentWithFile($user);

    $this->actingAs($user)
        ->get(route('documents.versions.download', [$document, 99]))
        ->assertNotFound();
});

test('a row pointing at a missing file is a 404, not a broken download', function () {
    $user = User::factory()->create();
    $document = Document::factory()->recycle($user->workspace)->standalone()->create();

    DocumentVersion::factory()->recycle($user->workspace)->create([
        'document_id' => $document->id,
        'path' => 'nao/existe.pdf',
    ]);

    $this->actingAs($user)
        ->get(route('documents.download', $document))
        ->assertNotFound();
});
