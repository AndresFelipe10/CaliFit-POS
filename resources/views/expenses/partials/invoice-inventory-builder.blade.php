@php
    $p = $prefix ?? 'expInv';
    $productsPayload = ($inventoryProducts ?? collect())->map(function ($ip) {
        return [
            'id' => (int) $ip->id,
            'sku' => (string) ($ip->sku ?? ''),
            'nombre' => (string) $ip->nombre,
            'unidad_base' => strtoupper((string) ($ip->unidad_base ?? 'UNIDAD')),
            'unidad' => strtolower((string) ($ip->unidad ?? \App\Support\CatalogClassification::unitFromLegacy($ip->unidad_base))),
            'stock' => (float) ($ip->stock ?? 0),
            'precio_compra' => (float) ($ip->precio_compra ?? 0),
        ];
    })->values()->all();
@endphp

<div class="col-12" id="{{ $p }}Root">
    <input type="hidden" name="invoice_mode" id="{{ $p }}ModeInput" value="{{ old('invoice_mode', 'business_expense') }}">

    <div class="p-3 bg-light rounded-4 border">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2.5">
            <span class="fw-bold small text-dark text-uppercase" style="letter-spacing: 0.4px;">
                <i class="bi bi-ui-checks-grid text-success me-1"></i>¿Qué estás registrando en esta factura?
            </span>
            <span class="badge bg-white text-secondary border rounded-pill" style="font-size: 0.72rem;">Paso clave</span>
        </div>

        {{-- Selector de Modo: Gasto Operativo vs Factura de Inventario --}}
        <div class="row g-2 mb-3">
            <div class="col-12 col-md-6">
                <button type="button" id="{{ $p }}BtnModeBusiness"
                        onclick="window.CalifitInvoiceBuilder['{{ $p }}'].setMode('business_expense')"
                        class="btn w-100 text-start p-2.5 rounded-3 border-2 bg-white shadow-xs d-flex align-items-start gap-2.5">
                    <span class="rounded-3 bg-secondary-subtle text-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                        <i class="bi bi-building fs-6"></i>
                    </span>
                    <span class="min-w-0">
                        <strong class="d-block text-dark small">Gasto Operativo del Negocio</strong>
                        <small class="text-muted d-block lh-sm" style="font-size: 0.74rem;">Arriendo, servicios, nómina, papelería. No mueve stock.</small>
                    </span>
                </button>
            </div>
            <div class="col-12 col-md-6">
                <button type="button" id="{{ $p }}BtnModeInventory"
                        onclick="window.CalifitInvoiceBuilder['{{ $p }}'].setMode('inventory')"
                        class="btn w-100 text-start p-2.5 rounded-3 border-2 bg-white shadow-xs d-flex align-items-start gap-2.5">
                    <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                        <i class="bi bi-boxes fs-6"></i>
                    </span>
                    <span class="min-w-0">
                        <strong class="d-block text-dark small">Compra / Factura para Inventario</strong>
                        <small class="text-muted d-block lh-sm" style="font-size: 0.74rem;">Varios productos en 1 factura (g/kg, proteínas und, pacas de gaseosa). Suma al stock.</small>
                    </span>
                </button>
            </div>
        </div>

        {{-- Panel Activo en Modo Inventario --}}
        <div id="{{ $p }}InventoryPanel" class="d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <span class="small fw-bold text-dark">
                    <i class="bi bi-list-ul text-success me-1"></i>Productos incluidos en esta factura (<span id="{{ $p }}CountBadge">0</span>)
                </span>
                <button type="button"
                        onclick="window.CalifitInvoiceBuilder['{{ $p }}'].addBlankRow()"
                        class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-xs">
                    <i class="bi bi-plus-circle me-1"></i> Agregar Producto a la Factura
                </button>
            </div>

            {{-- Filas agregadas (cada una permite escribir para buscar o elegir del selector) --}}
            <div id="{{ $p }}ItemsContainer" class="d-flex flex-column gap-2.5 mb-2.5"></div>

            <div class="d-grid mb-2.5">
                <button type="button"
                        onclick="window.CalifitInvoiceBuilder['{{ $p }}'].addBlankRow()"
                        class="btn btn-outline-success btn-sm rounded-3 py-2 fw-bold border-dashed">
                    <i class="bi bi-plus-lg me-1"></i> Agregar Otro Producto a esta Factura
                </button>
            </div>

            {{-- Barra de Cuadre con Factura --}}
            <div class="bg-white border rounded-3 p-2.5 d-flex flex-wrap justify-content-between align-items-center gap-2" id="{{ $p }}ReconcileBar">
                <div class="small">
                    <span class="text-muted">Total Productos en Factura:</span>
                    <strong class="font-monospace fs-6 text-dark ms-1" id="{{ $p }}ItemsTotalDisplay">$0</strong>
                    <span class="badge ms-2 rounded-pill" id="{{ $p }}MatchBadge">Agrega productos</span>
                </div>
                <button type="button" id="{{ $p }}BtnSyncAmount"
                        onclick="window.CalifitInvoiceBuilder['{{ $p }}'].syncInvoiceAmount()"
                        class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold d-none">
                    <i class="bi bi-arrow-repeat me-1"></i> Igualar Monto Factura a <span id="{{ $p }}SyncAmountLbl">$0</span>
                </button>
            </div>
        </div>
    </div>
