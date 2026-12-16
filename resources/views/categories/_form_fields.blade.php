@php
    $currentTipo = old('tipo', $category->tipo ?? 'plato');
    $currentUnidad = old('unidad', $category->unidad ?? 'unidad');
    $flagVal = function (string $field, bool $default = false) use ($category) {
        $oldVal = old($field);
        if ($oldVal !== null) {
            return (bool) $oldVal;
        }
        return $category ? (bool) $category->{$field} : $default;
    };
@endphp

<input type="hidden" name="_has_flags" value="1">

<div class="row g-3 mb-3">
    <div class="col-md-12">
        <label for="name" class="form-label small fw-semibold text-secondary">Nombre de la categoría <span class="text-danger">*</span></label>
        <input type="text"
               class="form-control @error('name') is-invalid @enderror"
               id="name"
               name="name"
               value="{{ old('name', $category->name ?? '') }}"
               placeholder="Ej. Bebidas, Aguas, Batidos, Platos Fit, Insumos"
               required
               autofocus>
        @error('name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-7">
        <label for="cat_tipo" class="form-label small fw-semibold text-secondary">Tipo de Categoría <span class="text-danger">*</span></label>
        <select name="tipo" id="cat_tipo" class="form-select @error('tipo') is-invalid @enderror" required>
            <option value="plato" {{ $currentTipo === 'plato' ? 'selected' : '' }}>Platos (Comida preparada · Con receta)</option>
            <option value="batido" {{ $currentTipo === 'batido' ? 'selected' : '' }}>Batidos (Con receta · Sin stock propio)</option>
            <option value="bebida" {{ $currentTipo === 'bebida' ? 'selected' : '' }}>Bebidas (Venta directa · Con stock propio)</option>
            @if($currentTipo === 'agua')
                <option value="agua" selected>Agua (Con stock propio)</option>
            @endif
            <option value="suplemento" {{ $currentTipo === 'suplemento' ? 'selected' : '' }}>Suplementos (Venta directa · Con stock propio)</option>
            <option value="insumo" {{ $currentTipo === 'insumo' ? 'selected' : '' }}>Insumo / Materia Prima (Solo inventario y recetas)</option>
        </select>
        @error('tipo')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-5">
        <label for="cat_unidad" class="form-label small fw-semibold text-secondary">Unidad por defecto <span class="text-danger">*</span></label>
        <select name="unidad" id="cat_unidad" class="form-select @error('unidad') is-invalid @enderror" required>
            <option value="unidad" {{ $currentUnidad === 'unidad' ? 'selected' : '' }}>Unidad (und)</option>
            <option value="g" {{ $currentUnidad === 'g' ? 'selected' : '' }}>Gramos (g)</option>
            <option value="kg" {{ $currentUnidad === 'kg' ? 'selected' : '' }}>Kilos (kg)</option>
            <option value="ml" {{ $currentUnidad === 'ml' ? 'selected' : '' }}>Mililitros (ml)</option>
            <option value="l" {{ $currentUnidad === 'l' ? 'selected' : '' }}>Litros (l)</option>
        </select>
        @error('unidad')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label for="description" class="form-label small fw-semibold text-secondary">Descripción (Opcional)</label>
    <textarea class="form-control @error('description') is-invalid @enderror"
              id="description"
              name="description"
              rows="2"
              placeholder="Breve descripción del tipo de productos en esta categoría...">{{ old('description', $category->description ?? '') }}</textarea>
</div>

@include('partials.catalog-behavior-ux', [
    'modeContext' => 'category',
    'flagValFn' => $flagVal,
    'tipoId' => 'cat_tipo',
    'unidadId' => 'cat_unidad',
])

@if ($category && $category->exists)
    <div class="mb-3 form-check form-switch p-3 bg-primary-subtle bg-opacity-25 border border-primary-subtle rounded-4">
        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="apply_to_products" name="apply_to_products" value="1">
        <label class="form-check-label small fw-semibold text-dark" for="apply_to_products">
            Aplicar también estas reglas de stock y visibilidad a los productos que ya pertenecen a esta categoría
        </label>
    </div>
@endif

<div class="mb-4 form-check form-switch">
    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', ($category ? ($category->is_active ? '1' : '0') : '1')) == '1' ? 'checked' : '' }}>
    <label class="form-check-label small fw-semibold text-secondary" for="is_active">Categoría activa</label>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.initCatalogBehaviorUX({
        tipoId: 'cat_tipo',
        unidadId: 'cat_unidad',
        isCreate: {{ $category ? 'false' : 'true' }},
        autoApplyOnTypeChange: {{ $category ? 'false' : 'true' }}
    });
});
</script>
@endpush
