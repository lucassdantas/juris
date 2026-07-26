<?php

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\LegalCase;
use App\Models\User;

test('cannot reach a document from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreign = Document::factory()->recycle($theirs->workspace)->standalone()->create();

    $this->actingAs($mine)
        ->put(route('documents.update', $foreign), ['title' => 'Invadido'])
        ->assertNotFound();

    $this->actingAs($mine)
        ->delete(route('documents.destroy', $foreign))
        ->assertNotFound();

    expect(Document::withoutGlobalScope('workspace')->count())->toBe(1);
});

test("another workspace's documents never appear in the listing", function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    Document::factory()->recycle($theirs->workspace)->standalone()->titled('Sigiloso alheio')->create();

    $this->actingAs($mine)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('documents/index')->has('documents.data', 0));
});

test('an assistant cannot delete a document', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $document = Document::factory()->recycle($assistant->workspace)->standalone()->create();

    // Destroying evidence is an admin/lawyer decision.
    $this->actingAs($assistant)
        ->delete(route('documents.destroy', $document))
        ->assertForbidden();

    expect(Document::count())->toBe(1);
});

test('an assistant can upload and rename a document', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $document = Document::factory()->recycle($assistant->workspace)->standalone()->create();

    $this->actingAs($assistant)
        ->put(route('documents.update', $document), ['title' => 'Nome novo'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($document->fresh()->title)->toBe('Nome novo');
});

test('a lawyer deleting a document archives it instead of erasing it', function () {
    $lawyer = User::factory()->create(['role' => UserRole::Lawyer]);

    $document = Document::factory()->recycle($lawyer->workspace)->standalone()->create();

    $this->actingAs($lawyer)
        ->delete(route('documents.destroy', $document))
        ->assertRedirect();

    // Out of the listing, still in the database: a document may be evidence.
    expect(Document::count())->toBe(0)
        ->and(Document::withTrashed()->count())->toBe(1);
});

test('cannot move a document into a case of another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $document = Document::factory()->recycle($mine->workspace)->standalone()->create();
    $foreignCase = LegalCase::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine)
        ->put(route('documents.update', $document), [
            'title' => 'Tentativa',
            'legal_case_id' => $foreignCase->id,
        ])
        ->assertSessionHasErrors('legal_case_id');

    expect($document->fresh()->legal_case_id)->toBeNull();
});

test('the documents page requires authentication', function () {
    $this->get(route('documents.index'))->assertRedirect(route('login'));
});
