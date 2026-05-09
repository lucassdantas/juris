<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Financial\StoreFinancialRequest;
use App\Models\FinancialEntry;
use App\Services\Financial\FinancialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinancialController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index(Request $request): Response
    {
    $entries = FinancialEntry::query()
            ->with(['process'])
            ->orderBy('due_ $date', 'desc')
            ->paginate(20);

        return Inertia::render('Financial/Index', [
            'entries' => $entries,
            'stats' => [
                'receivable' => FinancialEntry::where('type', 'receita')->where('status', 'pendente')->sum('amount'),
                'received' => FinancialEntry::where('type', 'receita')->where('status', 'pago')->sum('amount'),
                'overdue' => FinancialEntry::where('status', 'atrasado')->sum('amount'),
            ]
        ]);
    }

    public function store(StoreFinancialRequest $request): RedirectResponse
    {
    $this->financialService->create($request->vali $dated(),$request->user());

        return redirect()->back()->with('success', 'Lançamento financeiro criado.');
    }
}
