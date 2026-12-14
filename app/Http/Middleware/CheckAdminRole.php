<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    /**
     * Consente l'accesso solo ad amministratori e sviluppatori.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && in_array(Auth::user()->role, ['amministratore', 'sviluppatore'], true)) {
            return $next($request);
        }

        return redirect('dashboard')->with('error', 'Accesso non autorizzato.');
    }
}
