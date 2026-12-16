<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\Inventory\InventoryService;
use App\Support\CatalogClassification;
use App\Traits\NormalizesCurrencyInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInventoryEntryRequest extends FormRequest
{
    use NormalizesCurrencyInputs;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('purchase_quantity')) {
            $merge['purchase_quantity'] = $this->normalizeCurrency($this->input('purchase_quantity'));
        }
        if ($this->has('cost_price')) {
            $merge['cost_price'] = $this->normalizeCurrency($this->input('cost_price'));
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => 'required|exists:products,id',
            'purchase_unit' => 'required|in:g,kg,ml,l,unidad,gramo,libra,kilo,litro,mililitro',
            'purchase_quantity' => 'required|numeric|min:0.001|max:999999999.999',
            'cost_price' => 'nullable|numeric|min:0|max:9999999999.99',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'invoice_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:255',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $productId = $this->input('product_id');
            $unit = strtolower(trim((string) $this->input('purchase_unit', '')));

            if ($productId && $unit !== '') {
                $product = Product::find($productId);
                if ($product && ! CatalogClassification::isPurchaseUnitCompatible($product->unidad_base, $unit)) {
                    $v->errors()->add(
                        'purchase_unit',
                        "La unidad '{$unit}' no es compatible con {$product->nombre} (medida: {$product->unidad_base})."
                    );
                } elseif ($product && is_numeric($this->input('purchase_quantity'))) {
                    $rawQty = (float) $this->input('purchase_quantity');
                    if (is_finite($rawQty) && $rawQty > 0) {
                        $converted = app(InventoryService::class)->convertPurchaseUnit($rawQty, $unit, $product);
                        if (! is_finite($converted) || $converted > 999999999.999 || ((float) $product->stock + $converted) > 999999999.999) {
                            $v->errors()->add(
                                'purchase_quantity',
                                "La cantidad convertida ({$converted} {$product->unidad_base}) excede el límite máximo permitido de inventario."
                            );
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Debes seleccionar un producto.',
            'product_id.exists' => 'El producto seleccionado no existe.',
            'purchase_unit.required' => 'La unidad de compra es obligatoria.',
            'purchase_unit.in' => 'La unidad de compra debe ser gramo, libra, kilo, litro, mililitro o unidad.',
            'purchase_quantity.required' => 'La cantidad comprada es obligatoria.',
            'purchase_quantity.min' => 'La cantidad comprada debe ser mayor a 0.',
        ];
    }
}
