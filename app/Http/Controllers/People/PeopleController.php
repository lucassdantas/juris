<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Services\People\PeopleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PeopleController extends Controller
{
    public function __construct(
        protected PeopleService $peopleService
    ) {}

    public function index(Request $request): Response
    {
    $people = Person::query()
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('cpf_cnpj', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('People/Index', [
            'people' => $people,
            'filters' => $request->only(['search']),
        ]);
    }

    public function show(Person person): Response
    {
        return Inertia::render('People/Show', [
            'person' =>person->load(['processParties.process']),
        ]);
    }
}
