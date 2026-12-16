<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public static function optionGroupRules(): array
    {
        return [
            'option_groups' => ['nullable', 'array'],
            'option_groups.*.nombre' => ['required', 'string', 'max:100'],
            'option_groups.*.requerido' => ['nullable', 'boolean'],
            'option_groups.*.replaces_group_index' => ['nullable', 'integer', 'min:0'],
            'option_groups.*.options' => ['required', 'array', 'min:1'],
            'option_groups.*.options.*.nombre' => ['required', 'string', 'max:120'],
            'option_groups.*.options.*.precio_extra' => ['nullable', 'numeric', 'min:0'],
            'option_groups.*.options.*.ingredients' => ['nullable', 'array'],
            'option_groups.*.options.*.ingredients.*.ingrediente_id' => ['required', 'exists:products,id'],
            'option_groups.*.options.*.ingredients.*.cantidad_por_porcion' => ['required', 'numeric', 'min:0.001'],
        ];
    }

    public static function optionGroupMessages(): array
    {
        return [
            'option_groups.*.nombre.required' => 'Cada grupo de opciones debe tener un nombre (ej. Proteína).',
            'option_groups.*.options.min' => 'Cada grupo de opciones debe tener al menos una opción.',
            'option_groups.*.options.*.nombre.required' => 'Cada opción debe tener un nombre (ej. Pollo, Lentejas).',
            'option_groups.*.options.*.ingredients.*.cantidad_por_porcion.min' => 'La cantidad del insumo en la opción debe ser mayor a 0.',
        ];
    }

    public static function collectIngredientIdsFromGroups(array $rawGroups): array
    {
        $ids = [];
        foreach ($rawGroups as $group) {
            foreach (($group['options'] ?? []) as $opt) {
                foreach (($opt['ingredients'] ?? []) as $optIng) {
                    if (! empty($optIng['ingrediente_id'])) {
                        $ids[] = $optIng['ingrediente_id'];
                    }
                }
            }
        }

        return $ids;
    }

    public static function validateOptionGroups(Validator $validator, array $rawGroups, ?Product $targetDish, $products): void
    {
        $replacesMap = [];
        foreach ($rawGroups as $gIdx => $group) {
            $gKey = (string) $gIdx;
            if (array_key_exists('replaces_group_index', $group) && $group['replaces_group_index'] !== '' && $group['replaces_group_index'] !== null) {
                $targetKey = (string) $group['replaces_group_index'];
                if ($targetKey === $gKey) {
                    $validator->errors()->add(
                        "option_groups.{$gIdx}.replaces_group_index",
                        'Un grupo de opciones no puede reemplazarse a sí mismo.'
                    );
                } elseif (! array_key_exists($targetKey, $rawGroups)) {
                    $validator->errors()->add(
                        "option_groups.{$gIdx}.replaces_group_index",
                        'El grupo objetivo a reemplazar no existe en esta receta.'
                    );
                } else {
                    $replacesMap[$gKey] = $targetKey;
                }
            }

            foreach (($group['options'] ?? []) as $oIdx => $opt) {
                $seenOptIngs = [];
                foreach (($opt['ingredients'] ?? []) as $iIdx => $optIng) {
                    $prodId = $optIng['ingrediente_id'] ?? null;
                    $rawQty = $optIng['cantidad_por_porcion'] ?? null;
                    $qty = (float) $rawQty;

                    if (! $prodId || ! isset($products[$prodId])) {
                        continue;
                    }

                    $product = $products[$prodId];

                    if (in_array((int) $prodId, $seenOptIngs, true)) {
                        $validator->errors()->add("option_groups.{$gIdx}.options.{$oIdx}.ingredients.{$iIdx}.ingrediente_id", "No repita el mismo insumo dentro de la misma opción '{$opt['nombre']}'.");
                    }
                    $seenOptIngs[] = (int) $prodId;

                    if ($product->tipo_producto === 'PLATO' || ($targetDish && (int) $product->id === (int) $targetDish->id)) {
                        $validator->errors()->add(
                            "option_groups.{$gIdx}.options.{$oIdx}.ingredients.{$iIdx}.ingrediente_id",
                            "El producto '{$product->nombre}' no puede ser utilizado como ingrediente de una opción."
                        );
                    }

                    if ($product->unidad_base === 'UNIDAD') {
                        if (! is_numeric($rawQty) || $qty < 1 || floor($qty) != $qty) {
                            $validator->errors()->add(
                                "option_groups.{$gIdx}.options.{$oIdx}.ingredients.{$iIdx}.cantidad_por_porcion",
                                "El ingrediente '{$product->nombre}' se maneja por UNIDAD y requiere una cantidad entera mínima de 1."
                            );
                        }
                    } elseif (in_array($product->unidad_base, ['GRAMO', 'MILILITRO'], true)) {
                        if (! is_numeric($rawQty) || $qty < 0.01) {
                            $validator->errors()->add(
                                "option_groups.{$gIdx}.options.{$oIdx}.ingredients.{$iIdx}.cantidad_por_porcion",
                                "El ingrediente '{$product->nombre}' requiere una cantidad mínima de 0.01 {$product->unidad_base}."
                            );
                        }
                    }
                }
            }
        }

        foreach ($replacesMap as $startKey => $nextKey) {
            $visited = [$startKey => true];
            $cursor = $nextKey;
            while ($cursor !== null && isset($replacesMap[$cursor])) {
                if (isset($visited[$cursor])) {
                    $validator->errors()->add(
                        "option_groups.{$startKey}.replaces_group_index",
                        'No se permiten ciclos de reemplazo entre grupos de opciones.'
                    );
                    break;
                }
                $visited[$cursor] = true;
                $cursor = $replacesMap[$cursor];
            }
            if ($cursor !== null && isset($visited[$cursor])) {
                $validator->errors()->add(
                    "option_groups.{$startKey}.replaces_group_index",
                    'No se permiten ciclos de reemplazo entre grupos de opciones.'
                );
            }
        }
    }

    public function rules(): array
    {
        return array_merge([
            'items' => ['nullable', 'array'],
            'items.*.ingrediente_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.cantidad_por_porcion' => ['required', 'numeric', 'min:0.01'],
        ], self::optionGroupRules());
    }

    public function messages(): array
    {
        return array_merge([
            'items.*.ingrediente_id.required' => 'Debe seleccionar un insumo válido.',
            'items.*.ingrediente_id.distinct' => 'No puede repetir el mismo ingrediente más de una vez en la receta base.',
            'items.*.ingrediente_id.exists' => 'El insumo seleccionado no existe.',
            'items.*.cantidad_por_porcion.required' => 'Debe ingresar la cantidad por porción.',
            'items.*.cantidad_por_porcion.min' => 'La cantidad por porción debe ser al menos 0.01.',
        ], self::optionGroupMessages());
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $rawItems = $this->input('items', []);
                $rawGroups = $this->input('option_groups', []);
                $rawItems = is_array($rawItems) ? $rawItems : [];
                $rawGroups = is_array($rawGroups) ? $rawGroups : [];

                if (empty($rawItems) && empty($rawGroups)) {
                    $validator->errors()->add('items', 'Debe configurar al menos un ingrediente base o un grupo de opciones seleccionables.');
                    return;
                }

                // Colectar todos los ingrediente_id para validarlos en una sola consulta
                $allIngIds = array_merge(
                    array_column($rawItems, 'ingrediente_id'),
                    self::collectIngredientIdsFromGroups($rawGroups)
                );
                $allIngIds = array_values(array_unique(array_filter($allIngIds)));
                $products = ! empty($allIngIds)
                    ? Product::whereIn('id', $allIngIds)->get()->keyBy('id')
                    : collect();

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
                    $targetDish = $this->route('product');

                    // 1. Rechazo estricto de PLATO como ingrediente o autoreferencia circular
                    if ($product->tipo_producto === 'PLATO') {
                        $validator->errors()->add(
                            "items.{$index}.ingrediente_id",
                            "El producto '{$product->nombre}' es un plato de carta y no puede ser utilizado como ingrediente de una receta."
                        );
                    } elseif ($targetDish && (int) $product->id === (int) $targetDish->id) {
                        $validator->errors()->add(
                            "items.{$index}.ingrediente_id",
                            "El producto '{$product->nombre}' no puede utilizarse a sí mismo como ingrediente."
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
                        if (str_contains($nombreLower, 'frijol') || str_contains($nombreLower, 'fríjol')) {
                            $hasFrijoles = true;
                        }
                        if (str_contains($nombreLower, 'lenteja')) {
                            $hasLentejas = true;
                        }
                    }
                }

                if ($hasFrijoles && $hasLentejas) {
                    $validator->errors()->add('items', 'Una receta base no puede incluir frijoles y lentejas simultáneamente (usa un Grupo de Opciones para elegir entre ellos).');
                }

                self::validateOptionGroups($validator, $rawGroups, $this->route('product'), $products);
            },
        ];
    }
}
