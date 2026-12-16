@once
@push('scripts')
<script>
window.CalifitPayUI = (function () {
    const ESC_MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, ch => ESC_MAP[ch] || ch);
    }

    const METHODS = [
        { id: 'cash', label: 'Efectivo', short: 'Efectivo' },
        { id: 'transfer', label: 'Transferencia', short: 'Transferencia' },
        { id: 'card', label: 'Tarjeta / Datáfono', short: 'Tarjeta' },
        { id: 'other', label: 'Otro Medio', short: 'Otro Medio' }
    ];

    function fmt(val) {
        const n = window.parseCopNumber ? window.parseCopNumber(val) : (parseFloat(val) || 0);
        if (!n && n !== 0) return '0';
        return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(Math.round(n));
    }

    function parse(val) {
        return window.parseCopNumber ? window.parseCopNumber(val) : (parseFloat(String(val || '').replace(/\./g, '')) || 0);
    }

    function fmtInput(val) {
        const n = parse(val);
        return n > 0 ? String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }

    function getMethodMeta(id) {
        return METHODS.find(m => m.id === String(id || 'cash')) || METHODS[0];
    }

    function pickNextAvailableMethod(lines) {
        if ((lines || []).length >= METHODS.length) return null;
        const used = new Set((lines || []).map(l => String(l.method || '')));
        const next = METHODS.find(m => !used.has(m.id));
        return next ? next.id : null;
    }

    function methodOptionsHtml(selectedMethod, usedMethods) {
        const current = String(selectedMethod || 'cash');
        const used = new Set(Array.isArray(usedMethods) ? usedMethods.map(String) : []);
        return METHODS
            .filter(m => m.id === current || !used.has(m.id))
            .map(m => `<option value="${m.id}" ${m.id === current ? 'selected' : ''}>${m.label}</option>`)
            .join('');
    }

    function mapLineForBackend(line) {
        let method = String(line.method || 'cash').toLowerCase();
        let ref = (line.reference || '').trim();
        if (method === 'nequi') {
            method = 'transfer';
            if (!ref) ref = 'Nequi';
            else if (!/nequi/i.test(ref)) ref = 'Nequi: ' + ref;
        } else if (method === 'daviplata') {
            method = 'transfer';
            if (!ref) ref = 'Daviplata';
            else if (!/daviplata/i.test(ref)) ref = 'Daviplata: ' + ref;
        }
        return {
            method: method,
            amount: Math.round((parse(line.amount) || 0) * 100) / 100,
            reference: ref || null,
            cash_received: method === 'cash' ? (Math.round((parse(line.cash_received) || 0) * 100) / 100) : null
        };
    }

    /**
     * Genera una fila compacta y unificada (1 solo campo de valor para TODOS los métodos, incluido Efectivo).
     * En Efectivo, si el monto entregado supera la porción aplicada, muestra el resumen inline de "Aplica / Vuelto".
     */
    function buildPaymentCardHtml(opts) {
        const line = opts.line || {};
        const idx = Number(opts.idx || 0);
        const lines = Array.isArray(opts.lines) ? opts.lines : [];
        const total = parse(opts.targetTotal || 0);
        const remaining = parse(opts.remaining || 0);
        const canRemove = Boolean(opts.canRemove);
        const amountInputClass = opts.amountInputClass || 'califit-pay-amt-input';

        const onMethodChange = opts.onMethodChange;
        const onAmountInput = opts.onAmountInput;
        const onRemove = opts.onRemove;
        const onAssignRemaining = opts.onAssignRemaining;
        const onExactCash = opts.onExactCash;

        const usedByOthers = lines.filter((_, i) => i !== idx).map(l => l.method);
        const isCash = line.method === 'cash';
        const amtVal = parse(line.amount || 0);
        const recvVal = isCash && line.cash_received !== null && line.cash_received !== undefined
            ? parse(line.cash_received)
            : amtVal;
        const displayVal = isCash ? recvVal : amtVal;
        const lineChange = isCash ? Math.max(0, recvVal - amtVal) : 0;
        const showCompleteBtn = remaining > 0.01 && amtVal < total && Boolean(onAssignRemaining);

        const removeBtnHtml = canRemove ? `
            <button type="button"
                    class="btn btn-outline-danger btn-sm p-0 rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 28px; height: 28px;"
                    onclick="${onRemove}(${idx})"
                    title="Quitar método">
                <i class="bi bi-x-lg" style="font-size: 0.72rem;"></i>
            </button>
        ` : '';

        const completeBtnHtml = showCompleteBtn ? `
            <button type="button"
                    class="btn btn-sm btn-outline-success rounded-pill px-2 py-0.5 fw-semibold text-nowrap flex-shrink-0"
                    style="font-size: 0.7rem;"
                    onclick="${onAssignRemaining}(${idx})"
                    title="Completar saldo faltante">
                <i class="bi bi-magic me-1"></i>+$${fmt(remaining)}
            </button>
        ` : '';

        const cashMetaHtml = isCash ? `
            <div class="califit-cash-meta d-flex justify-content-between align-items-center mt-1.5 pt-1 border-top border-light ${lineChange > 0 ? '' : 'd-none'}" data-idx="${idx}">
                <small class="text-muted">Aplica a cuenta: <strong class="text-dark califit-cash-applied">$${fmt(amtVal)}</strong></small>
                <div class="d-flex align-items-center gap-2">
                    ${onExactCash ? `<button type="button" class="btn btn-link p-0 text-success text-decoration-none fw-semibold" style="font-size: 0.72rem;" onclick="${onExactCash}(${idx})">Dejar exacto</button>` : ''}
                    <span class="badge bg-success-subtle text-success border border-success-subtle califit-cash-change">Vuelto: $${fmt(lineChange)}</span>
                </div>
            </div>
        ` : '';

        return `
            <div class="px-2.5 py-2 bg-white rounded-3 border">
                <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
                    <div class="flex-grow-1 min-w-0" style="min-width: 150px;">
                        <select class="form-select form-select-sm fw-semibold bg-light border-0 rounded-2"
                                style="min-height: 36px;"
                                onchange="${onMethodChange}(${idx}, this.value)">
                            ${methodOptionsHtml(line.method, usedByOthers)}
                        </select>
                    </div>
                    <div class="flex-grow-1 flex-sm-grow-0" style="min-width: 165px; width: 185px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-success fw-bold px-2" title="${isCash ? 'Efectivo que entrega el cliente' : 'Valor que canceló'}">$</span>
                            <input type="text" inputmode="numeric"
                                   class="form-control text-end fw-bold text-dark font-monospace cop-currency-input ${amountInputClass}"
                                   style="min-height: 36px;"
                                   data-idx="${idx}"
                                   value="${fmtInput(displayVal)}"
                                   placeholder="${isCash ? 'Efectivo recibido' : 'Valor pagado'}"
                                   title="${onAssignRemaining ? 'Doble clic para autocompletar el valor restante' : 'Valor pagado'}"
                                   ${onAssignRemaining ? `ondblclick="${onAssignRemaining}(${idx})"` : ''}
                                   oninput="${onAmountInput}(${idx}, this.value)">
                        </div>
                    </div>
                    ${completeBtnHtml}
                    ${removeBtnHtml}
                </div>
                ${cashMetaHtml}
            </div>
        `;
    }

    function changeLineMethod(lines, idx, newMethod) {
        if (!lines || !lines[idx]) return false;
        const m = String(newMethod || '');
        if (lines.some((l, i) => i !== idx && l.method === m)) {
            if (typeof califitNotify === 'function') {
                califitNotify('Ese método de pago ya fue seleccionado en otra línea.', 'warning', 'Método Único');
            }
            return false;
        }
        lines[idx].method = m;
        delete lines[idx]._baseCashTarget;
        delete lines[idx]._manual;
        lines[idx].cash_received = m === 'cash' ? parse(lines[idx].amount) : null;
        lines[idx].reference = '';
        return true;
    }

    function rebalanceExcessOnDonors(lines, editedIdx, targetTotal, amtSelector) {
        const totalSum = lines.reduce((s, l) => s + parse(l.amount), 0);
        let excess = totalSum - targetTotal;
        if (excess <= 0.01) return;

        const donors = lines
            .map((l, i) => ({ l, i }))
            .filter(item => item.i !== editedIdx && parse(item.l.amount) > 0)
            .sort((a, b) => {
                const aCash = a.l.method === 'cash' ? 1 : 0;
                const bCash = b.l.method === 'cash' ? 1 : 0;
                if (aCash !== bCash) return aCash - bCash;
                return b.i - a.i;
            });

        donors.forEach(({ l, i }) => {
            if (excess <= 0.01) return;
            const cur = parse(l.amount);
            const take = Math.min(cur, excess);
            const updated = Math.max(0, Math.round(cur - take));
            l.amount = updated;
            l._baseCashTarget = updated;
            if (l.method === 'cash') {
                l.cash_received = updated;
            }
            excess -= take;

            if (amtSelector) {
                document.querySelectorAll(amtSelector).forEach(inp => {
                    if (parseInt(inp.dataset.idx, 10) === i) inp.value = fmtInput(updated);
                });
            }
        });
    }

    function syncInlineCashMetaDom(lines, idx) {
        const line = lines[idx];
        if (!line || line.method !== 'cash') return;
        const amt = parse(line.amount);
        const recv = parse(line.cash_received);
        const chg = Math.max(0, recv - amt);
        document.querySelectorAll(`.califit-cash-meta[data-idx="${idx}"]`).forEach(box => {
            if (chg > 0) {
                box.classList.remove('d-none');
                const ap = box.querySelector('.califit-cash-applied');
                const cb = box.querySelector('.califit-cash-change');
                if (ap) ap.textContent = '$' + fmt(amt);
                if (cb) cb.textContent = 'Vuelto: $' + fmt(chg);
            } else {
                box.classList.add('d-none');
            }
        });
    }

    function applyCashInputChange(lines, idx, rawVal, targetTotal, amtSelector, isQuickBill = false) {
        const entered = parse(rawVal);
        const line = lines[idx];
        if (!line) return;

        line._manual = true;
        line.cash_received = entered;

        if (lines.length === 1) {
            line.amount = Math.max(0, Math.min(targetTotal, entered));
            syncInlineCashMetaDom(lines, idx);
            return;
        }

        const otherLines = lines.map((l, i) => ({ l, i })).filter(item => item.i !== idx);
        const otherManualSum = otherLines.filter(item => item.l._manual).reduce((s, item) => s + parse(item.l.amount), 0);
        const otherTotalSum = otherLines.reduce((s, item) => s + parse(item.l.amount), 0);
        const hasLockedOther = otherLines.some(item => item.l._manual);
        const remainingCap = Math.max(0, targetTotal - otherTotalSum);

        if (isQuickBill) {
            if (entered >= parse(line.amount) && parse(line.amount) > 0) {
                line.cash_received = entered;
                syncInlineCashMetaDom(lines, idx);
                return;
            }
            if (entered >= remainingCap && remainingCap > 0) {
                line.amount = remainingCap;
                line.cash_received = entered;
                syncInlineCashMetaDom(lines, idx);
                return;
            }
        }

        if (entered > targetTotal) {
            const curAmt = parse(line.amount);
            const fallbackCap = remainingCap > 0 ? remainingCap : Math.max(0, targetTotal - otherManualSum);
            line.amount = curAmt > 0 ? Math.min(curAmt, Math.max(0, targetTotal - otherManualSum)) : fallbackCap;
            line.cash_received = entered;
            syncInlineCashMetaDom(lines, idx);
            return;
        }

        if (hasLockedOther) {
            const capAfterManual = Math.max(0, targetTotal - otherManualSum);
            if (entered >= capAfterManual) {
                line.amount = capAfterManual;
                line.cash_received = entered;
                syncInlineCashMetaDom(lines, idx);
                return;
            }
        }

        line.amount = entered;
        if (lines.length === 2) {
            const otherIdx = idx === 0 ? 1 : 0;
            const otherRem = Math.max(0, targetTotal - entered);
            lines[otherIdx].amount = otherRem;
            if (lines[otherIdx].method === 'cash') lines[otherIdx].cash_received = otherRem;
            if (amtSelector) {
                document.querySelectorAll(amtSelector).forEach(inp => {
                    if (parseInt(inp.dataset.idx, 10) === otherIdx) inp.value = fmtInput(otherRem);
                });
            }
        } else if (lines.length >= 3 && targetTotal > 0) {
            rebalanceExcessOnDonors(lines, idx, targetTotal, amtSelector);
        }
        syncInlineCashMetaDom(lines, idx);
    }

    function applyAmountChange(lines, idx, rawVal, targetTotal, amtSelector) {
        if (!lines || !lines[idx]) return;
        if (lines[idx].method === 'cash') {
            applyCashInputChange(lines, idx, rawVal, targetTotal, amtSelector, false);
            return;
        }

        const newAmt = parse(rawVal);
        lines[idx].amount = newAmt;
        lines[idx]._manual = true;

        if (lines.length === 2) {
            const otherIdx = idx === 0 ? 1 : 0;
            const otherRem = Math.max(0, targetTotal - newAmt);
            lines[otherIdx].amount = otherRem;
            if (lines[otherIdx].method === 'cash') {
                lines[otherIdx].cash_received = otherRem;
                syncInlineCashMetaDom(lines, otherIdx);
            }
            if (amtSelector) {
                document.querySelectorAll(amtSelector).forEach(inp => {
                    if (parseInt(inp.dataset.idx, 10) === otherIdx) inp.value = fmtInput(otherRem);
                });
            }
        } else if (lines.length >= 3 && targetTotal > 0) {
            rebalanceExcessOnDonors(lines, idx, targetTotal, amtSelector);
        }
    }

    function applyCashDeliveredChange(lines, idx, rawVal, targetTotal, amtSelector) {
        applyCashInputChange(lines, idx, rawVal, targetTotal, amtSelector, false);
    }

    function applyCashQuick(lines, valOrExact, targetTotal, amtSelector) {
        const cashIdx = (lines || []).findIndex(l => l.method === 'cash');
        if (cashIdx < 0) {
            if (typeof califitNotify === 'function') califitNotify('Agrega Efectivo para usar los atajos de billetes.', 'info', 'Atajos de Efectivo');
            return false;
        }
        const cashLine = lines[cashIdx];
        if (valOrExact === 'exact') {
            if (lines.length === 1) {
                cashLine.amount = targetTotal;
                cashLine.cash_received = targetTotal;
            } else {
                cashLine.cash_received = parse(cashLine.amount);
            }
            syncInlineCashMetaDom(lines, cashIdx);
        } else {
            applyCashInputChange(lines, cashIdx, String(valOrExact), targetTotal, amtSelector, true);
        }
        return true;
    }

    function applyRemainingToLine(lines, idx, targetTotal) {
        if (!lines || !lines[idx]) return;
        const other = lines.reduce((s, l, i) => i !== idx ? s + parse(l.amount) : s, 0);
        const needed = Math.max(0, targetTotal - other);
        lines[idx].amount = needed;
        if (lines[idx].method === 'cash') {
            lines[idx].cash_received = needed;
            syncInlineCashMetaDom(lines, idx);
        }
    }

    function pushSmartLine(lines, targetTotal) {
        const nextMethod = pickNextAvailableMethod(lines);
        if (!nextMethod) return false;

        const cashLine = lines.find(l => l.method === 'cash');
        if (cashLine) {
            const recv = parse(cashLine.cash_received);
            const amt = parse(cashLine.amount);
            if (recv > 0 && recv < amt) {
                cashLine.amount = recv;
                cashLine._baseCashTarget = recv;
            }
        }

        const covered = lines.reduce((s, l) => s + parse(l.amount), 0);
        const remaining = Math.max(0, targetTotal - covered);

        if (remaining > 0.01) {
            lines.push({
                method: nextMethod,
                amount: remaining,
                cash_received: nextMethod === 'cash' ? remaining : null,
                reference: '',
                _baseCashTarget: remaining
            });
            return true;
        }

        if (lines.length === 1 && targetTotal > 0) {
            const h1 = Math.round(targetTotal / 2);
            const h2 = targetTotal - h1;
            lines[0].amount = h1;
            lines[0]._baseCashTarget = h1;
            if (lines[0].method === 'cash') lines[0].cash_received = h1;
            lines.push({
                method: nextMethod,
                amount: h2,
                cash_received: nextMethod === 'cash' ? h2 : null,
                reference: '',
                _baseCashTarget: h2
            });
            return true;
        }

        lines.push({
            method: nextMethod,
            amount: 0,
            cash_received: nextMethod === 'cash' ? 0 : null,
            reference: '',
            _baseCashTarget: 0
        });
        return true;
    }

    function buildInsufficientCashBtnHtml(lines, missing, onClickCall) {
        if (!lines || lines.length !== 1 || missing <= 0.01) return '';
        const nextId = pickNextAvailableMethod(lines);
        if (!nextId) return '';
        const nextLabel = getMethodMeta(nextId).short;
        return `<div class="mt-2"><button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" onclick="${onClickCall}"><i class="bi bi-plus-circle me-1"></i>Cobrar $${fmt(missing)} restantes con ${esc(nextLabel)}</button></div>`;
    }

    /**
     * Instancia reutilizable de pagos múltiples para Cartera / Fiados.
     */
    const instances = {};

    function registerMixedForm(cfg) {
        const key = cfg.key;
        const state = {
            key: key,
            containerId: cfg.containerId,
            hiddenContainerId: cfg.hiddenContainerId,
            amountInputId: cfg.amountInputId,
            coveredId: cfg.coveredId,
            diffId: cfg.diffId,
            changeBoxId: cfg.changeBoxId,
            addBtnId: cfg.addBtnId,
            formId: cfg.formId,
            targetTotal: 0,
            maxTotal: 0,
            lines: [{ method: 'cash', amount: 0, cash_received: 0, reference: '' }]
        };
        instances[key] = state;

        const formEl = document.getElementById(state.formId);
        if (formEl && !formEl.dataset.califitMixedBound) {
            formEl.dataset.califitMixedBound = '1';
            formEl.addEventListener('submit', function (e) {
                syncHiddenInputs(key);
                const covered = state.lines.reduce((s, l) => s + parse(l.amount), 0);
                if (covered <= 0) {
                    e.preventDefault();
                    if (typeof califitNotify === 'function') califitNotify('El monto total de pago debe ser mayor a $0.', 'warning', 'Monto Inválido');
                    return;
                }
                if (state.maxTotal > 0 && covered - state.maxTotal > 0.01) {
                    e.preventDefault();
                    if (typeof califitNotify === 'function') califitNotify('El total de los métodos de pago no puede superar el saldo pendiente ($' + fmt(state.maxTotal) + ').', 'warning', 'Saldo Excedido');
                    return;
                }
                const cashLine = state.lines.find(l => l.method === 'cash');
                if (cashLine && parse(cashLine.cash_received) < parse(cashLine.amount)) {
                    e.preventDefault();
                    if (typeof califitNotify === 'function') califitNotify('El efectivo recibido no puede ser menor al monto en efectivo.', 'warning', 'Efectivo Insuficiente');
                    return;
                }
            });
        }

        const amtInput = document.getElementById(state.amountInputId);
        if (amtInput && !amtInput.dataset.califitMixedAmtBound) {
            amtInput.dataset.califitMixedAmtBound = '1';
            amtInput.addEventListener('input', function () {
                let v = parse(this.value);
                if (state.maxTotal > 0 && v > state.maxTotal) {
                    v = state.maxTotal;
                    this.value = fmtInput(v);
                }
                setTotal(key, v, true);
            });
        }

        return state;
    }

    function setTotal(key, amount, syncSingleLine = true) {
        const st = instances[key];
        if (!st) return;
        st.targetTotal = Math.max(0, Math.round(parse(amount)));
        if (syncSingleLine && st.lines.length === 1) {
            st.lines[0].amount = st.targetTotal;
            st.lines[0]._baseCashTarget = st.targetTotal;
            if (st.lines[0].method === 'cash') {
                st.lines[0].cash_received = st.targetTotal;
            }
        }
        renderInstance(key);
    }

    function reset(key, maxPending, initialMethod = 'cash') {
        const st = instances[key];
        if (!st) return;
        st.maxTotal = Math.max(0, Math.round(parse(maxPending)));
        st.targetTotal = st.maxTotal;
        st.lines = [{
            method: initialMethod || 'cash',
            amount: st.targetTotal,
            cash_received: (initialMethod || 'cash') === 'cash' ? st.targetTotal : null,
            reference: '',
            _baseCashTarget: st.targetTotal
        }];
        const amtInp = document.getElementById(st.amountInputId);
        if (amtInp) amtInp.value = fmtInput(st.targetTotal);
        renderInstance(key);
    }

    function renderInstance(key) {
        const st = instances[key];
        if (!st) return;
        const container = document.getElementById(st.containerId);
        if (!container) return;

        const covered = st.lines.reduce((s, l) => s + parse(l.amount), 0);
        const remaining = Math.max(0, st.targetTotal - covered);

        container.innerHTML = st.lines.map((line, idx) => {
            const raw = buildPaymentCardHtml({
                line: line,
                idx: idx,
                lines: st.lines,
                targetTotal: st.targetTotal,
                remaining: remaining,
                canRemove: st.lines.length > 1,
                amountInputClass: 'mixed-inst-amt-' + key,
                cashInputClass: 'mixed-inst-cash-' + key,
                onMethodChange: `__FN_M__`,
                onAmountInput: `__FN_A__`,
                onCashInput: `__FN_C__`,
                onRemove: `__FN_D__`,
                onAssignRemaining: `__FN_P__`,
                onExactCash: `__FN_E__`
            });
            return raw
                .replace(/__FN_M__\(/g, `window.CalifitPayUI._onMethod('${key}', `)
                .replace(/__FN_A__\(/g, `window.CalifitPayUI._onAmt('${key}', `)
                .replace(/__FN_C__\(/g, `window.CalifitPayUI._onCash('${key}', `)
                .replace(/__FN_D__\(/g, `window.CalifitPayUI._onRemove('${key}', `)
                .replace(/__FN_P__\(/g, `window.CalifitPayUI._onComplete('${key}', `)
                .replace(/__FN_E__\(/g, `window.CalifitPayUI._onExact('${key}', `);
        }).join('');

        const addBtn = document.getElementById(st.addBtnId);
        if (addBtn) addBtn.disabled = !pickNextAvailableMethod(st.lines);

        updateInstanceSummary(key);
        syncHiddenInputs(key);
    }

    function updateInstanceSummary(key) {
        const st = instances[key];
        if (!st) return;
        const covered = st.lines.reduce((s, l) => s + parse(l.amount), 0);
        const diff = st.targetTotal - covered;

        const covEl = document.getElementById(st.coveredId);
        if (covEl) covEl.textContent = '$' + fmt(covered);

        const diffEl = document.getElementById(st.diffId);
        if (diffEl) {
            if (Math.abs(diff) < 0.01) {
                diffEl.innerHTML = '<span class="fw-bold text-success"><i class="bi bi-check-circle me-1"></i>$0 (Exacto)</span>';
            } else if (diff > 0) {
                diffEl.innerHTML = '<span class="fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i>Faltan $' + fmt(diff) + '</span>';
            } else {
                diffEl.innerHTML = '<span class="fw-bold text-primary"><i class="bi bi-info-circle me-1"></i>Excedente $' + fmt(Math.abs(diff)) + '</span>';
            }
        }

        const cashLine = st.lines.find(l => l.method === 'cash');
        const changeBox = document.getElementById(st.changeBoxId);
        if (changeBox) {
            if (cashLine) {
                const recv = parse(cashLine.cash_received);
                const toPay = parse(cashLine.amount);
                const cashShortOnSingle = st.lines.length === 1 && diff > 0.01 ? diff : 0;
                const change = cashShortOnSingle > 0 ? -cashShortOnSingle : (recv - toPay);
                if (change >= 0) {
                    changeBox.style.backgroundColor = '#ecfdf5';
                    changeBox.style.borderColor = '#a7f3d0';
                    changeBox.innerHTML = `<div class="d-flex justify-content-between align-items-center"><span class="small fw-bold text-muted text-uppercase">Cambio / Vuelto al Cliente</span><h5 class="fw-bold mb-0 text-success font-monospace">$${fmt(change)}</h5></div>`;
                } else {
                    changeBox.style.backgroundColor = '#fef2f2';
                    changeBox.style.borderColor = '#fca5a5';
                    const btnHtml = (recv > 0) ? buildInsufficientCashBtnHtml(st.lines, Math.abs(change), `window.CalifitPayUI.addLine('${key}')`) : '';
                    changeBox.innerHTML = `<div class="d-flex justify-content-between align-items-center"><span class="small fw-bold text-danger text-uppercase">Saldo Faltante</span><h5 class="fw-bold mb-0 text-danger font-monospace">Faltan $${fmt(Math.abs(change))}</h5></div>${btnHtml}`;
                }
            } else {
                changeBox.style.backgroundColor = '#f8fafc';
                changeBox.style.borderColor = '#e2e8f0';
                changeBox.innerHTML = `<div class="d-flex justify-content-between align-items-center"><span class="small fw-bold text-muted text-uppercase">Pago Electrónico</span><span class="fw-bold text-secondary font-monospace">$0 (Sin vuelto)</span></div>`;
            }
        }
    }

    function syncHiddenInputs(key) {
        const st = instances[key];
        if (!st) return;
        const box = document.getElementById(st.hiddenContainerId);
        if (!box) return;
        box.innerHTML = '';

        let totalCovered = 0;
        st.lines.forEach((line, idx) => {
            const mapped = mapLineForBackend(line);
            totalCovered += mapped.amount;
            [
                ['method', mapped.method],
                ['amount', mapped.amount],
                ['cash_received', mapped.cash_received !== null ? mapped.cash_received : ''],
                ['reference', mapped.reference || '']
            ].forEach(([field, val]) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = `payments[${idx}][${field}]`;
                inp.value = String(val);
                box.appendChild(inp);
            });
        });

        const legacyFirst = mapLineForBackend(st.lines[0] || { method: 'cash', amount: totalCovered });
        const methodInp = document.createElement('input');
        methodInp.type = 'hidden';
        methodInp.name = 'method';
        methodInp.value = legacyFirst.method;
        box.appendChild(methodInp);
    }

    function addLine(key) {
        const st = instances[key];
        if (!st) return;
        if (pushSmartLine(st.lines, st.targetTotal)) {
            renderInstance(key);
        }
    }

    function splitHalf(key) {
        const st = instances[key];
        if (!st || st.targetTotal <= 0) return;
        const h1 = Math.round(st.targetTotal / 2);
        const h2 = st.targetTotal - h1;
        const m1 = st.lines[0]?.method || 'cash';
        const used1 = [{ method: m1 }];
        const m2 = (st.lines[1]?.method && st.lines[1].method !== m1)
            ? st.lines[1].method
            : (pickNextAvailableMethod(used1) || 'transfer');
        st.lines = [
            { method: m1, amount: h1, cash_received: m1 === 'cash' ? h1 : null, reference: '', _baseCashTarget: h1 },
            { method: m2, amount: h2, cash_received: m2 === 'cash' ? h2 : null, reference: '', _baseCashTarget: h2 }
        ];
        renderInstance(key);
    }

    function setCashQuick(key, val) {
        const st = instances[key];
        if (!st) return;
        if (applyCashQuick(st.lines, val, st.targetTotal, '.mixed-inst-amt-' + key)) {
            renderInstance(key);
        }
    }

    return {
        fmt,
        parse,
        fmtInput,
        pickNextAvailableMethod,
        changeLineMethod,
        applyAmountChange,
        applyCashDeliveredChange,
        applyCashQuick,
        applyRemainingToLine,
        pushSmartLine,
        mapLineForBackend,
        buildPaymentCardHtml,
        buildInsufficientCashBtnHtml,
        registerMixedForm,
        setTotal,
        reset,
        addLine,
        splitHalf,
        setCashQuick,
        _onMethod(key, idx, method) {
            const st = instances[key];
            if (!st) return;
            changeLineMethod(st.lines, idx, method);
            renderInstance(key);
        },
        _onAmt(key, idx, val) {
            const st = instances[key];
            if (!st) return;
            applyAmountChange(st.lines, idx, val, st.targetTotal, '.mixed-inst-amt-' + key);
            updateInstanceSummary(key);
            syncHiddenInputs(key);
        },
        _onCash(key, idx, val) {
            const st = instances[key];
            if (!st) return;
            applyCashDeliveredChange(st.lines, idx, val, st.targetTotal, '.mixed-inst-amt-' + key);
            updateInstanceSummary(key);
            syncHiddenInputs(key);
        },
        _onRemove(key, idx) {
            const st = instances[key];
            if (!st || st.lines.length <= 1) return;
            st.lines.splice(idx, 1);
            if (st.lines.length === 1) {
                st.lines[0].amount = st.targetTotal;
                st.lines[0]._baseCashTarget = st.targetTotal;
                if (st.lines[0].method === 'cash') st.lines[0].cash_received = st.targetTotal;
            }
            renderInstance(key);
        },
        _onComplete(key, idx) {
            const st = instances[key];
            if (!st) return;
            applyRemainingToLine(st.lines, idx, st.targetTotal);
            renderInstance(key);
        },
        _onExact(key, idx) {
            const st = instances[key];
            if (!st || st.lines[idx]?.method !== 'cash') return;
            if (st.lines.length === 1) {
                st.lines[idx].amount = st.targetTotal;
                st.lines[idx].cash_received = st.targetTotal;
            } else {
                st.lines[idx].cash_received = parse(st.lines[idx].amount);
            }
            renderInstance(key);
        }
    };
})();
</script>
@endpush
@endonce
