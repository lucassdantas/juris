<?php

namespace App\Http\Controllers\Process;

use App\Http\Controllers\Controller;
use App\Http\Requests\Process\StoreProcessRequest;
use App\Models\Process;
use App\Services\Process\ProcessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProcessController extends Controller
{
    public function __construct(
        protected ProcessService $processService
    ) {}

    public function index(Request $request): Response
    {
    $processes = Process::query()
            ->with(['category', 'court', 'responsibleUser'])
            ->when($request->search, fn($q, $s) => $q->where('number', 'like', "%{$s}%"))
            ->when($request->status, fn($q, $s) => $q->where('status',$s))
            ->orderBy($request->sort ?? 'created_at',$request->direction ?? 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Processos/Index', [
            'processes' => $processes,
            'filters' => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function show(Process $process): Response
    {
    $this->authorize('view',$process);

        return Inertia::render('Processos/Show', [
            'process' => $proces $s->load([
                'category',
                'court',
                'responsibleUser',
                'parties.person',
                'events.documents',
                'financialEntries',
                'calendarEvents'
            ]),
        ]);
    }

    public function store(StoreProcessRequest $request): RedirectResponse
    {
    $process =$this->processService->create(
        $request->vali $dated(),
        $request->user()
        );

        return redirect()->route('processos.show',$process)
            ->with('success', 'Processo criado com sucesso.');
    }

    public function up $date(StoreProcessRequest $request, Process $process): RedirectResponse
    {
    $this->authorize('up $date',$process);

    $this->processService->up $date($process,$request->vali $dated());

        return redirect()->back()
            ->with('success', 'Processo atualizado com sucesso.');
    }

    public function destroy(Process $process): RedirectResponse
    {
    $this->authorize('delete',$process);

    $proces $s->delete();

        return redirect()->route('processos.index')
            ->with('success', 'Processo excluído com sucesso.');
    }
}
