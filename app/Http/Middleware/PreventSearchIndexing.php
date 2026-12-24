<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MySTAFF is an internal system, so no page belongs in a search engine.
 *
 * robots.txt keeps allowing crawlers on purpose: they have to be able to open
 * a page to see this header and drop it from their index.
 */
class PreventSearchIndexing
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        return $response;
    }
}
