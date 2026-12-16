@props([
    'action',
    'entityName' => 'registros',
    'actionLabel' => 'Eliminar seleccionados',
    'confirmTitle' => 'Confirmar eliminación múltiple',
    'confirmHint' => 'Revisa la lista de elementos seleccionados. Puedes desmarcar cualquiera que quieras conservar antes de confirmar:',
    'scopeId' => 'bulkScopeMain',
    'method' => 'DELETE',
    'allItems' => null,
    'extraActions' => null,
])

@php
    $modalId = $scopeId . '_Modal';
    $allItemsPayload = $allItems ? collect($allItems)->values()->all() : [];
@endphp

@if(!empty($allItemsPayload))
    <script type="application/json" id="{{ $scopeId }}_AllItems">@json($allItemsPayload)</script>
@endif

<div id="{{ $scopeId }}_Bar"
     class="bulk-select-bar card border-0 shadow-sm rounded-4 px-3 py-2 mb-3 bg-dark text-white d-none"
     data-bulk-scope="{{ $scopeId }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2 small">
            <span class="badge bg-success rounded-pill px-2.5 py-1" data-bulk-count>0</span>
            <span class="fw-semibold">{{ $entityName }} seleccionado(s)</span>
            <button type="button" class="btn btn-sm btn-outline-light rounded-pill py-0 px-2" data-bulk-select-visible>
                Seleccionar visibles
            </button>
            @if($allItems && count($allItems) > 0)
                <button type="button" class="btn btn-sm btn-outline-info rounded-pill py-0 px-2" data-bulk-select-all>
                    Seleccionar todos ({{ count($allItems) }})
                </button>
            @endif
            <button type="button" class="btn btn-sm btn-link text-light text-decoration-none py-0 px-2" data-bulk-clear>
                Limpiar
            </button>
        </div>
        <div class="d-flex flex-wrap gap-1.5 align-items-center">
            @stack('bulk_extra_' . $scopeId)
            <button type="button"
                    class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#{{ $modalId }}"
                    data-bulk-open-modal>
                <i class="bi bi-trash3 me-1"></i>{{ $actionLabel }}
            </button>
        </div>
    </div>
</div>

