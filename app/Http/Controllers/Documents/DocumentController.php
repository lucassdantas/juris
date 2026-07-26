<?php

namespace App\Http\Controllers\Documents;

use App\Actions\Documents\CreateDocument;
use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\UpdateDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\StoreDocumentRequest;
use App\Http\Requests\Documents\UpdateDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Models\LegalCase;
use App\Support\Documents\AllowedUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Document::class);

        $search = $request->string('busca')->trim()->value();
        $caseUuid = $request->string('processo')->trim()->value();
        $tab = $request->string('aba')->value() === 'modelos' ? 'modelos' : 'recentes';

        $documents = Document::query()
            // `versions` feeds the history dialog; one extra query for the
            // whole page, not one per row.
            ->with(['currentVersion', 'versions', 'legalCase'])
            ->search($search)
            ->when($tab === 'modelos', fn ($query) => $query->templates(), fn ($query) => $query->files())
            ->when($caseUuid !== '', fn ($query) => $query->whereHas(
                'legalCase',
                fn ($q) => $q->where('uuid', $caseUuid),
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('documents/index', [
            'documents' => DocumentResource::collection($documents),
            'filters' => ['busca' => $search, 'processo' => $caseUuid, 'aba' => $tab],
            'cases' => LegalCase::query()
                ->orderBy('title')
                ->get(['id', 'uuid', 'title'])
                ->map(fn (LegalCase $case) => ['id' => $case->id, 'uuid' => $case->uuid, 'title' => $case->title]),
            'upload' => [
                'extensions' => AllowedUploads::extensions(),
                'max_kilobytes' => AllowedUploads::MAX_KILOBYTES,
            ],
        ]);
    }

    public function store(StoreDocumentRequest $request, CreateDocument $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->file('file'), $request->user());

        return back()->with('success', 'Documento enviado.');
    }

    public function update(UpdateDocumentRequest $request, Document $document, UpdateDocument $action): RedirectResponse
    {
        $action->execute($document, $request->validated());

        return back()->with('success', 'Documento atualizado.');
    }

    public function destroy(Document $document, DeleteDocument $action): RedirectResponse
    {
        $this->authorize('delete', $document);

        $action->execute($document);

        return back()->with('success', 'Documento removido.');
    }
}
