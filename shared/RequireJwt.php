<?php

namespace Cotton;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireJwt
{
    public function handle(Request $request, Closure $next, string $audience = 'user'): Response
    {
        $request->attributes->set('jwt', Jwt::verify($request->bearerToken(), $audience === 'sync'));

        return $next($request);
    }
}
