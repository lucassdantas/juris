<?php

namespace App\Http\Controllers\Template;

use App\Http\Controllers\Controller;
use App\Models\Template;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    public function index(Request $request): Response
    {
    $templates = Template::query()
            ->orderBy('name')
            ->paginate(12);

        return Inertia::render('Templates/Index', [
            'templates' => $templates,
        ]);
    }
}
