<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * Display a listing of products with type filter tabs and search.
     */
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'receta']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($tipo = $request->input('tipo')) {
            if (in_array($tipo, ['INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO'], true)) {
                $query->where('tipo_producto', $tipo);
            }
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('status')) {
            $query->where('activo', $request->boolean('status'));
        }

        $products = $query->orderBy('tipo_producto')->orderBy('nombre')->paginate(15)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        // Conteos para pestañas
        $totalCount = Product::count();
        $platosCount = Product::where('tipo_producto', 'PLATO')->count();
        $suplementosCount = Product::where('tipo_producto', 'SUPLEMENTO')->count();
        $insumosCount = Product::where('tipo_producto', 'INSUMO')->count();
        $prepCount = Product::where('tipo_producto', 'PREPARACION')->count();

        return view('products.index', compact(
            'products',
            'categories',
            'totalCount',
            'platosCount',
            'suplementosCount',
            'insumosCount',
            'prepCount'
        ));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('products.form', [
            'product' => new Product([
                'tipo_producto' => 'PLATO',
                'unidad_base' => 'UNIDAD',
                'stock_minimo' => 5,
                'precio_compra' => 0,
                'precio_venta' => 0,
                'activo' => true,
            ]),
            'categories' => $categories,
            'isEdit' => false,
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
                'unidad_base' => $request->unidad_base,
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

        return redirect()->route('products.index')
            ->with('success', "Producto '{$product->nombre}' creado exitosamente.");
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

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
            'unidad_base' => $request->unidad_base,
            'category_id' => $request->category_id,
            'stock_minimo' => $request->stock_minimo,
            'precio_compra' => $request->precio_compra ?: 0.00,
            'precio_venta' => $request->precio_venta,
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

        return redirect()->route('products.index')
            ->with('success', "Producto '{$product->nombre}' actualizado exitosamente.");
    }

    /**
     * Toggle active/inactive status of a product.
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['activo' => ! $product->activo]);
        $statusText = $product->activo ? 'activado' : 'desactivado';

        return redirect()->route('products.index')
            ->with('success', "Producto '{$product->nombre}' {$statusText}.");
    }

    /**
     * Elimina un producto del catálogo activo mediante SoftDelete sin afectar ventas, reportes ni movimientos históricos.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $hasActiveRestaurantOrder = RestaurantOrderItem::where('product_id', $product->id)
            ->where('status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['open', 'in_kitchen', 'dispatched', 'delivered', 'billed']))
            ->exists();

        if ($hasActiveRestaurantOrder) {
            return redirect()->route('products.index')
                ->with('error', "No se puede eliminar '{$product->nombre}' mientras esté incluido en una mesa o domicilio activo sin cobrar.");
        }

        if (in_array($product->tipo_producto, ['INSUMO', 'PREPARACION'], true)) {
            $usedInActiveRecipes = RecipeItem::where('ingrediente_id', $product->id)
                ->whereHas('recipe.productoPlato')
                ->with('recipe.productoPlato:id,nombre')
                ->get()
                ->map(fn ($ri) => $ri->recipe?->productoPlato?->nombre)
                ->filter()
                ->unique()
                ->values();

            $usedInActiveOptions = ProductOptionIngredient::where('ingrediente_id', $product->id)
                ->whereHas('option.group.product')
                ->with('option.group.product:id,nombre')
                ->get()
                ->map(fn ($poi) => $poi->option?->group?->product?->nombre)
                ->filter()
                ->unique()
                ->values();

            $usedNames = $usedInActiveRecipes->merge($usedInActiveOptions)->unique()->take(4);
            if ($usedNames->isNotEmpty()) {
                return redirect()->route('products.index')
                    ->with('error', "El insumo '{$product->nombre}' aún se usa en las recetas activas de: " . $usedNames->implode(', ') . ". Quítalo de esas recetas o desactívalo primero.");
            }
        }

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

        return redirect()->route('products.index')
            ->with('success', "Producto '{$product->nombre}' eliminado del catálogo. Todas las ventas e historiales anteriores permanecen intactos.");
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

        return view('products.bulk', compact('categories'));
    }

    /**
     * Descarga plantilla CSV lista para Excel (separador punto y coma y BOM UTF-8).
     */
    public function downloadBulkTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_productos_califit.csv"',
        ];

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nombre', 'tipo_producto', 'unidad_base', 'categoria', 'precio_compra', 'precio_venta', 'stock_inicial', 'stock_minimo', 'sku'], ';');
            fputcsv($out, ['Pechuga de Pollo', 'INSUMO', 'GRAMO', 'Proteinas', '18', '0', '5000', '1000', ''], ';');
            fputcsv($out, ['Carne de Res Magra', 'INSUMO', 'GRAMO', 'Proteinas', '24', '0', '4000', '1000', ''], ';');
            fputcsv($out, ['Plato Fit Especial', 'PLATO', 'UNIDAD', 'Platos Fit', '0', '24000', '0', '5', ''], ';');
            fputcsv($out, ['Agua Mineral 500ml', 'SUPLEMENTO', 'UNIDAD', 'Bebidas', '1500', '3500', '24', '6', ''], ';');
            fclose($out);
        }, 200, $headers);
    }

    /**
     * Guarda múltiples productos desde la tabla rápida o un archivo CSV de forma atómica.
     */
    public function bulkStore(Request $request): RedirectResponse
    {
        $rows = [];

        if ($request->hasFile('csv_file')) {
            $request->validate([
                'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            ]);

            $raw = file_get_contents($request->file('csv_file')->getRealPath());
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
            $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];

            if (count($lines) < 2) {
                return back()->with('error', 'El archivo CSV está vacío o no contiene filas de datos.');
            }

            $firstLine = $lines[0];
            $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
            $header = array_map(fn ($h) => Str::lower(trim((string) $h)), str_getcsv($firstLine, $delimiter));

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
                    $tipo = strtoupper(trim((string) ($row['tipo_producto'] ?? 'PLATO')));
                    if (! in_array($tipo, ['INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO'], true)) {
                        throw new \InvalidArgumentException("Fila " . ($idx + 1) . " ('{$nombre}'): tipo '{$tipo}' inválido (usa PLATO, INSUMO, SUPLEMENTO o PREPARACION).");
                    }

                    $unidad = strtoupper(trim((string) ($row['unidad_base'] ?? ($tipo === 'INSUMO' ? 'GRAMO' : 'UNIDAD'))));
                    if ($tipo === 'SUPLEMENTO') {
                        $unidad = 'UNIDAD';
                    } elseif ($tipo === 'INSUMO' && ! in_array($unidad, ['GRAMO', 'MILILITRO', 'UNIDAD'], true)) {
                        $unidad = 'GRAMO';
                    } elseif (! in_array($unidad, ['UNIDAD', 'GRAMO', 'MILILITRO'], true)) {
                        $unidad = 'UNIDAD';
                    }

                    $categoryId = ! empty($row['category_id']) ? (int) $row['category_id'] : null;
                    if (! $categoryId && ! empty($row['categoria'])) {
                        $catName = trim((string) $row['categoria']);
                        $catKey = Str::lower(Str::ascii($catName));
                        if (! $categoriesMap->has($catKey)) {
                            $newCat = Category::create([
                                'name' => Str::limit($catName, 80, ''),
                                'is_active' => true,
                            ]);
                            $categoriesMap->put($catKey, $newCat);
                        }
                        $categoryId = $categoriesMap->get($catKey)->id;
                    }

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

                    $rawSku = strtoupper(trim((string) ($row['sku'] ?? '')));
                    $sku = $rawSku !== '' ? Str::limit($rawSku, 50, '') : Product::generateUniqueSku($tipo);
                    if (Product::withTrashed()->where('sku', $sku)->exists()) {
                        $sku = Product::generateUniqueSku($tipo);
                    }

                    $product = Product::create([
                        'sku' => $sku,
                        'nombre' => $nombre,
                        'descripcion' => trim((string) ($row['descripcion'] ?? '')) ?: null,
                        'tipo_producto' => $tipo,
                        'unidad_base' => $unidad,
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
