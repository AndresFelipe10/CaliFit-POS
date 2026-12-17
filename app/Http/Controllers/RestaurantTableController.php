<?php

namespace App\Http\Controllers;

use App\Models\Addition;
use App\Models\Category;
use App\Models\Product;
use App\Models\RestaurantOrder;
use App\Models\RestaurantTable;
use App\Services\Kitchen\RecipeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RestaurantTableController extends Controller
{
    /**
     * Muestra la vista de cuadrícula de mesas de salón.
     */
    public function index(): View
    {
        $tables = RestaurantTable::orderBy('name')
            ->with(['activeOrder' => function ($query) {
                $query->with(['items.product', 'items.additions.addition', 'items.options', 'user']);
            }])
            ->get();

        foreach ($tables as $table) {
            if (in_array($table->status, ['occupied', 'billed'], true) && $table->activeOrder === null) {
                $hasActiveOrder = RestaurantOrder::where('table_id', $table->id)
                    ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
                    ->exists();

                if (! $hasActiveOrder) {
                    $previousStatus = $table->status;
                    $table->update(['status' => 'available']);

                    Log::warning('Auto-reconciliación de mesa sin orden activa en Salón.', [
                        'table_id' => $table->id,
                        'table_name' => $table->name,
                        'previous_status' => $previousStatus,
                        'reconciled_status' => 'available',
                    ]);
                }
            }
        }

        $products = Product::visibleInTables()
            ->with([
                'category:id,name,tipo',
                'adiciones' => function ($q) {
                    $q->where('activo', true);
                },
                'optionGroups.options' => function ($q) {
                    $q->where('activo', true);
                },
                'optionGroups.options.ingredients.ingrediente:id,nombre',
            ])
            ->orderBy('nombre')
            ->get();

        app(RecipeService::class)->annotateProductOptionsCompatibility($products);

        $categories = $products->pluck('category')
            ->filter()
            ->merge(Category::visibleInTables()->select(['id', 'name', 'tipo'])->get())
            ->unique('id')
            ->sortBy('name')
            ->values();
        $adiciones = Addition::where('activo', true)->orderBy('nombre')->get();

        $unassignedKovaOrders = RestaurantOrder::whereNull('table_id')
            ->where('order_type', 'table')
            ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
            ->with(['items.product'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('restaurant.tables.index', compact('tables', 'products', 'categories', 'adiciones', 'unassignedKovaOrders'));
    }

    /**
     * Registra una nueva mesa física en el salón (Solo Administrador).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:restaurant_tables,name'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [
            'name.required' => 'El nombre de la mesa es obligatorio.',
            'name.unique' => 'Ya existe una mesa registrada con este nombre en el salón.',
            'name.max' => 'El nombre de la mesa no puede superar 50 caracteres.',
            'capacity.integer' => 'La capacidad debe ser un número entero válido.',
            'capacity.min' => 'La capacidad mínima debe ser de al menos 1 comensal.',
            'capacity.max' => 'La capacidad máxima no puede superar 50 comensales.',
        ]);

        $table = RestaurantTable::create([
            'name' => trim($validated['name']),
            'capacity' => (int) ($validated['capacity'] ?? 4),
            'status' => 'available',
            'is_active' => true,
        ]);

        return redirect()->route('restaurant.tables.index')
            ->with('success', "Mesa '{$table->name}' registrada exitosamente en el salón.");
    }

    /**
     * Actualiza el nombre, capacidad o estado activo de una mesa (Solo Administrador).
     */
    public function update(Request $request, RestaurantTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:restaurant_tables,name,' . $table->id],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'El nombre de la mesa es obligatorio.',
            'name.unique' => 'Ya existe otra mesa registrada con este nombre en el salón.',
            'name.max' => 'El nombre de la mesa no puede superar 50 caracteres.',
            'capacity.integer' => 'La capacidad debe ser un número entero válido.',
            'capacity.min' => 'La capacidad mínima debe ser de al menos 1 comensal.',
            'capacity.max' => 'La capacidad máxima no puede superar 50 comensales.',
        ]);

        $wantsActive = $request->has('is_active') ? $request->boolean('is_active') : true;
        $hasActiveOrder = RestaurantOrder::where('table_id', $table->id)
            ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
            ->exists();

        if (! $wantsActive && ($table->status !== 'available' || $hasActiveOrder)) {
            return redirect()->route('restaurant.tables.index')
                ->with('error', "No se puede desactivar '{$table->name}' mientras tenga una comanda activa o en cobro.");
        }

        $table->update([
            'name' => trim($validated['name']),
            'capacity' => (int) ($validated['capacity'] ?? $table->capacity ?? 4),
            'is_active' => $wantsActive,
        ]);

        return redirect()->route('restaurant.tables.index')
            ->with('success', "Mesa '{$table->name}' actualizada exitosamente.");
    }

    /**
     * Elimina una mesa del salón conservando el historial de comandas/ventas cerradas (Solo Administrador).
     */
    public function destroy(RestaurantTable $table): RedirectResponse
    {
        $hasActiveOrder = RestaurantOrder::where('table_id', $table->id)
            ->whereIn('status', RestaurantOrder::ACTIVE_STATUSES)
            ->exists();

        if ($table->status !== 'available' || $hasActiveOrder) {
            return redirect()->route('restaurant.tables.index')
                ->with('error', "No se puede eliminar la mesa '{$table->name}' porque tiene una comanda activa o en cobro.");
        }

        $nombre = $table->name;
        $table->delete();

        return redirect()->route('restaurant.tables.index')
            ->with('success', "Mesa '{$nombre}' eliminada del salón. El historial de ventas anteriores permanece intacto.");
    }
}
