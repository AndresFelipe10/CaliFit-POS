<?php

namespace App\Services\Credit;

use App\Models\Customer;
use App\Models\CustomerCreditPayment;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CustomerCreditService
{
    /**
     * Calcula el saldo total adeudado por un cliente en compras a crédito.
     */
    public function getCustomerBalance(Customer $customer): float
    {
        $totalCredit = (float) Sale::where('customer_id', $customer->id)
            ->where('is_credit', true)
            ->where('status', 'completed')
            ->sum('total');

        $totalPaid = (float) CustomerCreditPayment::where('customer_id', $customer->id)
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed'))
            ->sum('amount');

        return round(max(0.0, $totalCredit - $totalPaid), 2);
    }

    /**
     * Normaliza líneas de pago (pago único heredado o múltiples métodos mezclados).
     *
     * @return array{lines: array<int, array{method: string, amount: float, cash_received: ?float, change_given: ?float, reference: ?string}>, total_amount: float}
     */
    protected function normalizePaymentLines(array $paymentData, ?float $maxAllowed = null): array
    {
        $rawLines = [];
        if (! empty($paymentData['payments']) && is_array($paymentData['payments'])) {
            $rawLines = $paymentData['payments'];
        } else {
            $rawLines = [[
                'method' => $paymentData['method'] ?? 'cash',
                'amount' => $paymentData['amount'] ?? 0,
                'cash_received' => $paymentData['cash_received'] ?? null,
                'reference' => $paymentData['reference'] ?? null,
            ]];
        }

        $normalized = [];
        $cashCount = 0;
        $totalAmount = 0.0;

        foreach ($rawLines as $idx => $raw) {
            $method = strtolower(trim((string) ($raw['method'] ?? 'cash')));
            $ref = isset($raw['reference']) ? trim((string) $raw['reference']) : '';
            if ($method === 'nequi') {
                $method = 'transfer';
                $ref = $ref === '' ? 'Nequi' : (stripos($ref, 'nequi') === false ? 'Nequi: ' . $ref : $ref);
            } elseif ($method === 'daviplata') {
                $method = 'transfer';
                $ref = $ref === '' ? 'Daviplata' : (stripos($ref, 'daviplata') === false ? 'Daviplata: ' . $ref : $ref);
            }

            if (! in_array($method, ['cash', 'card', 'transfer', 'other'], true)) {
                throw new InvalidArgumentException("Método de pago no válido: {$method}.");
            }

            $amount = round((float) ($raw['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new InvalidArgumentException('El monto de cada método de pago debe ser mayor a $0.');
            }

            $cashReceived = null;
            $changeGiven = null;
            if ($method === 'cash') {
                $cashCount++;
                if ($cashCount > 1) {
                    throw new InvalidArgumentException('Solo se permite una sola línea de pago en efectivo.');
                }
                $cashReceived = isset($raw['cash_received']) && (float) $raw['cash_received'] > 0
                    ? round((float) $raw['cash_received'], 2)
                    : $amount;

                if ($cashReceived < $amount) {
                    $recvFmt = number_format($cashReceived, 0, ',', '.');
                    $amtFmt = number_format($amount, 0, ',', '.');
                    throw new InvalidArgumentException("El efectivo recibido (\${$recvFmt}) no puede ser menor al monto a pagar (\${$amtFmt}).");
                }
                $changeGiven = round($cashReceived - $amount, 2);
            }

            $totalAmount = round($totalAmount + $amount, 2);
            $normalized[] = [
                'method' => $method,
                'amount' => $amount,
                'cash_received' => $cashReceived,
                'change_given' => $changeGiven,
                'reference' => $ref !== '' ? $ref : null,
            ];
        }

        if ($totalAmount <= 0) {
            throw new InvalidArgumentException('El monto del abono debe ser mayor a $0.');
        }

        if ($maxAllowed !== null && $totalAmount > round($maxAllowed, 2)) {
            $maxFmt = number_format($maxAllowed, 0, ',', '.');
            $amtFmt = number_format($totalAmount, 0, ',', '.');
            throw new InvalidArgumentException("El monto a cobrar (\${$amtFmt}) supera el saldo pendiente (\${$maxFmt}).");
        }

        return [
            'lines' => $normalized,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Registra un abono o pago total a una factura a crédito de forma atómica y bajo bloqueo pesimista.
     *
     * @param  Sale   $sale
     * @param  array  $paymentData ['amount', 'method', 'cash_received', 'reference', 'notes', 'payments']
     * @param  User   $user
     * @return CustomerCreditPayment
     *
     * @throws InvalidArgumentException
     */
    public function registerPayment(Sale $sale, array $paymentData, User $user): CustomerCreditPayment
    {
        $created = $this->registerPaymentLinesForSale($sale, $paymentData, $user);

        return $created[0];
    }

    /**
     * Registra uno o varios métodos de pago (mixto) sobre una factura a crédito en una única transacción.
     *
     * @return array<int, CustomerCreditPayment>
     */
    public function registerPaymentLinesForSale(Sale $sale, array $paymentData, User $user): array
    {
        return DB::transaction(function () use ($sale, $paymentData, $user) {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::where('id', $sale->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSale->isCredit()) {
                throw new InvalidArgumentException("La factura {$lockedSale->invoice_number} no fue liquidada bajo modalidad a crédito.");
            }

            if ($lockedSale->status !== 'completed' || $lockedSale->credit_status === 'cancelled') {
                throw new InvalidArgumentException("No se pueden recibir pagos para una factura en estado {$lockedSale->status}.");
            }

            $alreadyPaid = (float) $lockedSale->creditPayments()->sum('amount');
            $pendingBalance = round((float) $lockedSale->total - $alreadyPaid, 2);

            if ($pendingBalance <= 0.0) {
                if ($lockedSale->credit_status !== 'paid') {
                    $lockedSale->update(['credit_status' => 'paid']);
                }
                throw new InvalidArgumentException("La factura {$lockedSale->invoice_number} ya se encuentra totalmente saldada.");
            }

            $normalized = $this->normalizePaymentLines($paymentData, $pendingBalance);
            $now = now();
            $createdPayments = [];

            foreach ($normalized['lines'] as $line) {
                $creditPayment = CustomerCreditPayment::create([
                    'sale_id' => $lockedSale->id,
                    'customer_id' => $lockedSale->customer_id,
                    'user_id' => $user->id,
                    'method' => $line['method'],
                    'amount' => $line['amount'],
                    'cash_received' => $line['cash_received'],
                    'change_given' => $line['change_given'],
                    'reference' => $line['reference'] ?? ($paymentData['reference'] ?? null),
                    'notes' => $paymentData['notes'] ?? null,
                    'paid_at' => $now,
                ]);

                SalePayment::create([
                    'sale_id' => $lockedSale->id,
                    'method' => $line['method'],
                    'amount' => $line['amount'],
                    'reference' => $line['reference'] ?? ($paymentData['reference'] ?? ("Abono crédito " . $lockedSale->invoice_number)),
                    'cash_received' => $line['cash_received'],
                    'change_given' => $line['change_given'],
                ]);

                $createdPayments[] = $creditPayment->load(['sale', 'customer', 'user']);
            }

            $newTotalPaid = round($alreadyPaid + $normalized['total_amount'], 2);
            if ($newTotalPaid >= round((float) $lockedSale->total, 2)) {
                $lockedSale->update(['credit_status' => 'paid']);
            } else {
                $lockedSale->update(['credit_status' => 'pending']);
            }

            return $createdPayments;
        });
    }

    /**
     * Cobra múltiples facturas a crédito (cobro total o abono parcial distribuido en FIFO) de forma atómica.
     *
     * @param  array<int, int>  $saleIds
     * @param  array            $paymentData ['amount', 'method', 'cash_received', 'reference', 'notes']
     * @return array{payments: array<int, CustomerCreditPayment>, total_applied: float, total_pending_before: float, total_pending_after: float, cash_received: ?float, change_given: ?float}
     */
    public function registerBulkPayment(array $saleIds, array $paymentData, User $user): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $saleIds))));
        if (empty($ids)) {
            throw new InvalidArgumentException('Debes seleccionar al menos una factura pendiente para cobrar.');
        }

        return DB::transaction(function () use ($ids, $paymentData, $user) {
            /** @var Collection<int, Sale> $sales */
            $sales = Sale::whereIn('id', $ids)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($sales->isEmpty()) {
                throw new InvalidArgumentException('No se encontraron facturas válidas para cobrar.');
            }

            $customerIds = $sales->pluck('customer_id')->unique()->filter();
            if ($customerIds->count() > 1) {
                throw new InvalidArgumentException('Todas las facturas de un cobro múltiple deben pertenecer al mismo cliente.');
            }

            $pendingQueue = [];
            $totalPendingBefore = 0.0;

            foreach ($sales as $sale) {
                if (! $sale->isCredit() || $sale->status !== 'completed' || $sale->credit_status === 'cancelled') {
                    throw new InvalidArgumentException("La factura {$sale->invoice_number} no es cobrable en cartera.");
                }
                $alreadyPaid = (float) $sale->creditPayments()->sum('amount');
                $pending = round(max(0.0, (float) $sale->total - $alreadyPaid), 2);
                if ($pending > 0.0) {
                    $pendingQueue[] = ['sale' => $sale, 'pending' => $pending, 'already_paid' => $alreadyPaid];
                    $totalPendingBefore = round($totalPendingBefore + $pending, 2);
                }
            }

            if (empty($pendingQueue) || $totalPendingBefore <= 0.0) {
                throw new InvalidArgumentException('Las facturas seleccionadas ya se encuentran saldadas al 100%.');
            }

            if (! empty($paymentData['payments']) && is_array($paymentData['payments'])) {
                $normalized = $this->normalizePaymentLines($paymentData, $totalPendingBefore);
                $amountToApply = $normalized['total_amount'];
                $linesToApply = $normalized['lines'];
            } else {
                $fallbackAmount = isset($paymentData['amount']) && (float) $paymentData['amount'] > 0
                    ? round((float) $paymentData['amount'], 2)
                    : $totalPendingBefore;
                $normalized = $this->normalizePaymentLines([
                    'method' => $paymentData['method'] ?? 'cash',
                    'amount' => $fallbackAmount,
                    'cash_received' => $paymentData['cash_received'] ?? null,
                    'reference' => $paymentData['reference'] ?? null,
                ], $totalPendingBefore);
                $amountToApply = $normalized['total_amount'];
                $linesToApply = $normalized['lines'];
            }

            $cashReceivedTotal = null;
            $changeGivenTotal = null;
            foreach ($linesToApply as $ln) {
                if ($ln['method'] === 'cash') {
                    $cashReceivedTotal = $ln['cash_received'];
                    $changeGivenTotal = $ln['change_given'];
                    break;
                }
            }

            $payments = [];
            $now = now();
            $queueIdx = 0;
            $queueRemaining = isset($pendingQueue[0]) ? $pendingQueue[0]['pending'] : 0.0;

            foreach ($linesToApply as $pLine) {
                $lineRemaining = $pLine['amount'];
                $isFirstSliceForLine = true;

                while ($lineRemaining > 0.0001 && $queueIdx < count($pendingQueue)) {
                    $entry = &$pendingQueue[$queueIdx];
                    if ($queueRemaining <= 0.0001) {
                        $queueIdx++;
                        $queueRemaining = isset($pendingQueue[$queueIdx]) ? $pendingQueue[$queueIdx]['pending'] : 0.0;
                        continue;
                    }

                    /** @var Sale $targetSale */
                    $targetSale = $entry['sale'];
                    $applyHere = round(min($lineRemaining, $queueRemaining), 2);
                    if ($applyHere <= 0.0) {
                        break;
                    }

                    $sliceCashRecv = ($pLine['method'] === 'cash' && $isFirstSliceForLine) ? $pLine['cash_received'] : null;
                    $sliceChange = ($pLine['method'] === 'cash' && $isFirstSliceForLine) ? $pLine['change_given'] : null;
                    $refValue = $pLine['reference'] ?? ($paymentData['reference'] ?? null);

                    $cp = CustomerCreditPayment::create([
                        'sale_id' => $targetSale->id,
                        'customer_id' => $targetSale->customer_id,
                        'user_id' => $user->id,
                        'method' => $pLine['method'],
                        'amount' => $applyHere,
                        'cash_received' => $sliceCashRecv,
                        'change_given' => $sliceChange,
                        'reference' => $refValue,
                        'notes' => $paymentData['notes'] ?? null,
                        'paid_at' => $now,
                    ]);

                    SalePayment::create([
                        'sale_id' => $targetSale->id,
                        'method' => $pLine['method'],
                        'amount' => $applyHere,
                        'reference' => $refValue ?? ('Cobro múltiple ' . $targetSale->invoice_number),
                        'cash_received' => $sliceCashRecv,
                        'change_given' => $sliceChange,
                    ]);

                    $entry['already_paid'] = round($entry['already_paid'] + $applyHere, 2);
                    $queueRemaining = round($queueRemaining - $applyHere, 2);
                    $lineRemaining = round($lineRemaining - $applyHere, 2);
                    $isFirstSliceForLine = false;

                    $targetSale->update([
                        'credit_status' => $entry['already_paid'] >= round((float) $targetSale->total, 2) ? 'paid' : 'pending',
                    ]);

                    $payments[] = $cp->load(['sale.details.product', 'sale.details.additions.addition', 'customer', 'user']);

                    if ($queueRemaining <= 0.0001) {
                        $queueIdx++;
                        $queueRemaining = isset($pendingQueue[$queueIdx]) ? $pendingQueue[$queueIdx]['pending'] : 0.0;
                    }
                }
            }
            unset($entry);

            return [
                'payments' => $payments,
                'total_applied' => $amountToApply,
                'total_pending_before' => $totalPendingBefore,
                'total_pending_after' => round(max(0.0, $totalPendingBefore - $amountToApply), 2),
                'cash_received' => $cashReceivedTotal,
                'change_given' => $changeGivenTotal,
            ];
        });
    }

    /**
     * Retorna el historial de compras a crédito de un cliente con sus respectivos abonos.
     *
     * @return Collection<int, Sale>
     */
    public function getCustomerCreditSales(Customer $customer): Collection
    {
        return Sale::where('customer_id', $customer->id)
            ->where('is_credit', true)
            ->with(['creditPayments.user', 'details.product'])
            ->latest('created_at')
            ->get();
    }
}
