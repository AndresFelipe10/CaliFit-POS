<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientInventoryException;
use App\Http\Controllers\Controller;
use App\Models\Addition;
use App\Models\Product;
use App\Models\RestaurantOrder;
use App\Models\RestaurantOrderItem;
use App\Models\RestaurantOrderItemAddition;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\Kitchen\RecipeService;
use App\Services\Printing\PrintQueueService;
use App\Services\Restaurant\RestaurantOrderService;
use App\Services\Sales\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class KovaIntegrationController extends Controller
{
    /**
     * Devuelve el catálogo vendible (visible_en_kova = true, excluyendo insumos)
     * con estado real de disponibilidad (`agotado`) para emparejar SKUs desde KOVA.
     */
    public function catalog(): JsonResponse
    {
        $productsCollection = Product::visibleInKova()
            ->with([
                'category:id,name',
                'receta.items.ingrediente:id,nombre,stock,controla_stock',
                'optionGroups.options' => fn ($q) => $q->where('activo', true),
                'optionGroups.options.ingredients.ingrediente:id,nombre,stock,controla_stock',
            ])
            ->select([
                'id', 'sku', 'nombre', 'tipo_producto', 'tipo', 'category_id',
                'unidad_base', 'unidad', 'stock', 'precio_venta', 'requiere_desechable',
                'controla_stock', 'visible_en_kova',
            ])
            ->orderBy('nombre')
            ->get();

        app(RecipeService::class)->annotateProductOptionsCompatibility($productsCollection);

        $products = $productsCollection->map(function (Product $p) {
                $avail = $this->evaluateProductAvailability($p);

                return [
                    'id'                  => $p->id,
                    'sku'                 => $p->sku,
                    'nombre'              => $p->nombre,
                    'tipo_producto'       => $p->tipo_producto,
                    'tipo'                => $p->tipo ?? 'plato',
                    'categoria'           => $p->category?->name ?? 'General',
                    'requiere_desechable' => $p->requiresDisposablePackaging(),
                    'unidad_base'         => $p->unidad_base,
                    'unidad'              => $p->unidad ?? 'unidad',
                    'controla_stock'      => (bool) $p->controla_stock,
                    'visible_en_kova'     => (bool) $p->visible_en_kova,
                    'stock'               => (float) $p->stock,
                    'agotado'             => $avail['agotado'],
                    'disponible'          => ! $avail['agotado'],
                    'motivo_agotado'      => $avail['motivo'],
                    'precio_venta'        => (float) $p->precio_venta,
                    'option_groups'       => $p->optionGroups->map(fn ($g) => [
                        'id'                   => $g->id,
                        'nombre'               => $g->nombre,
                        'requerido'            => (bool) $g->requerido,
                        'replaces_group_id'    => $g->replaces_group_id ? (int) $g->replaces_group_id : null,
                        'replaces_group_title' => $g->getAttribute('replaces_group_title'),
                        'options'              => $g->options->map(fn ($o) => [
                            'id'                          => $o->id,
                            'nombre'                      => $o->nombre,
                            'precio_extra'                => (float) $o->precio_extra,
                            'agotado'                     => $this->isOptionOutOfStock($o),
                            'compatible_base_option_ids'  => $o->getAttribute('compatible_base_option_ids') ?? [],
                            'compatible_base_options'     => $o->getAttribute('compatible_base_option_names') ?? [],
                        ])->values()->all(),
                    ])->values()->all(),
                ];
            });

        $additions = Addition::query()
            ->where('activo', true)
            ->with('products:id,sku')
            ->select(['id', 'nombre', 'precio'])
            ->orderBy('nombre')
            ->get()
            ->map(fn (Addition $a) => [
                'id'           => $a->id,
                'nombre'       => $a->nombre,
                'precio'       => (float) $a->precio,
                'aplica_todos' => $a->products->isEmpty(),
                'dish_skus'    => $a->products->pluck('sku')->filter()->values()->all(),
            ]);

        $tables = RestaurantTable::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'capacity', 'status'])
            ->map(fn (RestaurantTable $t) => [
                'id'       => $t->id,
                'name'     => $t->name,
                'capacity' => (int) $t->capacity,
                'status'   => $t->status,
            ]);

        $disposableProduct = Product::findActiveDisposablePackagingProduct();
        $disposableCfg = \App\Models\Business::currentDisposableSettings();

        return response()->json([
            'ok'                 => true,
            'products'           => $products,
            'additions'          => $additions,
            'tables'             => $tables,
            'disposable_product' => $disposableProduct ? [
                'id'           => $disposableProduct->id,
                'sku'          => $disposableProduct->sku,
                'nombre'       => $disposableProduct->nombre,
                'precio_venta' => (float) $disposableProduct->precio_venta,
                'unidad_base'  => $disposableProduct->unidad_base,
                'stock'        => (float) $disposableProduct->stock,
                'billing_mode' => $disposableCfg['mode'],
            ] : null,
        ]);
    }

    /**
     * Crea o reactiva mesas dedicadas para KOVA en el POS ("Kova 1", "Kova 2", ...) sin tocar mesas reales existentes.
     */
    public function provisionTables(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:30'],
            'prefix'   => ['nullable', 'string', 'max:20'],
        ]);

        $count = (int) $validated['cantidad'];
        $prefix = trim((string) ($validated['prefix'] ?? 'Kova')) ?: 'Kova';
        $created = [];
        $existing = [];

        DB::transaction(function () use ($count, $prefix, &$created, &$existing) {
            for ($i = 1; $i <= $count; $i++) {
                $name = "{$prefix} {$i}";
                $table = RestaurantTable::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first();
                if ($table) {
                    if (! $table->is_active) {
                        $table->update(['is_active' => true]);
                    }
                    $existing[] = $table->name;
                } else {
                    $newTable = RestaurantTable::create([
                        'name'      => $name,
                        'capacity'  => 4,
                        'status'    => 'available',
                        'is_active' => true,
                    ]);
                    $created[] = $newTable->name;
                }
            }
        });

        $tables = RestaurantTable::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'capacity', 'status'])
            ->map(fn (RestaurantTable $t) => [
                'id'       => $t->id,
                'name'     => $t->name,
                'capacity' => (int) $t->capacity,
                'status'   => $t->status,
            ]);

        return response()->json([
            'ok'       => true,
            'created'  => $created,
            'existing' => $existing,
            'tables'   => $tables,
        ]);
    }

    /**
     * Registra pedidos desde KOVA:
     * - delivery / takeout: venta directa descontando inventario sin imprimir en POS (ya imprime en KOVA).
     * - table (en restaurante): abre/agrega a mesa e imprime únicamente comanda de cocina SIN descontar inventario todavía (se descuenta al facturar la mesa en el POS).
     */
    public function storeOrder(
        Request $request,
        SaleService $saleService,
        RestaurantOrderService $orderService,
        PrintQueueService $printQueueService
    ): JsonResponse {
        $validated = $request->validate([
            'external_reference'       => ['required', 'string', 'max:80'],
            'order_type'               => ['nullable', 'in:delivery,takeout,retail,table'],
            'table_id'                 => ['nullable', 'integer'],
            'table_name'               => ['nullable', 'string', 'max:50'],
            'append_to_existing_table' => ['nullable', 'boolean'],
            'payment_method'           => ['nullable', 'in:cash,card,transfer,other'],
            'delivery_fee'            => ['nullable', 'numeric', 'min:0'],
            'packaging_fee'           => ['nullable', 'numeric', 'min:0'],
            'customer_name'           => ['nullable', 'string', 'max:150'],
            'customer_phone'          => ['nullable', 'string', 'max:30'],
            'notes'                   => ['nullable', 'string', 'max:500'],
            'omit_unmapped_packaging' => ['nullable', 'boolean'],
            'disposable_sku'          => ['nullable', 'string', 'max:60'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.sku'                => ['nullable', 'string', 'max:60'],
            'items.*.nombre'             => ['required', 'string', 'max:160'],
            'items.*.cantidad'           => ['required', 'numeric', 'gt:0'],
            'items.*.precio'             => ['nullable', 'numeric', 'min:0'],
            'items.*.tipo_item'          => ['nullable', 'string', 'max:30'],
            'items.*.notas'              => ['nullable', 'string', 'max:500'],
            'items.*.selected_options'   => ['nullable', 'array'],
            'items.*.selected_options.*' => ['nullable', 'string', 'max:150'],
        ]);

        $externalRef = trim((string) $validated['external_reference']);
        $orderType = $validated['order_type'] ?? 'delivery';

        $existingSale = Sale::where('external_reference', $externalRef)->first();
        if ($existingSale) {
            return response()->json([
                'ok'                 => true,
                'idempotent'         => true,
                'sale_id'            => $existingSale->id,
                'invoice_number'     => $existingSale->invoice_number,
                'external_reference' => $externalRef,
            ]);
        }

        $existingOrder = RestaurantOrder::where('external_reference', $externalRef)->with('table')->first();
        if ($existingOrder) {
            return response()->json([
                'ok'                  => true,
                'idempotent'          => true,
                'mode'                => 'table',
                'restaurant_order_id' => $existingOrder->id,
                'order_number'        => $existingOrder->order_number,
                'table_id'            => $existingOrder->table_id,
                'table_name'          => $existingOrder->table?->name,
                'external_reference'  => $externalRef,
            ]);
        }

        $seller = $this->resolveIntegrationUser();
        if (! $seller) {
            return response()->json([
                'ok'      => false,
                'message' => 'No existe un usuario activo en CaliFit-POS para registrar la salida de inventario.',
            ], 500);
        }

        $activeProducts = Product::where('activo', true)
            ->with([
                'optionGroups.options' => fn ($q) => $q->where('activo', true),
                'optionGroups.options.ingredients.ingrediente:id,nombre',
            ])
            ->get();
        $activeAdditions = Addition::where('activo', true)->get();

        $resolvedProducts = [];
        $resolvedAdditions = [];
        $unmappedItems = [];
        $omittedItems = [];
        $omitPackaging = (bool) ($validated['omit_unmapped_packaging'] ?? true);
        $configuredDisposableSku = mb_strtoupper(trim((string) ($validated['disposable_sku'] ?? '')));
        $packagingFeeCoveredByProducts = 0.0;
        $recipeService = app(RecipeService::class);
        $disposableProductCache = null;
        if ($orderType !== 'table') {
            if ($configuredDisposableSku !== '') {
                $disposableProductCache = $activeProducts->first(
                    fn (Product $p) => mb_strtoupper(trim((string) $p->sku)) === $configuredDisposableSku && $p->tracksOwnStock()
                );
            }
            if (! $disposableProductCache) {
                $disposableProductCache = Product::findActiveDisposablePackagingProduct();
            }
        }

        foreach ($validated['items'] as $rawItem) {
            $sku = trim((string) ($rawItem['sku'] ?? ''));
            $nombre = trim((string) $rawItem['nombre']);
            $qty = round((float) $rawItem['cantidad'], 3);
            $tipoItem = strtolower(trim((string) ($rawItem['tipo_item'] ?? '')));
            $normName = $this->normalizeText($nombre);
            $isPackaging = $tipoItem === 'empaque'
                || mb_strtoupper($sku) === 'DESECHABLE'
                || ($configuredDisposableSku !== '' && mb_strtoupper($sku) === $configuredDisposableSku)
                || (bool) preg_match('/\b(desechable|empaque|porta|icopor|caja)\b/', $normName);

            $matchedProd = $this->findProductMatch($activeProducts, $sku, $nombre);
            if (! $matchedProd && $isPackaging && $disposableProductCache) {
                $matchedProd = $disposableProductCache;
            }
            if ($matchedProd) {
                if ($isPackaging && $orderType === 'table') {
                    $omittedItems[] = $nombre;
                    continue;
                }
                if ($disposableProductCache && (int) $matchedProd->id === (int) $disposableProductCache->id) {
                    $isPackaging = true;
                }
                $matchedOptions = $this->resolveProductOptions($matchedProd, $rawItem);
                try {
                    $recipeService->assertOptionsCompatibility($matchedProd, $matchedOptions['option_ids']);
                } catch (\InvalidArgumentException $e) {
                    return response()->json([
                        'ok'      => false,
                        'message' => $e->getMessage(),
                    ], 422);
                }
                $extUnitPrice = isset($rawItem['precio']) ? round((float) $rawItem['precio'], 2) : 0.0;
                $useExternalPackagingPrice = $isPackaging && $extUnitPrice > 0;
                $effectiveUnitPrice = $useExternalPackagingPrice
                    ? $extUnitPrice
                    : ((float) $matchedProd->precio_venta > 0
                        ? (float) $matchedProd->precio_venta
                        : ($extUnitPrice > 0 ? $extUnitPrice : 0.0));
                if ($isPackaging) {
                    $packagingFeeCoveredByProducts = round($packagingFeeCoveredByProducts + ($effectiveUnitPrice * $qty), 2);
                }

                $resolvedProducts[] = [
                    'product'                   => $matchedProd,
                    'product_id'                => $matchedProd->id,
                    'quantity'                  => $qty,
                    'additions'                 => [],
                    'options'                   => $matchedOptions['option_ids'],
                    'options_extra_price'       => $matchedOptions['extra_price'],
                    'unit_price_override'       => $useExternalPackagingPrice
                        ? $extUnitPrice
                        : ((float) $matchedProd->precio_venta <= 0 && $extUnitPrice > 0 ? $extUnitPrice : null),
                    'force_unit_price_override' => $useExternalPackagingPrice,
                    'effective_unit_price'      => $effectiveUnitPrice,
                    'notes'                     => $this->extractCustomerItemNotes($rawItem, $matchedProd, $matchedOptions['option_ids']),
                ];
                continue;
            }

            $matchedAdd = $this->findAdditionMatch($activeAdditions, $nombre);
            if ($matchedAdd) {
                $resolvedAdditions[] = [
                    'adicion_id' => $matchedAdd->id,
                    'quantity'   => $qty,
                    'price'      => (float) $matchedAdd->precio,
                    'nombre'     => $matchedAdd->nombre,
                ];
                continue;
            }

            if ($omitPackaging && $isPackaging) {
                $omittedItems[] = $nombre;
                continue;
            }

            $unmappedItems[] = $sku !== '' ? "{$nombre} (SKU: {$sku})" : $nombre;
        }

        if (! empty($unmappedItems)) {
            return response()->json([
                'ok'             => false,
                'message'        => 'Productos sin SKU/coincidencia en CaliFit-POS: ' . implode(', ', $unmappedItems),
                'unmapped_items' => $unmappedItems,
            ], 422);
        }

        if (empty($resolvedProducts)) {
            return response()->json([
                'ok'      => false,
                'message' => 'El pedido no contiene productos inventariables en CaliFit-POS.',
            ], 422);
        }

        // Adjuntar adiciones al primer plato compuesto disponible para que RecipeService las descuente
        if (! empty($resolvedAdditions)) {
            $targetIdx = null;
            foreach ($resolvedProducts as $idx => $rp) {
                if ($rp['product']->isDish() || $rp['product']->isPreparation()) {
                    $targetIdx = $idx;
                    break;
                }
            }
            if ($targetIdx === null) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Se recibieron adiciones sin ningún plato base para asociar su descuento en receta.',
                ], 422);
            }
            foreach ($resolvedAdditions as $add) {
                $resolvedProducts[$targetIdx]['additions'][] = [
                    'adicion_id' => $add['adicion_id'],
                    'quantity'   => $add['quantity'],
                ];
            }
        }

        if ($orderType === 'table') {
            return $this->storeDineInTableOrder(
                $validated,
                $externalRef,
                $seller,
                $resolvedProducts,
                $resolvedAdditions,
                $orderService,
                $printQueueService
            );
        }

        $deliveryFee = $orderType === 'takeout' ? 0.00 : round((float) ($validated['delivery_fee'] ?? 0.00), 2);
        $packagingFee = max(0.00, round((float) ($validated['packaging_fee'] ?? 0.00) - $packagingFeeCoveredByProducts, 2));
        $paymentMethod = $validated['payment_method'] ?? 'cash';

        // Calcular total autoritativo con los precios reales de CaliFit-POS (o precio KOVA si el producto está en $0)
        $posSubtotal = 0.0;
        foreach ($resolvedProducts as $rp) {
            $unitWithOpts = (float) ($rp['effective_unit_price'] ?? $rp['product']->precio_venta) + (float) ($rp['options_extra_price'] ?? 0);
            $posSubtotal += round($unitWithOpts * (float) $rp['quantity'], 2);
        }
        foreach ($resolvedAdditions as $add) {
            $posSubtotal += round((float) $add['price'] * (float) $add['quantity'], 2);
        }
        $posTotal = round($posSubtotal + $deliveryFee + $packagingFee, 2);

        $salePayload = [
            'order_type'                     => $orderType,
            'delivery_fee'                   => $deliveryFee,
            'packaging_fee'                  => $packagingFee,
            'customer_name'                  => $validated['customer_name'] ?? 'Cliente KOVA',
            'notes'                          => trim(($validated['notes'] ?? "Pedido KOVA {$externalRef}") . ' | [SIN IMPRESIÓN POS]'),
            'external_reference'             => $externalRef,
            'skip_print'                     => true,
            'allow_external_price_fallback'  => true,
            'allow_zero_total_external_sale' => true,
            'items'                          => array_map(fn ($rp) => [
                'product_id'                => $rp['product_id'],
                'quantity'                  => $rp['quantity'],
                'additions'                 => $rp['additions'],
                'options'                   => $rp['options'] ?? [],
                'unit_price_override'       => $rp['unit_price_override'] ?? null,
                'force_unit_price_override' => ! empty($rp['force_unit_price_override']),
            ], $resolvedProducts),
            'payments'                       => $posTotal > 0 ? [
                [
                    'method' => $paymentMethod,
                    'amount' => $posTotal,
                ],
            ] : [],
        ];

        try {
            $sale = $saleService->processSale($salePayload, $seller);
        } catch (InsufficientInventoryException|\InvalidArgumentException|\DomainException $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('[KovaIntegration] Error inesperado procesando pedido', [
                'external_reference' => $externalRef,
                'exception' => get_class($e),
            ]);

            return response()->json([
                'ok'      => false,
                'message' => 'Error interno procesando el pedido en el POS.',
            ], 500);
        }

        return response()->json([
            'ok'                 => true,
            'sale_id'            => $sale->id,
            'invoice_number'     => $sale->invoice_number,
            'external_reference' => $sale->external_reference,
            'omitted_items'      => $omittedItems,
            'skip_print'         => true,
        ], 201);
    }

    /**
     * Crea o agrega ítems a una mesa del restaurante desde KOVA e imprime la comanda de cocina sin facturar ni descontar inventario todavía.
     */
    protected function storeDineInTableOrder(
        array $validated,
        string $externalRef,
        User $seller,
        array $resolvedProducts,
        array $resolvedAdditions,
        RestaurantOrderService $orderService,
        PrintQueueService $printQueueService
    ): JsonResponse {
        try {
            $res = DB::transaction(function () use (
                $validated,
                $externalRef,
                $seller,
                $resolvedProducts,
                $resolvedAdditions,
                $orderService
            ) {
                $hasExplicitTable = ! empty($validated['table_id']) || trim((string) ($validated['table_name'] ?? '')) !== '';
                $appendAllowed = (bool) ($validated['append_to_existing_table'] ?? false);
                $lockedTable = null;
                $requestedTableName = trim((string) ($validated['table_name'] ?? '')) ?: null;
                $tableReassigned = false;
                $waitingForTable = false;
                $assignmentNotice = null;
                $activeOrder = null;

                if ($hasExplicitTable) {
                    $requested = $this->resolveTargetRestaurantTable(
                        isset($validated['table_id']) ? (int) $validated['table_id'] : null,
                        $validated['table_name'] ?? null
                    );

                    if ($requested) {
                        $requestedTableName = $requested->name;
                        /** @var RestaurantTable $candidateLocked */
                        $candidateLocked = RestaurantTable::where('id', $requested->id)->lockForUpdate()->firstOrFail();
                        $candidateActiveOrder = RestaurantOrder::where('table_id', $candidateLocked->id)
                            ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
                            ->latest('id')
                            ->lockForUpdate()
                            ->first();

                        $isCandidateFree = $candidateLocked->status === 'available' && $candidateActiveOrder === null;

                        if ($isCandidateFree) {
                            $lockedTable = $candidateLocked;
                        } elseif ($appendAllowed && $candidateActiveOrder !== null && ! empty($candidateActiveOrder->external_reference)) {
                            // Solo agregar tanda si el cliente solicitó explícitamente adicionar sobre SU misma mesa KOVA
                            $lockedTable = $candidateLocked;
                            $activeOrder = $candidateActiveOrder;
                        } else {
                            // P1 + P4: Mesa solicitada estaba ocupada -> buscar mesa libre alternativa (priorizando Kova X)
                            $fallback = $this->findNextFreeTableLocked([$candidateLocked->id]);
                            if ($fallback) {
                                $lockedTable = $fallback;
                                $tableReassigned = true;
                                $assignmentNotice = "Tu mesa solicitada ({$requestedTableName}) estaba ocupada; te asignamos la mesa {$fallback->name}.";
                            } else {
                                $waitingForTable = true;
                            }
                        }
                    } else {
                        // Mesa pedida no existe -> buscar una libre (o en espera si ninguna)
                        $fallback = $this->findNextFreeTableLocked();
                        if ($fallback) {
                            $lockedTable = $fallback;
                            if ($requestedTableName !== null) {
                                $tableReassigned = true;
                                $assignmentNotice = "La mesa '{$requestedTableName}' no estaba disponible; te asignamos la mesa {$fallback->name}.";
                            }
                        } else {
                            $waitingForTable = true;
                        }
                    }
                } else {
                    // Sin mesa solicitada: asignar atómicamente la primera mesa libre (priorizando Kova X)
                    $lockedTable = $this->findNextFreeTableLocked();
                    if (! $lockedTable) {
                        $waitingForTable = true;
                    }
                }

                $rawNotes = trim((string) ($validated['notes'] ?? ''));
                $waitTag = $waitingForTable
                    ? ' | EN ESPERA SIN MESA LIBRE' . ($requestedTableName ? " (solicitada: {$requestedTableName})" : '')
                    : ($tableReassigned && $requestedTableName ? " | REASIGNADA desde {$requestedTableName} (ocupada)" : '');
                $kovaTag = "PEDIDO DESDE KOVA PARA RESTAURANTE (SINCRONIZADO) | Ref: {$externalRef}{$waitTag}";
                // Priorizar las observaciones del cliente al inicio para evitar truncamiento en comandas de 500 caracteres
                $notesCombined = $rawNotes !== '' ? "{$rawNotes} | KOVA Ref: {$externalRef}{$waitTag}" : $kovaTag;
                if (mb_strlen($notesCombined) > 500) {
                    $notesCombined = mb_substr($notesCombined, 0, 500);
                }

                if ($activeOrder) {
                    $order = $activeOrder;
                    $batchNumber = (int) ($order->items()->max('batch_number') ?? 0) + 1;
                    $prevNotes = trim((string) $order->notes);
                    $batchNoteEntry = $rawNotes !== '' ? "{$rawNotes} | KOVA Ref: {$externalRef}{$waitTag}" : $kovaTag;
                    $appendedNotes = $prevNotes !== '' ? "{$prevNotes} | {$batchNoteEntry}" : $notesCombined;
                    $order->update([
                        'status'         => $order->status === 'open' ? 'in_kitchen' : $order->status,
                        'customer_name'  => $order->customer_name ?: ($validated['customer_name'] ?? 'Cliente KOVA'),
                        'delivery_phone' => $order->delivery_phone ?: ($validated['customer_phone'] ?? null),
                        'notes'          => mb_substr($appendedNotes, 0, 500),
                    ]);
                } else {
                    if ($lockedTable) {
                        $lockedTable->update(['status' => 'occupied']);
                    }
                    $order = RestaurantOrder::create([
                        'table_id'           => $lockedTable?->id,
                        'user_id'            => $seller->id,
                        'order_number'       => $this->generateRestaurantOrderNumber(),
                        'external_reference' => $externalRef,
                        'order_type'         => 'table',
                        'status'             => 'in_kitchen',
                        'guest_count'        => 1,
                        'customer_name'      => $validated['customer_name'] ?? 'Cliente KOVA',
                        'delivery_phone'     => $validated['customer_phone'] ?? null,
                        'waiter_name'        => $waitingForTable ? 'KOVA Espera' : 'KOVA Restaurante',
                        'delivery_fee'       => 0.00,
                        'packaging_fee'      => 0.00,
                        'subtotal'           => 0.00,
                        'total'              => 0.00,
                        'notes'              => $notesCombined,
                    ]);
                    $batchNumber = 1;
                    if ($waitingForTable) {
                        $assignmentNotice = "Todas las mesas están ocupadas en este momento. Tu pedido #{$order->order_number} quedó en lista de espera y se asignará apenas se libere una mesa.";
                    }
                }

                // Adjuntar adiciones al primer plato compuesto si no vienen atadas ya
                $firstDishIdx = null;
                foreach ($resolvedProducts as $idx => $rp) {
                    if ($rp['product']->isDish() || $rp['product']->isPreparation()) {
                        $firstDishIdx = $idx;
                        break;
                    }
                }
                if ($firstDishIdx === null && ! empty($resolvedProducts)) {
                    $firstDishIdx = 0;
                }

                foreach ($resolvedProducts as $idx => $rp) {
                    /** @var Product $product */
                    $product = $rp['product'];
                    $quantity = (float) $rp['quantity'];
                    $unitPrice = round((float) ($rp['effective_unit_price'] ?? $product->precio_venta), 2);
                    $lineSubtotal = round($quantity * $unitPrice, 2);

                    $itemCustomerNote = trim((string) ($rp['notes'] ?? ''));

                    $orderItem = RestaurantOrderItem::create([
                        'order_id'           => $order->id,
                        'product_id'         => $product->id,
                        'quantity'           => $quantity,
                        'unit_price'         => $unitPrice,
                        'subtotal'           => $lineSubtotal,
                        'notes'              => $itemCustomerNote !== '' ? mb_substr($itemCustomerNote, 0, 255) : null,
                        'status'             => 'kitchen',
                        'printed_to_kitchen' => true,
                        'batch_number'       => $batchNumber,
                    ]);

                    if (! empty($rp['options'])) {
                        $orderService->attachOptionsToOrderItem($orderItem, $product, $rp['options'], $quantity);
                    }

                    $addsToAttach = $rp['additions'] ?? [];
                    if ($idx === $firstDishIdx && ! empty($resolvedAdditions) && empty($addsToAttach)) {
                        $addsToAttach = $resolvedAdditions;
                    }

                    if (! empty($addsToAttach)) {
                        $addSum = 0.0;
                        foreach ($addsToAttach as $add) {
                            $addId = (int) ($add['adicion_id'] ?? $add['addition_id'] ?? 0);
                            if ($addId <= 0) {
                                continue;
                            }
                            $addModel = Addition::find($addId);
                            if (! $addModel) {
                                continue;
                            }
                            $addQty = round((float) ($add['quantity'] ?? 1), 3);
                            $addUnitPrice = round((float) $addModel->precio, 2);
                            $addSubtotal = round($addQty * $addUnitPrice, 2);

                            RestaurantOrderItemAddition::create([
                                'order_item_id' => $orderItem->id,
                                'adicion_id'    => $addModel->id,
                                'quantity'      => $addQty,
                                'unit_price'    => $addUnitPrice,
                                'subtotal'      => $addSubtotal,
                            ]);
                            $addSum += $addSubtotal;
                        }
                        if ($addSum > 0) {
                            $orderItem->subtotal = round((float) $orderItem->subtotal + $addSum, 2);
                            $orderItem->save();
                        }
                    }
                }

                $order->recalculateTotals();

                return [
                    'order'                => $order->fresh(['table', 'user']),
                    'table'                => $lockedTable?->fresh(),
                    'batchNumber'          => $batchNumber,
                    'tableReassigned'      => $tableReassigned,
                    'requestedTableName'   => $requestedTableName,
                    'waitingForTable'      => $waitingForTable,
                    'assignmentNotice'     => $assignmentNotice,
                ];
            });
        } catch (\DomainException|\InvalidArgumentException $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('[KovaIntegration] Error enviando pedido KOVA a mesa', [
                'external_reference' => $externalRef,
                'exception'          => get_class($e),
                'message'            => $e->getMessage(),
            ]);

            return response()->json([
                'ok'      => false,
                'message' => 'Error interno enviando el pedido de KOVA a mesa.',
            ], 500);
        }

        /** @var RestaurantOrder $order */
        $order = $res['order'];
        /** @var RestaurantTable|null $table */
        $table = $res['table'];
        $batchNumber = (int) $res['batchNumber'];

        $printJob = null;
        try {
            $printJob = $printQueueService->enqueueKitchenTicket($order, $batchNumber, false);
        } catch (\Throwable $e) {
            Log::warning('[KovaIntegration] No se pudo encolar comanda de cocina para pedido en mesa (orden registrada sin bloqueo)', [
                'external_reference'  => $externalRef,
                'restaurant_order_id' => $order->id,
                'exception'           => get_class($e),
                'message'             => $e->getMessage(),
            ]);
        }

        return response()->json([
            'ok'                   => true,
            'mode'                 => 'table',
            'restaurant_order_id'  => $order->id,
            'order_number'         => $order->order_number,
            'table_id'             => $table?->id,
            'table_name'           => $table?->name ?? 'En espera (sin mesa libre)',
            'table_reassigned'     => (bool) ($res['tableReassigned'] ?? false),
            'requested_table_name' => $res['requestedTableName'] ?? null,
            'waiting_for_table'    => (bool) ($res['waitingForTable'] ?? false),
            'assignment_notice'    => $res['assignmentNotice'] ?? null,
            'batch_number'         => $batchNumber,
            'external_reference'   => $externalRef,
            'kitchen_print_job_id' => $printJob?->id,
            'inventory_deducted'   => false,
        ], 201);
    }

    protected function findRestaurantOrderByKovaRef(string $ref, ?string $orderNumber = null): ?RestaurantOrder
    {
        $order = RestaurantOrder::with('table:id,name,status')
            ->where('external_reference', $ref)
            ->latest('id')
            ->first();

        if ($order) {
            return $order;
        }

        // Tandas adicionales agregadas a la misma mesa guardan su referencia KOVA en notes (Ref: DOM-xxxx / KOVA Ref: DOM-xxxx)
        $orderByNotes = RestaurantOrder::with('table:id,name,status')
            ->whereNotNull('external_reference')
            ->where(function ($q) use ($ref) {
                $q->where('notes', 'like', "%Ref: {$ref}")
                    ->orWhere('notes', 'like', "%Ref: {$ref} %")
                    ->orWhere('notes', 'like', "%Ref: {$ref}|%")
                    ->orWhere('notes', 'like', "%#{$ref}")
                    ->orWhere('notes', 'like', "%#{$ref} %")
                    ->orWhere('notes', 'like', "%#{$ref}|%");
            })
            ->latest('id')
            ->first();

        if ($orderByNotes) {
            return $orderByNotes;
        }

        $ordNum = trim((string) ($orderNumber ?? ''));
        if ($ordNum !== '') {
            return RestaurantOrder::with('table:id,name,status')
                ->where('order_number', $ordNum)
                ->whereNotNull('external_reference')
                ->latest('id')
                ->first();
        }

        return null;
    }

    /**
     * Consulta el estado actual de una orden de mesa originada en KOVA.
     * Permite a KOVA ocultar automáticamente pedidos cerrados/cobrados en POS.
     */
    public function orderStatus(Request $request, string $externalReference): JsonResponse
    {
        $ref = trim($externalReference);
        if ($ref === '') {
            return response()->json(['ok' => false, 'found' => false], 404);
        }

        $order = $this->findRestaurantOrderByKovaRef($ref, $request->query('order_number'));

        if (! $order) {
            $sale = Sale::where('external_reference', $ref)->latest('id')->first();
            if (! $sale) {
                return response()->json(['ok' => false, 'found' => false], 404);
            }

            return response()->json([
                'ok'                 => true,
                'found'              => true,
                'mode'               => 'sale',
                'status'             => $sale->status === 'cancelled' ? 'cancelled' : 'closed',
                'order_number'       => $sale->invoice_number,
                'table_id'           => null,
                'table_name'         => null,
                'external_reference' => $ref,
            ]);
        }

        return response()->json([
            'ok'                  => true,
            'found'               => true,
            'mode'                => 'table',
            'restaurant_order_id' => $order->id,
            'status'              => $order->status,
            'order_number'        => $order->order_number,
            'table_id'            => $order->table_id,
            'table_name'          => $order->table?->name,
            'table_status'        => $order->table?->status,
            'external_reference'  => $ref,
        ]);
    }

    protected function findNextFreeTableLocked(array $excludeIds = []): ?RestaurantTable
    {
        $candidates = RestaurantTable::where('is_active', true)
            ->where('status', 'available')
            ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->orderByRaw("CASE WHEN LOWER(name) LIKE 'kova%' THEN 0 ELSE 1 END, id ASC")
            ->lockForUpdate()
            ->get();

        foreach ($candidates as $candidate) {
            $hasActive = RestaurantOrder::where('table_id', $candidate->id)
                ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->exists();
            if (! $hasActive) {
                return $candidate;
            }
        }

        return null;
    }

    protected function resolveTargetRestaurantTable(?int $tableId, ?string $tableName): ?RestaurantTable
    {
        if ($tableId && $tableId > 0) {
            $byId = RestaurantTable::where('id', $tableId)->where('is_active', true)->first();
            if ($byId) {
                return $byId;
            }
        }

        $tables = RestaurantTable::where('is_active', true)->orderBy('id')->get();
        if ($tables->isEmpty()) {
            return null;
        }

        $nameRaw = trim((string) ($tableName ?? ''));
        if ($nameRaw !== '') {
            $normTarget = $this->normalizeText($nameRaw);
            // P2: coincidencia exacta por nombre normalizado funciona para mesas nombradas ("Terraza", "VIP", "Kova 1", etc.)
            foreach ($tables as $t) {
                if ($this->normalizeText($t->name) === $normTarget) {
                    return $t;
                }
            }

            // Solo usar coincidencia numérica si el texto es puramente un número o "mesa N"
            if (preg_match('/^(?:mesa|table|kova)?\s*(\d+)$/i', $nameRaw, $mNum)) {
                $wantedNum = (int) $mNum[1];
                foreach ($tables as $t) {
                    if (preg_match('/(\d+)/', $t->name, $tm) && (int) $tm[1] === $wantedNum) {
                        return $t;
                    }
                }
            }

            return null;
        }

        return null;
    }

    protected function generateRestaurantOrderNumber(): string
    {
        $candidateNumber = (RestaurantOrder::max('id') ?? 0) + 1;
        do {
            $candidate = sprintf('ORD-%06d', $candidateNumber);
            $exists = RestaurantOrder::where('order_number', $candidate)->exists();
            $candidateNumber++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Anula simétricamente en CaliFit-POS una venta o comanda de mesa creada desde KOVA.
     */
    public function cancelOrder(
        Request $request,
        string $externalReference,
        SaleService $saleService,
        RestaurantOrderService $orderService
    ): JsonResponse {
        $externalRef = trim($externalReference);
        $sale = Sale::where('external_reference', $externalRef)->first();
        if ($sale) {
            if ($sale->isCancelled()) {
                return response()->json([
                    'ok'             => true,
                    'idempotent'     => true,
                    'invoice_number' => $sale->invoice_number,
                    'status'         => $sale->status,
                ]);
            }

            $authorizer = $this->resolveIntegrationUser();
            if (! $authorizer) {
                return response()->json(['ok' => false, 'message' => 'Usuario integrador no disponible.'], 500);
            }

            $reason = trim((string) $request->input('reason', 'Cancelado desde KOVA Domicilios'));
            $cancelledSale = $saleService->cancelSale($sale, $authorizer, $reason !== '' ? $reason : 'Cancelado en KOVA');

            return response()->json([
                'ok'             => true,
                'invoice_number' => $cancelledSale->invoice_number,
                'status'         => $cancelledSale->status,
            ]);
        }

        $ro = RestaurantOrder::where('external_reference', $externalRef)->with('sale')->first();
        if (! $ro) {
            return response()->json([
                'ok'      => true,
                'omitted' => true,
                'message' => 'No existe venta o comanda asociada en CaliFit-POS para esa referencia.',
            ]);
        }

        if ($ro->status === 'cancelled') {
            return response()->json([
                'ok'           => true,
                'idempotent'   => true,
                'order_number' => $ro->order_number,
                'status'       => $ro->status,
            ]);
        }

        $authorizer = $this->resolveIntegrationUser();
        if (! $authorizer) {
            return response()->json(['ok' => false, 'message' => 'Usuario integrador no disponible.'], 500);
        }

        $reason = trim((string) $request->input('reason', 'Cancelado desde KOVA Domicilios'));
        if (mb_strlen($reason) < 5) {
            $reason = 'Cancelado desde KOVA Domicilios';
        }

        if ($ro->status === 'closed' && $ro->sale) {
            $cancelledSale = $saleService->cancelSale($ro->sale, $authorizer, $reason);
            return response()->json([
                'ok'             => true,
                'invoice_number' => $cancelledSale->invoice_number,
                'status'         => $cancelledSale->status,
            ]);
        }

        $cancelledOrder = $orderService->cancelOrder($ro, $reason, $authorizer);

        return response()->json([
            'ok'           => true,
            'order_number' => $cancelledOrder->order_number,
            'status'       => $cancelledOrder->status,
        ]);
    }

    protected function resolveIntegrationUser(): ?User
    {
        $configuredEmail = trim((string) config('services.kova.system_user_email', ''));
        if ($configuredEmail !== '') {
            $u = User::where('email', $configuredEmail)->where('is_active', true)->first();
            if ($u) {
                return $u;
            }

            Log::warning('[KovaIntegration] KOVA_SYSTEM_USER_EMAIL no encontrado o inactivo en users; aplicando fallback a usuario administrador activo.', [
                'configured_email' => $configuredEmail,
            ]);
        }

        $adminRoleId = Role::where('slug', Role::ROLE_ADMIN)->value('id');
        if ($adminRoleId) {
            $admin = User::where('role_id', $adminRoleId)->where('is_active', true)->orderBy('id')->first();
            if ($admin) {
                return $admin;
            }
        }

        $fallbackUser = User::where('is_active', true)->orderBy('id')->first();
        if (! $fallbackUser) {
            Log::error('[KovaIntegration] No existe ningún usuario activo en users para ejecutar operaciones de integración KOVA.', [
                'configured_email' => $configuredEmail !== '' ? $configuredEmail : null,
            ]);
        }

        return $fallbackUser;
    }

    protected function findProductMatch($products, string $sku, string $nombre): ?Product
    {
        if ($sku !== '') {
            $skuUpper = mb_strtoupper($sku);
            foreach ($products as $p) {
                if (mb_strtoupper(trim((string) $p->sku)) === $skuUpper) {
                    return $p;
                }
            }
        }

        $normTarget = $this->normalizeText($nombre);
        if ($normTarget === '') {
            return null;
        }

        foreach ($products as $p) {
            if ($this->normalizeText((string) $p->nombre) === $normTarget) {
                return $p;
            }
        }

        return null;
    }

    protected function findAdditionMatch($additions, string $nombre): ?Addition
    {
        $normTarget = $this->normalizeText($nombre);
        if ($normTarget === '') {
            return null;
        }

        foreach ($additions as $a) {
            if ($this->normalizeText((string) $a->nombre) === $normTarget) {
                return $a;
            }
        }

        return null;
    }

    /**
     * Empareja opciones seleccionadas desde KOVA (`selected_options` o `notas`) contra los grupos del plato.
     *
     * @return array{option_ids: array<int, int>, extra_price: float}
     */
    protected function resolveProductOptions(Product $product, array $rawItem): array
    {
        $groups = $product->optionGroups;
        if ($groups->isEmpty()) {
            return ['option_ids' => [], 'extra_price' => 0.0];
        }

        $entries = [];
        $pushToken = function (string $tok) use (&$entries) {
            $tok = trim($tok);
            if ($tok === '') {
                return;
            }
            if (str_contains($tok, ':')) {
                [$grpRaw, $valRaw] = explode(':', $tok, 2);
                $grpNorm = $this->normalizeText($grpRaw);
                $valNorm = $this->normalizeText($valRaw);
                if ($valNorm !== '') {
                    $entries[] = ['group' => $grpNorm !== '' ? $grpNorm : null, 'value' => $valNorm];
                }
                return;
            }
            $normFull = $this->normalizeText($tok);
            if ($normFull !== '') {
                $entries[] = ['group' => null, 'value' => $normFull];
            }
        };

        foreach (($rawItem['selected_options'] ?? []) as $optStr) {
            $pushToken((string) $optStr);
        }

        $notasRaw = trim((string) ($rawItem['notas'] ?? ''));
        if ($notasRaw !== '') {
            $tokens = preg_split('/[,;|+\n\/\x{2022}]+/u', $notasRaw) ?: [];
            foreach ($tokens as $tok) {
                $pushToken($tok);
            }
        }

        if (empty($entries)) {
            return ['option_ids' => [], 'extra_price' => 0.0];
        }

        $groupMatchesTokenLabel = function ($group, string $labelNorm): bool {
            $grpNorm = $this->normalizeText((string) $group->nombre);
            $grpShort = trim((string) preg_replace('/^elige\s+(?:tu\s+)?/i', '', $grpNorm));

            return $labelNorm === $grpNorm
                || ($grpShort !== '' && $labelNorm === $grpShort)
                || (strlen($labelNorm) >= 4 && $grpNorm !== '' && (str_contains($grpNorm, $labelNorm) || str_contains($labelNorm, $grpNorm))
                    && (str_contains($labelNorm, 'agranda') === str_contains($grpNorm, 'agranda')));
        };

        $matchedIds = [];
        $extraPrice = 0.0;

        foreach ($groups as $group) {
            // Si un token trae etiqueta de grupo que coincide con algún grupo del plato,
            // solo debe evaluarse en ese(os) grupo(s). Si su etiqueta no coincide con ninguno
            // (ej. prefijo genérico "Proteína:" en "ELIGA SU BATIDO"), solo se usa en grupos base.
            $groupCandidates = [];
            foreach ($entries as $entry) {
                if ($entry['group'] !== null) {
                    if ($groupMatchesTokenLabel($group, $entry['group'])) {
                        $groupCandidates[] = $entry['value'];
                    } else {
                        $matchesAnyOther = $groups->contains(fn ($g) => $groupMatchesTokenLabel($g, $entry['group']));
                        if (! $matchesAnyOther && $group->replaces_group_id === null) {
                            $groupCandidates[] = $entry['value'];
                        }
                    }
                } else {
                    $groupCandidates[] = $entry['value'];
                }
            }
            $groupCandidates = array_values(array_unique($groupCandidates));
            if (empty($groupCandidates)) {
                continue;
            }

            $bestOpt = null;
            $bestScore = 0;

            foreach ($group->options as $opt) {
                $optNorm = $this->normalizeText((string) $opt->nombre);
                if ($optNorm === '') {
                    continue;
                }

                foreach ($groupCandidates as $cand) {
                    if ($cand === $optNorm) {
                        $bestOpt = $opt;
                        $bestScore = 1000;
                        break 2;
                    }
                    if (strlen($optNorm) >= 3 && strlen($cand) >= 3) {
                        if (str_contains($cand, $optNorm) || str_contains($optNorm, $cand)) {
                            $score = 100 + min(strlen($optNorm), strlen($cand));
                            if ($score > $bestScore) {
                                $bestScore = $score;
                                $bestOpt = $opt;
                            }
                        }
                    }
                }
            }

            if ($bestOpt) {
                $matchedIds[] = $bestOpt->id;
                $extraPrice += (float) $bestOpt->precio_extra;
            }
        }

        return [
            'option_ids'  => array_values(array_unique($matchedIds)),
            'extra_price' => round($extraPrice, 2),
        ];
    }

    /**
     * Extrae las observaciones libres escritas por el cliente en KOVA para el plato,
     * descartando segmentos que solo repiten opciones ya emparejadas en el POS.
     *
     * @param  array<int, int>  $matchedOptionIds
     */
    protected function extractCustomerItemNotes(array $rawItem, Product $product, array $matchedOptionIds): string
    {
        $raw = trim((string) ($rawItem['notas'] ?? ''));
        if ($raw === '') {
            return '';
        }

        $matchedOptNorms = [];
        $matchedGroupOptNorms = [];
        if (! empty($matchedOptionIds)) {
            foreach ($product->optionGroups as $group) {
                $grpNorm = $this->normalizeText((string) $group->nombre);
                foreach ($group->options as $opt) {
                    if (! in_array((int) $opt->id, $matchedOptionIds, true)) {
                        continue;
                    }
                    $optNorm = $this->normalizeText((string) $opt->nombre);
                    if ($optNorm !== '') {
                        $matchedOptNorms[$optNorm] = true;
                        if ($grpNorm !== '') {
                            $matchedGroupOptNorms[$grpNorm . ' ' . $optNorm] = true;
                        }
                    }
                }
            }
        }

        $segments = preg_split('/[\|\n\x{2022}]+/u', $raw) ?: [$raw];
        $kept = [];

        foreach ($segments as $seg) {
            $seg = trim((string) $seg);
            if ($seg === '' || mb_strtolower($seg) === 'pedido desde kova') {
                continue;
            }

            $segNorm = $this->normalizeText($seg);
            if (isset($matchedOptNorms[$segNorm]) || isset($matchedGroupOptNorms[$segNorm])) {
                continue;
            }

            if (str_contains($seg, ':')) {
                [, $after] = explode(':', $seg, 2);
                $afterNorm = $this->normalizeText($after);
                if ($afterNorm !== '' && isset($matchedOptNorms[$afterNorm])) {
                    continue;
                }
            }

            $kept[] = $seg;
        }

        return trim(implode(' | ', $kept));
    }

    protected function normalizeText(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($value)));
        $clean = preg_replace('/[^a-z0-9\s]/', ' ', $ascii) ?? '';

        return trim((string) (preg_replace('/\s+/', ' ', $clean) ?? ''));
    }

    /**
     * Evalúa disponibilidad real para 1 unidad de producto (directo con stock o por receta/opciones).
     *
     * @return array{agotado: bool, motivo: ?string}
     */
    protected function evaluateProductAvailability(Product $product): array
    {
        if (! $product->usesRecipe()) {
            if ((bool) $product->controla_stock && (float) $product->stock <= 0.0001) {
                return ['agotado' => true, 'motivo' => "Sin stock de {$product->nombre}"];
            }

            return ['agotado' => false, 'motivo' => null];
        }

        if ($product->receta && $product->receta->activa) {
            foreach ($product->receta->items as $item) {
                $ing = $item->ingrediente;
                $req = (float) $item->cantidad_por_porcion;
                if ($req <= 0 || ! $ing) {
                    continue;
                }
                if ((bool) ($ing->controla_stock ?? true) && (float) $ing->stock < $req) {
                    return ['agotado' => true, 'motivo' => "Falta stock de {$ing->nombre}"];
                }
            }
        }

        foreach ($product->optionGroups as $group) {
            if (! $group->requerido || $group->options->isEmpty()) {
                continue;
            }
            $hasAvailableOption = $group->options->contains(fn ($opt) => ! $this->isOptionOutOfStock($opt));
            if (! $hasAvailableOption) {
                return ['agotado' => true, 'motivo' => "Sin opciones disponibles en {$group->nombre}"];
            }
        }

        return ['agotado' => false, 'motivo' => null];
    }

    protected function isOptionOutOfStock($option): bool
    {
        foreach ($option->ingredients as $ingPivot) {
            $ing = $ingPivot->ingrediente;
            $req = (float) $ingPivot->cantidad_por_porcion;
            if ($req <= 0 || ! $ing) {
                continue;
            }
            if ((bool) ($ing->controla_stock ?? true) && (float) $ing->stock < $req) {
                return true;
            }
        }

        return false;
    }
}
