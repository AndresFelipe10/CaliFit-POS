<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCreditPaymentRequest;
use App\Models\Customer;
use App\Models\CustomerCreditPayment;
use App\Models\Sale;
use App\Services\Credit\CustomerCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerCreditController extends Controller
{
    public function __construct(
        protected CustomerCreditService $creditService
    ) {}

    /**
     * Muestra el panel general de Cartera y Cuentas por Cobrar (SaborCaliFit).
     */
    public function index(Request $request): View
    {
        // 1. Métricas de Cartera Global vía agregaciones directas SQL (< 10 ms)
        $totalCreditGranted = (float) Sale::where('is_credit', true)->where('status', 'completed')->sum('total');
        $totalCollected = (float) CustomerCreditPayment::whereHas('sale', fn ($q) => $q->where('status', 'completed'))->sum('amount');
        $totalReceivable = max(0.0, $totalCreditGranted - $totalCollected);
        $totalPending = $totalReceivable;

        // 2. Facturas de crédito pendientes de cobro
        $query = Sale::where('is_credit', true)
            ->where('status', 'completed')
            ->where('credit_status', 'pending')
            ->with(['customer', 'creditPayments']);

        $selectedCustomerId = $request->input('customer_id');
        if ($selectedCustomerId) {
            $query->where('customer_id', $selectedCustomerId);
        }

        $search = $request->input('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_document', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('document', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $pendingSales = $query->latest('created_at')->paginate(15)->withQueryString();
        $creditSales = $pendingSales;
        $pendingCount = $pendingSales->total();

        // 3. Clientes con deuda activa (para selector y vista agrupada)
        $customersWithCredit = Customer::whereHas('sales', function ($q) {
            $q->where('is_credit', true)
              ->where('status', 'completed')
              ->where('credit_status', 'pending');
        })->with(['sales' => function ($q) {
            $q->where('is_credit', true)
              ->where('status', 'completed')
              ->where('credit_status', 'pending')
              ->with('creditPayments')
              ->latest('created_at');
        }])->get();

        // Lista de clientes agrupados filtrada según criterios si aplica
        $groupedCustomers = $customersWithCredit;
        if ($selectedCustomerId) {
            $groupedCustomers = $groupedCustomers->where('id', (int) $selectedCustomerId);
        } elseif ($search) {
            $searchLower = mb_strtolower($search);
            $groupedCustomers = $groupedCustomers->filter(function ($customer) use ($searchLower) {
                return str_contains(mb_strtolower($customer->name), $searchLower)
                    || str_contains(mb_strtolower($customer->document ?? ''), $searchLower)
                    || str_contains(mb_strtolower($customer->phone ?? ''), $searchLower)
                    || $customer->sales->contains(fn ($s) => str_contains(mb_strtolower($s->invoice_number), $searchLower));
            });
        }

        $selectedCustomer = $selectedCustomerId ? Customer::find($selectedCustomerId) : null;
        $activeTab = $request->input('tab', 'grouped');

        return view('customers.credit.index', compact(
            'pendingSales',
            'creditSales',
            'totalReceivable',
            'totalPending',
            'totalCreditGranted',
            'totalCollected',
            'customersWithCredit',
            'groupedCustomers',
            'selectedCustomer',
            'pendingCount',
            'activeTab'
        ));
    }

    /**
     * Muestra la cartera detallada de un cliente específico.
     */
    public function customerCredit(Customer $customer): View
    {
        $sales = $this->creditService->getCustomerCreditSales($customer);
        $creditSales = $sales;
        $balance = $this->creditService->getCustomerBalance($customer);
        $totalPending = $balance;

        return view('customers.credit.show', compact('customer', 'sales', 'creditSales', 'balance', 'totalPending'));
    }

    /**
     * Registra un abono o cancelación total a una factura a crédito.
     */
    public function storePayment(StoreCreditPaymentRequest $request, ?Sale $sale = null): JsonResponse|RedirectResponse
    {
        $targetSale = ($sale && $sale->exists) 
            ? $sale 
            : Sale::findOrFail($request->validated('sale_id'));

        $createdPayments = $this->creditService->registerPaymentLinesForSale(
            $targetSale,
            $request->validated(),
            auth()->user()
        );

        $firstPayment = $createdPayments[0];
        $paymentIds = collect($createdPayments)->pluck('id')->implode(',');
        $totalApplied = (float) collect($createdPayments)->sum('amount');

        $freshSale = $targetSale->fresh();
        $amountFmt = number_format($totalApplied, 0, ',', '.');
        $message = "Abono por \${$amountFmt} a la factura {$freshSale->invoice_number} registrado correctamente.";
        $receiptUrl = route('credit.receipt', ['payment_ids' => $paymentIds]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'sale_id' => $freshSale->id,
                'invoice_number' => $freshSale->invoice_number,
                'payment_id' => $firstPayment->id,
                'payment_ids' => $paymentIds,
                'amount' => $totalApplied,
                'pending_balance' => (float) $freshSale->credit_pending_amount,
                'credit_status' => $freshSale->credit_status,
                'print_url' => route('prints.sales.receipt', $freshSale),
                'receipt_url' => $receiptUrl,
            ]);
        }

        return back()->with('success', $message)->with('credit_receipt_url', $receiptUrl);
    }

    /**
     * Cobra múltiples deudas de un cliente (todas o seleccionadas), soportando pago total, parcial y pagos mixtos.
     */
    public function storeBulkPayment(Request $request): JsonResponse|RedirectResponse
    {
        $normCurrencyStr = function ($val) {
            if (! is_string($val)) {
                return $val;
            }
            $s = preg_replace('/[^\d,\.]/', '', $val);
            if (str_contains($s, ',')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }

            return $s;
        };

        $rawAmount = $normCurrencyStr($request->input('amount'));
        $rawCash = $normCurrencyStr($request->input('cash_received'));
        $mergeData = [
            'amount' => $rawAmount,
            'cash_received' => $rawCash === '' ? null : $rawCash,
        ];

        if (is_array($request->input('payments')) && count($request->input('payments')) > 0) {
            $normPayments = [];
            $sumPayments = 0.0;
            foreach ($request->input('payments') as $ln) {
                $pAmt = $normCurrencyStr($ln['amount'] ?? 0);
                $pCash = isset($ln['cash_received']) && $ln['cash_received'] !== '' && $ln['cash_received'] !== null
                    ? $normCurrencyStr($ln['cash_received'])
                    : null;
                $sumPayments += (float) $pAmt;
                $normPayments[] = [
                    'method' => $ln['method'] ?? 'cash',
                    'amount' => $pAmt,
                    'cash_received' => $pCash === '' ? null : $pCash,
                    'reference' => $ln['reference'] ?? null,
                ];
            }
            $mergeData['payments'] = $normPayments;
            if ($rawAmount === null || $rawAmount === '' || (float) $rawAmount <= 0) {
                $mergeData['amount'] = round($sumPayments, 2);
            }
            if (! $request->filled('method')) {
                $firstM = strtolower((string) ($normPayments[0]['method'] ?? 'cash'));
                $mergeData['method'] = in_array($firstM, ['nequi', 'daviplata'], true) ? 'transfer' : $firstM;
            }
        }

        $request->merge($mergeData);

        $validated = $request->validate([
            'sale_ids' => ['required', 'array', 'min:1'],
            'sale_ids.*' => ['integer', 'exists:sales,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
            'method' => ['required', 'in:cash,card,transfer,nequi,daviplata,other'],
            'cash_received' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
            'payments' => ['nullable', 'array', 'min:1', 'max:5'],
            'payments.*.method' => ['required_with:payments', 'in:cash,card,transfer,nequi,daviplata,other'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'payments.*.cash_received' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'payments.*.reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $result = $this->creditService->registerBulkPayment($validated['sale_ids'], $validated, auth()->user());
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $paymentIds = collect($result['payments'])->pluck('id')->implode(',');
        $receiptUrl = route('credit.receipt', ['payment_ids' => $paymentIds]);
        $amountFmt = number_format($result['total_applied'], 0, ',', '.');
        $count = count($result['payments']);
        $message = "Recaudo por \${$amountFmt} aplicado a {$count} factura(s) correctamente.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'total_applied' => $result['total_applied'],
                'total_pending_after' => $result['total_pending_after'],
                'payment_ids' => $paymentIds,
                'receipt_url' => $receiptUrl,
            ]);
        }

        return back()->with('success', $message)->with('credit_receipt_url', $receiptUrl);
    }

    /**
     * Comprobante imprimible / compartible de cobro de deudas (simple o múltiple).
     */
    public function receipt(Request $request): View
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $request->query('payment_ids', $request->query('payment_id', '')))))));
        abort_if(empty($ids), 404, 'Comprobante de cartera no encontrado.');

        $payments = CustomerCreditPayment::with([
            'customer',
            'user',
            'sale.details.product',
            'sale.details.options',
            'sale.details.additions.addition',
        ])->whereIn('id', $ids)->orderBy('id')->get();

        abort_if($payments->isEmpty(), 404, 'Comprobante de cartera no encontrado.');

        return view('customers.credit.receipt', [
            'payments' => $payments,
            'customer' => $payments->first()->customer,
            'totalPaid' => (float) $payments->sum('amount'),
            'receiptNumber' => 'REC-CAR-' . str_pad((string) $payments->first()->id, 6, '0', STR_PAD_LEFT),
        ]);
    }
}
