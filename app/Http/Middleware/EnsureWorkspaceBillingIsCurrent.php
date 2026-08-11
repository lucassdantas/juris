<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trial vencido ou pagamento atrasado trava escrita, nunca leitura — um
 * advogado nunca deveria ficar sem ver um prazo fatal por falta de
 * pagamento (decisão da Fase 7). GET/HEAD sempre passam; as rotas de
 * "Plano e cobrança" e o logout também, para sempre haver um jeito de
 * resolver a pendência ou sair.
 *
 * No-op inteiro com BILLING_ENABLED desligado — comportamento idêntico ao
 * de antes desta fase até a flag ligar (ver config/billing.php).
 */
class EnsureWorkspaceBillingIsCurrent
{
    private const EXEMPT_ROUTE_PREFIXES = ['billing.', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('billing.enabled')) {
            return $next($request);
        }

        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?? '';

        foreach (self::EXEMPT_ROUTE_PREFIXES as $exempt) {
            if ($routeName === $exempt || str_starts_with($routeName, $exempt)) {
                return $next($request);
            }
        }

        $workspace = Auth::user()?->workspace;

        if ($workspace !== null && $workspace->billingStatus()->locksWrite()) {
            return back()->with('error', 'A assinatura do escritório está pendente. Regularize em Plano e cobrança para continuar.');
        }

        return $next($request);
    }
}
