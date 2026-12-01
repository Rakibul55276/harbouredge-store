<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps only the customer REST API of the Bagisto API package open.
 *
 * HarbourEdge staff manage the store in the web admin panel, and the mobile app is for customers
 * and talks REST, so the admin API (/api/admin) and GraphQL (/api/graphql, /api/graphiql) answer
 * 404. GraphQL is closed as well because it would bypass the Saudi address checks on the REST
 * checkout endpoints.
 */
class RestrictApi
{
    /**
     * The API paths that are switched off.
     *
     * @var array<int, string>
     */
    protected array $blocked = [
        'api/admin',
        'api/admin/*',
        'api/graphql',
        'api/graphql/*',
        'api/graphiql',
        'api/graphiql/*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(...$this->blocked)) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        return $next($request);
    }
}
