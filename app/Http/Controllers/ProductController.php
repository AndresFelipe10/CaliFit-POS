<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\AdditionItem;
use App\Models\AppSetting;
use App\Models\Business;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionIngredient;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RestaurantOrderItem;
use App\Models\User;
use App\Services\Excel\SimpleXlsxService;
use App\Support\CatalogClassification;
use App\Traits\NormalizesCurrencyInputs;
use App\Traits\PersistsIndexFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    use NormalizesCurrencyInputs, PersistsIndexFilters;
    /**
     * Display a listing of products with type filter tabs and search.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($clearRedirect = $this->syncStickyFilters($request, 'products', ['search', 'tipo', 'insumo_tipo', 'category_id', 'stock_state', 'status'], 'products.index')) {
            return $clearRedirect;
        }

        $query = Product::with(['category', 'receta']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($tipo = $request->input('tipo')) {
            if ($tipo === 'menu') {
                $query->where('tipo', '!=', 'insumo')->where('tipo_producto', '!=', 'INSUMO');
            } elseif ($tipo === 'bebida') {
                $query->whereIn('tipo', ['bebida', 'agua']);
            } elseif (in_array($tipo, ['INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO'], true)) {
                $query->where('tipo_producto', $tipo);
            } elseif (in_array($tipo, ['plato', 'agua', 'batido', 'suplemento', 'insumo'], true)) {
                $query->where('tipo', $tipo);
            }
        }

        if ($insumoTipo = $request->input('insumo_tipo')) {
            $query->where('tipo_producto', 'INSUMO')
                ->where('insumo_tipo', CatalogClassification::normalizeInsumoTipo($insumoTipo));
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('status')) {
            $query->where('activo', $request->boolean('status'));
        }

        if ($stockState = $request->input('stock_state')) {
            match ($stockState) {
                'receta' => $query->whereIn('tipo_producto', Product::RECIPE_TYPES),
                'agotado' => $query->where('controla_stock', true)->whereNotIn('tipo_producto', Product::RECIPE_TYPES)->where('stock', '<=', 0),
                'bajo' => $query->where('controla_stock', true)->whereNotIn('tipo_producto', Product::RECIPE_TYPES)->where('stock', '>', 0)->whereColumn('stock', '<=', 'stock_minimo'),
                'disponible' => $query->where('controla_stock', true)->whereNotIn('tipo_producto', Product::RECIPE_TYPES)->where(function ($q) {
                    $q->where('stock_minimo', '<=', 0)->orWhereColumn('stock', '>', 'stock_minimo');
                })->where('stock', '>', 0),
                'sin_control' => $query->where('controla_stock', false)->whereNotIn('tipo_producto', Product::RECIPE_TYPES),
                default => null,
            };
        }

        $allBulkItems = (clone $query)
            ->orderBy('tipo_producto')
            ->orderBy('nombre')
            ->get(['id', 'sku', 'nombre'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'label' => trim(($p->sku ? $p->sku . ' - ' : '') . $p->nombre),
            ])
            ->values();

        $products = $query->orderBy('tipo_producto')->orderBy('nombre')->paginate(15)->withQueryString();
        $categories = Category::menuCategories()->orderBy('name')->get();

        // Conteos para pestañas
        $totalCount = Product::count();
        $menuCount = Product::where('tipo_producto', '!=', 'INSUMO')->where('tipo', '!=', 'insumo')->count();
        $platosCount = Product::where('tipo_producto', 'PLATO')->count();
        $bebidasCount = Product::whereIn('tipo', ['bebida', 'agua'])->count();
        $suplementosCount = Product::where('tipo_producto', 'SUPLEMENTO')
            ->where(function ($q) {
                $q->whereNull('tipo')->orWhereNotIn('tipo', ['bebida', 'agua']);
            })
            ->count();
        $insumosCount = Product::where('tipo_producto', 'INSUMO')->count();
        $insumoCocinaCount = Product::where('tipo_producto', 'INSUMO')->where(function ($q) {
            $q->where('insumo_tipo', 'cocina')->orWhereNull('insumo_tipo');
        })->count();
        $insumoBebidasCount = Product::where('tipo_producto', 'INSUMO')->where('insumo_tipo', 'bebidas')->count();
        $insumoDeportivoCount = Product::where('tipo_producto', 'INSUMO')->where('insumo_tipo', 'deportivo')->count();
        $prepCount = Product::where('tipo_producto', 'PREPARACION')->count();

        $disposableProduct = Product::findActiveDisposablePackagingProduct();
        $disposableSettings = Business::currentDisposableSettings();

        return view('products.index', compact(
            'products',
            'categories',
            'allBulkItems',
            'totalCount',
            'menuCount',
            'platosCount',
            'bebidasCount',
            'suplementosCount',
            'insumosCount',
            'insumoCocinaCount',
            'insumoBebidasCount',
            'insumoDeportivoCount',
            'prepCount',
            'disposableProduct',
            'disposableSettings'
        ));
    }

    /**
     * Guarda la configuración global de cobro de empaques desechables para el negocio.
     */
    public function updateDisposableConfig(Request $request): RedirectResponse
    {
        if ($request->has('disposable_default_price')) {
            $normalizedPrice = $this->normalizeCurrency($request->input('disposable_default_price'));
            if ($normalizedPrice !== null) {
                $request->merge(['disposable_default_price' => $normalizedPrice]);
            }
        }

        $validated = $request->validate([
            'disposable_billing_mode' => ['required', 'in:por_plato,por_domicilio'],
            'disposable_default_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $price = round((float) $validated['disposable_default_price'], 2);
        AppSetting::setValue('disposable_billing_mode', $validated['disposable_billing_mode']);
        AppSetting::setValue('disposable_default_price', (string) $price);

        if ($disposableProduct = Product::findActiveDisposablePackagingProduct()) {
            $disposableProduct->update(['precio_venta' => $price]);
        }

        $modeLabel = $validated['disposable_billing_mode'] === 'por_domicilio'
            ? 'Valor único por pedido/domicilio'
            : 'Por cada plato o batido';

        return redirect()->back()->with('success', "Configuración de desechables actualizada: {$modeLabel} ($" . number_format($price, 0, ',', '.') . ').');
    }

    public function nextSku(Request $request): JsonResponse
    {
        $tipo = trim((string) $request->input('tipo', 'plato'));

        return response()->json([
            'sku' => Product::generateUniqueSku($tipo),
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        $categories = Category::menuCategories()->orderBy('name')->get();

        return view('products.form', [
            'product' => new Product([
                'tipo_producto' => 'PLATO',
                'tipo' => 'plato',
                'unidad_base' => 'UNIDAD',
                'unidad' => 'unidad',
                'stock_minimo' => 5,
                'precio_compra' => 0,
                'precio_venta' => 0,
                'activo' => true,
            ]),
            'categories' => $categories,
            'isEdit' => false,
            'suggestedSku' => Product::generateUniqueSku('plato'),
        ]);
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $initialStock = round((float) $request->input('stock', 0), 3);

        $product = DB::transaction(function () use ($request, $initialStock) {
            $product = Product::create([
                'sku' => strtoupper(trim($request->sku)),
                'nombre' => trim($request->nombre),
                'descripcion' => $request->descripcion,
                'tipo_producto' => $request->tipo_producto,
                'tipo' => $request->tipo,
                'insumo_tipo' => $request->insumo_tipo,
                'unidad_base' => $request->unidad_base,
                'unidad' => $request->unidad,
                'controla_stock' => $request->boolean('controla_stock'),
                'visible_en_mesas' => $request->boolean('visible_en_mesas'),
                'visible_en_mostrador' => $request->boolean('visible_en_mostrador'),
                'visible_en_kova' => $request->boolean('visible_en_kova'),
                'usable_en_recetas' => $request->boolean('usable_en_recetas'),
                'descuenta_en_receta' => $request->boolean('descuenta_en_receta'),
                'category_id' => $request->category_id,
                'stock' => $initialStock,
                'stock_minimo' => $request->stock_minimo,
                'precio_compra' => $request->precio_compra ?: 0.00,
                'precio_venta' => $request->precio_venta,
                'activo' => true,
            ]);

            // Registrar trazabilidad inmutable en inventory_movements si el stock inicial es > 0
            if ($initialStock > 0) {
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id() ?? User::first()?->id ?? 1,
                    'type' => InventoryMovement::TYPE_AJUSTE,
                    'quantity' => $initialStock,
                    'previous_stock' => 0.000,
                    'new_stock' => $initialStock,
                    'reason' => 'Stock inicial registrado al dar de alta el producto en catálogo',
                    'reference_type' => Product::class,
                    'reference_id' => $product->id,
                ]);
            }

            // Si es PLATO o PREPARACION, crear automáticamente cabecera de receta
            if ($product->usesRecipe()) {
                Recipe::firstOrCreate(
                    ['producto_plato_id' => $product->id],
                    [
                        'nombre' => 'Receta ' . $product->nombre,
                        'activa' => true,
                    ]
                );
            }

            return $product;
        });

        return $this->redirectWithStickyFilters('products.index', 'products')
            ->with('success', "Producto '{$product->nombre}' creado exitosamente.");
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $categories = Category::menuCategories()->orderBy('name')->get();
        if ($product->category_id && ! $categories->contains('id', $product->category_id)) {
            if ($currentCat = Category::find($product->category_id)) {
                $categories = $categories->push($currentCat)->sortBy('name')->values();
            }
        }

        return view('products.form', [
            'product' => $product,
            'categories' => $categories,
            'isEdit' => true,
        ]);
    }

    /**
     * Update the specified product in storage (sin alterar stock físico directo).
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update([
            'sku' => strtoupper(trim($request->sku)),
            'nombre' => trim($request->nombre),
            'descripcion' => $request->descripcion,
            'tipo_producto' => $request->tipo_producto,
            'tipo' => $request->tipo,
            'insumo_tipo' => $request->insumo_tipo,
            'unidad_base' => $request->unidad_base,
            'unidad' => $request->unidad,
            'controla_stock' => $request->boolean('controla_stock'),
            'visible_en_mesas' => $request->boolean('visible_en_mesas'),
            'visible_en_mostrador' => $request->boolean('visible_en_mostrador'),
            'visible_en_kova' => $request->boolean('visible_en_kova'),
            'usable_en_recetas' => $request->boolean('usable_en_recetas'),
            'descuenta_en_receta' => $request->boolean('descuenta_en_receta'),
            'category_id' => $request->category_id,
            'stock_minimo' => $request->stock_minimo,
            'precio_compra' => $request->precio_compra ?: 0.00,
            'precio_venta' => $request->precio_venta,
            'clasificacion_revision' => false,
            'clasificacion_nota' => null,
        ]);

        if ($product->usesRecipe()) {
            Recipe::firstOrCreate(
                ['producto_plato_id' => $product->id],
                [
                    'nombre' => 'Receta ' . $product->nombre,
                    'activa' => true,
                ]
            );
        }

        return $this->redirectWithStickyFilters('products.index', 'products')
            ->with('success', "Producto '{$product->nombre}' actualizado exitosamente.");
    }

    /**
     * Toggle active/inactive status of a product.
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['activo' => ! $product->activo]);
        $statusText = $product->activo ? 'activado' : 'desactivado';

        return $this->redirectWithStickyFilters('products.index', 'products')
            ->with('success', "Producto '{$product->nombre}' {$statusText}.");
    }

    /**
     * Valida si un producto puede eliminarse sin romper mesas activas, recetas ni adiciones vigentes.
     */
    /**
     * Lista los lugares exactos donde un producto aún está en uso activo (excluyendo platos eliminados).
     *
     * @return array<int, string>
     */
    public function describeProductBlockers(Product $product): array
    {
        $blockers = [];

        $activeOrderLabels = RestaurantOrderItem::where('product_id', $product->id)
            ->where('status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['open', 'in_kitchen', 'dispatched', 'delivered', 'billed']))
            ->with('order.table:id,name')
            ->get()
            ->toBase()
            ->map(function ($oi) {
                $ord = $oi->order;
                if (! $ord) {
                    return null;
                }
                return $ord->table?->name
                    ? "Mesa {$ord->table->name} ({$ord->order_number})"
                    : $ord->order_number;
            })
            ->filter()
            ->unique()
            ->take(4)
            ->values();

        if ($activeOrderLabels->isNotEmpty()) {
            $blockers[] = 'Mesas / órdenes activas: ' . $activeOrderLabels->implode(', ');
        }

        if (in_array($product->tipo_producto, ['INSUMO', 'PREPARACION'], true) || (bool) $product->usable_en_recetas) {
            $usedInActiveRecipes = RecipeItem::where('ingrediente_id', $product->id)
                ->whereHas('recipe.product', fn ($q) => $q->whereNull('products.deleted_at'))
                ->with(['recipe.product' => fn ($q) => $q->whereNull('deleted_at')->select('id', 'nombre')])
                ->get()
                ->toBase()
                ->map(fn ($ri) => $ri->recipe?->product?->nombre)
                ->filter()
                ->unique()
                ->take(4)
                ->values();

            if ($usedInActiveRecipes->isNotEmpty()) {
                $blockers[] = 'Receta de: ' . $usedInActiveRecipes->implode(', ');
            }

            $usedInActiveOptions = ProductOptionIngredient::where('ingrediente_id', $product->id)
                ->whereHas('option.group.product', fn ($q) => $q->whereNull('products.deleted_at'))
                ->with(['option.group.product' => fn ($q) => $q->whereNull('deleted_at')->select('id', 'nombre')])
                ->get()
                ->toBase()
                ->map(function ($poi) {
                    $dishName = $poi->option?->group?->product?->nombre;
                    if (! $dishName) {
                        return null;
                    }
                    $optName = trim((string) ($poi->option?->nombre ?? ''));
                    return $optName !== '' ? "{$dishName} ({$optName})" : $dishName;
                })
                ->filter()
                ->unique()
                ->take(4)
                ->values();

            if ($usedInActiveOptions->isNotEmpty()) {
                $blockers[] = 'Opciones de: ' . $usedInActiveOptions->implode(', ');
            }

            $usedInAdditions = AdditionItem::where('ingrediente_id', $product->id)
                ->whereHas('addition', fn ($q) => $q->where('activo', true))
                ->with('addition:id,nombre')
                ->get()
                ->toBase()
                ->map(fn ($ai) => $ai->addition?->nombre)
                ->filter()
                ->unique()
                ->take(4)
                ->values();

            if ($usedInAdditions->isNotEmpty()) {
                $blockers[] = 'Adición activa: ' . $usedInAdditions->implode(', ');
            }
        }

        return $blockers;
    }

    /**
     * Valida si un producto puede eliminarse sin romper mesas activas, recetas ni adiciones vigentes.
     */
    public function validateProductDeletion(Product $product): ?string
    {
        $blockers = $this->describeProductBlockers($product);
        if (empty($blockers)) {
            return null;
        }

        return "No se puede eliminar '{$product->nombre}' porque se usa en: " . implode(' | ', $blockers) . ". Quítalo o desactiva esas referencias primero.";
    }

    /**
     * Ejecuta SoftDelete seguro liberando SKU.
     */
    public function softDeleteProductSafely(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $delSuffix = '_DEL_' . $product->id;
            $baseSku = trim((string) ($product->sku ?? 'PROD'));
            $maxBase = max(1, 50 - strlen($delSuffix));
            $freedSku = mb_substr($baseSku, 0, $maxBase) . $delSuffix;

            $product->update([
                'activo' => false,
                'sku' => $freedSku,
            ]);
            $product->delete();
        });
    }

    /**
     * Elimina un producto del catálogo activo mediante SoftDelete sin afectar ventas, reportes ni movimientos históricos.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($blockingError = $this->validateProductDeletion($product)) {
            return $this->redirectWithStickyFilters('products.index', 'products')->with('error', $blockingError);
        }

        $this->softDeleteProductSafely($product);

        return $this->redirectWithStickyFilters('products.index', 'products')
            ->with('success', "Producto '{$product->nombre}' eliminado del catálogo. Todas las ventas e historiales anteriores permanecen intactos.");
    }

    /**
     * Eliminación múltiple segura desde selección de catálogo (H2).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['ids'] ?? [])))));
        if (empty($ids)) {
            return $this->redirectWithStickyFilters('products.index', 'products')->with('error', 'No seleccionaste ningún producto para eliminar.');
        }

        $deleted = [];
        $skipped = [];

        DB::transaction(function () use ($ids, &$deleted, &$skipped) {
            // Procesar primero platos/preparaciones y por último insumos para permitir borrar ambos en un mismo lote
            $products = Product::whereIn('id', $ids)
                ->get()
                ->sortBy(fn (Product $p) => $p->tipo_producto === 'INSUMO' ? 1 : 0);

            foreach ($products as $product) {
                $blockers = $this->describeProductBlockers($product);
                if (! empty($blockers)) {
                    $skipped[] = "{$product->nombre} (" . implode('; ', $blockers) . ")";
                    continue;
                }
                $this->softDeleteProductSafely($product);
                $deleted[] = $product->nombre;
            }
        });

        $redirect = $this->redirectWithStickyFilters('products.index', 'products');
        if (! empty($deleted)) {
            $redirect->with('success', count($deleted) . ' producto(s) eliminado(s) correctamente.');
        }
        if (! empty($skipped)) {
            $extraCount = count($skipped) > 6 ? ' (+ ' . (count($skipped) - 6) . ' más)' : '';
            $redirect->with('error', 'No se pudieron eliminar porque aún están en uso → ' . implode(' • ', array_slice($skipped, 0, 6)) . $extraCount . '.');
        }

        return $redirect;
    }

    /**
     * Duplica un producto (y su receta/opciones si es PLATO) en un clic.
     */
    public function duplicate(Product $product): RedirectResponse
    {
        $copy = DB::transaction(function () use ($product) {
            $newSku = Product::generateUniqueSku($product->tipo_producto);
            $newName = Str::limit($product->nombre . ' (Copia)', 150, '');

            $copy = Product::create([
                'sku' => $newSku,
                'nombre' => $newName,
                'descripcion' => $product->descripcion,
                'tipo_producto' => $product->tipo_producto,
                'unidad_base' => $product->unidad_base,
                'category_id' => $product->category_id,
                'stock' => 0.000,
                'stock_minimo' => $product->stock_minimo,
                'precio_compra' => $product->precio_compra,
                'precio_venta' => $product->precio_venta,
                'activo' => true,
                'requiere_desechable' => $product->requiere_desechable,
            ]);

            if ($product->usesRecipe()) {
                $newRecipe = Recipe::create([
                    'producto_plato_id' => $copy->id,
                    'nombre' => 'Receta ' . $copy->nombre,
                    'activa' => true,
                ]);

                $origRecipe = $product->receta()->with('items')->first();
                if ($origRecipe) {
                    foreach ($origRecipe->items as $item) {
                        RecipeItem::create([
                            'receta_id' => $newRecipe->id,
                            'ingrediente_id' => $item->ingrediente_id,
                            'cantidad_por_porcion' => $item->cantidad_por_porcion,
                            'unidad' => $item->unidad,
                        ]);
                    }
                }

                $origGroups = $product->optionGroups()->with('options.ingredients')->get();
                $groupIdMap = [];
                $replacesLinks = [];

                foreach ($origGroups as $grp) {
                    $newGrp = ProductOptionGroup::create([
                        'product_id' => $copy->id,
                        'nombre' => $grp->nombre,
                        'requerido' => $grp->requerido,
                        'orden' => $grp->orden,
                    ]);
                    $groupIdMap[$grp->id] = $newGrp->id;
                    if ($grp->replaces_group_id) {
                        $replacesLinks[$newGrp->id] = (int) $grp->replaces_group_id;
                    }

                    foreach ($grp->options as $opt) {
                        $newOpt = ProductOption::create([
                            'group_id' => $newGrp->id,
                            'nombre' => $opt->nombre,
                            'precio_extra' => $opt->precio_extra,
                            'activo' => $opt->activo,
                            'orden' => $opt->orden,
                        ]);

                        foreach ($opt->ingredients as $ing) {
                            ProductOptionIngredient::create([
                                'option_id' => $newOpt->id,
                                'ingrediente_id' => $ing->ingrediente_id,
                                'cantidad_por_porcion' => $ing->cantidad_por_porcion,
                                'unidad' => $ing->unidad,
                            ]);
                        }
                    }
                }

                foreach ($replacesLinks as $newGrpId => $oldTargetId) {
                    if (isset($groupIdMap[$oldTargetId])) {
                        ProductOptionGroup::where('id', $newGrpId)->update([
                            'replaces_group_id' => $groupIdMap[$oldTargetId],
                        ]);
                    }
                }
            }

            return $copy;
        });

        $route = $copy->usesRecipe()
            ? route('recipes.edit', $copy)
            : route('products.edit', $copy);

        return redirect($route)
            ->with('success', "Producto duplicado como '{$copy->nombre}' ({$copy->sku}). Ajusta nombre/precio y guarda.");
    }

    /**
     * Pantalla de creación rápida en tabla y carga masiva CSV de productos e insumos.
     */
    public function bulkCreate(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $menuCategories = $categories->filter(fn ($c) => in_array($c->tipo ?? '', ['plato', 'bebida', 'agua', 'batido', 'suplemento'], true))->values();

        return view('products.bulk', compact('categories', 'menuCategories'));
    }

    /**
     * Descarga plantilla profesional en Excel (.xlsx) con instrucciones paso a paso y categorías activas,
     * o formato CSV clásico si se solicita explícitamente ?format=csv.
     */
    public function downloadBulkTemplate(Request $request): Response
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $firstPlatoCat = $categories->first(fn ($c) => ($c->tipo ?? '') === 'plato')?->name ?? 'Ejecutivos';
        $firstBebidaCat = $categories->first(fn ($c) => in_array($c->tipo ?? '', ['bebida', 'agua'], true))?->name ?? 'Bebidas';
        $firstBatidoCat = $categories->first(fn ($c) => ($c->tipo ?? '') === 'batido')?->name ?? 'Batidos';
        $firstSupCat = $categories->first(fn ($c) => ($c->tipo ?? '') === 'suplemento')?->name ?? 'Suplementos';

        if (strtolower((string) $request->query('format', 'xlsx')) === 'csv') {
            return response()->stream(function () use ($firstPlatoCat, $firstBebidaCat, $firstBatidoCat) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['nombre', 'tipo_producto', 'unidad_base', 'categoria', 'precio_compra', 'precio_venta', 'stock_inicial', 'stock_minimo', 'sku', 'insumo_tipo'], ';');
                fputcsv($out, ['Pechuga de Pollo (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos de Cocina', '18', '0', '5000', '1000', '', 'cocina'], ';');
                fputcsv($out, ['Pulpa de Maracuya (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos de Bebidas', '22', '0', '3000', '500', '', 'bebidas'], ';');
                fputcsv($out, ['Proteina Whey Scoop (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos Deportivos', '120', '0', '2000', '300', '', 'deportivo'], ';');
                fputcsv($out, ['Almuerzo Ejecutivo Fit (Ejemplo)', 'PLATO', 'UNIDAD', $firstPlatoCat, '0', '22000', '0', '0', '', ''], ';');
                fputcsv($out, ['Batido Verde Detox (Ejemplo)', 'PREPARACION', 'UNIDAD', $firstBatidoCat, '0', '14000', '0', '0', '', ''], ';');
                fputcsv($out, ['Agua Mineral 500ml (Ejemplo)', 'AGUA', 'UNIDAD', $firstBebidaCat, '1500', '3500', '24', '6', '', ''], ';');
                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="plantilla_productos_califit.csv"',
            ]);
        }

        $xlsx = app(SimpleXlsxService::class);

        $sheet1Rows = [
            [
                ['v' => 'PLANTILLA OFICIAL SABORCALIFIT · Llena desde la fila 3 (consulta la pestaña "2_Guia_y_Categorias" para ver reglas, tipos y tus categorías).', 's' => SimpleXlsxService::STYLE_TITLE_DARK],
            ],
            [
                ['v' => 'nombre', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'tipo_producto', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'unidad_base', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'categoria', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'precio_compra', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'precio_venta', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'stock_inicial', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'stock_minimo', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'sku', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
                ['v' => 'insumo_tipo', 's' => SimpleXlsxService::STYLE_HEADER_GREEN],
            ],
            ['Pechuga de Pollo (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos de Cocina', 18, 0, 5000, 1000, '', 'cocina'],
            ['Pulpa de Maracuya (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos de Bebidas', 22, 0, 3000, 500, '', 'bebidas'],
            ['Proteina Whey Scoop (Ejemplo)', 'INSUMO', 'GRAMO', 'Insumos Deportivos', 120, 0, 2000, 300, '', 'deportivo'],
            ['Almuerzo Ejecutivo Fit (Ejemplo)', 'PLATO', 'UNIDAD', $firstPlatoCat, 0, 22000, 0, 0, '', ''],
            ['Batido Verde Detox (Ejemplo)', 'PREPARACION', 'UNIDAD', $firstBatidoCat, 0, 14000, 0, 0, '', ''],
            ['Agua Mineral 500ml (Ejemplo)', 'AGUA', 'UNIDAD', $firstBebidaCat, 1500, 3500, 24, 6, '', ''],
            ['Creatina Monohidratada 300g (Ejemplo)', 'SUPLEMENTO', 'UNIDAD', $firstSupCat, 65000, 95000, 10, 2, '', ''],
        ];

        $guideRows = [
            [
                ['v' => 'GUÍA COMPLETA DE IMPORTACIÓN MASIVA · SABORCALIFIT POS', 's' => SimpleXlsxService::STYLE_TITLE_DARK],
            ],
            [
                ['v' => '1. CÓMO LLENAR CADA COLUMNA (Puedes editar o borrar las filas de ejemplo en la Hoja 1 y subir este mismo archivo .xlsx)', 's' => SimpleXlsxService::STYLE_SUBTITLE],
            ],
            [
                ['v' => 'Columna', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => '¿Obligatorio?', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Qué escribir / Valores permitidos', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Notas importantes', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
            ],
            ['nombre', 'Sí', 'Nombre visible del plato, bebida, suplemento o insumo', 'Máximo 150 caracteres.'],
            ['tipo_producto', 'Sí', 'PLATO | PREPARACION | BEBIDA | AGUA | SUPLEMENTO | INSUMO', 'Define si va al menú de ventas o es materia prima de inventario.'],
            ['unidad_base', 'Sí', 'UNIDAD | GRAMO | MILILITRO', 'Para PLATO/PREPARACION/SUPLEMENTO usa UNIDAD. Para INSUMO usa GRAMO, MILILITRO o UNIDAD.'],
            ['categoria', 'Recomendado', 'Escribe el nombre exacto de una categoría existente (ver tabla abajo) o una nueva', 'Si escribes una categoría que no existe, el sistema la crea automáticamente acorde al tipo.'],
            ['precio_compra', 'Opcional (0)', 'Costo unitario en pesos COP (ej. 18 para $/g o 1500 para $/ud)', 'Solo para inventario / cálculo de rentabilidad (COGS).'],
            ['precio_venta', 'Sí en Carta', 'Precio de venta al público en COP (ej. 22000)', 'Para INSUMO dejar en 0 (no se vende suelto).'],
            ['stock_inicial', 'Solo con Stock', 'Cantidad inicial disponible en su unidad_base', 'Para PLATO y PREPARACION dejar 0 (su disponibilidad depende de su receta).'],
            ['stock_minimo', 'Opcional (5)', 'Alerta de bajo inventario', 'El Kardex y alertas avisan cuando el stock baja de este mínimo.'],
            ['sku', 'Opcional', 'Código único o dejar VACÍO para generación automática', 'Si queda vacío, CaliFit genera SKU único automáticamente (PLT-, INS-, BEB-, etc.).'],
            ['insumo_tipo', 'Solo INSUMO', 'cocina | bebidas | deportivo', 'Clasifica la materia prima en Insumos de Cocina, Bebidas o Deportivos.'],
            [],
            [
                ['v' => '2. COMPORTAMIENTO SEGÚN TIPO DE PRODUCTO', 's' => SimpleXlsxService::STYLE_SUBTITLE],
            ],
            [
                ['v' => 'tipo_producto', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Maneja Stock Propio', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Visible en Mesas, POS y Kova', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Cómo descuenta inventario', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
            ],
            ['PLATO', 'No (Por Receta)', 'Sí (Carta / Menú)', 'Descuenta los gramos/ml/ud de los ingredientes de su receta y opciones.'],
            ['PREPARACION', 'No (Por Receta)', 'Sí (Carta / Menú)', 'Para batidos y bebidas preparadas con receta.'],
            ['BEBIDA / AGUA', 'Sí', 'Sí (Carta / Menú)', 'Descuenta por cada unidad vendida directamente del stock.'],
            ['SUPLEMENTO', 'Sí', 'Sí (Carta / Menú)', 'Descuenta por cada unidad vendida directamente del stock.'],
            ['INSUMO', 'Sí', 'No (Solo Inventario y Recetas)', 'Nunca aparece para la venta; solo se consume mediante recetas y adiciones.'],
            [],
            [
                ['v' => '3. TUS CATEGORÍAS ACTIVAS ACTUALES EN CALIFIT (Copia el nombre exacto)', 's' => SimpleXlsxService::STYLE_SUBTITLE],
            ],
            [
                ['v' => 'Nombre Exacto (Columna categoria)', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Tipo Asociado', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Maneja Stock', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
                ['v' => 'Visible en Ventas / Kova', 's' => SimpleXlsxService::STYLE_GUIDE_HEADER],
            ],
        ];

        foreach ($categories as $cat) {
            $guideRows[] = [
                ['v' => $cat->name, 's' => SimpleXlsxService::STYLE_BOLD],
                ['v' => strtoupper((string) ($cat->tipo ?? 'plato')), 's' => SimpleXlsxService::STYLE_DEFAULT],
                ['v' => ($cat->controla_stock ?? false) ? 'Sí (Con Stock)' : 'No (Por Receta / Sin Control)', 's' => SimpleXlsxService::STYLE_DEFAULT],
                ['v' => ($cat->visible_en_mesas || $cat->visible_en_kova) ? 'Sí (Carta / Menú)' : 'No (Solo Inventario)', 's' => SimpleXlsxService::STYLE_DEFAULT],
            ];
        }

        $binary = $xlsx->buildWorkbook([
            [
                'name' => '1_Productos_a_Cargar',
                'freezeRow' => 2,
                'colWidths' => [34, 16, 15, 22, 16, 16, 15, 14, 15, 15],
                'rows' => $sheet1Rows,
            ],
            [
                'name' => '2_Guia_y_Categorias',
                'freezeRow' => 0,
                'colWidths' => [32, 24, 48, 52],
                'rows' => $guideRows,
            ],
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="plantilla_productos_califit.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Guarda múltiples productos desde la tabla rápida o un archivo Excel (.xlsx) / CSV de forma atómica.
     */
    public function bulkStore(Request $request): RedirectResponse
    {
        $rows = [];

        if ($request->hasFile('csv_file')) {
            $request->validate([
                'csv_file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:4096'],
            ]);

            $uploaded = $request->file('csv_file');
            $originalName = (string) $uploaded->getClientOriginalName();
            if (preg_match('/\.(php[0-9]?|phtml|phar|exe|sh|bat|cmd|html|htm|svg|js|cgi|pl|py)(\.|$)/i', $originalName)) {
                return back()->with('error', 'El archivo contiene una extensión no permitida por seguridad.');
            }
            $ext = strtolower((string) ($uploaded->getClientOriginalExtension() ?: $uploaded->guessExtension()));
            if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
                return back()->with('error', 'Formato de archivo no soportado. Usa únicamente plantillas .xlsx o .csv.');
            }

            if ($ext === 'xlsx') {
                try {
                    $rawRows = app(SimpleXlsxService::class)->parseFirstSheet($uploaded->getRealPath());
                } catch (\Throwable $e) {
                    return back()->with('error', 'No se pudo leer el archivo Excel (.xlsx): ' . $e->getMessage());
                }

                $headerIdx = null;
                $header = [];
                foreach ($rawRows as $rIdx => $rCols) {
                    $norm = array_map(fn ($c) => Str::lower(Str::ascii(trim((string) $c))), $rCols);
                    if (in_array('nombre', $norm, true) && in_array('tipo_producto', $norm, true)) {
                        $headerIdx = $rIdx;
                        $header = $norm;
                        break;
                    }
                }

                if ($headerIdx === null || $headerIdx >= count($rawRows) - 1) {
                    return back()->with('error', 'El archivo Excel (.xlsx) no contiene encabezados válidos ("nombre", "tipo_producto") o no tiene filas de datos.');
                }

                for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
                    $cols = $rawRows[$i];
                    $assoc = [];
                    foreach ($header as $colIdx => $key) {
                        if ($key !== '') {
                            $assoc[$key] = trim((string) ($cols[$colIdx] ?? ''));
                        }
                    }
                    if (! empty($assoc['nombre'])) {
                        $rows[] = $assoc;
                    }
                }
            } else {
                $raw = file_get_contents($uploaded->getRealPath());
                $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
                $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];

                if (count($lines) < 2) {
                    return back()->with('error', 'El archivo CSV está vacío o no contiene filas de datos.');
                }

                $firstLine = $lines[0];
                $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
                $header = array_map(fn ($h) => Str::lower(Str::ascii(trim((string) $h))), str_getcsv($firstLine, $delimiter));

                for ($i = 1; $i < count($lines); $i++) {
                    if (trim($lines[$i]) === '') {
                        continue;
                    }
                    $cols = str_getcsv($lines[$i], $delimiter);
                    $assoc = [];
                    foreach ($header as $idx => $key) {
                        $assoc[$key] = trim((string) ($cols[$idx] ?? ''));
                    }
                    $rows[] = $assoc;
                }
            }
        } else {
            $rows = $request->input('rows', []);
        }

        $rows = array_values(array_filter(is_array($rows) ? $rows : [], function ($r) {
            return is_array($r) && trim((string) ($r['nombre'] ?? '')) !== '';
        }));

        if (empty($rows)) {
            return back()->withInput()->with('error', 'Ingresa al menos un producto con nombre para guardar.');
        }

        $userId = auth()->id() ?? User::first()?->id ?? 1;
        $categoriesMap = Category::all()->keyBy(fn ($c) => Str::lower(Str::ascii(trim($c->name))));
        $createdCount = 0;

        try {
            DB::transaction(function () use ($rows, $userId, &$categoriesMap, &$createdCount) {
                foreach ($rows as $idx => $row) {
                    $nombre = Str::limit(trim((string) ($row['nombre'] ?? '')), 150, '');
                    $rawTipo = strtoupper(trim((string) ($row['tipo_producto'] ?? 'PLATO')));
                    if (! in_array($rawTipo, ['INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO', 'BEBIDA', 'AGUA', 'BATIDO'], true)) {
                        throw new \InvalidArgumentException("Fila " . ($idx + 1) . " ('{$nombre}'): tipo '{$rawTipo}' inválido (usa PLATO, BEBIDA, AGUA, INSUMO, SUPLEMENTO o PREPARACION).");
                    }

                    $resolvedTipo = match ($rawTipo) {
                        'BEBIDA' => 'bebida',
                        'AGUA' => 'agua',
                        'BATIDO', 'PREPARACION' => 'batido',
                        'INSUMO' => 'insumo',
                        'PLATO' => 'plato',
                        default => 'suplemento',
                    };
                    $tipo = CatalogClassification::legacyTipoFromTipo($resolvedTipo);

                    $unidad = strtoupper(trim((string) ($row['unidad_base'] ?? ($tipo === 'INSUMO' ? 'GRAMO' : 'UNIDAD'))));
                    if ($resolvedTipo === 'suplemento') {
                        $unidad = 'UNIDAD';
                    } elseif ($tipo === 'INSUMO' && ! in_array($unidad, ['GRAMO', 'MILILITRO', 'UNIDAD'], true)) {
                        $unidad = 'GRAMO';
                    } elseif (! in_array($unidad, ['UNIDAD', 'GRAMO', 'MILILITRO'], true)) {
                        $unidad = 'UNIDAD';
                    }

                    $categoryId = ! empty($row['category_id']) ? (int) $row['category_id'] : null;
                    $categoryModel = $categoryId ? Category::find($categoryId) : null;
                    if (! $categoryId && ! empty($row['categoria'])) {
                        $catName = trim((string) $row['categoria']);
                        $catKey = Str::lower(Str::ascii($catName));
                        if (! $categoriesMap->has($catKey)) {
                            $newCat = Category::create([
                                'name' => Str::limit($catName, 80, ''),
                                'tipo' => $resolvedTipo,
                                'is_active' => true,
                            ]);
                            $categoriesMap->put($catKey, $newCat);
                        }
                        $categoryModel = $categoriesMap->get($catKey);
                        $categoryId = $categoryModel->id;
                    }

                    if ($rawTipo === 'SUPLEMENTO' && $categoryModel && in_array($categoryModel->tipo, ['bebida', 'agua'], true)) {
                        $resolvedTipo = $categoryModel->tipo;
                    } elseif ($rawTipo === 'SUPLEMENTO') {
                        $resolvedTipo = CatalogClassification::defaultTipoFromLegacy('SUPLEMENTO', $nombre, $categoryModel?->name);
                    }

                    $defaults = CatalogClassification::defaultsForType($resolvedTipo, CatalogClassification::unitFromLegacy($unidad));

                    $parseNum = function ($val, $default = 0.0) {
                        $s = trim((string) ($val ?? ''));
                        if ($s === '') {
                            return $default;
                        }
                        // Soportar formato COP con puntos de miles ("24.000") o decimales
                        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                            $s = str_replace('.', '', $s);
                        } else {
                            $s = str_replace(',', '.', $s);
                        }
                        return max(0.0, (float) $s);
                    };

                    $precioCompra = round($parseNum($row['precio_compra'] ?? 0, 0.0), 2);
                    $precioVenta = round($parseNum($row['precio_venta'] ?? 0, 0.0), 2);
                    $stockInicial = round($parseNum($row['stock_inicial'] ?? ($row['stock'] ?? 0), 0.0), 3);
                    $stockMinimo = round($parseNum($row['stock_minimo'] ?? 5, 5.0), 3);

                    if (! is_finite($stockInicial) || $stockInicial > 999999999.999 || ! is_finite($stockMinimo) || $stockMinimo > 999999999.999) {
                        throw new \InvalidArgumentException("Fila " . ($idx + 1) . " ('{$nombre}'): el stock excede el límite máximo permitido (999.999.999,999).");
                    }
                    if (! is_finite($precioCompra) || $precioCompra > 9999999999.99 || ! is_finite($precioVenta) || $precioVenta > 9999999999.99) {
                        throw new \InvalidArgumentException("Fila " . ($idx + 1) . " ('{$nombre}'): el precio excede el límite máximo permitido.");
                    }

                    $rawSku = strtoupper(trim((string) ($row['sku'] ?? '')));
                    $sku = $rawSku !== '' ? Str::limit($rawSku, 50, '') : Product::generateUniqueSku($resolvedTipo);
                    if (Product::withTrashed()->where('sku', $sku)->exists()) {
                        $sku = Product::generateUniqueSku($resolvedTipo);
                    }

                    $rawInsumoTipo = trim((string) ($row['insumo_tipo'] ?? ''));
                    $insumoTipo = ($resolvedTipo === 'insumo' || $tipo === 'INSUMO')
                        ? ($rawInsumoTipo !== ''
                            ? CatalogClassification::normalizeInsumoTipo($rawInsumoTipo)
                            : CatalogClassification::inferInsumoTipo($nombre, $categoryModel?->name))
                        : null;

                    $product = Product::create([
                        'sku' => $sku,
                        'nombre' => $nombre,
                        'descripcion' => trim((string) ($row['descripcion'] ?? '')) ?: null,
                        'tipo_producto' => $tipo,
                        'tipo' => $resolvedTipo,
                        'insumo_tipo' => $insumoTipo,
                        'unidad_base' => $unidad,
                        'unidad' => $defaults['unidad'],
                        'controla_stock' => $defaults['controla_stock'],
                        'visible_en_mesas' => $defaults['visible_en_mesas'],
                        'visible_en_mostrador' => $defaults['visible_en_mostrador'],
                        'visible_en_kova' => $defaults['visible_en_kova'],
                        'usable_en_recetas' => $defaults['usable_en_recetas'],
                        'descuenta_en_receta' => $defaults['descuenta_en_receta'],
                        'category_id' => $categoryId,
                        'stock' => $stockInicial,
                        'stock_minimo' => $stockMinimo,
                        'precio_compra' => $precioCompra,
                        'precio_venta' => $precioVenta,
                        'activo' => true,
                    ]);

                    if ($stockInicial > 0) {
                        InventoryMovement::create([
                            'product_id' => $product->id,
                            'user_id' => $userId,
                            'type' => InventoryMovement::TYPE_AJUSTE,
                            'quantity' => $stockInicial,
                            'previous_stock' => 0.000,
                            'new_stock' => $stockInicial,
                            'reason' => 'Stock inicial registrado en carga masiva',
                            'reference_type' => Product::class,
                            'reference_id' => $product->id,
                        ]);
                    }

                    if ($product->usesRecipe()) {
                        Recipe::firstOrCreate(
                            ['producto_plato_id' => $product->id],
                            ['nombre' => 'Receta ' . $product->nombre, 'activa' => true]
                        );
                    }

                    $createdCount++;
                }
            });
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'No se pudo completar la carga masiva: ' . $e->getMessage());
        }

        return redirect()->route('products.index')
            ->with('success', "¡Carga masiva completada! Se crearon {$createdCount} producto(s) con sus SKUs y trazabilidad.");
    }
}
