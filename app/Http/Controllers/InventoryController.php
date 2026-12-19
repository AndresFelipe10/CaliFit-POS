<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientInventoryException;
use App\Http\Requests\StoreInventoryAdjustmentRequest;
use App\Http\Requests\StoreInventoryEntryRequest;
use App\Http\Requests\StoreInventoryWasteRequest;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Inventory\InventoryKardexService;
use App\Services\Inventory\InventoryService;
use App\Traits\PersistsIndexFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InventoryController extends Controller
{
    use PersistsIndexFilters;

    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Muestra el panel integral de inventario con alertas determinísticas y catálogo clasificado.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($clearRedirect = $this->syncStickyFilters($request, 'inventory', ['search', 'category_id', 'tipo', 'insumo_tipo', 'stock_state'], 'inventory.index')) {
            return $clearRedirect;
        }

        $baseQuery = Product::where('activo', true)
            ->where(function ($q) {
                $q->where('controla_stock', true)
                    ->orWhere('usable_en_recetas', true);
            })
            ->whereNotIn('tipo', ['plato', 'batido'])
            ->with('category');

        $allInventoryProducts = (clone $baseQuery)->orderBy('tipo_producto')->orderBy('nombre')->get();

        if ($search = trim((string) $request->input('search', ''))) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }
        if ($catId = $request->input('category_id')) {
            $baseQuery->where('category_id', $catId);
        }
        if ($tipo = $request->input('tipo')) {
            if ($tipo === 'bebida') {
                $baseQuery->whereIn('tipo', ['bebida', 'agua']);
            } elseif ($tipo === 'venta_directa') {
                $baseQuery->where('tipo_producto', 'SUPLEMENTO');
            } elseif (in_array($tipo, ['plato', 'agua', 'batido', 'suplemento', 'insumo'], true)) {
                $baseQuery->where('tipo', $tipo);
            } elseif (in_array($tipo, ['INSUMO', 'SUPLEMENTO'], true)) {
                $baseQuery->where('tipo_producto', $tipo);
            }
        }
        if ($insumoTipo = $request->input('insumo_tipo')) {
            $normInsumo = \App\Support\CatalogClassification::normalizeInsumoTipo($insumoTipo);
            $baseQuery->where('tipo_producto', 'INSUMO')->where(function ($q) use ($normInsumo) {
                $q->where('insumo_tipo', $normInsumo);
                if ($normInsumo === 'cocina') {
                    $q->orWhereNull('insumo_tipo');
                }
            });
        }

        $products = $baseQuery->orderBy('tipo_producto')->orderBy('nombre')->get();

        // Clasificación de estado, uso y reposición sugerida (E2)
        $products->each(function ($p) {
            $stock = (float) $p->stock;
            $min = (float) $p->stock_minimo;
            $controlaStock = $p->getAttribute('controla_stock') === null ? true : (bool) $p->controla_stock;
            $usableEnRecetas = (bool) ($p->usable_en_recetas ?? ($p->tipo_producto === 'INSUMO'));

            if (! $controlaStock) {
                $p->status_stock = 'sin_control';
                $p->status_label = 'Sin control de stock';
                $p->status_class = 'bg-info-subtle text-info border border-info-subtle';
                $p->sugerido_reposicion = 0;
            } elseif ($stock <= 0) {
                $p->status_stock = 'agotado';
                $p->status_label = 'Agotado';
                $p->status_class = 'bg-danger text-white';
                $p->sugerido_reposicion = max(0, round(($min * 1.5) - $stock, 3));
            } elseif ($min > 0 && $stock <= $min) {
                $p->status_stock = 'bajo';
                $p->status_label = 'Bajo Stock';
                $p->status_class = 'bg-warning text-dark';
                $p->sugerido_reposicion = max(0, round(($min * 1.5) - $stock, 3));
            } else {
                $p->status_stock = 'normal';
                $p->status_label = 'Disponible';
                $p->status_class = 'bg-success text-white';
                $p->sugerido_reposicion = max(0, round(($min * 1.5) - $stock, 3));
            }

            $p->uso_label = ! $controlaStock
                ? 'Receta · Sin control'
                : ($usableEnRecetas ? 'Recetas' : 'Venta directa');
        });

        if ($stockState = $request->input('stock_state')) {
            $products = $products->filter(fn ($p) => match ($stockState) {
                'disponible' => $p->status_stock === 'normal',
                'bajo' => $p->status_stock === 'bajo',
                'agotado' => $p->status_stock === 'agotado',
                'sin_control' => $p->status_stock === 'sin_control',
                default => true,
            })->values();
        }

        $insumos = $products->filter(fn ($p) => ($p->tipo ?? null) === 'insumo' || $p->tipo_producto === 'INSUMO')->values();
        $insumosCocina = $insumos->filter(fn ($p) => ($p->insumo_tipo ?? 'cocina') === 'cocina')->values();
        $insumosBebidas = $insumos->filter(fn ($p) => $p->insumo_tipo === 'bebidas')->values();
        $insumosDeportivos = $insumos->filter(fn ($p) => $p->insumo_tipo === 'deportivo')->values();
        $bebidas = $products->filter(fn ($p) => in_array($p->tipo ?? '', ['bebida', 'agua'], true))->values();
        $suplementos = $products->filter(fn ($p) => ! in_array($p->tipo ?? '', ['bebida', 'agua'], true) && (($p->tipo ?? null) === 'suplemento' || $p->tipo_producto === 'SUPLEMENTO'))->values();
        $ventaDirecta = $products->filter(fn ($p) => $p->tipo_producto === 'SUPLEMENTO')->values();
        $platos = collect();
        $preparaciones = collect();

        // Métricas de cabecera
        $lowStockCount = $products->where('status_stock', 'bajo')->count();
        $outOfStockCount = $products->where('status_stock', 'agotado')->count();
        $totalEstimatedValue = $products->sum(fn ($p) => (float) $p->stock * (float) $p->precio_compra);

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $categories = \App\Models\Category::menuCategories()->orderBy('name')->get();
        $disposableProduct = Product::findActiveDisposablePackagingProduct();
        $disposableSettings = \App\Models\Business::currentDisposableSettings();

        return view('inventory.index', compact(
            'products',
            'allInventoryProducts',
            'insumos',
            'insumosCocina',
            'insumosBebidas',
            'insumosDeportivos',
            'ventaDirecta',
            'bebidas',
            'suplementos',
            'platos',
            'preparaciones',
            'lowStockCount',
            'outOfStockCount',
            'totalEstimatedValue',
            'suppliers',
            'categories',
            'disposableProduct',
            'disposableSettings'
        ));
    }

    /**
     * Muestra el historial cronológico y trazabilidad de movimientos de inventario.
     */
    public function movements(Request $request): View
    {
        $query = InventoryMovement::with(['product', 'user']);

        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $movements = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $products = Product::orderBy('nombre')->get();

        return view('inventory.movements', compact('movements', 'products', 'productId', 'type', 'dateFrom', 'dateTo'));
    }

    /**
     * Panel Kardex contable completo (Día / Semana / Mes / Rango) con conciliación exacta y descargas.
     */
    public function kardex(Request $request): View
    {
        $filters = $request->only([
            'period', 'ref_date', 'month_value', 'date_from', 'date_to',
            'search', 'category_id', 'tipo', 'only_with_movements',
        ]);

        $kardex = app(InventoryKardexService::class)->buildKardex($filters);

        return view('inventory.kardex', $kardex);
    }

    /**
     * Exporta el Kardex filtrado en Excel (.xlsx con fórmulas y trazabilidad) o CSV.
     */
    public function exportKardex(Request $request): Response
    {
        $filters = $request->only([
            'period', 'ref_date', 'month_value', 'date_from', 'date_to',
            'search', 'category_id', 'tipo', 'only_with_movements',
        ]);

        $kardexService = app(InventoryKardexService::class);
        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            return $kardexService->streamCsv($filters);
        }

        return $kardexService->exportXlsx($filters);
    }

    /**
     * Redirige al panel unificado de inventario preseleccionando el modal de entrada.
     */
    public function create(Request $request): RedirectResponse
    {
        $params = [];
        if ($productId = $request->query('product_id')) {
            $params['entry_product_id'] = (int) $productId;
        } else {
            $params['open_entry'] = 1;
        }

        return redirect()->route('inventory.index', $params);
    }

    /**
     * Registra una entrada por compra con conversión automática oficial.
     */
    public function storeEntry(StoreInventoryEntryRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->product_id);

        $convertedQuantity = $this->inventoryService->convertPurchaseUnit(
            (float) $request->purchase_quantity,
            $request->purchase_unit,
            $product
        );

        $reason = $request->notes ?? "Entrada por compra ({$request->purchase_quantity} {$request->purchase_unit})";
        if ($request->invoice_number) {
            $reason .= " - Factura/Remisión: {$request->invoice_number}";
        }

        $this->inventoryService->registerMovement(
            product: $product,
            quantity: $convertedQuantity,
            type: InventoryMovement::TYPE_ENTRADA_COMPRA,
            reason: $reason,
            reference: null,
            user: auth()->user()
        );

        if ($request->cost_price !== null && (float) $request->cost_price > 0) {
            $product->update([
                'precio_compra' => round((float) $request->cost_price, 2),
            ]);
        }

        return $this->redirectWithStickyFilters('inventory.index', 'inventory')
            ->with('success', "Se registraron {$convertedQuantity} {$product->unidad_base} de {$product->nombre} en inventario exitosamente.");
    }

    /**
     * Registra una merma o pérdida de alimentos/insumos con trazabilidad estricta.
     */
    public function storeWaste(StoreInventoryWasteRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->product_id);

        try {
            $this->inventoryService->registerMovement(
                product: $product,
                quantity: (float) $request->quantity,
                type: InventoryMovement::TYPE_MERMA,
                reason: $request->reason,
                reference: null,
                user: auth()->user()
            );

            return $this->redirectWithStickyFilters('inventory.index', 'inventory')
                ->with('success', "Merma de {$request->quantity} {$product->unidad_base} registrada para {$product->nombre}.");
        } catch (InsufficientInventoryException $e) {
            return back()->with('error', "No hay suficiente stock disponible para registrar esta merma: {$e->getMessage()}");
        }
    }

    /**
     * Registra un ajuste de inventario por conteo físico real.
     */
    public function storeAdjustment(StoreInventoryAdjustmentRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->product_id);
        $diff = round((float) $request->real_stock - (float) $product->stock, 3);

        try {
            $this->inventoryService->registerMovement(
                product: $product,
                quantity: $diff,
                type: InventoryMovement::TYPE_AJUSTE,
                reason: $request->reason,
                reference: null,
                user: auth()->user()
            );

            return $this->redirectWithStickyFilters('inventory.index', 'inventory')
                ->with('success', "Ajuste físico aplicado a {$product->nombre}. Stock actualizado a {$request->real_stock} {$product->unidad_base}.");
        } catch (InsufficientInventoryException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Eliminación múltiple segura desde Inventario (reutiliza validaciones de ProductController).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['ids'] ?? [])))));
        if (empty($ids)) {
            return $this->redirectWithStickyFilters('inventory.index', 'inventory')->with('error', 'No seleccionaste ningún ítem para eliminar.');
        }

        $productCtrl = app(ProductController::class);
        $deleted = [];
        $skipped = [];

        DB::transaction(function () use ($ids, $productCtrl, &$deleted, &$skipped) {
            foreach (Product::whereIn('id', $ids)->get() as $product) {
                if ($productCtrl->validateProductDeletion($product)) {
                    $skipped[] = $product->nombre;
                    continue;
                }
                $productCtrl->softDeleteProductSafely($product);
                $deleted[] = $product->nombre;
            }
        });

        $redirect = $this->redirectWithStickyFilters('inventory.index', 'inventory');
        if (! empty($deleted)) {
            $redirect->with('success', count($deleted) . ' ítem(s) de inventario eliminado(s) correctamente.');
        }
        if (! empty($skipped)) {
            $redirect->with('error', 'No se eliminaron por estar en recetas/órdenes activas: ' . implode(', ', array_slice($skipped, 0, 5)) . '.');
        }

        return $redirect;
    }
}
