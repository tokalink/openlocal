<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'error' => [
                    'message' => 'You did not provide an API key. You need to provide your API key in an Authorization header using Bearer auth (i.e. Authorization: Bearer YOUR_KEY).',
                    'type' => 'invalid_request_error',
                ]
            ], 401);
        }

        $apiKey = \App\Models\ApiKey::where('key', $token)->where('is_active', true)->first();

        if (!$apiKey) {
            return response()->json([
                'error' => [
                    'message' => 'Incorrect API key provided: ' . $token,
                    'type' => 'invalid_request_error',
                ]
            ], 401);
        }

        // Attach key or user to the request for logging
        $request->attributes->add(['api_key_id' => $apiKey->id]);

        return $next($request);
    }
}
