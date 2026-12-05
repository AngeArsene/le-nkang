<?php

namespace App\Http\Middleware;

use App\ValueObjects\VisitorId;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Assign a persistent visitor identifier to incoming requests.
 */
class AssignVisitorId
{
    /**
     * Resolve the visitor ID for the current request and queue its cookie.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $visitorId = VisitorId::resolve($request->cookie('visitor_id'));

        $request->attributes->set('visitor_id', $visitorId);
        Cookie::queue('visitor_id', (string) $visitorId, 60 * 24 * 365);

        return $next($request);
    }
}
