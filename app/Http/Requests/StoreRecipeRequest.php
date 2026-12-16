<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $rules = array_merge([
            'dish_mode' => ['required', 'in:existing,new'],
            'items' => ['nullable', 'array'],
            'items.*.ingrediente_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.cantidad_por_porcion' => ['required', 'numeric', 'min:0.01'],
        ], UpdateRecipeRequest::optionGroupRules());

        if ($this->input('dish_mode') === 'existing') {
            $rules['product_id'] = ['required', 'exists:products,id'];
        } else {
            $rules['nombre'] = ['required', 'string', 'max:150'];
            $rules['tipo_producto'] = ['nullable', 'in:PLATO,PREPARACION'];
            $rules['sku'] = ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->whereNull('deleted_at')];
            $rules['category_id'] = ['required', 'exists:categories,id'];
            $rules['precio_venta'] = ['required', 'numeric', 'min:0'];
            $rules['descripcion'] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return array_merge([
            'dish_mode.required' => 'Debe indicar si la receta es para un plato existente o nuevo.',
            'product_id.required' => 'Debe seleccionar un plato existente de la carta.',
            'product_id.exists' => 'El plato seleccionado no existe en el catálogo.',
            'nombre.required' => 'El nombre del plato saludable es obligatorio.',
            'sku.unique' => 'El código SKU ingresado ya está asignado a otro producto.',
            'category_id.required' => 'Debe asociar una categoría para el plato.',
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'precio_venta.required' => 'El precio de venta en carta es obligatorio.',
            'precio_venta.min' => 'El precio de venta no puede ser negativo.',
            'items.*.ingrediente_id.required' => 'Debe seleccionar un insumo válido.',
            'items.*.ingrediente_id.distinct' => 'No puede repetir el mismo ingrediente en la receta.',
            'items.*.ingrediente_id.exists' => 'El insumo seleccionado no existe.',
            'items.*.cantidad_por_porcion.required' => 'Debe ingresar la cantidad por porción.',
            'items.*.cantidad_por_porcion.min' => 'La cantidad por porción debe ser al menos 0.01.',
        ], UpdateRecipeRequest::optionGroupMessages());
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $targetDish = null;
                // Si es producto existente, validar que use receta (PLATO o PREPARACION)
                if ($this->input('dish_mode') === 'existing') {
                    $prodId = $this->input('product_id');
                    if ($prodId) {
                        $targetDish = Product::find($prodId);
                        if ($targetDish && ! $targetDish->usesRecipe()) {
                            $validator->errors()->add('product_id', "El producto seleccionado ('{$targetDish->nombre}') no es de tipo Plato ni Batido/Preparación con receta.");
                        }
                    }
                }

                $rawItems = is_array($this->input('items', [])) ? $this->input('items', []) : [];
                $rawGroups = is_array($this->input('option_groups', [])) ? $this->input('option_groups', []) : [];

                if (empty($rawItems) && empty($rawGroups)) {
                    $validator->errors()->add('items', 'Debe configurar al menos un ingrediente base o un grupo de opciones seleccionables.');
                    return;
                }

                $allIngIds = array_values(array_unique(array_filter(array_merge(
                    array_column($rawItems, 'ingrediente_id'),
                    UpdateRecipeRequest::collectIngredientIdsFromGroups($rawGroups)
                ))));
                if (empty($allIngIds)) {
                    return;
                }

                $products = Product::whereIn('id', $allIngIds)->get()->keyBy('id');

                $hasFrijoles = false;
                $hasLentejas = false;

                foreach ($rawItems as $index => $item) {
                    $prodId = $item['ingrediente_id'] ?? null;
                    $rawQty = $item['cantidad_por_porcion'] ?? null;
                    $qty = (float) $rawQty;

                    if (! $prodId || ! isset($products[$prodId])) {
                        continue;
                    }

                    $product = $products[$prodId];

                    // 1. Rechazo estricto de PLATO como ingrediente
                    if ($product->tipo_producto === 'PLATO') {
                        $validator->errors()->add(
                            "items.{$index}.ingrediente_id",
                            "El producto '{$product->nombre}' es un plato de carta y no puede ser utilizado como ingrediente de una receta."
                        );
                    }

                    // 2. Validación de cantidad según la unidad base del ingrediente
                    if ($product->unidad_base === 'UNIDAD') {
                        if (! is_numeric($rawQty) || $qty < 1 || floor($qty) != $qty) {
                            $validator->errors()->add(
                                "items.{$index}.cantidad_por_porcion",
                                "El ingrediente '{$product->nombre}' se maneja por UNIDAD y requiere una cantidad entera mínima de 1."
                            );
                        }
                    } elseif (in_array($product->unidad_base, ['GRAMO', 'MILILITRO'], true)) {
                        if (! is_numeric($rawQty) || $qty < 0.01) {
                            $validator->errors()->add(
                                "items.{$index}.cantidad_por_porcion",
                                "El ingrediente '{$product->nombre}' requiere una cantidad mínima de 0.01 {$product->unidad_base}."
                            );
                        }
                    }

                    if ($qty > 0) {
                        $nombreLower = mb_strtolower($product->nombre);
                        if (str_contains($nombreLower, 'frijol')) {
                            $hasFrijoles = true;
                        }
                        if (str_contains($nombreLower, 'lenteja')) {
                            $hasLentejas = true;
                        }
                    }
                }

                if ($hasFrijoles && $hasLentejas) {
                    $validator->errors()->add('items', 'Una receta base no puede incluir frijoles y lentejas simultáneamente (regla de exclusión mutua de SaborCaliFit).');
                }

                UpdateRecipeRequest::validateOptionGroups($validator, $rawGroups, $targetDish, $products);
            },
        ];
    }
}