{{-- Modal de confirmación selectiva --}}
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ $action }}" class="modal-content border-0 shadow-lg rounded-4" data-bulk-form data-bulk-scope="{{ $scopeId }}">
            @csrf
            @if(strtoupper($method) !== 'POST')
                @method($method)
            @endif
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>{{ $confirmTitle }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">{{ $confirmHint }}</p>
                <div class="list-group list-group-flush border rounded-3 overflow-auto" style="max-height: 260px;" data-bulk-modal-list>
                </div>
                <div class="small text-danger mt-2 d-none" data-bulk-modal-empty>
                    Debes dejar al menos un elemento marcado para continuar.
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2.5 d-flex justify-content-between">
                <span class="small text-muted">Marcados para acción: <strong data-bulk-modal-count>0</strong></span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold" data-bulk-confirm-submit>
                        <i class="bi bi-check2-circle me-1"></i>Confirmar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@once
@push('scripts')
<script>
(function () {
    const STORAGE_PREFIX = 'califit_bulk_sel_v1_';

    function getCheckboxes(scopeId) {
        return Array.from(document.querySelectorAll('.bulk-row-checkbox[data-bulk-scope="' + scopeId + '"]'));
    }

    function readStore(scopeId) {
        try {
            const raw = sessionStorage.getItem(STORAGE_PREFIX + scopeId);
            const parsed = raw ? JSON.parse(raw) : {};
            return (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function writeStore(scopeId, map) {
        try {
            if (!map || Object.keys(map).length === 0) {
                sessionStorage.removeItem(STORAGE_PREFIX + scopeId);
            } else {
                sessionStorage.setItem(STORAGE_PREFIX + scopeId, JSON.stringify(map));
            }
        } catch (e) {}
    }

    function syncVisibleToStore(scopeId) {
        const store = readStore(scopeId);
        getCheckboxes(scopeId).forEach(cb => {
            const id = String(cb.value);
            if (cb.checked) {
                store[id] = cb.getAttribute('data-bulk-label') || ('#' + id);
            } else {
                delete store[id];
            }
        });
        writeStore(scopeId, store);
        return store;
    }

    function restoreFromStore(scopeId) {
        const store = readStore(scopeId);
        getCheckboxes(scopeId).forEach(cb => {
            if (Object.prototype.hasOwnProperty.call(store, String(cb.value))) {
                cb.checked = true;
            }
        });
    }

    function refreshBulkBar(scopeId) {
        const bar = document.getElementById(scopeId + '_Bar');
        if (!bar) return;
        const boxes = getCheckboxes(scopeId);
        const visibleChecked = boxes.filter(cb => cb.checked);
        const store = readStore(scopeId);
        const totalSelected = Object.keys(store).length;
        const effectiveCount = Math.max(totalSelected, visibleChecked.length);

        const countEl = bar.querySelector('[data-bulk-count]');
        if (countEl) countEl.textContent = String(effectiveCount);
        bar.classList.toggle('d-none', effectiveCount === 0);

        document.querySelectorAll('.bulk-master-checkbox[data-bulk-scope="' + scopeId + '"]').forEach(master => {
            master.checked = boxes.length > 0 && visibleChecked.length === boxes.length;
            master.indeterminate = visibleChecked.length > 0 && visibleChecked.length < boxes.length;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.bulk-select-bar[data-bulk-scope]').forEach(bar => {
            const scopeId = bar.getAttribute('data-bulk-scope');
            restoreFromStore(scopeId);
            refreshBulkBar(scopeId);
        });
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('bulk-master-checkbox')) {
            const scopeId = e.target.getAttribute('data-bulk-scope');
            const state = e.target.checked;
            getCheckboxes(scopeId).forEach(cb => { cb.checked = state; });
            syncVisibleToStore(scopeId);
            refreshBulkBar(scopeId);
        } else if (e.target.classList.contains('bulk-row-checkbox')) {
            const scopeId = e.target.getAttribute('data-bulk-scope');
            syncVisibleToStore(scopeId);
            refreshBulkBar(scopeId);
        } else if (e.target.classList.contains('bulk-modal-item-check')) {
            const modal = e.target.closest('.modal');
            if (!modal) return;
            const total = modal.querySelectorAll('.bulk-modal-item-check:checked').length;
            const countEl = modal.querySelector('[data-bulk-modal-count]');
            const emptyEl = modal.querySelector('[data-bulk-modal-empty]');
            const submitBtn = modal.querySelector('[data-bulk-confirm-submit]');
            if (countEl) countEl.textContent = String(total);
            if (emptyEl) emptyEl.classList.toggle('d-none', total > 0);
            if (submitBtn) submitBtn.disabled = total === 0;
        }
    });

    document.addEventListener('click', function (e) {
        const selectVisBtn = e.target.closest('[data-bulk-select-visible]');
        if (selectVisBtn) {
            const bar = selectVisBtn.closest('[data-bulk-scope]');
            const scopeId = bar.getAttribute('data-bulk-scope');
            getCheckboxes(scopeId).forEach(cb => { cb.checked = true; });
            syncVisibleToStore(scopeId);
            refreshBulkBar(scopeId);
            return;
        }

        const selectAllBtn = e.target.closest('[data-bulk-select-all]');
        if (selectAllBtn) {
            const bar = selectAllBtn.closest('[data-bulk-scope]');
            const scopeId = bar.getAttribute('data-bulk-scope');
            const scriptEl = document.getElementById(scopeId + '_AllItems');
            if (scriptEl) {
                try {
                    const items = JSON.parse(scriptEl.textContent || '[]');
                    const store = {};
                    items.forEach(it => {
                        if (it && it.id !== undefined) {
                            store[String(it.id)] = it.label || ('#' + it.id);
                        }
                    });
                    writeStore(scopeId, store);
                    getCheckboxes(scopeId).forEach(cb => { cb.checked = true; });
                    refreshBulkBar(scopeId);
                } catch (err) {}
            }
            return;
        }

        const clearBtn = e.target.closest('[data-bulk-clear]');
        if (clearBtn) {
            const bar = clearBtn.closest('[data-bulk-scope]');
            const scopeId = bar.getAttribute('data-bulk-scope');
            writeStore(scopeId, {});
            getCheckboxes(scopeId).forEach(cb => { cb.checked = false; });
            refreshBulkBar(scopeId);
            return;
        }

        const openModalBtn = e.target.closest('[data-bulk-open-modal]');
        if (openModalBtn) {
            const bar = openModalBtn.closest('[data-bulk-scope]');
            const scopeId = bar.getAttribute('data-bulk-scope');
            const modal = document.getElementById(scopeId + '_Modal');
            if (!modal) return;
            const list = modal.querySelector('[data-bulk-modal-list]');
            const store = syncVisibleToStore(scopeId);
            const entries = Object.entries(store).map(([id, label]) => ({ id, label }));
            list.innerHTML = '';
            entries.forEach(item => {
                const row = document.createElement('label');
                row.className = 'list-group-item d-flex align-items-center gap-2 py-2 px-3 mb-0 cursor-pointer';
                row.innerHTML = `<input type="checkbox" class="form-check-input mt-0 bulk-modal-item-check" name="ids[]" value="${item.id}" checked>
                                 <span class="small fw-semibold text-dark"></span>`;
                row.querySelector('span').textContent = item.label || ('#' + item.id);
                list.appendChild(row);
            });
            const countEl = modal.querySelector('[data-bulk-modal-count]');
            const emptyEl = modal.querySelector('[data-bulk-modal-empty]');
            const submitBtn = modal.querySelector('[data-bulk-confirm-submit]');
            if (countEl) countEl.textContent = String(entries.length);
            if (emptyEl) emptyEl.classList.toggle('d-none', entries.length > 0);
            if (submitBtn) submitBtn.disabled = entries.length === 0;
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form[data-bulk-form]');
        if (form) {
            const scopeId = form.getAttribute('data-bulk-scope');
            if (scopeId) writeStore(scopeId, {});
            return;
        }

        const injectForm = e.target.closest('form[data-bulk-inject-form]');
        if (injectForm) {
            const scopeId = injectForm.getAttribute('data-bulk-inject-form');
            const store = syncVisibleToStore(scopeId);
            const entries = Object.entries(store);
            if (entries.length === 0) {
                e.preventDefault();
                alert('Selecciona al menos un elemento primero.');
                return;
            }
            injectForm.querySelectorAll('input[data-bulk-injected-id]').forEach(el => el.remove());
            entries.forEach(([id]) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'ids[]';
                hidden.value = id;
                hidden.setAttribute('data-bulk-injected-id', '1');
                injectForm.appendChild(hidden);
            });
            // Nota: NO limpiar sessionStorage aquí si data-bulk-preserve="1" para mantener la selección después de asignar/editar
            if (injectForm.getAttribute('data-bulk-preserve') !== '1' && scopeId) {
                writeStore(scopeId, {});
            }
        }
    });

    window.CALIFIT_BULK_GET_SELECTED = function (scopeId) {
        const store = syncVisibleToStore(scopeId);
        return Object.entries(store).map(([id, label]) => ({ id, label }));
    };
})();
</script>
@endpush
@endonce
