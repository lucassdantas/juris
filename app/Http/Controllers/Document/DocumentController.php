<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
    $documents = Document::query()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
        ]);
    }

    public function download(Document $document)
    {
        return response()->download(storage_path('app/' .$document->file_path),$document->name);
    }
}
