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
            return response()->json([
                'ok'      => false,
                'message' => 'No autorizado: Token de integración KOVA inválido.',
            ], 401);
        }

        // Aislamiento estricto multi-empresa opcional: si KOVA_ALLOWED_EMPRESA_ID está definido en .env,
        // solo esa empresa exacta de KOVA puede comunicarse con esta instancia POS.
        $allowedEmpresaId = trim((string) config('services.kova.empresa_id', ''));
        if ($allowedEmpresaId !== '') {
            $incomingEmpresaId = trim((string) $request->header('X-Kova-Empresa-Id', ''));
            if ($incomingEmpresaId === '' || ! hash_equals($allowedEmpresaId, $incomingEmpresaId)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Aislamiento multi-empresa: este POS está vinculado exclusivamente a otra empresa en KOVA.',
                ], 403);
            }
        }

        return $next($request);
    }
}
