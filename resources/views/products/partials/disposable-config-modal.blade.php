@php
    $dispCfgMode = ($disposableSettings['mode'] ?? 'por_plato') === 'por_domicilio' ? 'por_domicilio' : 'por_plato';
    $dispCfgPrice = ($disposableSettings['default_price'] ?? null) !== null
        ? (float) $disposableSettings['default_price']
        : (($disposableProduct && (float) $disposableProduct->precio_venta > 0) ? (float) $disposableProduct->precio_venta : 2000);
@endphp
<div class="modal fade" id="disposableConfigModal" tabindex="-1" aria-labelledby="disposableConfigModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('products.disposable-config') }}" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header py-2.5 px-3 text-white" style="background-color: #111827; border-bottom: 3px solid #F59E0B;">
                <h6 class="modal-title fw-bold mb-0" id="disposableConfigModalLabel">
                    <i class="bi bi-box-seam text-warning me-1"></i> Configuración de Empaque Desechable
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-3 bg-white">
                @if(!empty($disposableProduct))
                    <div class="alert alert-success border-success-subtle py-2 px-3 small mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold text-dark">{{ $disposableProduct->nombre }}</div>
                            <span class="text-muted">SKU en POS / KOVA: <strong class="font-monospace text-dark">{{ $disposableProduct->sku }}</strong></span>
                        </div>
                        <span class="badge bg-success text-white rounded-pill">Stock: {{ $disposableProduct->formatted_stock }} {{ $disposableProduct->unidad_base }}</span>
                    </div>
                @else
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <strong>Sin producto Desechable creado aún:</strong> crea un producto llamado <code>Desechable</code> (Insumo en Unidades) para descontar stock automáticamente al vender para llevar o domicilio.
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark mb-1">¿Cómo se cobra el desechable en Mostrador / Para Llevar?</label>
                    <select name="disposable_billing_mode" class="form-select form-select-sm fw-semibold" required>
                        <option value="por_plato" @selected($dispCfgMode === 'por_plato')>Por cada plato o batido (cobra y descuenta por porción)</option>
                        <option value="por_domicilio" @selected($dispCfgMode === 'por_domicilio')>Valor general por pedido completo (1 cobro único)</option>
                    </select>
                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                        En KOVA también puedes elegir por empresa si el domicilio cobra por plato o valor total por domicilio.
                    </small>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-bold text-dark mb-1">Valor unitario sugerido del desechable ($):</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light fw-bold">$</span>
                        <input type="text" inputmode="numeric" name="disposable_default_price" class="form-control text-end fw-bold font-monospace currency-input" value="{{ number_format($dispCfgPrice, 0, ',', '.') }}" required>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                        Se usará por defecto en Mostrador POS y al agregar desechables adicionales en Mesas.
                    </small>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold text-dark">
                    <i class="bi bi-check-circle me-1"></i> Guardar Configuración
                </button>
            </div>
        </form>
    </div>
</div>
