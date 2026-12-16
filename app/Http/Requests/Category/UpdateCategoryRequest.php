<?php

namespace App\Http\Requests\Category;

use App\Support\CatalogClassification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $this->user()->can('update', $category);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'tipo' => ['required', Rule::in(CatalogClassification::TIPOS)],
            'controla_stock' => ['required', 'boolean'],
            'visible_en_mesas' => ['required', 'boolean'],
            'visible_en_mostrador' => ['required', 'boolean'],
            'visible_en_kova' => ['required', 'boolean'],
            'usable_en_recetas' => ['required', 'boolean'],
            'descuenta_en_receta' => ['required', 'boolean'],
            'unidad' => ['required', Rule::in(CatalogClassification::UNIDADES)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $category = $this->route('category');
        $tipo = $this->filled('tipo')
            ? CatalogClassification::normalizeTipo($this->input('tipo'))
            : ($category?->tipo ?? 'plato');

        $unidad = $this->filled('unidad')
            ? CatalogClassification::normalizeUnidad($this->input('unidad'))
            : ($category?->unidad ?? null);

        $defaults = CatalogClassification::defaultsForType($tipo, $unidad);
        $hasFlags = $this->boolean('_has_flags');

        $flags = [];
        foreach (['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'] as $flag) {
            if ($hasFlags) {
                $flags[$flag] = $this->boolean($flag);
            } else {
                $flags[$flag] = $this->has($flag) ? $this->boolean($flag) : (bool) ($category?->{$flag} ?? $defaults[$flag]);
            }
        }

        $this->merge(array_merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : ($hasFlags ? false : (bool) ($category?->is_active ?? true)),
            'tipo' => $tipo,
            'unidad' => $defaults['unidad'],
        ], $flags));
    }
}
