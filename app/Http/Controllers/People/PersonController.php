<?php

namespace App\Http\Controllers\People;

use App\Actions\People\CreatePerson;
use App\Actions\People\DeletePerson;
use App\Actions\People\UpdatePerson;
use App\Enums\PersonType;
use App\Http\Controllers\Controller;
use App\Http\Requests\People\StorePersonRequest;
use App\Http\Requests\People\UpdatePersonRequest;
use App\Http\Resources\PersonResource;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Person::class);

        $search = $request->string('busca')->trim()->value();

        $people = Person::query()
            ->search($search)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('people/index', [
            'people' => PersonResource::collection($people),
            'filters' => ['busca' => $search],
            'types' => collect(PersonType::cases())
                ->map(fn (PersonType $type) => [
                    'value' => $type->value,
                    'label' => $type->label(),
                    'document_label' => $type->documentLabel(),
                ]),
        ]);
    }

    public function store(StorePersonRequest $request, CreatePerson $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Pessoa cadastrada.');
    }

    public function update(UpdatePersonRequest $request, Person $person, UpdatePerson $action): RedirectResponse
    {
        $action->execute($person, $request->validated());

        return back()->with('success', 'Pessoa atualizada.');
    }

    public function destroy(Person $person, DeletePerson $action): RedirectResponse
    {
        $this->authorize('delete', $person);

        $action->execute($person);

        return back()->with('success', 'Pessoa removida.');
    }
}
