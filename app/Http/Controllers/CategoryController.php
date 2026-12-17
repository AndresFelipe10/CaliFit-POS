<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Traits\PersistsIndexFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use PersistsIndexFilters;

    /**
     * Display a listing of the categories.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($clearRedirect = $this->syncStickyFilters($request, 'categories', ['search', 'tipo', 'controla_stock'], 'categories.index')) {
            return $clearRedirect;
        }

        Gate::authorize('viewAny', Category::class);

        $query = Category::withCount('products');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($tipo = $request->input('tipo')) {
            $query->where('tipo', $tipo);
        }

        if ($request->filled('controla_stock')) {
            $query->where('controla_stock', $request->boolean('controla_stock'));
        }

        $categories = $query->latest()->paginate(15)->withQueryString();

        return view('categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('categories.create');
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return $this->redirectWithStickyFilters('categories.index', 'categories')
            ->with('status', "Categoría '{$category->name}' creada exitosamente.");
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();
        $category->update($validated);

        if ($request->boolean('apply_to_products')) {
            $legacyTipo = \App\Support\CatalogClassification::legacyTipoFromTipo($validated['tipo']);
            $category->products()->update([
                'tipo' => $validated['tipo'],
                'tipo_producto' => $legacyTipo,
                'controla_stock' => (bool) $validated['controla_stock'],
                'visible_en_mesas' => (bool) $validated['visible_en_mesas'],
                'visible_en_mostrador' => (bool) $validated['visible_en_mostrador'],
                'visible_en_kova' => (bool) $validated['visible_en_kova'],
                'usable_en_recetas' => (bool) $validated['usable_en_recetas'],
                'descuenta_en_receta' => (bool) $validated['descuenta_en_receta'],
            ]);
        }

        return $this->redirectWithStickyFilters('categories.index', 'categories')
            ->with('status', "Categoría '{$category->name}' actualizada correctamente.");
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $assignedCount = $category->products()->count();
        if ($assignedCount > 0) {
            return $this->redirectWithStickyFilters('categories.index', 'categories')
                ->with('error', "No se puede eliminar la categoría '{$category->name}' porque está en {$assignedCount} producto(s). Reasígnalos o desactiva la categoría.");
        }

        $name = $category->name;
        $category->delete();

        return $this->redirectWithStickyFilters('categories.index', 'categories')
            ->with('status', "Categoría '{$name}' eliminada correctamente.");
    }

    /**
     * Eliminación múltiple segura de categorías (salta las que tienen productos).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Category::class);

        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['ids'] ?? [])))));
        if (empty($ids)) {
            return $this->redirectWithStickyFilters('categories.index', 'categories')->with('error', 'No seleccionaste ninguna categoría.');
        }

        $deleted = [];
        $skipped = [];

        DB::transaction(function () use ($ids, &$deleted, &$skipped) {
            foreach (Category::withCount('products')->whereIn('id', $ids)->get() as $cat) {
                Gate::authorize('delete', $cat);
                if ($cat->products_count > 0) {
                    $skipped[] = "{$cat->name} ({$cat->products_count} prod.)";
                    continue;
                }
                $cat->delete();
                $deleted[] = $cat->name;
            }
        });

        $redirect = $this->redirectWithStickyFilters('categories.index', 'categories');
        if (! empty($deleted)) {
            $redirect->with('status', count($deleted) . ' categoría(s) eliminada(s) correctamente.');
        }
        if (! empty($skipped)) {
            $redirect->with('error', 'No se eliminaron por tener productos asociados: ' . implode(', ', array_slice($skipped, 0, 5)) . '.');
        }

        return $redirect;
    }
}
