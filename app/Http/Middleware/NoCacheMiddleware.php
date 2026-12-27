<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoCacheMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof Response) {
            return $response;
        }

        $isPublicHomepage = $request->isMethodSafe()
            && ($request->routeIs('home', 'developers') || $request->is('/', 'developers'))
            && $response->getStatusCode() === 200;

        if ($isPublicHomepage && ! $request->user()) {
            $response->headers->set('Cache-Control', 'public, max-age=300');
            $response->headers->remove('Pragma');
            $response->headers->remove('Expires');

            return $response;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        if (! $isPublicHomepage) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
