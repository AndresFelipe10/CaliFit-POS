<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KovaIntegrationToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('services.kova.enabled', true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'La integración KOVA está desactivada en este servidor.',
            ], 503);
        }

        $configuredToken = (string) config('services.kova.token');
        $providedToken   = (string) $request->header('X-Kova-Token');

        if ($configuredToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            abort(401, 'No autorizado: Token de integración KOVA inválido.');
        }

        return $next($request);
    }
}
