<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAdditionRequest;
use App\Http\Requests\UpdateAdditionRequest;
use App\Models\Addition;
use App\Models\AdditionItem;
use App\Models\Product;
use App\Traits\PersistsIndexFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdditionController extends Controller
{
    use PersistsIndexFilters;

    /**
     * Display a listing of reusable additions with price, consumed inputs, and linked dishes.
     */
    public function index(\Illuminate\Http\Request $request): View|RedirectResponse
    {
        if ($clearRedirect = $this->syncStickyFilters($request, 'additions', ['search', 'status'], 'additions.index')) {
            return $clearRedirect;
        }

        $query = Addition::with(['items.ingredient', 'products']);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhereHas('items.ingredient', function ($iq) use ($search) {
                      $iq->where('nombre', 'like', "%{$search}%");
                  })
                  ->orWhereHas('products', function ($pq) use ($search) {
                      $pq->where('nombre', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('activo', true);
            } elseif ($status === 'inactive') {
                $query->where('activo', false);
            }
        }

        $allBulkAdditions = (clone $query)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'precio'])
            ->map(fn (Addition $a) => [
                'id' => $a->id,
                'label' => $a->nombre . ' ($' . number_format((float) $a->precio, 0, ',', '.') . ')',
            ])
            ->values();

        $additions = $query->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        $dishes = Product::recipeBacked()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'sku']);

        return view('additions.index', compact('additions', 'allBulkAdditions', 'dishes'));
    }

    /**
     * Show the form for creating a new addition.
     */
    public function create(): View
    {
        $insumos = Product::usableInRecipes()
            ->orderBy('nombre')
            ->get();

        $dishes = Product::recipeBacked()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('additions.form', [
            'addition' => new Addition(['precio' => 0, 'activo' => true]),
            'insumos' => $insumos,
            'dishes' => $dishes,
            'isEdit' => false,
        ]);
    }

    /**
     * Store a newly created addition and its input recipe and dish relationships atomically.
     */
    public function store(StoreAdditionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $addition = Addition::create([
                'nombre' => trim($request->nombre),
                'precio' => $request->precio,
                'activo' => true,
            ]);

            foreach (($request->ingredients ?? []) as $item) {
                AdditionItem::create([
                    'adicion_id' => $addition->id,
                    'ingrediente_id' => $item['ingrediente_id'],
                    'cantidad' => $item['cantidad'],
                ]);
            }

            if (! empty($request->dish_ids)) {
                $addition->products()->sync($request->dish_ids);
            }
        });

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', "Adición '{$request->nombre}' creada exitosamente.");
    }

    /**
     * Show the form for editing the specified addition.
     */
    public function edit(Addition $addition): View
    {
        $addition->load(['items.ingredient', 'products']);

        $insumos = Product::usableInRecipes()
            ->orderBy('nombre')
            ->get();

        $dishes = Product::recipeBacked()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('additions.form', [
            'addition' => $addition,
            'insumos' => $insumos,
            'dishes' => $dishes,
            'isEdit' => true,
        ]);
    }

    /**
     * Update the specified addition and its input recipes and dish links.
     */
    public function update(UpdateAdditionRequest $request, Addition $addition): RedirectResponse
    {
        DB::transaction(function () use ($request, $addition) {
            $addition->update([
                'nombre' => trim($request->nombre),
                'precio' => $request->precio,
            ]);

            $addition->items()->delete();

            foreach (($request->ingredients ?? []) as $item) {
                AdditionItem::create([
                    'adicion_id' => $addition->id,
                    'ingrediente_id' => $item['ingrediente_id'],
                    'cantidad' => $item['cantidad'],
                ]);
            }

            $addition->products()->sync($request->dish_ids ?? []);
        });

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', "Adición '{$addition->nombre}' actualizada exitosamente.");
    }

    /**
     * Toggle active/inactive status of an addition.
     */
    public function toggleStatus(Addition $addition): RedirectResponse
    {
        $addition->update(['activo' => ! $addition->activo]);
        $statusText = $addition->activo ? 'activada' : 'desactivada';

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', "Adición '{$addition->nombre}' {$statusText}.");
    }

    /**
     * Elimina una adición si no tiene historial en ventas (si tiene ventas, la desactiva).
     */
    public function destroy(Addition $addition): RedirectResponse
    {
        if ($addition->saleDetailAdditions()->exists()) {
            $addition->update(['activo' => false]);

            return $this->redirectWithStickyFilters('additions.index', 'additions')
                ->with('success', "Adición '{$addition->nombre}' tenía historial de ventas, por lo que fue desactivada para proteger tus reportes.");
        }

        DB::transaction(function () use ($addition) {
            $addition->items()->delete();
            $addition->products()->detach();
            $addition->delete();
        });

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', "Adición '{$addition->nombre}' eliminada correctamente.");
    }

    /**
     * Eliminación múltiple segura de adiciones.
     */
    public function bulkDestroy(\Illuminate\Http\Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['ids'] ?? [])))));
        if (empty($ids)) {
            return $this->redirectWithStickyFilters('additions.index', 'additions')->with('error', 'No seleccionaste ninguna adición.');
        }

        $deleted = 0;
        $archived = 0;

        DB::transaction(function () use ($ids, &$deleted, &$archived) {
            foreach (Addition::whereIn('id', $ids)->get() as $addition) {
                if ($addition->saleDetailAdditions()->exists()) {
                    $addition->update(['activo' => false]);
                    $archived++;
                } else {
                    $addition->items()->delete();
                    $addition->products()->detach();
                    $addition->delete();
                    $deleted++;
                }
            }
        });

        $msg = [];
        if ($deleted > 0) $msg[] = "{$deleted} eliminada(s)";
        if ($archived > 0) $msg[] = "{$archived} desactivada(s) por tener historial de ventas";

        return $this->redirectWithStickyFilters('additions.index', 'additions')->with('success', 'Adiciones procesadas: ' . implode(', ', $msg) . '.');
    }

    /**
     * Asigna masivamente las adiciones seleccionadas a todos los platos o a platos específicos.
     */
    public function bulkAssign(\Illuminate\Http\Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:adiciones,id'],
            'assign_mode' => ['required', 'in:all,specific'],
            'dish_ids' => ['nullable', 'array'],
            'dish_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $dishIds = $validated['assign_mode'] === 'all'
            ? []
            : array_values(array_unique(array_map('intval', $validated['dish_ids'] ?? [])));

        if ($validated['assign_mode'] === 'specific' && empty($dishIds)) {
            return $this->redirectWithStickyFilters('additions.index', 'additions')
                ->with('error', 'Selecciona al menos un plato específico o elige "Todos los platos".');
        }

        $additions = Addition::whereIn('id', $ids)->get();
        DB::transaction(function () use ($additions, $dishIds) {
            foreach ($additions as $addition) {
                $addition->products()->sync($dishIds);
            }
        });

        $destino = empty($dishIds)
            ? 'todos los platos de la carta'
            : count($dishIds) . ' plato(s) específico(s)';

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', count($additions) . " adición(es) asignada(s) a {$destino}.");
    }

    /**
     * Edita en lote precio, estado o platos asignados de las adiciones seleccionadas.
     */
    public function bulkUpdate(\Illuminate\Http\Request $request): RedirectResponse
    {
        $rawPrice = $request->input('precio');
        if (is_string($rawPrice) && trim($rawPrice) !== '') {
            $cleanPrice = preg_replace('/[^\d.,]/', '', $rawPrice) ?? '';
            if (substr_count($cleanPrice, '.') >= 1 && ! str_contains($cleanPrice, ',')) {
                $cleanPrice = str_replace('.', '', $cleanPrice);
            } else {
                $cleanPrice = str_replace(',', '.', str_replace('.', '', $cleanPrice));
            }
            $request->merge(['precio' => $cleanPrice]);
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:adiciones,id'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['nullable', 'in:keep,active,inactive'],
            'assign_mode' => ['nullable', 'in:keep,all,specific'],
            'dish_ids' => ['nullable', 'array'],
            'dish_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $additions = Addition::whereIn('id', $ids)->get();
        $assignMode = $validated['assign_mode'] ?? 'keep';
        $dishIds = array_values(array_unique(array_map('intval', $validated['dish_ids'] ?? [])));

        if ($assignMode === 'specific' && empty($dishIds)) {
            return $this->redirectWithStickyFilters('additions.index', 'additions')
                ->with('error', 'Selecciona al menos un plato específico o deja "Sin cambiar platos".');
        }

        DB::transaction(function () use ($additions, $validated, $assignMode, $dishIds) {
            foreach ($additions as $addition) {
                $updates = [];
                if (isset($validated['precio']) && $validated['precio'] !== null && $validated['precio'] !== '') {
                    $updates['precio'] = round((float) $validated['precio'], 2);
                }
                if (($validated['estado'] ?? 'keep') === 'active') {
                    $updates['activo'] = true;
                } elseif (($validated['estado'] ?? 'keep') === 'inactive') {
                    $updates['activo'] = false;
                }
                if (! empty($updates)) {
                    $addition->update($updates);
                }
                if ($assignMode === 'all') {
                    $addition->products()->sync([]);
                } elseif ($assignMode === 'specific') {
                    $addition->products()->sync($dishIds);
                }
            }
        });

        return $this->redirectWithStickyFilters('additions.index', 'additions')
            ->with('success', count($additions) . ' adición(es) actualizada(s) correctamente.');
    }
}
