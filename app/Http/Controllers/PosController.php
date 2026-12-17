<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessSaleRequest;
use App\Models\Addition;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Kitchen\RecipeService;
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
        $products = Product::visibleInCounter()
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

        $platos = $products->filter(fn ($p) => $p->usesRecipe())->values();
        $suplementos = $products->filter(fn ($p) => $p->isSupplement())->values();
        $categories = $products->pluck('category')
            ->filter()
            ->merge(Category::visibleInCounter()->select(['id', 'name', 'tipo'])->get())
            ->unique('id')
            ->sortBy('name')
            ->values();
        $adiciones = Addition::with('products:id')->where('activo', true)->orderBy('nombre')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        $defaultCustomer = [
            'name' => 'CONSUMIDOR FINAL',
            'document' => '222222222222',
        ];

        $disposableProduct = Product::findActiveDisposablePackagingProduct();
        $disposableCfg = \App\Models\Business::currentDisposableSettings();
        $disposableBillingMode = $disposableCfg['mode'];
        $disposableUnitPrice = ($disposableCfg['default_price'] !== null && (float) $disposableCfg['default_price'] >= 0)
            ? (float) $disposableCfg['default_price']
            : (($disposableProduct && (float) $disposableProduct->precio_venta > 0)
                ? (float) $disposableProduct->precio_venta
                : 2000.0);

        return view('pos.index', compact(
            'products',
            'platos',
            'suplementos',
            'categories',
            'adiciones',
            'customers',
            'defaultCustomer',
            'disposableProduct',
            'disposableUnitPrice',
            'disposableBillingMode'
        ));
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
