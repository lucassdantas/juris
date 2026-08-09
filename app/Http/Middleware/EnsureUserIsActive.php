<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cobre quem já estava logado no momento em que um admin desativou seu
 * acesso: LoginRequest barra um login novo, DeactivateTeamMember já apaga
 * as sessões dele, mas uma sessão de outro dispositivo — ou uma que a
 * exclusão não alcançou a tempo — só é pega na próxima requisição, aqui.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user?->isDeactivated()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
