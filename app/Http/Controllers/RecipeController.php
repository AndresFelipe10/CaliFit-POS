<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionIngredient;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Support\CatalogClassification;
use App\Traits\PersistsIndexFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecipeController extends Controller
{
    use PersistsIndexFilters;

    /**
     * Display a listing of dishes and their recipe configuration status.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($clearRedirect = $this->syncStickyFilters($request, 'recipes', ['search', 'category_id', 'status'], 'recipes.index')) {
            return $clearRedirect;
        }

        $query = Product::recipeBacked()
            ->with(['category', 'receta.items.ingredient', 'optionGroups.options']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($status = $request->input('status')) {
            if ($status === 'configured') {
                $query->where(function ($q) {
                    $q->whereHas('receta.items')
                      ->orWhereHas('optionGroups');
                });
            } elseif ($status === 'pending') {
                $query->whereDoesntHave('receta.items')
                      ->whereDoesntHave('optionGroups');
            }
        }

        $dishes = $query->orderBy('nombre')->paginate(15)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('recipes.index', compact('dishes', 'categories'));
    }

    /**
     * Show the form for creating a new recipe formula.
     */
    public function create(): View
    {
        $dishes = Product::recipeBacked()
            ->orderBy('tipo_producto')
            ->orderBy('nombre')
            ->get();

        $categories = Category::where('is_active', true)->orderBy('name')->get();

        $insumos = Product::usableInRecipes()
            ->orderBy('nombre')
            ->get();

        $templateDishes = $this->buildTemplateDishesPayload();

        return view('recipes.create', compact('dishes', 'categories', 'insumos', 'templateDishes'));
    }

    /**
     * Store a newly created recipe formula atomically under DB::transaction.
     */
    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            if ($request->input('dish_mode') === 'existing') {
                $product = Product::findOrFail($request->input('product_id'));
            } else {
                $tipoProducto = in_array($request->input('tipo_producto'), Product::RECIPE_TYPES, true)
                    ? $request->input('tipo_producto')
                    : 'PLATO';
                $tipoGranular = $tipoProducto === 'PREPARACION' ? 'batido' : 'plato';
                $sku = $request->filled('sku')
                    ? strtoupper(trim($request->sku))
                    : Product::generateUniqueSku($tipoGranular);
                $catDefaults = CatalogClassification::defaultsForType($tipoGranular, 'unidad');

                $product = Product::create([
                    'sku' => $sku,
                    'nombre' => trim($request->nombre),
                    'descripcion' => $request->descripcion,
                    'tipo_producto' => $tipoProducto,
                    'tipo' => $tipoGranular,
                    'unidad_base' => 'UNIDAD',
                    'unidad' => 'unidad',
                    'controla_stock' => $catDefaults['controla_stock'],
                    'visible_en_mesas' => $catDefaults['visible_en_mesas'],
                    'visible_en_mostrador' => $catDefaults['visible_en_mostrador'],
                    'visible_en_kova' => $catDefaults['visible_en_kova'],
                    'usable_en_recetas' => $catDefaults['usable_en_recetas'],
                    'descuenta_en_receta' => $catDefaults['descuenta_en_receta'],
                    'category_id' => $request->category_id,
                    'stock' => 0.000,
                    'stock_minimo' => 5,
                    'precio_compra' => 0.00,
                    'precio_venta' => $request->precio_venta,
                    'activo' => true,
                ]);
            }

            $this->syncRecipeAndOptions(
                $product,
                (array) $request->input('items', []),
                (array) $request->input('option_groups', [])
            );

            return $product;
        });

        if ($request->boolean('go_to_edit')) {
            return redirect()->route('recipes.edit', $product)
                ->with('success', "Fórmula base creada para '{$product->nombre}'. Ahora puedes agregar o copiar sus grupos de opciones.");
        }

        return $this->redirectWithStickyFilters('recipes.index', 'recipes')
            ->with('success', "Fórmula de receta creada exitosamente para '{$product->nombre}'.");
    }

    /**
     * Show the form for configuring the recipe items of a dish.
     */
    public function edit(Product $product): View
    {
        if (! $product->usesRecipe()) {
            abort(404, 'Solo los productos con receta (Platos y Preparaciones/Batidos) poseen fórmulas.');
        }

        $recipe = Recipe::firstOrCreate(
            ['producto_plato_id' => $product->id],
            [
                'nombre' => 'Receta ' . $product->nombre,
                'activa' => true,
            ]
        );

        $recipe->load('items.ingredient');
        $product->load('optionGroups.options.ingredients.ingrediente');

        $insumos = Product::usableInRecipes()
            ->where('id', '!=', $product->id)
            ->orderBy('nombre')
            ->get();

        $templateDishes = $this->buildTemplateDishesPayload($product->id);

        return view('recipes.edit', compact('product', 'recipe', 'insumos', 'templateDishes'));
    }

    /**
     * Construye el catálogo de platos ya configurados para clonar fórmula y opciones en 1 clic.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildTemplateDishesPayload(?int $excludeProductId = null): array
    {
        return Product::recipeBacked()
            ->when($excludeProductId !== null, fn ($q) => $q->where('id', '!=', $excludeProductId))
            ->where(function ($q) {
                $q->whereHas('receta.items')
                  ->orWhereHas('optionGroups');
            })
            ->with(['receta.items', 'optionGroups.options.ingredients'])
            ->orderBy('nombre')
            ->get()
            ->map(function (Product $dish) {
                $groupIndexById = [];
                $groups = $dish->optionGroups->values();
                foreach ($groups as $idx => $grp) {
                    $groupIndexById[$grp->id] = $idx;
                }

                return [
                    'id' => $dish->id,
                    'nombre' => $dish->nombre,
                    'sku' => $dish->sku,
                    'items' => ($dish->receta?->items ?? collect())->map(fn ($it) => [
                        'ingrediente_id' => $it->ingrediente_id,
                        'cantidad_por_porcion' => (float) $it->cantidad_por_porcion,
                    ])->values()->all(),
                    'option_groups' => $groups->map(fn ($grp) => [
                        'nombre' => $grp->nombre,
                        'requerido' => (bool) $grp->requerido,
                        'replaces_group_index' => ($grp->replaces_group_id && isset($groupIndexById[$grp->replaces_group_id]))
                            ? $groupIndexById[$grp->replaces_group_id]
                            : null,
                        'options' => $grp->options->map(fn ($opt) => [
                            'nombre' => $opt->nombre,
                            'precio_extra' => (float) $opt->precio_extra,
                            'ingredients' => $opt->ingredients->map(fn ($ing) => [
                                'ingrediente_id' => $ing->ingrediente_id,
                                'cantidad_por_porcion' => (float) $ing->cantidad_por_porcion,
                            ])->values()->all(),
                        ])->values()->all(),
                    ])->values()->all(),
                ];
            })->values()->all();
    }

    /**
     * Update the recipe items and selectable option groups of a dish atomically under DB::transaction.
     */
    public function update(UpdateRecipeRequest $request, Product $product): RedirectResponse
    {
        if (! $product->usesRecipe()) {
            abort(404, 'Solo los productos con receta (Platos y Preparaciones/Batidos) poseen fórmulas.');
        }

        DB::transaction(function () use ($request, $product) {
            $this->syncRecipeAndOptions(
                $product,
                (array) $request->input('items', []),
                (array) $request->input('option_groups', [])
            );
        });

        return $this->redirectWithStickyFilters('recipes.index', 'recipes')
            ->with('success', "Fórmula y opciones actualizadas para {$product->nombre}.");
    }

    /**
     * Sincroniza ingredientes base y grupos de opciones de un plato dentro de una transacción activa.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int|string, array<string, mixed>>  $optionGroups
     */
    protected function syncRecipeAndOptions(Product $product, array $items, array $optionGroups): void
    {
        $recipe = Recipe::firstOrCreate(
            ['producto_plato_id' => $product->id],
            [
                'nombre' => 'Receta ' . $product->nombre,
                'activa' => true,
            ]
        );

        $recipe->items()->delete();

        foreach ($items as $item) {
            if (empty($item['ingrediente_id'])) {
                continue;
            }
            $ing = Product::findOrFail($item['ingrediente_id']);

            RecipeItem::create([
                'receta_id' => $recipe->id,
                'ingrediente_id' => $ing->id,
                'cantidad_por_porcion' => $item['cantidad_por_porcion'],
                'unidad' => $ing->unidad_base,
            ]);
        }

        $product->optionGroups()->delete();

        if (! empty($optionGroups)) {
            $groupOrder = 0;
            $createdGroupsByFormIndex = [];
            $pendingReplacesLinks = [];

            foreach ($optionGroups as $formIdx => $groupData) {
                $groupName = trim((string) ($groupData['nombre'] ?? ''));
                if ($groupName === '') {
                    continue;
                }

                $group = ProductOptionGroup::create([
                    'product_id' => $product->id,
                    'nombre' => $groupName,
                    'requerido' => isset($groupData['requerido']) ? (bool) $groupData['requerido'] : false,
                    'orden' => $groupOrder++,
                ]);
                $createdGroupsByFormIndex[(string) $formIdx] = $group->id;

                if (isset($groupData['replaces_group_index']) && $groupData['replaces_group_index'] !== '' && $groupData['replaces_group_index'] !== null) {
                    $pendingReplacesLinks[$group->id] = (string) $groupData['replaces_group_index'];
                }

                $optOrder = 0;
                foreach (($groupData['options'] ?? []) as $optData) {
                    $optName = trim((string) ($optData['nombre'] ?? ''));
                    if ($optName === '') {
                        continue;
                    }

                    $option = ProductOption::create([
                        'group_id' => $group->id,
                        'nombre' => $optName,
                        'precio_extra' => round((float) ($optData['precio_extra'] ?? 0), 2),
                        'activo' => true,
                        'orden' => $optOrder++,
                    ]);

                    foreach (($optData['ingredients'] ?? []) as $ingData) {
                        if (empty($ingData['ingrediente_id'])) {
                            continue;
                        }
                        $ing = Product::findOrFail($ingData['ingrediente_id']);

                        ProductOptionIngredient::create([
                            'option_id' => $option->id,
                            'ingrediente_id' => $ing->id,
                            'cantidad_por_porcion' => $ingData['cantidad_por_porcion'],
                            'unidad' => $ing->unidad_base ?? 'GRAMO',
                        ]);
                    }
                }
            }

            foreach ($pendingReplacesLinks as $newGroupId => $targetFormIdx) {
                if (isset($createdGroupsByFormIndex[$targetFormIdx]) && $createdGroupsByFormIndex[$targetFormIdx] !== $newGroupId) {
                    ProductOptionGroup::where('id', $newGroupId)->update([
                        'replaces_group_id' => $createdGroupsByFormIndex[$targetFormIdx],
                    ]);
                }
            }
        }
    }

    /**
     * Duplica un plato con su receta base y grupos de opciones completos para ahorrar carga manual.
     */
    public function duplicate(Product $product): RedirectResponse
    {
        return app(ProductController::class)->duplicate($product);
    }
}
