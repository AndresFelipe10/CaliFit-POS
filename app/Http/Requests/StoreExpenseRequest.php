<?php

namespace App\Http\Requests;

use App\Traits\NormalizesCurrencyInputs;
use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    use NormalizesCurrencyInputs;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('invoice_number')) {
            $normInv = trim((string) preg_replace('/\s+/', ' ', (string) $this->input('invoice_number')));
            $this->merge(['invoice_number' => $normInv !== '' ? $normInv : null]);
        }
        if ($this->has('amount')) {
            $this->merge(['amount' => $this->normalizeInvoiceNumeric($this->input('amount'))]);
        }
        if ($this->has('purchase_quantity') && $this->input('purchase_quantity') !== null && $this->input('purchase_quantity') !== '') {
            $this->merge(['purchase_quantity' => $this->normalizeInvoiceNumeric($this->input('purchase_quantity'))]);
        }

        if ($this->has('inventory_items') && is_array($this->input('inventory_items'))) {
            $cleaned = [];
            foreach ($this->input('inventory_items') as $idx => $item) {
                if (! is_array($item) || empty($item['product_id'])) {
                    continue;
                }
                $qty = $this->normalizeInvoiceNumeric($item['quantity'] ?? null);
                $pack = $this->normalizeInvoiceNumeric($item['pack_size'] ?? 1);
                $unitCost = $this->normalizeInvoiceNumeric($item['unit_cost'] ?? null);
                $lineTotal = $this->normalizeInvoiceNumeric($item['line_total'] ?? null);
                $cleaned[$idx] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'purchase_unit' => strtolower(trim((string) ($item['purchase_unit'] ?? 'unidad'))),
                    'pack_size' => ($pack !== null && (float) $pack >= 1) ? $pack : 1,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ];
            }
            $this->merge(['inventory_items' => array_values($cleaned)]);
        }

        if ($this->input('status') === 'paid') {
            if (! $this->filled('paid_at')) {
                $this->merge(['paid_at' => $this->input('issue_date') ?: date('Y-m-d')]);
            }
            if (! $this->filled('payment_method')) {
                $this->merge(['payment_method' => 'cash']);
            }
        }
    }

    /**
     * Normaliza montos y cantidades aceptando decimales con coma o punto ("23,45", "23.45", "0.500")
     * y separadores de miles colombianos ("25.000", "1.250.000"), idéntico al constructor frontend.
     */
    protected function normalizeInvoiceNumeric($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        $s = trim((string) $value);
        $s = preg_replace('/[^\d.,-]/', '', $s) ?? '';
        if ($s === '' || $s === '-') {
            return null;
        }

        if (str_contains($s, ',') && str_contains($s, '.')) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, '.')) {
            if (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
        }

        if (! is_numeric($s)) {
            return null;
        }

        $num = (float) $s;

        return is_finite($num) ? $num : null;
    }

    public function rules(): array
    {
        return [
            'invoice_mode' => ['nullable', 'in:business_expense,inventory'],
            'category' => ['required', 'in:merchandise,utilities,rent,supplies,payroll,other'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
            'purchase_quantity' => ['required_with:inventory_product_id', 'nullable', 'numeric', 'min:0.001', 'max:999999999.999'],
            'purchase_unit' => ['required_with:inventory_product_id', 'nullable', 'in:g,kg,ml,l,unidad,gramo,libra,kilo,litro,mililitro'],
            'inventory_items' => ['nullable', 'array'],
            'inventory_items.*.product_id' => ['required_with:inventory_items', 'integer', 'exists:products,id'],
            'inventory_items.*.quantity' => ['required_with:inventory_items', 'numeric', 'min:0.001', 'max:999999999.999'],
            'inventory_items.*.purchase_unit' => ['required_with:inventory_items', 'string', 'in:g,kg,ml,l,unidad,gramo,libra,kilo,litro,mililitro,paca'],
            'inventory_items.*.pack_size' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'inventory_items.*.unit_cost' => ['required_with:inventory_items', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'inventory_items.*.line_total' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'description' => ['nullable', 'string', 'max:255'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'status' => ['required', 'in:paid,pending'],
            'paid_at' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'in:cash,card,transfer,other'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->hasFile('attachment')) {
                $file = $this->file('attachment');
                $originalName = $file->getClientOriginalName();

                // Rechazar nombres con extensiones ejecutables o doble extensión
                if (preg_match('/\.(php[0-9]?|phtml|phar|exe|sh|bat|cmd|html|htm|svg|js|cgi|pl|py)(\.|$)/i', $originalName)) {
                    $validator->errors()->add('attachment', 'El archivo contiene una extensión o formato no permitido por motivos de seguridad.');
                    return;
                }

                // Validar MIME real del archivo
                $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
                $detectedMime = $file->getMimeType();
                if (! in_array($detectedMime, $allowedMimes, true)) {
                    $validator->errors()->add('attachment', 'El archivo no corresponde a un tipo MIME de documento o imagen permitido.');
                }
            }

            // Bloquear factura duplicada para el mismo proveedor (ej. Surtifamilia factura 022)
            $invoiceNum = trim((string) $this->input('invoice_number', ''));
            $supplierId = $this->input('supplier_id');
            if ($invoiceNum !== '' && ! empty($supplierId)) {
                $currentExpense = $this->route('expense');
                $currentId = $currentExpense instanceof \App\Models\Expense
                    ? $currentExpense->id
                    : (is_numeric($currentExpense) ? (int) $currentExpense : null);

                $dupQuery = \App\Models\Expense::where('supplier_id', (int) $supplierId)
                    ->whereRaw('LOWER(TRIM(invoice_number)) = ?', [mb_strtolower($invoiceNum)]);

                if ($currentId) {
                    $dupQuery->where('id', '!=', $currentId);
                }

                if ($dupQuery->exists()) {
                    $supName = \App\Models\Supplier::where('id', (int) $supplierId)->value('name') ?? 'seleccionado';
                    $validator->errors()->add(
                        'invoice_number',
                        "La factura '{$invoiceNum}' del proveedor {$supName} ya fue ingresada anteriormente. No se permite registrarla dos veces."
                    );
                }
            }

            if ($this->filled('inventory_product_id')) {
                $invProd = \App\Models\Product::find($this->input('inventory_product_id'));
                $unit = strtolower((string) $this->input('purchase_unit', ''));
                if ($invProd && ! \App\Support\CatalogClassification::isPurchaseUnitCompatible($invProd->unidad_base, $unit)) {
                    $validator->errors()->add('purchase_unit', "La unidad '{$unit}' no es compatible con {$invProd->nombre} ({$invProd->unidad_base}).");
                } elseif ($invProd && is_numeric($this->input('purchase_quantity'))) {
                    $rawQty = (float) $this->input('purchase_quantity');
                    if (is_finite($rawQty) && $rawQty > 0) {
                        $converted = app(\App\Services\Inventory\InventoryService::class)->convertPurchaseUnit($rawQty, $unit, $invProd);
                        if (! is_finite($converted) || $converted > 999999999.999 || ((float) $invProd->stock + $converted) > 999999999.999) {
                            $validator->errors()->add(
                                'purchase_quantity',
                                "La cantidad convertida ({$converted} {$invProd->unidad_base}) excede el límite máximo permitido de inventario."
                            );
                        }
                    }
                }
            }

            $invItems = $this->input('inventory_items');
            if ($this->input('invoice_mode') === 'inventory' && empty($invItems) && ! $this->filled('inventory_product_id')) {
                $validator->errors()->add('inventory_items', 'Agrega al menos un producto para cargar la factura al inventario.');
                return;
            }

            if (is_array($invItems) && ! empty($invItems)) {
                $invService = app(\App\Services\Inventory\InventoryService::class);
                $itemsSum = 0.0;
                $accumulatedConvertedByProd = [];

                $currentExpenseForStock = $this->route('expense');
                $currentExpenseIdForStock = $currentExpenseForStock instanceof \App\Models\Expense
                    ? $currentExpenseForStock->id
                    : (is_numeric($currentExpenseForStock) ? (int) $currentExpenseForStock : null);
                $existingNetByProd = [];
                if ($currentExpenseIdForStock) {
                    $prevMovs = \App\Models\InventoryMovement::where('reference_type', \App\Models\Expense::class)
                        ->where('reference_id', $currentExpenseIdForStock)
                        ->get();
                    foreach ($prevMovs as $pm) {
                        $pid = (int) $pm->product_id;
                        $delta = match ($pm->type) {
                            \App\Models\InventoryMovement::TYPE_ENTRADA_COMPRA => round(abs((float) $pm->quantity), 3),
                            \App\Models\InventoryMovement::TYPE_AJUSTE => round((float) $pm->quantity, 3),
                            default => 0.0,
                        };
                        $existingNetByProd[$pid] = round(($existingNetByProd[$pid] ?? 0.0) + $delta, 3);
                    }
                }

                foreach ($invItems as $idx => $item) {
                    $invProd = \App\Models\Product::find($item['product_id'] ?? null);
                    if (! $invProd) {
                        continue;
                    }
                    $unit = strtolower((string) ($item['purchase_unit'] ?? ''));
                    $rawQty = (float) ($item['quantity'] ?? 0);
                    $packSize = max(1.0, (float) ($item['pack_size'] ?? 1));
                    $unitCost = (float) ($item['unit_cost'] ?? 0);

                    if ($unit === 'paca') {
                        if (strtoupper((string) $invProd->unidad_base) !== 'UNIDAD') {
                            $validator->errors()->add("inventory_items.{$idx}.purchase_unit", "La presentación por Paca solo aplica a productos manejados en UNIDAD ({$invProd->nombre} es {$invProd->unidad_base}).");
                            continue;
                        }
                        $converted = round($rawQty * $packSize, 3);
                        // En paca, unit_cost puede venir como costo por unidad o costo por paca según line_total; normalizamos consistente con line_total
                        $lineTotal = isset($item['line_total']) && is_numeric($item['line_total']) && (float) $item['line_total'] > 0
                            ? round((float) $item['line_total'], 2)
                            : round($converted * $unitCost, 2);
                    } else {
                        if (! \App\Support\CatalogClassification::isPurchaseUnitCompatible($invProd->unidad_base, $unit)) {
                            $validator->errors()->add("inventory_items.{$idx}.purchase_unit", "La unidad '{$unit}' no es compatible con {$invProd->nombre} ({$invProd->unidad_base}).");
                            continue;
                        }
                        $converted = $invService->convertPurchaseUnit($rawQty, $unit, $invProd);
                        $lineTotal = isset($item['line_total']) && is_numeric($item['line_total']) && (float) $item['line_total'] > 0
                            ? round((float) $item['line_total'], 2)
                            : round($rawQty * $unitCost, 2);
                    }

                    $accumulatedConvertedByProd[$invProd->id] = round(($accumulatedConvertedByProd[$invProd->id] ?? 0.0) + $converted, 3);
                    $baseCurrentStock = max(0.0, round((float) $invProd->stock - max(0.0, (float) ($existingNetByProd[$invProd->id] ?? 0.0)), 3));

                    if (
                        ! is_finite($converted)
                        || $converted > 999999999.999
                        || $accumulatedConvertedByProd[$invProd->id] > 999999999.999
                        || ($baseCurrentStock + $accumulatedConvertedByProd[$invProd->id]) > 999999999.999
                    ) {
                        $validator->errors()->add("inventory_items.{$idx}.quantity", "La cantidad ingresada para {$invProd->nombre} excede el límite máximo permitido.");
                    }

                    $itemsSum += $lineTotal;
                }

                $invoiceAmount = (float) $this->input('amount', 0);
                if ($invoiceAmount > 0 && abs(round($itemsSum, 2) - round($invoiceAmount, 2)) > 1.00) {
                    $itemsFmt = number_format($itemsSum, 0, ',', '.');
                    $amtFmt = number_format($invoiceAmount, 0, ',', '.');
                    $validator->errors()->add(
                        'amount',
                        "La suma de los productos (\${$itemsFmt}) debe coincidir con el Monto de la Factura (\${$amtFmt})."
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'attachment.mimes' => 'El comprobante debe ser un archivo PDF, JPG, PNG o WEBP.',
            'attachment.max' => 'El tamaño máximo permitido para el comprobante es de 3 MB.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de emisión.',
            'paid_at.required_if' => 'Debe indicar la fecha de pago si el gasto está marcado como pagado.',
            'payment_method.required_if' => 'Debe indicar el método de pago si el gasto está marcado como pagado.',
        ];
    }
}
