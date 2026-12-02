<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCompanyMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $membership = $user->activeMembership();

        if (! $membership || ! $membership->company) {
            abort(403, 'Tu cuenta no posee una membresía empresarial activa o ha sido revocada.');
        }

        $request->attributes->set('activeMembership', $membership);
        $request->attributes->set('activeCompany', $membership->company);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');

        return $response;
    }
}
