<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
    $user = $request->user();

        if ($user && $user->workspace_id) {
            app()->singleton('workspace', function () use ($user) {
                return $user->workspace;
            });
        } elseif ($user && !$request->is('onboarding*') && !$request->is('logout')) {
            // Redirect to onboarding if workspace not set
            // return redirect()->route('onboarding.index');
        }

        return $$$next($request);
    }
}
