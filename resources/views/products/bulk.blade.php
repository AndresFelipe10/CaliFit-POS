@extends('layouts.app')

@section('title', 'Carga Masiva de Productos e Insumos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <a href="{{ route('products.index') }}" class="text-decoration-none text-muted small fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Volver al Catálogo
        </a>
        <h1 class="califit-page-title mt-1">
            <i class="bi bi-lightning-charge-fill text-success"></i> Creación Rápida y Carga Masiva
        </h1>
        <p class="califit-page-subtitle">
            Crea varios platos, insumos o suplementos en una sola pantalla o importa un archivo Excel (<code>.xlsx</code>) / CSV con SKU automático.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('products.bulk.template') }}" class="btn btn-califit btn-sm rounded-pill px-3 fw-bold shadow-sm">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Descargar Plantilla Excel (.xlsx) con Guía
        </a>
        <a href="{{ route('products.bulk.template', ['format' => 'csv']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-filetype-csv me-1"></i> CSV
        </a>
    </div>
</div>

@if (session('error'))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
    </div>
@endif

{{-- Guía Rápida de Tipos y Categorías Disponibles --}}
<div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-compass text-success me-1"></i>Guía de Clasificación y Categorías Disponibles en CaliFit
            </h6>
            <small class="text-muted">La plantilla Excel (.xlsx) incluye esta guía y tus categorías activas en su segunda pestaña.</small>
        </div>
        <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#bulkGuideCollapse" aria-expanded="true">
            <i class="bi bi-chevron-down me-1"></i> Mostrar / Ocultar Guía
        </button>
    </div>
    <div class="collapse show" id="bulkGuideCollapse">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="p-3 rounded-3 bg-light border h-100 small">
                    <div class="fw-bold text-dark mb-2">1. ¿Qué poner en <code>tipo_producto</code> y <code>unidad_base</code>?</div>
                    <ul class="mb-0 ps-3 d-flex flex-column gap-1 text-muted">
                        <li><strong class="text-dark">PLATO / PREPARACION:</strong> Carta con receta (sin stock propio). Usar unidad <code>UNIDAD</code>.</li>
                        <li><strong class="text-dark">BEBIDA / AGUA / SUPLEMENTO:</strong> Venta directa con stock. Usar unidad <code>UNIDAD</code>.</li>
                        <li><strong class="text-dark">INSUMO:</strong> Solo inventario/recetas (no sale a la venta). Unidades: <code>GRAMO</code>, <code>MILILITRO</code> o <code>UNIDAD</code>. Subtipo opcional en <code>insumo_tipo</code>: <code>cocina</code>, <code>bebidas</code> o <code>deportivo</code>.</li>
                        <li><strong class="text-dark">SKU:</strong> Déjalo vacío para que el sistema genere el código único automáticamente.</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="p-3 rounded-3 bg-light border h-100 small">
                    <div class="fw-bold text-dark mb-2">2. Categorías Activas Actuales (escribe el nombre exacto o uno nuevo):</div>
                    <div class="d-flex flex-wrap gap-1.5">
                        @forelse($categories as $cat)
                            <span class="badge bg-white text-dark border px-2.5 py-1.5 fw-semibold">
                                {{ $cat->name }}
                                <span class="text-muted fw-normal">({{ strtoupper((string) ($cat->tipo ?? 'plato')) }})</span>
                            </span>
                        @empty
                            <span class="text-muted">Si escribes una nueva categoría en Excel o tabla, se creará automáticamente.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Opción 1: Subir Archivo Excel (.xlsx) o CSV --}}
<div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
    <h5 class="fw-bold text-dark mb-2">
        <i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Opción 1: Subir Archivo Excel (.xlsx) o CSV
    </h5>
    <p class="text-muted small mb-3">
        Descarga la <strong>Plantilla Excel (.xlsx)</strong>, llena tus productos en la pestaña <code>1_Productos_a_Cargar</code> siguiendo las instrucciones de <code>2_Guia_y_Categorias</code>, guarda el archivo <code>.xlsx</code> y súbelo directamente aquí (también aceptamos <code>.csv</code>).
    </p>
    <form action="{{ route('products.bulk.store') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-8">
            <label for="csv_file" class="form-label small fw-semibold text-dark">Archivo Excel (.xlsx) o CSV</label>
            <input type="file" name="csv_file" id="csv_file" accept=".xlsx,.csv,.txt" class="form-control" required>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn text-white w-100 rounded-pill fw-semibold" style="background-color: #10B981;">
                <i class="bi bi-upload me-1"></i> Importar Archivo al Catálogo
            </button>
        </div>
    </form>
</div>

