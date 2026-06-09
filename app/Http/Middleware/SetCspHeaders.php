<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCspHeaders
{
    /**
     * Restringe quais origens podem incorporar as respostas da aplicação.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $frameAncestors = trim((string) config('security.csp.frame_ancestors', "'self'"));

        $response->headers->remove('X-Frame-Options');
        $response->headers->set(
            'Content-Security-Policy',
            "frame-ancestors {$frameAncestors}"
        );

        return $response;
    }
}
