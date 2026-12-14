<?php

namespace Cotton;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->attributes->get('jwt')->role, $roles, true), 403, 'Akses ini tidak diizinkan untuk peran Anda');

        return $next($request);
    }
}
