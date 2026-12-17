<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Support\CatalogClassification;
use App\Traits\NormalizesCurrencyInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    use NormalizesCurrencyInputs;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (! $this->has('nombre') && $this->has('name')) {
            $merge['nombre'] = $this->input('name');
        }
        if (! $this->has('stock') && $this->has('stock_inicial')) {
            $merge['stock'] = $this->input('stock_inicial');
        }
        if ($this->has('stock')) {
            $merge['stock'] = $this->normalizeCurrency($this->input('stock'));
        } elseif (isset($merge['stock'])) {
            $merge['stock'] = $this->normalizeCurrency($merge['stock']);
        }
        if ($this->has('stock_minimo')) {
            $merge['stock_minimo'] = $this->normalizeCurrency($this->input('stock_minimo'));
        }
        if ($this->has('precio_compra')) {
            $merge['precio_compra'] = $this->normalizeCurrency($this->input('precio_compra'));
        }
        if ($this->has('precio_venta')) {
            $merge['precio_venta'] = $this->normalizeCurrency($this->input('precio_venta'));
        }

        $category = $this->filled('category_id') ? Category::find($this->input('category_id')) : null;
        $hasFlags = $this->boolean('_has_flags');
        $itemScope = strtolower(trim((string) $this->input('item_scope', '')));
        $stockMode = strtolower(trim((string) $this->input('stock_mode', '')));
        $prodName = (string) ($merge['nombre'] ?? $this->input('nombre', ''));

        if ($itemScope === 'insumo') {
            $tipo = 'insumo';
            $tipoProducto = 'INSUMO';
        } elseif ($itemScope === 'menu' && in_array($stockMode, ['receta', 'stock_propio', 'sin_control'], true)) {
            if ($stockMode === 'receta') {
                $tipo = ($category && $category->tipo === 'batido') ? 'batido' : 'plato';
                $tipoProducto = $tipo === 'batido' ? 'PREPARACION' : 'PLATO';
            } else {
                $tipo = ($category && in_array($category->tipo, ['bebida', 'agua'], true)) ? $category->tipo : 'suplemento';
                $tipoProducto = 'SUPLEMENTO';
            }
        } elseif ($this->filled('tipo')) {
            $tipo = CatalogClassification::normalizeTipo($this->input('tipo'));
            $tipoProducto = CatalogClassification::legacyTipoFromTipo($tipo);
        } elseif ($this->filled('tipo_producto')) {
            $tipoProducto = strtoupper(trim((string) $this->input('tipo_producto')));
            $tipo = CatalogClassification::defaultTipoFromLegacy($tipoProducto, $prodName, $category?->name);
        } elseif ($category) {
            $tipo = CatalogClassification::normalizeTipo($category->tipo);
            $tipoProducto = CatalogClassification::legacyTipoFromTipo($tipo);
        } else {
            $tipo = 'plato';
            $tipoProducto = 'PLATO';
        }

        if ($this->filled('unidad')) {
            $unidad = CatalogClassification::normalizeUnidad($this->input('unidad'));
            $unidadBase = CatalogClassification::legacyUnidadFromUnidad($unidad);
        } elseif ($this->filled('unidad_base')) {
            $unidadBase = strtoupper(trim((string) $this->input('unidad_base')));
            $unidad = CatalogClassification::unitFromLegacy($unidadBase);
        } elseif ($itemScope === 'insumo') {
            $unidad = 'g';
            $unidadBase = 'GRAMO';
        } elseif ($category) {
            $unidad = CatalogClassification::normalizeUnidad($category->unidad);
            $unidadBase = CatalogClassification::legacyUnidadFromUnidad($unidad);
        } else {
            $defaultsUnit = CatalogClassification::defaultsForType($tipo)['unidad'];
            $unidad = $defaultsUnit;
            $unidadBase = CatalogClassification::legacyUnidadFromUnidad($unidad);
        }

        $defaults = CatalogClassification::defaultsForType($tipo, $unidad);
        foreach (['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'] as $flag) {
            if ($hasFlags) {
                $merge[$flag] = $this->boolean($flag);
            } elseif ($this->has($flag)) {
                $merge[$flag] = $this->boolean($flag);
            } elseif ($category && ! $this->filled('tipo_producto') && $itemScope !== 'insumo') {
                $merge[$flag] = (bool) $category->{$flag};
            } else {
                $merge[$flag] = $defaults[$flag];
            }
        }

        if ($itemScope === 'insumo' || $tipo === 'insumo' || $tipoProducto === 'INSUMO') {
            $merge['visible_en_mesas'] = false;
            $merge['visible_en_mostrador'] = false;
            $merge['visible_en_kova'] = false;
            $merge['usable_en_recetas'] = true;
            if ($itemScope === 'insumo' && ! $this->filled('category_id')) {
                $merge['category_id'] = null;
            }
            if ($stockMode === 'sin_control') {
                $merge['controla_stock'] = false;
                $merge['descuenta_en_receta'] = false;
            }
            if (! $this->filled('precio_venta')) {
                $merge['precio_venta'] = 0;
            }
        } elseif ($itemScope === 'menu' && in_array($stockMode, ['receta', 'stock_propio', 'sin_control'], true)) {
            $merge['usable_en_recetas'] = false;
            $merge['descuenta_en_receta'] = false;
            $merge['controla_stock'] = $stockMode === 'stock_propio';
        }

        $merge['insumo_tipo'] = ($tipo === 'insumo' || $tipoProducto === 'INSUMO')
            ? ($this->filled('insumo_tipo')
                ? CatalogClassification::normalizeInsumoTipo($this->input('insumo_tipo'))
                : CatalogClassification::inferInsumoTipo($prodName, $category?->name))
            : null;

        $merge['tipo'] = $tipo;
        $merge['tipo_producto'] = $tipoProducto;
        $merge['unidad'] = $unidad;
        $merge['unidad_base'] = $unidadBase;

        $rawSku = trim((string) $this->input('sku', ''));
        if ($rawSku === '' || strtoupper($rawSku) === 'AUTO') {
            $skuKey = ($tipo === 'insumo' && ! empty($merge['insumo_tipo'])) ? 'insumo' : $tipo;
            $merge['sku'] = \App\Models\Product::generateUniqueSku($skuKey);
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->whereNull('deleted_at')],
            'tipo_producto' => ['required', 'in:INSUMO,PREPARACION,PLATO,SUPLEMENTO'],
            'tipo' => ['required', Rule::in(CatalogClassification::TIPOS)],
            'insumo_tipo' => ['nullable', Rule::in(CatalogClassification::INSUMO_TIPOS)],
            'unidad_base' => ['required', 'in:UNIDAD,GRAMO,MILILITRO'],
            'unidad' => ['required', Rule::in(CatalogClassification::UNIDADES)],
            'controla_stock' => ['required', 'boolean'],
            'visible_en_mesas' => ['required', 'boolean'],
            'visible_en_mostrador' => ['required', 'boolean'],
            'visible_en_kova' => ['required', 'boolean'],
            'usable_en_recetas' => ['required', 'boolean'],
            'descuenta_en_receta' => ['required', 'boolean'],
            'stock' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'precio_compra' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'precio_venta' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'sku.required' => 'El SKU o código identificador es obligatorio.',
            'sku.unique' => 'Este SKU ya está registrado en el catálogo.',
            'tipo_producto.required' => 'Debe clasificar el tipo de producto.',
            'tipo_producto.in' => 'El tipo de producto no es válido.',
            'unidad_base.required' => 'Debe seleccionar una unidad base.',
            'unidad_base.in' => 'La unidad base debe ser UNIDAD, GRAMO o MILILITRO.',
            'stock.numeric' => 'El stock inicial debe ser un número válido.',
            'stock.min' => 'El stock inicial no puede ser negativo.',
            'precio_venta.required' => 'El precio de venta es obligatorio.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tipoProducto = $this->input('tipo_producto');
                $tipo = $this->input('tipo');
                $unidad = $this->input('unidad_base');

                if ($tipoProducto === 'SUPLEMENTO' && $tipo === 'suplemento' && $unidad !== 'UNIDAD') {
                    $validator->errors()->add('unidad_base', 'Los suplementos y productos de venta directa deben tener como unidad base UNIDAD.');
                }

                if ($tipoProducto === 'INSUMO' && ! in_array($unidad, ['GRAMO', 'MILILITRO', 'UNIDAD'], true)) {
                    $validator->errors()->add('unidad_base', 'Los insumos / materias primas deben usar GRAMO, MILILITRO o UNIDAD.');
                }
            },
        ];
    }
}
