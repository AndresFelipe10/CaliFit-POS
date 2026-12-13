<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessSaleRequest;
use App\Models\Addition;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Sales\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    /**
     * Muestra la interfaz de Punto de Venta (POS) con catálogo clasificado.
     */
    public function index(): View
    {
        $products = Product::sellable()
            ->with([
                'category:id,name',
                'adiciones' => function ($q) {
                    $q->where('activo', true);
                },
                'optionGroups.options' => function ($q) {
                    $q->where('activo', true);
                },
            ])
            ->orderBy('nombre')
            ->get();

        $platos = $products->filter(fn ($p) => $p->usesRecipe())->values();
        $suplementos = $products->filter(fn ($p) => $p->isSupplement())->values();
        $categories = $products->pluck('category')->filter()->unique('id')->sortBy('name')->values();
        $adiciones = Addition::where('activo', true)->orderBy('nombre')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        $defaultCustomer = [
            'name' => 'CONSUMIDOR FINAL',
            'document' => '222222222222',
        ];

        return view('pos.index', compact('products', 'platos', 'suplementos', 'categories', 'adiciones', 'customers', 'defaultCustomer'));
    }

    /**
     * Procesa una venta directa o mixta desde el POS.
     */
    public function store(ProcessSaleRequest $request): JsonResponse
    {
        try {
            $sale = $this->saleService->processSale($request->validated(), auth()->user());

            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'message' => 'Venta registrada con éxito',
            ], 201);
        } catch (\App\Exceptions\InsufficientInventoryException|\DomainException|\InvalidArgumentException|\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
