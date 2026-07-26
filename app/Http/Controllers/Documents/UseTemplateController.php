<?php

namespace App\Http\Controllers\Documents;

use App\Actions\Documents\DuplicateTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\UseTemplateRequest;
use App\Models\Document;
use App\Models\LegalCase;
use Illuminate\Http\RedirectResponse;

/**
 * "Usar modelo": copies a template into a case as a new document at v1.
 * That is what a template IS in practice — a starting point, not a shared file.
 */
class UseTemplateController extends Controller
{
    public function __invoke(UseTemplateRequest $request, Document $document, DuplicateTemplate $action): RedirectResponse
    {
        $this->authorize('view', $document);

        abort_unless($document->is_template, 404);

        $case = LegalCase::query()->findOrFail($request->integer('legal_case_id'));

        $copy = $action->execute($document, $case, $request->user(), $request->string('title')->value() ?: null);

        return redirect()
            ->route('cases.show', $case)
            ->with('success', "\"{$copy->title}\" foi copiado para o processo.");
    }
}
