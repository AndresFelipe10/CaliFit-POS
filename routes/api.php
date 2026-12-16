<?php

use App\Http\Controllers\Api\KovaIntegrationController;
use App\Http\Controllers\Api\PrintAgentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for Windows Print Agent (ESC/POS Centralized Queue)
|--------------------------------------------------------------------------
| Estas rutas son consumidas por el script de polling en el PC Windows del local
| protegido mediante el middleware X-Print-Token.
*/

Route::middleware(['print.agent', 'throttle:180,1'])->prefix('print')->group(function () {
    Route::post('/siguiente', [PrintAgentController::class, 'siguiente']);
    Route::post('/listo/{job?}', [PrintAgentController::class, 'listo']);
    Route::post('/error/{job?}', [PrintAgentController::class, 'error']);
});

/*
|--------------------------------------------------------------------------
| API Routes for KOVA Domicilios (Descuento Automático de Inventario)
|--------------------------------------------------------------------------
| Solo registra la venta/descuento atómico en inventario sin imprimir ticket
| en CaliFit-POS (la impresión ya ocurre en KOVA).
*/
Route::middleware(['kova.integration', 'throttle:120,1'])->prefix('integrations/kova')->group(function () {
    Route::get('/catalog', [KovaIntegrationController::class, 'catalog']);
    Route::post('/tables/provision', [KovaIntegrationController::class, 'provisionTables']);
    Route::post('/orders', [KovaIntegrationController::class, 'storeOrder']);
    Route::get('/orders/{externalReference}/status', [KovaIntegrationController::class, 'orderStatus']);
    Route::post('/orders/{externalReference}/cancel', [KovaIntegrationController::class, 'cancelOrder']);
});