{{-- Opción 2: Tabla Rápida en Pantalla --}}
<div class="card border-0 shadow-sm rounded-4 bg-white p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-table text-primary me-2"></i>Opción 2: Tabla Rápida (Varios Productos a la Vez)
            </h5>
            <small class="text-muted">Solo se guardarán las filas que tengan <strong>Nombre</strong>. El SKU es opcional (se genera automático si queda vacío).</small>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" id="addBulkRowsBtn">
            <i class="bi bi-plus-circle me-1"></i> Agregar 5 Filas
        </button>
    </div>

    <form action="{{ route('products.bulk.store') }}" method="POST" id="bulkTableForm">
        @csrf
        <div class="table-responsive">
            <table class="table table-sm align-middle" id="bulkProductsTable">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th style="min-width: 210px;">Nombre del Producto *</th>
                        <th style="min-width: 145px;">Tipo</th>
                        <th style="min-width: 125px;">Unidad Base</th>
                        <th style="min-width: 155px;">Categoría</th>
                        <th style="min-width: 120px;">Costo ($)</th>
                        <th style="min-width: 125px;">Precio Venta ($)</th>
                        <th style="min-width: 110px;">Stock Inicial</th>
                        <th style="min-width: 95px;">Mínimo</th>
                        <th style="min-width: 120px;">SKU (opc.)</th>
                        <th style="width: 44px;"></th>
                    </tr>
                </thead>
                <tbody id="bulkRowsBody">
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('products.index') }}" class="btn btn-light rounded-pill px-4 text-secondary">Cancelar</a>
            <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold shadow-sm" style="background-color: #10B981;">
                <i class="bi bi-check2-all me-1"></i> Guardar Todos los Productos
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const categories = @json($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());
    const tbody = document.getElementById('bulkRowsBody');
    const addBtn = document.getElementById('addBulkRowsBtn');
    let rowIdx = 0;

    function buildCatOptions() {
        let html = '<option value="">Sin categoría</option>';
        categories.forEach(c => {
            html += `<option value="${c.id}">${String(c.name).replace(/</g, '&lt;')}</option>`;
        });
        return html;
    }

    function addRow(defaults = {}) {
        const i = rowIdx++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <input type="text" name="rows[${i}][nombre]" class="form-control form-control-sm" placeholder="Ej: Pechuga / Bowl Fit..." maxlength="150">
            </td>
            <td>
                <select name="rows[${i}][tipo_producto]" class="form-select form-select-sm bulk-type-select">
                    <option value="INSUMO" ${defaults.tipo === 'INSUMO' ? 'selected' : ''}>INSUMO (Materia Prima · Stock)</option>
                    <option value="PLATO" ${!defaults.tipo || defaults.tipo === 'PLATO' ? 'selected' : ''}>PLATO (Con Receta · Carta)</option>
                    <option value="PREPARACION" ${defaults.tipo === 'PREPARACION' ? 'selected' : ''}>PREPARACION (Batido / Prep.)</option>
                    <option value="BEBIDA" ${defaults.tipo === 'BEBIDA' ? 'selected' : ''}>BEBIDA (Venta Directa · Stock)</option>
                    <option value="AGUA" ${defaults.tipo === 'AGUA' ? 'selected' : ''}>AGUA (Venta Directa · Stock)</option>
                    <option value="SUPLEMENTO" ${defaults.tipo === 'SUPLEMENTO' ? 'selected' : ''}>SUPLEMENTO (Venta Directa · Stock)</option>
                </select>
            </td>
            <td>
                <select name="rows[${i}][unidad_base]" class="form-select form-select-sm bulk-unit-select">
                    <option value="UNIDAD">UNIDAD</option>
                    <option value="GRAMO">GRAMO</option>
                    <option value="MILILITRO">MILILITRO</option>
                </select>
            </td>
            <td>
                <select name="rows[${i}][category_id]" class="form-select form-select-sm">
                    ${buildCatOptions()}
                </select>
            </td>
            <td>
                <input type="number" name="rows[${i}][precio_compra]" class="form-control form-control-sm font-monospace no-spinners" min="0" step="100" value="0">
            </td>
            <td>
                <input type="number" name="rows[${i}][precio_venta]" class="form-control form-control-sm font-monospace no-spinners" min="0" step="100" value="0">
            </td>
            <td>
                <input type="number" name="rows[${i}][stock_inicial]" class="form-control form-control-sm font-monospace no-spinners" min="0" step="any" value="0">
            </td>
            <td>
                <input type="number" name="rows[${i}][stock_minimo]" class="form-control form-control-sm font-monospace no-spinners" min="0" step="any" value="5">
            </td>
            <td>
                <input type="text" name="rows[${i}][sku]" class="form-control form-control-sm font-monospace text-uppercase" placeholder="Auto">
            </td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-bulk-row" title="Quitar fila">
                    <i class="bi bi-x"></i>
                </button>
            </td>
        `;

        const typeSel = tr.querySelector('.bulk-type-select');
        const unitSel = tr.querySelector('.bulk-unit-select');
        typeSel.addEventListener('change', () => {
            if (typeSel.value === 'SUPLEMENTO' || typeSel.value === 'PLATO' || typeSel.value === 'PREPARACION') {
                unitSel.value = 'UNIDAD';
            }
        });

        tr.querySelector('.remove-bulk-row').addEventListener('click', () => {
            if (tbody.querySelectorAll('tr').length > 1) tr.remove();
        });

        tbody.appendChild(tr);
    }

    for (let k = 0; k < 5; k++) addRow();
    addBtn.addEventListener('click', () => {
        for (let k = 0; k < 5; k++) addRow();
    });
});
</script>
@endpush
@endsection
