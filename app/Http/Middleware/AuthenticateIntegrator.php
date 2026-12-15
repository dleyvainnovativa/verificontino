<?php

namespace App\Http\Middleware;

use App\Models\Integrator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an integrator by its Bearer API key. On success the
 * Integrator model is attached to the request for controllers to read.
 */
class AuthenticateIntegrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (empty($token)) {
            return response()->json(['message' => 'Missing API key.'], 401);
        }

        $integrator = Integrator::query()
            ->where('api_key_hash', Integrator::hashApiKey($token))
            ->first();

        if ($integrator === null || ! $integrator->isActive()) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        $request->attributes->set('integrator', $integrator);

        return $next($request);
    }
}
