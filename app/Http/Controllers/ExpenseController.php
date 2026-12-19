<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Exceptions\InsufficientInventoryException;
use App\Http\Requests\MarkExpenseAsPaidRequest;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Inventory\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExpenseController extends Controller
{
    /**
     * Display a listing of expenses with financial metrics and filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $nowBogota = Carbon::now('America/Bogota');
        $startOfMonth = $nowBogota->copy()->startOfMonth()->toDateString();
        $endOfMonth = $nowBogota->copy()->endOfMonth()->toDateString();

        // Query base para listado
        $query = Expense::with(['supplier', 'creator', 'inventoryMovements.product'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($typeFilter = $request->input('type')) {
            if ($typeFilter === 'inventory') {
                $query->whereHas('inventoryMovements', fn ($mq) => $mq->where('type', InventoryMovement::TYPE_ENTRADA_COMPRA));
            } elseif ($typeFilter === 'business') {
                $query->whereDoesntHave('inventoryMovements', fn ($mq) => $mq->where('type', InventoryMovement::TYPE_ENTRADA_COMPRA));
            }
        }

        if ($status = $request->input('status')) {
            if ($status === 'overdue') {
                $query->where('status', 'pending')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $nowBogota->toDateString());
            } else {
                $query->where('status', $status);
            }
        }

        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('issue_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('issue_date', '<=', $dateTo);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $expenses = $query->paginate(15)->withQueryString();

        // Métricas superiores (Calculadas sobre la totalidad en el mes actual)
        $monthExpenses = Expense::whereBetween('issue_date', [$startOfMonth, $endOfMonth])->get();
        $totalMonthExpenses = (float) $monthExpenses->sum('amount');
        $totalMonthPaid = (float) $monthExpenses->where('status', 'paid')->sum('amount');

        // Pendientes, vencidos e inventario del mes
        $totalPending = (float) Expense::where('status', 'pending')->sum('amount');
        $overdueExpenses = Expense::where('status', 'pending')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $nowBogota->toDateString())
            ->get();
        $overdueCount = $overdueExpenses->count();
        $overdueAmount = (float) $overdueExpenses->sum('amount');

        $monthInventoryInvoices = Expense::whereBetween('issue_date', [$startOfMonth, $endOfMonth])
            ->whereHas('inventoryMovements', fn ($mq) => $mq->where('type', InventoryMovement::TYPE_ENTRADA_COMPRA))
            ->get();
        $monthInventoryCount = $monthInventoryInvoices->count();
        $monthInventoryAmount = (float) $monthInventoryInvoices->sum('amount');

        $suppliers = Supplier::orderBy('name')->get();
        $categories = ExpenseCategory::cases();
        $inventoryProducts = Product::inventoryTracked()->orderBy('nombre')->get();
        $existingSupplierInvoices = $this->existingSupplierInvoices();

        return view('expenses.index', compact(
            'expenses',
            'suppliers',
            'categories',
            'inventoryProducts',
            'existingSupplierInvoices',
            'totalMonthExpenses',
            'totalMonthPaid',
            'totalPending',
            'overdueCount',
            'overdueAmount',
            'monthInventoryCount',
            'monthInventoryAmount'
        ));
    }

    /**
     * Show the form for creating a new expense or purchase invoice.
     */
    public function create(): View
    {
        Gate::authorize('create', Expense::class);

        $suppliers = Supplier::orderBy('name')->get();
        $categories = ExpenseCategory::cases();
        $paymentMethods = PaymentMethod::cases();
        $inventoryProducts = Product::inventoryTracked()->orderBy('nombre')->get();
        $existingSupplierInvoices = $this->existingSupplierInvoices();

        return view('expenses.create', compact('suppliers', 'categories', 'paymentMethods', 'inventoryProducts', 'existingSupplierInvoices'));
    }

    /**
     * Store a newly created expense with private attachment storage.
     */
    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $safeExt = $file->extension() ?: 'bin';
            $filename = Str::random(40) . '.' . $safeExt;
            $attachmentPath = $file->storeAs('private/expenses', $filename, 'local');
        }

        $paidAt = $request->status === 'paid' ? ($request->paid_at ?: now()->toDateString()) : null;
        $paymentMethod = $request->status === 'paid' ? $request->payment_method : null;

        $invAddedMsg = '';

        try {
            DB::transaction(function () use ($request, $paidAt, $paymentMethod, $attachmentPath, &$invAddedMsg) {
                $expense = Expense::create([
                    'created_by' => auth()->id(),
                    'supplier_id' => $request->supplier_id,
                    'invoice_number' => $request->invoice_number,
                    'issue_date' => $request->issue_date,
                    'due_date' => $request->due_date,
                    'category' => $request->category,
                    'description' => $request->description,
                    'amount' => $request->amount,
                    'status' => $request->status,
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethod,
                    'attachment_path' => $attachmentPath,
                ]);

                $invItems = $request->input('inventory_items');
                $invoiceMode = $request->input('invoice_mode');

                if ($invoiceMode !== 'business_expense' && is_array($invItems) && ! empty($invItems)) {
                    $invAddedMsg = $this->applyInventoryItemsToExpense($expense, $invItems, $request->invoice_number);
                } elseif ($invoiceMode !== 'business_expense' && $request->filled('inventory_product_id') && $request->filled('purchase_quantity')) {
                    $invAddedMsg = $this->applySingleLegacyInventoryItem(
                        $expense,
                        (int) $request->input('inventory_product_id'),
                        (float) $request->input('purchase_quantity'),
                        (string) $request->input('purchase_unit', 'unidad'),
                        (float) $request->amount,
                        $request->invoice_number
                    );
                }
            });
        } catch (\Throwable $e) {
            if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $e;
        }

        $statusLabel = $request->status === 'paid' ? 'Pagado' : 'Pendiente';
        $amountStr = number_format((float) $request->amount, 0, ',', '.');

        return redirect()->route('expenses.index')
            ->with('success', "Gasto / Factura registrado exitosamente por \${$amountStr} (Estado: {$statusLabel}).{$invAddedMsg}");
    }

    /**
     * Display the specified expense.
     */
    public function show(Expense $expense): View
    {
        Gate::authorize('view', $expense);

        $expense->load(['supplier', 'creator', 'inventoryMovements.product']);
        $paymentMethods = PaymentMethod::cases();

        return view('expenses.show', compact('expense', 'paymentMethods'));
    }

    /**
     * Show the form for editing the specified expense or purchase invoice.
     */
    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        $expense->load(['supplier', 'inventoryMovements.product']);
        $suppliers = Supplier::orderBy('name')->get();
        $categories = ExpenseCategory::cases();
        $paymentMethods = PaymentMethod::cases();
        $inventoryProducts = Product::inventoryTracked()->orderBy('nombre')->get();
        $existingSupplierInvoices = $this->existingSupplierInvoices($expense->id);
        $initialInventoryItems = $this->buildInitialInventoryItemsForEdit($expense);

        return view('expenses.edit', compact(
            'expense',
            'suppliers',
            'categories',
            'paymentMethods',
            'inventoryProducts',
            'existingSupplierInvoices',
            'initialInventoryItems'
        ));
    }

    /**
     * Update the specified expense.
     */
    public function update(StoreExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('update', $expense);

        $originalAttachmentPath = $expense->attachment_path;
        $attachmentPath = $originalAttachmentPath;
        $newUploadedPath = null;
        $oldAttachmentToDelete = null;

        if ($request->boolean('remove_attachment') && $originalAttachmentPath) {
            $oldAttachmentToDelete = $originalAttachmentPath;
            $attachmentPath = null;
        }
        if ($request->hasFile('attachment')) {
            if ($originalAttachmentPath) {
                $oldAttachmentToDelete = $originalAttachmentPath;
            }

            $file = $request->file('attachment');
            $safeExt = $file->extension() ?: 'bin';
            $filename = Str::random(40) . '.' . $safeExt;
            $newUploadedPath = $file->storeAs('private/expenses', $filename, 'local');
            $attachmentPath = $newUploadedPath;
        }

        $paidAt = $request->status === 'paid' ? ($request->paid_at ?: $expense->paid_at ?: now()->toDateString()) : null;
        $paymentMethod = $request->status === 'paid' ? $request->payment_method : null;

        $invNote = '';

        try {
            DB::transaction(function () use ($request, $expense, $attachmentPath, $paidAt, $paymentMethod, &$invNote) {
                $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();

                $lockedExpense->update([
                    'supplier_id' => $request->supplier_id,
                    'invoice_number' => $request->invoice_number,
                    'issue_date' => $request->issue_date,
                    'due_date' => $request->due_date,
                    'category' => $request->category,
                    'description' => $request->description,
                    'amount' => $request->amount,
                    'status' => $request->status,
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethod,
                    'attachment_path' => $attachmentPath,
                ]);

                if ($request->has('invoice_mode') || $request->has('inventory_items')) {
                    $invoiceMode = $request->input('invoice_mode', 'business_expense');
                    $newItems = ($invoiceMode === 'inventory' && is_array($request->input('inventory_items')))
                        ? $request->input('inventory_items')
                        : [];

                    if ($this->expenseInventoryNeedsSync($lockedExpense, $newItems)) {
                        // Bloquear todos los productos involucrados en orden ascendente de ID para prevenir deadlocks
                        $existingNet = $this->netInventoryByProductForExpense($lockedExpense);
                        $newPids = array_map(fn ($it) => (int) ($it['product_id'] ?? 0), $newItems);
                        $allPids = array_values(array_unique(array_filter(array_merge(array_keys($existingNet), $newPids))));
                        sort($allPids);
                        if (! empty($allPids)) {
                            Product::withTrashed()->whereIn('id', $allPids)->orderBy('id')->lockForUpdate()->get();
                        }

                        $this->revertExpenseInventoryEntries($lockedExpense, 'Reversión por edición de factura');
                        if (! empty($newItems)) {
                            $invNote = $this->applyInventoryItemsToExpense($lockedExpense, $newItems, $request->invoice_number);
                        } else {
                            $invNote = ' Inventario ingresado previamente revertido correctamente.';
                        }
                    }
                }
            });
        } catch (InsufficientInventoryException $e) {
            if ($newUploadedPath && Storage::disk('local')->exists($newUploadedPath)) {
                Storage::disk('local')->delete($newUploadedPath);
            }

            return back()->withInput()->with('error', 'No se pudo actualizar el inventario de esta factura porque parte de lo ingresado ya fue consumido o vendido: ' . $e->getMessage());
        } catch (\Throwable $e) {
            if ($newUploadedPath && Storage::disk('local')->exists($newUploadedPath)) {
                Storage::disk('local')->delete($newUploadedPath);
            }
            throw $e;
        }

        if ($oldAttachmentToDelete && $oldAttachmentToDelete !== $attachmentPath && Storage::disk('local')->exists($oldAttachmentToDelete)) {
            Storage::disk('local')->delete($oldAttachmentToDelete);
        }

        return redirect()->route('expenses.index')
            ->with('success', "Factura / gasto actualizado correctamente.{$invNote}");
    }

    /**
     * Mark the expense as paid.
     */
    public function markAsPaid(MarkExpenseAsPaidRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('pay', $expense);

        $expense->update([
            'status' => 'paid',
            'paid_at' => $request->paid_at,
            'payment_method' => $request->payment_method,
        ]);

        return redirect()->route('expenses.index')
            ->with('success', 'Gasto marcado como pagado exitosamente.');
    }

    /**
     * Remove the specified expense from storage (revirtiendo inventario ingresado si aplica).
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $attachmentPath = $expense->attachment_path;
        $revertedMsg = '';

        try {
            DB::transaction(function () use ($expense, &$revertedMsg) {
                $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();
                $revertedCount = $this->revertExpenseInventoryEntries($lockedExpense, 'Reversión por eliminación de factura');
                $lockedExpense->delete();
                if ($revertedCount > 0) {
                    $revertedMsg = ' Se revirtió automáticamente del inventario el stock ingresado por esta factura.';
                }
            });
        } catch (InsufficientInventoryException $e) {
            return redirect()->route('expenses.index')
                ->with('error', 'No se pudo eliminar esta factura porque parte del inventario que ingresó ya fue vendido o consumido: ' . $e->getMessage());
        }

        if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return redirect()->route('expenses.index')
            ->with('success', "Gasto / factura eliminado exitosamente.{$revertedMsg}");
    }

    /**
     * Eliminación múltiple de gastos seleccionados (revirtiendo inventario ingresado si aplica).
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['ids'] ?? [])))));
        if (empty($ids)) {
            return redirect()->route('expenses.index')->with('error', 'No seleccionaste ningún gasto para eliminar.');
        }

        $deleted = 0;
        $attachmentsToDelete = [];

        try {
            DB::transaction(function () use ($ids, &$deleted, &$attachmentsToDelete) {
                foreach (Expense::whereIn('id', $ids)->lockForUpdate()->get() as $expense) {
                    Gate::authorize('delete', $expense);
                    $this->revertExpenseInventoryEntries($expense, 'Reversión por eliminación múltiple de facturas');
                    if ($expense->attachment_path) {
                        $attachmentsToDelete[] = $expense->attachment_path;
                    }
                    $expense->delete();
                    $deleted++;
                }
            });
        } catch (InsufficientInventoryException $e) {
            return redirect()->route('expenses.index')
                ->with('error', 'No se eliminaron las facturas seleccionadas porque parte de su inventario ya fue vendido o consumido: ' . $e->getMessage());
        }

        foreach ($attachmentsToDelete as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        return redirect()->route('expenses.index')
            ->with('success', "{$deleted} gasto(s) / factura(s) eliminado(s) exitosamente.");
    }

    protected function existingSupplierInvoices(?int $ignoreExpenseId = null): array
    {
        $query = Expense::whereNotNull('supplier_id')
            ->whereNotNull('invoice_number')
            ->where('invoice_number', '!=', '');

        if ($ignoreExpenseId) {
            $query->where('id', '!=', $ignoreExpenseId);
        }

        return $query->get(['supplier_id', 'invoice_number'])
            ->map(fn ($e) => (int) $e->supplier_id . '|' . mb_strtolower(trim((string) $e->invoice_number)))
            ->unique()
            ->values()
            ->all();
    }

    protected function applyInventoryItemsToExpense(Expense $expense, array $invItems, ?string $invoiceNumber): string
    {
        $invService = app(InventoryService::class);
        $addedParts = [];

        $productIds = array_values(array_unique(array_filter(array_map(fn ($it) => (int) ($it['product_id'] ?? 0), $invItems))));
        sort($productIds);
        $lockedProducts = Product::whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($invItems as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $invProd = $lockedProducts->get($pid) ?? Product::where('id', $pid)->lockForUpdate()->firstOrFail();
            $rawQty = round((float) $item['quantity'], 3);
            $unit = strtolower((string) ($item['purchase_unit'] ?? 'unidad'));
            $packSize = max(1.0, (float) ($item['pack_size'] ?? 1));
            $unitCostInput = round((float) ($item['unit_cost'] ?? 0), 2);

            if ($unit === 'paca') {
                $convertedQty = round($rawQty * $packSize, 3);
                $lineTotal = isset($item['line_total']) && is_numeric($item['line_total']) && (float) $item['line_total'] > 0
                    ? round((float) $item['line_total'], 2)
                    : round($convertedQty * $unitCostInput, 2);
                $unitBaseCost = $convertedQty > 0 ? round($lineTotal / $convertedQty, 2) : 0.0;
                $reasonDetail = "Compra Factura" . ($invoiceNumber ? " #{$invoiceNumber}" : '')
                    . " ({$rawQty} paca x {$packSize} und = {$convertedQty} UNIDAD · \$"
                    . number_format($unitBaseCost, 2, ',', '.') . "/ud · Total \$"
                    . number_format($lineTotal, 0, ',', '.') . ")";
            } else {
                $convertedQty = $invService->convertPurchaseUnit($rawQty, $unit, $invProd);
                $lineTotal = isset($item['line_total']) && is_numeric($item['line_total']) && (float) $item['line_total'] > 0
                    ? round((float) $item['line_total'], 2)
                    : round($rawQty * $unitCostInput, 2);
                $unitBaseCost = $convertedQty > 0 ? round($lineTotal / $convertedQty, 2) : 0.0;
                $reasonDetail = "Compra Factura" . ($invoiceNumber ? " #{$invoiceNumber}" : '')
                    . " ({$rawQty} {$unit} -> {$convertedQty} {$invProd->unidad_base} · \$"
                    . number_format($unitBaseCost, 2, ',', '.') . "/{$invProd->unidad_base} · Total \$"
                    . number_format($lineTotal, 0, ',', '.') . ")";
            }

            $invService->registerMovement(
                product: $invProd->id,
                quantity: $convertedQty,
                type: InventoryMovement::TYPE_ENTRADA_COMPRA,
                reason: $reasonDetail,
                reference: $expense,
                user: auth()->user()
            );

            if ($convertedQty > 0 && $lineTotal > 0) {
                Product::where('id', $invProd->id)->update(['precio_compra' => round($lineTotal / $convertedQty, 2)]);
            }

            $addedParts[] = "{$convertedQty} {$invProd->unidad_base} de {$invProd->nombre}";
        }

        return ! empty($addedParts) ? (' + Inventario actualizado: ' . implode(', ', $addedParts) . '.') : '';
    }

    protected function applySingleLegacyInventoryItem(
        Expense $expense,
        int $productId,
        float $rawQty,
        string $unit,
        float $amount,
        ?string $invoiceNumber
    ): string {
        $invProd = Product::where('id', $productId)->lockForUpdate()->firstOrFail();
        $invService = app(InventoryService::class);
        $convertedQty = $invService->convertPurchaseUnit($rawQty, $unit, $invProd);

        $invService->registerMovement(
            product: $invProd->id,
            quantity: $convertedQty,
            type: InventoryMovement::TYPE_ENTRADA_COMPRA,
            reason: "Compra factura" . ($invoiceNumber ? " #{$invoiceNumber}" : '') . " ({$rawQty} {$unit})",
            reference: $expense,
            user: auth()->user()
        );

        if ($convertedQty > 0) {
            $unitCost = round($amount / $convertedQty, 2);
            if ($unitCost > 0) {
                Product::where('id', $invProd->id)->update(['precio_compra' => $unitCost]);
            }
        }

        return " + {$convertedQty} {$invProd->unidad_base} sumados a {$invProd->nombre}.";
    }

    protected function netInventoryByProductForExpense(Expense $expense): array
    {
        $movements = InventoryMovement::where('reference_type', Expense::class)
            ->where('reference_id', $expense->id)
            ->get();

        $net = [];
        foreach ($movements as $m) {
            $pid = (int) $m->product_id;
            $delta = match ($m->type) {
                InventoryMovement::TYPE_ENTRADA_COMPRA => round(abs((float) $m->quantity), 3),
                InventoryMovement::TYPE_AJUSTE => round((float) $m->quantity, 3),
                default => 0.0,
            };
            $net[$pid] = round(($net[$pid] ?? 0.0) + $delta, 3);
        }

        return array_filter($net, fn ($qty) => $qty > 0.0001);
    }

    protected function revertExpenseInventoryEntries(Expense $expense, string $prefixReason): int
    {
        $netByProduct = $this->netInventoryByProductForExpense($expense);
        if (empty($netByProduct)) {
            return 0;
        }

        ksort($netByProduct);
        $lockedProducts = Product::withTrashed()
            ->whereIn('id', array_keys($netByProduct))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $invService = app(InventoryService::class);
        $revertedCount = 0;

        foreach ($netByProduct as $productId => $qtyToRevert) {
            $product = $lockedProducts->get($productId);
            if (! $product) {
                continue;
            }
            $invService->registerMovement(
                product: $product,
                quantity: -$qtyToRevert,
                type: InventoryMovement::TYPE_AJUSTE,
                reason: "{$prefixReason}" . ($expense->invoice_number ? " #{$expense->invoice_number}" : " #{$expense->id}"),
                reference: $expense,
                user: auth()->user()
            );
            $revertedCount++;
        }

        return $revertedCount;
    }

    protected function buildInitialInventoryItemsForEdit(Expense $expense): array
    {
        $netByProduct = $this->netInventoryByProductForExpense($expense);
        if (empty($netByProduct)) {
            return [];
        }

        $latestEntradas = InventoryMovement::where('reference_type', Expense::class)
            ->where('reference_id', $expense->id)
            ->where('type', InventoryMovement::TYPE_ENTRADA_COMPRA)
            ->with('product')
            ->get()
            ->groupBy('product_id');

        $items = [];
        foreach ($netByProduct as $productId => $qty) {
            $prod = $latestEntradas->get($productId)?->last()?->product ?? Product::find($productId);
            if (! $prod) {
                continue;
            }
            $lastReason = (string) ($latestEntradas->get($productId)?->last()?->reason ?? '');
            $unitCost = round((float) $prod->precio_compra, 2);
            if (preg_match('/Total \$([0-9\.,]+)/', $lastReason, $m)) {
                $parsedTotal = (float) str_replace(['.', ','], ['', '.'], $m[1]);
                if ($parsedTotal > 0 && $qty > 0) {
                    $unitCost = round($parsedTotal / $qty, 2);
                }
            }

            $base = strtoupper((string) ($prod->unidad_base ?? 'UNIDAD'));
            $purchaseUnit = match ($base) {
                'GRAMO' => 'gramo',
                'MILILITRO' => 'mililitro',
                default => 'unidad',
            };

            $items[] = [
                'product_id' => $prod->id,
                'purchase_unit' => $purchaseUnit,
                'quantity' => $qty,
                'pack_size' => 1,
                'unit_cost' => $unitCost,
            ];
        }

        return $items;
    }

    protected function expenseInventoryNeedsSync(Expense $expense, array $newItems): bool
    {
        $currentNet = $this->netInventoryByProductForExpense($expense);
        if (empty($currentNet) && empty($newItems)) {
            return false;
        }
        if (count($currentNet) !== count($newItems)) {
            return true;
        }

        $invService = app(InventoryService::class);
        $targetNet = [];
        foreach ($newItems as $item) {
            $prod = Product::find($item['product_id'] ?? null);
            if (! $prod) {
                return true;
            }
            $qty = round((float) ($item['quantity'] ?? 0), 3);
            $unit = strtolower((string) ($item['purchase_unit'] ?? 'unidad'));
            $pack = max(1.0, (float) ($item['pack_size'] ?? 1));
            $converted = $unit === 'paca'
                ? round($qty * $pack, 3)
                : $invService->convertPurchaseUnit($qty, $unit, $prod);
            $targetNet[$prod->id] = round(($targetNet[$prod->id] ?? 0.0) + $converted, 3);
        }

        foreach ($targetNet as $pid => $tQty) {
            if (! isset($currentNet[$pid]) || abs($currentNet[$pid] - $tQty) > 0.001) {
                return true;
            }
        }

        return false;
    }

    /**
     * Download or stream the private invoice attachment securely.
     */
    public function downloadAttachment(Expense $expense): BinaryFileResponse
    {
        Gate::authorize('downloadAttachment', $expense);

        if (! $expense->attachment_path || ! Storage::disk('local')->exists($expense->attachment_path)) {
            abort(404, 'El archivo adjunto no existe en el almacenamiento privado.');
        }

        $fullPath = Storage::disk('local')->path($expense->attachment_path);
        $filename = basename($expense->attachment_path);

        return response()->file($fullPath, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
        ]);
    }
}