</div>

@once
<script>
window.CalifitInvoiceBuilder = window.CalifitInvoiceBuilder || {};
window.initCalifitInvoiceBuilder = function (cfg) {
    const p = cfg.prefix;
    const products = cfg.products || [];
    const productMap = {};
    products.forEach(pr => { productMap[String(pr.id)] = pr; });
    const dupInvoicesSet = new Set(Array.isArray(cfg.existingSupplierInvoices) ? cfg.existingSupplierInvoices : []);

    let mode = cfg.initialMode || 'business_expense';
    let items = Array.isArray(cfg.initialItems) ? cfg.initialItems : [];
    let nextIdx = 0;

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function parseNum(v) {
        if (typeof v === 'number') return isNaN(v) ? 0 : v;
        let s = String(v ?? '').trim().replace(/[^\d.,-]/g, '');
        if (!s || s === '-') return 0;

        if (s.includes(',') && s.includes('.')) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (s.includes(',')) {
            s = s.replace(',', '.');
        } else if (s.includes('.')) {
            // En Colombia: puntos con bloques exactos de 3 dígitos sin cero inicial (25.000 o 1.250.000) son miles;
            // puntos con cero inicial (0.500), 1-2 dígitos o más de 3 decimales (23.45, 2.5, 0.25) son decimales.
            if (/^-?[1-9]\d{0,2}(\.\d{3})+$/.test(s)) {
                s = s.replace(/\./g, '');
            }
        }

        const n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    function fmtCop(n) {
        const rounded = Math.round((Number(n) || 0) * 100) / 100;
        const hasDecimals = Math.abs(rounded - Math.round(rounded)) > 0.001;
        return '$' + new Intl.NumberFormat('es-CO', {
            minimumFractionDigits: hasDecimals ? 2 : 0,
            maximumFractionDigits: hasDecimals ? 2 : 0,
        }).format(rounded);
    }

    function getAmountInput() { return document.querySelector(cfg.amountSelector); }
    function getCategorySelect() { return document.querySelector(cfg.categorySelector); }
    function getSupplierSelect() { return cfg.supplierSelector ? document.querySelector(cfg.supplierSelector) : null; }
    function getInvoiceInput() { return cfg.invoiceSelector ? document.querySelector(cfg.invoiceSelector) : null; }

    function checkDuplicateSupplierInvoice() {
        const supSel = getSupplierSelect();
        const invInp = getInvoiceInput();
        const warnEl = cfg.dupWarningId ? document.getElementById(cfg.dupWarningId) : null;
        if (!supSel || !invInp || !warnEl) return false;
        const supId = supSel.value ? String(supSel.value).trim() : '';
        const invNum = String(invInp.value || '').trim().toLowerCase();
        const key = (supId && invNum) ? (supId + '|' + invNum) : '';
        const isDup = key !== '' && dupInvoicesSet.has(key);
        warnEl.classList.toggle('d-none', !isDup);
        if (isDup) {
            const supName = supSel.options[supSel.selectedIndex]?.text || 'seleccionado';
            warnEl.textContent = `Esta factura (${invInp.value.trim()}) para ${supName} ya fue ingresada anteriormente.`;
        }
        return isDup;
    }

    function unitOptionsForProduct(prod) {
        const base = (prod.unidad_base || 'UNIDAD').toUpperCase();
        if (base === 'GRAMO') {
            return [
                { value: 'gramo', label: 'Gramos (g)', unitName: 'g' },
                { value: 'libra', label: 'Libras (500 g)', unitName: 'lb' },
                { value: 'kilo', label: 'Kilos (1.000 g)', unitName: 'kg' },
            ];
        }
        if (base === 'MILILITRO') {
            return [
                { value: 'mililitro', label: 'Mililitros (ml)', unitName: 'ml' },
                { value: 'litro', label: 'Litros (1.000 ml)', unitName: 'lt' },
            ];
        }
        return [
            { value: 'unidad', label: 'Por Unidad (und)', unitName: 'ud' },
            { value: 'paca', label: 'Por Paca / Caja (X und)', unitName: 'ud' },
        ];
    }

    function computeRowMath(row) {
        const prod = productMap[String(row.product_id)];
        if (!prod) return { convertedQty: 0, baseUnitCost: 0, lineTotal: 0 };
        const qty = Math.max(0, Number(row.quantity) || 0);
        const pack = row.purchase_unit === 'paca' ? Math.max(1, Number(row.pack_size) || 12) : 1;
        const unitCost = Math.max(0, Number(row.unit_cost) || 0);

        let factor = 1;
        if (row.purchase_unit === 'kilo' || row.purchase_unit === 'litro') factor = 1000;
        else if (row.purchase_unit === 'libra') factor = 500;
        else if (row.purchase_unit === 'paca') factor = pack;

        const convertedQty = Math.round(qty * factor * 1000) / 1000;
        const unitsForPrice = row.purchase_unit === 'paca' ? (qty * pack) : qty;
        const lineTotal = Math.round(unitsForPrice * unitCost * 100) / 100;
        const baseUnitCost = convertedQty > 0 ? Math.round((lineTotal / convertedQty) * 100) / 100 : 0;

        return { convertedQty, baseUnitCost, lineTotal };
    }

    function syncAmountReconciliation(autoFillIfUntouched = false) {
        const totalEl = document.getElementById(p + 'ItemsTotalDisplay');
        const badgeEl = document.getElementById(p + 'MatchBadge');
        const syncBtn = document.getElementById(p + 'BtnSyncAmount');
        const syncLbl = document.getElementById(p + 'SyncAmountLbl');
        const countBadge = document.getElementById(p + 'CountBadge');
        const amountInp = getAmountInput();

        const validItems = items.filter(r => Boolean(productMap[String(r.product_id)]));
        if (countBadge) countBadge.textContent = String(validItems.length);

        const sum = Math.round(validItems.reduce((acc, row) => acc + computeRowMath(row).lineTotal, 0) * 100) / 100;
        if (totalEl) totalEl.textContent = fmtCop(sum);
        if (syncLbl) syncLbl.textContent = fmtCop(sum);

        if (autoFillIfUntouched && amountInp && mode === 'inventory' && sum > 0) {
            const curAmt = parseNum(amountInp.value);
            if (!amountInp.dataset.manualEdited || curAmt <= 0) {
                amountInp.value = Math.round(sum).toLocaleString('es-CO');
            }
        }

        const curAmt = amountInp ? parseNum(amountInp.value) : 0;
        if (validItems.length === 0) {
            if (badgeEl) {
                badgeEl.className = 'badge ms-2 rounded-pill bg-light text-muted border';
                badgeEl.textContent = 'Elige productos arriba';
            }
            if (syncBtn) syncBtn.classList.add('d-none');
            return;
        }

        const diff = Math.round(sum - curAmt);
        if (Math.abs(diff) <= 1 && sum > 0) {
            if (badgeEl) {
                badgeEl.className = 'badge ms-2 rounded-pill bg-success-subtle text-success border border-success-subtle';
                badgeEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Cuadra exacto con la factura';
            }
            if (syncBtn) syncBtn.classList.add('d-none');
        } else {
            if (badgeEl) {
                badgeEl.className = 'badge ms-2 rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                badgeEl.textContent = `Diferencia: ${fmtCop(Math.abs(diff))} (Factura: ${fmtCop(curAmt)})`;
            }
            if (syncBtn && sum > 0) syncBtn.classList.remove('d-none');
        }
    }

    function renderItems() {
        const container = document.getElementById(p + 'ItemsContainer');
        if (!container) return;

        container.innerHTML = items.map((row, idx) => {
            const prod = row.product_id ? productMap[String(row.product_id)] : null;
            const filterText = String(row._filter || '').trim().toLowerCase();
            const filteredProducts = filterText === ''
                ? products
                : products.filter(pr => pr.nombre.toLowerCase().includes(filterText) || pr.sku.toLowerCase().includes(filterText));

            if (!prod) {
                return `
                    <div class="bg-white border border-2 border-success-subtle rounded-3 p-2.5 shadow-xs">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Producto #${idx + 1}</span>
                            ${items.length > 1 ? `<button type="button" class="btn btn-sm btn-outline-danger rounded-circle px-2 py-0.5" onclick="window.CalifitInvoiceBuilder['${p}'].removeItem(${idx})" title="Quitar fila"><i class="bi bi-x-lg"></i></button>` : ''}
                        </div>
                        <div class="row g-2">
                            <div class="col-12 col-md-5">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control" placeholder="Filtrar por nombre o SKU..."
                                           value="${esc(row._filter || '')}"
                                           oninput="window.CalifitInvoiceBuilder['${p}'].filterRowProducts(${idx}, this.value)">
                                </div>
                            </div>
                            <div class="col-12 col-md-7">
                                <select class="form-select form-select-sm" id="${p}RowSelect_${idx}"
                                        onchange="window.CalifitInvoiceBuilder['${p}'].selectRowProduct(${idx}, this.value)">
                                    <option value="">-- Selecciona producto #${idx + 1} (${filteredProducts.length} disp.) --</option>
                                    ${filteredProducts.map(pr => `<option value="${pr.id}">${esc(pr.nombre)} (${esc(pr.unidad_base)} · Stock: ${pr.stock.toLocaleString('es-CO')})</option>`).join('')}
                                </select>
                            </div>
                        </div>
                    </div>
                `;
            }

            const opts = unitOptionsForProduct(prod);
            const isPaca = row.purchase_unit === 'paca';
            const math = computeRowMath(row);
            const activeUnitLabel = isPaca
                ? 'ud'
                : (row.purchase_unit === 'kilo' ? 'kg' : (row.purchase_unit === 'libra' ? 'lb' : (row.purchase_unit === 'litro' ? 'lt' : (prod.unidad_base === 'GRAMO' ? 'g' : (prod.unidad_base === 'MILILITRO' ? 'ml' : 'ud')))));
            const baseUnitShort = prod.unidad_base === 'GRAMO' ? 'g' : (prod.unidad_base === 'MILILITRO' ? 'ml' : 'ud');

            return `
                <div class="bg-white border rounded-3 p-2.5 shadow-xs">
                    <input type="hidden" name="inventory_items[${idx}][product_id]" value="${prod.id}">
                    <input type="hidden" name="inventory_items[${idx}][line_total]" value="${math.lineTotal}">
                    <div class="d-flex justify-content-between align-items-start gap-2 pb-2 mb-2 border-bottom">
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="badge bg-dark rounded-pill" style="font-size: 0.68rem;">#${idx + 1}</span>
                                <span class="fw-bold text-dark text-truncate">${esc(prod.nombre)}</span>
                            </div>
                            <small class="text-muted">SKU: <span class="font-monospace">${esc(prod.sku)}</span> &bull; Stock actual: <strong>${prod.stock.toLocaleString('es-CO')} ${esc(prod.unidad_base)}</strong></small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-0.5 small"
                                    onclick="window.CalifitInvoiceBuilder['${p}'].changeRowProduct(${idx})" title="Cambiar producto">
                                Cambiar
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle px-2 py-0.5"
                                    onclick="window.CalifitInvoiceBuilder['${p}'].removeItem(${idx})" title="Quitar producto">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-sm-3">
                            <label class="form-label small text-muted mb-0.5" style="font-size: 0.72rem;">Presentación</label>
                            <select name="inventory_items[${idx}][purchase_unit]" class="form-select form-select-sm"
                                    onchange="window.CalifitInvoiceBuilder['${p}'].updateField(${idx}, 'purchase_unit', this.value)">
                                ${opts.map(o => `<option value="${o.value}" ${row.purchase_unit === o.value ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
                            </select>
                        </div>
                        <div class="col-6 col-sm-2">
                            <label class="form-label small text-muted mb-0.5" style="font-size: 0.72rem;">${isPaca ? 'N° Pacas' : 'Cantidad'}</label>
                            <input type="text" inputmode="decimal" name="inventory_items[${idx}][quantity]"
                                   class="form-control form-control-sm font-monospace fw-bold"
                                   value="${row.quantity}"
                                   placeholder="Ej: 25000 o 2,5"
                                   oninput="window.CalifitInvoiceBuilder['${p}'].updateField(${idx}, 'quantity', this.value)">
                        </div>
                        ${isPaca ? `
                        <div class="col-6 col-sm-2">
                            <label class="form-label small text-muted mb-0.5" style="font-size: 0.72rem;">Und x Paca</label>
                            <input type="text" inputmode="numeric" name="inventory_items[${idx}][pack_size]"
                                   class="form-control form-control-sm font-monospace fw-bold"
                                   value="${row.pack_size || 12}"
                                   oninput="window.CalifitInvoiceBuilder['${p}'].updateField(${idx}, 'pack_size', this.value)">
                        </div>` : `<input type="hidden" name="inventory_items[${idx}][pack_size]" value="1">`}
                        <div class="col-6 ${isPaca ? 'col-sm-2' : 'col-sm-3'}">
                            <label class="form-label small text-muted mb-0.5" style="font-size: 0.72rem;">Costo x ${esc(activeUnitLabel)} ($)</label>
                            <input type="text" inputmode="decimal" name="inventory_items[${idx}][unit_cost]"
                                   class="form-control form-control-sm font-monospace"
                                   value="${row.unit_cost}"
                                   placeholder="Ej: 23,45"
                                   oninput="window.CalifitInvoiceBuilder['${p}'].updateField(${idx}, 'unit_cost', this.value)">
                        </div>
                        <div class="col-12 col-sm-3">
                            <label class="form-label small text-muted mb-0.5" style="font-size: 0.72rem;">Subtotal Línea ($)</label>
                            <input type="text" inputmode="decimal"
                                   class="form-control form-control-sm font-monospace fw-bold text-success bg-success-subtle border-success-subtle"
                                   value="${math.lineTotal}"
                                   oninput="window.CalifitInvoiceBuilder['${p}'].updateLineTotal(${idx}, this.value)">
                        </div>
                    </div>

                    <div class="mt-2 pt-1.5 border-top d-flex flex-wrap justify-content-between align-items-center gap-1" style="font-size: 0.73rem;">
                        <span class="text-success fw-semibold">
                            <i class="bi bi-arrow-down-circle me-1"></i>Entran <strong>${math.convertedQty.toLocaleString('es-CO')} ${esc(prod.unidad_base)}</strong> al inventario
                        </span>
                        <span class="text-muted font-monospace">
                            Costo real base: <strong>${fmtCop(math.baseUnitCost)} / ${esc(baseUnitShort)}</strong>
                        </span>
                    </div>
                </div>
            `;
        }).join('');

        syncAmountReconciliation(true);
    }

    const api = {
        setMode(newMode) {
            mode = newMode === 'inventory' ? 'inventory' : 'business_expense';
            const modeInp = document.getElementById(p + 'ModeInput');
            const panel = document.getElementById(p + 'InventoryPanel');
            const btnBiz = document.getElementById(p + 'BtnModeBusiness');
            const btnInv = document.getElementById(p + 'BtnModeInventory');

            if (modeInp) modeInp.value = mode;
            if (panel) panel.classList.toggle('d-none', mode !== 'inventory');

            if (btnBiz) {
                btnBiz.classList.toggle('border-dark', mode === 'business_expense');
                btnBiz.classList.toggle('bg-dark-subtle', mode === 'business_expense');
                btnBiz.classList.toggle('border-light-subtle', mode !== 'business_expense');
            }
            if (btnInv) {
                btnInv.classList.toggle('border-success', mode === 'inventory');
                btnInv.classList.toggle('bg-success-subtle', mode === 'inventory');
                btnInv.classList.toggle('border-light-subtle', mode !== 'inventory');
            }

            const catSel = getCategorySelect();
            if (catSel && mode === 'inventory' && (!catSel.value || catSel.value === '')) {
                catSel.value = 'merchandise';
            }

            if (mode === 'inventory' && items.length === 0) {
                items.push({ _k: nextIdx++, product_id: null, _filter: '' });
            }

            renderItems();
        },

        addBlankRow() {
            items.push({ _k: nextIdx++, product_id: null, _filter: '' });
            renderItems();
            const container = document.getElementById(p + 'ItemsContainer');
            const lastCard = container ? container.lastElementChild : null;
            const filterInp = lastCard ? lastCard.querySelector('input[type="text"]') : null;
            if (filterInp) filterInp.focus();
        },

        filterRowProducts(idx, val) {
            if (!items[idx]) return;
            items[idx]._filter = val;
            const sel = document.getElementById(`${p}RowSelect_${idx}`);
            if (!sel) return;
            const q = String(val || '').trim().toLowerCase();
            const filtered = q === ''
                ? products
                : products.filter(pr => pr.nombre.toLowerCase().includes(q) || pr.sku.toLowerCase().includes(q));
            sel.innerHTML = `<option value="">-- Selecciona producto #${idx + 1} (${filtered.length} disp.) --</option>`
                + filtered.map(pr => `<option value="${pr.id}">${esc(pr.nombre)} (${esc(pr.unidad_base)} · Stock: ${pr.stock.toLocaleString('es-CO')})</option>`).join('');
            if (filtered.length === 1 && q.length >= 2) {
                sel.value = String(filtered[0].id);
            }
        },

        selectRowProduct(idx, productId) {
            const prod = productMap[String(productId)];
            if (!prod || !items[idx]) return;
            const defaultUnit = prod.unidad_base === 'GRAMO'
                ? (prod.unidad === 'kg' ? 'kilo' : 'gramo')
                : (prod.unidad_base === 'MILILITRO' ? (prod.unidad === 'l' ? 'litro' : 'mililitro') : 'unidad');
            const defaultUnitCost = (defaultUnit === 'kilo' || defaultUnit === 'litro')
                ? Math.round(prod.precio_compra * 1000 * 100) / 100
                : Math.round(prod.precio_compra * 100) / 100;

            items[idx] = {
                _k: items[idx]._k ?? nextIdx++,
                product_id: prod.id,
                purchase_unit: defaultUnit,
                quantity: 1,
                pack_size: 12,
                unit_cost: defaultUnitCost > 0 ? defaultUnitCost : 0,
            };
            renderItems();
        },

        changeRowProduct(idx) {
            if (!items[idx]) return;
            items[idx].product_id = null;
            items[idx]._filter = '';
            renderItems();
        },

        removeItem(idx) {
            items.splice(idx, 1);
            if (mode === 'inventory' && items.length === 0) {
                items.push({ _k: nextIdx++, product_id: null, _filter: '' });
            }
            renderItems();
        },

        updateField(idx, field, value) {
            if (!items[idx]) return;
            if (field === 'purchase_unit') {
                items[idx].purchase_unit = value;
                if (value === 'paca' && (!items[idx].pack_size || items[idx].pack_size < 1)) {
                    items[idx].pack_size = 12;
                }
                renderItems();
                return;
            }
            items[idx][field] = parseNum(value);
            const container = document.getElementById(p + 'ItemsContainer');
            const card = container ? container.children[idx] : null;
            if (card) {
                const math = computeRowMath(items[idx]);
                const hiddenLineTotal = card.querySelector(`input[name="inventory_items[${idx}][line_total]"]`);
                if (hiddenLineTotal) hiddenLineTotal.value = math.lineTotal;
                const lineInp = card.querySelector(`input[oninput*="updateLineTotal(${idx}"]`);
                if (lineInp && document.activeElement !== lineInp) lineInp.value = math.lineTotal;
                const footer = card.lastElementChild;
                const prod = productMap[String(items[idx].product_id)];
                if (footer && prod) {
                    const baseShort = prod.unidad_base === 'GRAMO' ? 'g' : (prod.unidad_base === 'MILILITRO' ? 'ml' : 'ud');
                    footer.innerHTML = `
                        <span class="text-success fw-semibold">
                            <i class="bi bi-arrow-down-circle me-1"></i>Entran <strong>${math.convertedQty.toLocaleString('es-CO')} ${esc(prod.unidad_base)}</strong> al inventario
                        </span>
                        <span class="text-muted font-monospace">
                            Costo real base: <strong>${fmtCop(math.baseUnitCost)} / ${esc(baseShort)}</strong>
                        </span>
                    `;
                }
            }
            syncAmountReconciliation(true);
        },

        updateLineTotal(idx, rawLineTotal) {
            if (!items[idx]) return;
            const total = Math.max(0, parseNum(rawLineTotal));
            const row = items[idx];
            const qty = Math.max(0.001, Number(row.quantity) || 1);
            const pack = row.purchase_unit === 'paca' ? Math.max(1, Number(row.pack_size) || 12) : 1;
            const units = row.purchase_unit === 'paca' ? (qty * pack) : qty;
            row.unit_cost = Math.round((total / units) * 100) / 100;

            const container = document.getElementById(p + 'ItemsContainer');
            const card = container ? container.children[idx] : null;
            if (card) {
                const costInp = card.querySelector(`input[name="inventory_items[${idx}][unit_cost]"]`);
                if (costInp) costInp.value = row.unit_cost;
                const hiddenLineTotal = card.querySelector(`input[name="inventory_items[${idx}][line_total]"]`);
                if (hiddenLineTotal) hiddenLineTotal.value = Math.round(total * 100) / 100;
                const math = computeRowMath(row);
                const footer = card.lastElementChild;
                const prod = productMap[String(row.product_id)];
                if (footer && prod) {
                    const baseShort = prod.unidad_base === 'GRAMO' ? 'g' : (prod.unidad_base === 'MILILITRO' ? 'ml' : 'ud');
                    footer.innerHTML = `
                        <span class="text-success fw-semibold">
                            <i class="bi bi-arrow-down-circle me-1"></i>Entran <strong>${math.convertedQty.toLocaleString('es-CO')} ${esc(prod.unidad_base)}</strong> al inventario
                        </span>
                        <span class="text-muted font-monospace">
                            Costo real base: <strong>${fmtCop(math.baseUnitCost)} / ${esc(baseShort)}</strong>
                        </span>
                    `;
                }
            }
            syncAmountReconciliation(true);
        },

        syncInvoiceAmount() {
            const amountInp = getAmountInput();
            const validItems = items.filter(r => Boolean(productMap[String(r.product_id)]));
            const sum = validItems.reduce((acc, row) => acc + computeRowMath(row).lineTotal, 0);
            if (amountInp && sum > 0) {
                amountInp.value = Math.round(sum).toLocaleString('es-CO');
                delete amountInp.dataset.manualEdited;
                syncAmountReconciliation(false);
            }
        }
    };

    window.CalifitInvoiceBuilder[p] = api;

    const amountInp = getAmountInput();
    if (amountInp) {
        amountInp.addEventListener('input', () => {
            amountInp.dataset.manualEdited = '1';
            syncAmountReconciliation(false);
        });
    }

    const supSel = getSupplierSelect();
    const invInp = getInvoiceInput();
    if (supSel) supSel.addEventListener('change', checkDuplicateSupplierInvoice);
    if (invInp) invInp.addEventListener('input', checkDuplicateSupplierInvoice);

    const rootEl = document.getElementById(p + 'Root');
    const formEl = rootEl ? rootEl.closest('form') : null;
    if (formEl) {
        formEl.addEventListener('submit', (ev) => {
            if (checkDuplicateSupplierInvoice()) {
                ev.preventDefault();
                const msg = document.getElementById(cfg.dupWarningId)?.textContent || 'Esta factura ya fue ingresada para este proveedor.';
                if (window.califitNotify) window.califitNotify(msg, 'danger', 'Factura Duplicada');
                else alert(msg);
                return;
            }

            if (mode !== 'inventory') return;
            const validItems = items.filter(r => Boolean(productMap[String(r.product_id)]));
            if (validItems.length === 0) {
                ev.preventDefault();
                if (window.califitNotify) {
                    window.califitNotify('Elige al menos un producto para esta factura de inventario.', 'warning', 'Factura Incompleta');
                } else {
                    alert('Elige al menos un producto para esta factura de inventario.');
                }
                return;
            }
            const sum = validItems.reduce((acc, row) => acc + computeRowMath(row).lineTotal, 0);
            const amt = amountInp ? parseNum(amountInp.value) : 0;
            if (Math.abs(sum - amt) > 1) {
                ev.preventDefault();
                const msg = `La suma de los productos (${fmtCop(sum)}) no coincide con el Monto de la Factura (${fmtCop(amt)}). Igualalos para evitar descuadres.`;
                if (window.califitNotify) {
                    window.califitNotify(msg, 'warning', 'Descuadre en Factura');
                } else {
                    alert(msg);
                }
            }
        });
    }

    api.setMode(mode);
    checkDuplicateSupplierInvoice();
};
</script>
@endonce

<script>
document.addEventListener('DOMContentLoaded', function () {
    window.initCalifitInvoiceBuilder({
        prefix: @json($p),
        products: @json($productsPayload),
        existingSupplierInvoices: @json($existingSupplierInvoices ?? []),
        amountSelector: @json($amountSelector ?? 'input[name="amount"]'),
        categorySelector: @json($categorySelector ?? 'select[name="category"]'),
        supplierSelector: @json($supplierSelector ?? 'select[name="supplier_id"]'),
        invoiceSelector: @json($invoiceSelector ?? 'input[name="invoice_number"]'),
        dupWarningId: @json($dupWarningId ?? ''),
        initialMode: @json(old('invoice_mode', $initialMode ?? 'business_expense')),
        initialItems: @json(old('inventory_items', $initialItems ?? [])),
    });
});
</script>
