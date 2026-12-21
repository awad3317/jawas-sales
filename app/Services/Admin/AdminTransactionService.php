<?php

namespace App\Services\Admin;

use App\Http\Resources\Distributor\InvoiceItemResource;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\CurrencyExchangeService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AdminTransactionService
{
    public function __construct(public ?CurrencyExchangeService $exchangeService = null) {}

    /**
     * Return latest N invoices with full items for offline snapshot bootstrap & Bell notifications.
     *
     * @return list<array<string, mixed>>
     */
    public function getBootstrapInvoices(int $limit = 40): array
    {
        $now = now('Asia/Aden');

        $invoices = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $invoices->map(fn (Invoice $invoice): array => $this->formatInvoiceItem($invoice, $now))->values()->all();
    }

    /**
     * Return latest N payments (including office payments) for offline snapshot bootstrap.
     *
     * @return list<array<string, mixed>>
     */
    public function getBootstrapPayments(int $limit = 40): array
    {
        $now = now('Asia/Aden');

        $payments = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number',
            ])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $payments->map(fn (Payment $payment): array => $this->formatPaymentItem($payment, $now))->values()->all();
    }

    /**
     * Query invoices archive with server-side filters, summary totals, and pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listInvoices(array $filters = []): array
    {
        $query = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ]);

        if (isset($filters['distributor_id']) && is_numeric($filters['distributor_id']) && (int) $filters['distributor_id'] > 0) {
            $query->where('distributor_id', (int) $filters['distributor_id']);
        }

        if (isset($filters['region_id']) && is_numeric($filters['region_id']) && (int) $filters['region_id'] > 0) {
            $regionId = (int) $filters['region_id'];
            $query->whereHas('customer', fn ($q) => $q->where('region_id', $regionId));
        }

        $paymentType = isset($filters['payment_type']) ? strtolower(trim((string) $filters['payment_type'])) : '';
        if (in_array($paymentType, ['cash', 'partial', 'credit'], true)) {
            $query->where('payment_type', $paymentType);
        }

        if (! empty($filters['currency_code']) && is_string($filters['currency_code'])) {
            $query->where('currency_code', strtoupper(trim($filters['currency_code'])));
        }

        if (isset($filters['reprinted_only']) && filter_var($filters['reprinted_only'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('print_count', '>', 1);
        }

        $appTimezone = (string) config('app.timezone', 'Asia/Aden');
        if (! empty($filters['date_from']) && is_string($filters['date_from'])) {
            $from = Carbon::parse($filters['date_from'], 'Asia/Aden')->startOfDay()->setTimezone($appTimezone);
            $query->where('created_at', '>=', $from);
        }
        if (! empty($filters['date_to']) && is_string($filters['date_to'])) {
            $to = Carbon::parse($filters['date_to'], 'Asia/Aden')->endOfDay()->setTimezone($appTimezone);
            $query->where('created_at', '<=', $to);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $escaped = addcslashes($this->toWesternDigits($search), '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('invoice_number', 'like', "%{$escaped}%")
                    ->orWhere('offline_reference', 'like', "%{$escaped}%")
                    ->orWhereHas('customer', function ($custQ) use ($escaped): void {
                        $custQ->where('name', 'like', "%{$escaped}%")
                            ->orWhere('phone', 'like', "%{$escaped}%")
                            ->orWhere('address', 'like', "%{$escaped}%");
                    });
            });
        }

        $summaryRow = (clone $query)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(grand_total_base), 0) as total_sales, COALESCE(SUM(paid_amount_base), 0) as total_paid, COALESCE(SUM(remaining_credit_base), 0) as total_credit')
            ->first();

        $invoiceCurrRows = (clone $query)
            ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_sales, COALESCE(SUM(paid_amount_original), 0) as total_paid, COALESCE(SUM(CASE WHEN grand_total_original > paid_amount_original THEN grand_total_original - paid_amount_original ELSE 0 END), 0) as total_credit")
            ->groupBy('curr')
            ->get();

        $salesByCurrencyMap = [];
        $paidByCurrencyMap = [];
        $creditByCurrencyMap = [];
        foreach ($invoiceCurrRows as $iRow) {
            $cCode = (string) $iRow->curr;
            $salesByCurrencyMap[$cCode] = (float) $iRow->total_sales;
            $paidByCurrencyMap[$cCode] = (float) $iRow->total_paid;
            $creditByCurrencyMap[$cCode] = (float) $iRow->total_credit;
        }

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 40;

        $paginator = $query->orderByDesc('id')->paginate($perPage);
        $now = now('Asia/Aden');

        return [
            'items' => $paginator->getCollection()->map(fn (Invoice $inv): array => $this->formatInvoiceItem($inv, $now))->values()->all(),
            'summary' => [
                'count' => (int) ($summaryRow?->cnt ?? 0),
                'total_sales_yer' => round((float) ($summaryRow?->total_sales ?? 0), 2),
                'total_paid_yer' => round((float) ($summaryRow?->total_paid ?? 0), 2),
                'total_credit_yer' => round((float) ($summaryRow?->total_credit ?? 0), 2),
                'sales_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($salesByCurrencyMap),
                'paid_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($paidByCurrencyMap),
                'credit_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($creditByCurrencyMap),
            ],
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    /**
     * Load complete invoice detail for admin preview and printing.
     *
     * @return array<string, mixed>
     */
    public function getInvoiceDetail(Invoice $invoice): array
    {
        $invoice->loadMissing([
            'customer:id,name,phone,region_id,address,current_balance',
            'customer.region:id,name',
            'customerAccount:id,customer_id,currency_code',
            'distributor:id,name,phone',
            'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
        ]);

        return $this->formatInvoiceItem($invoice, now('Asia/Aden'));
    }

    /**
     * Query payments archive (including office payments) with filters, summary totals, and pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listPayments(array $filters = []): array
    {
        $query = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number',
            ]);

        if (isset($filters['distributor_id']) && $filters['distributor_id'] !== '') {
            if ($filters['distributor_id'] === 'office') {
                $query->whereNull('distributor_id');
            } elseif (is_numeric($filters['distributor_id']) && (int) $filters['distributor_id'] > 0) {
                $query->where('distributor_id', (int) $filters['distributor_id']);
            }
        }

        if (isset($filters['region_id']) && is_numeric($filters['region_id']) && (int) $filters['region_id'] > 0) {
            $regionId = (int) $filters['region_id'];
            $query->whereHas('customer', fn ($q) => $q->where('region_id', $regionId));
        }

        if (! empty($filters['currency_code']) && is_string($filters['currency_code'])) {
            $query->where('currency_code', strtoupper(trim($filters['currency_code'])));
        }

        if (isset($filters['reprinted_only']) && filter_var($filters['reprinted_only'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('print_count', '>', 1);
        }

        $appTimezone = (string) config('app.timezone', 'Asia/Aden');
        if (! empty($filters['date_from']) && is_string($filters['date_from'])) {
            $from = Carbon::parse($filters['date_from'], 'Asia/Aden')->startOfDay()->setTimezone($appTimezone);
            $query->where('created_at', '>=', $from);
        }
        if (! empty($filters['date_to']) && is_string($filters['date_to'])) {
            $to = Carbon::parse($filters['date_to'], 'Asia/Aden')->endOfDay()->setTimezone($appTimezone);
            $query->where('created_at', '<=', $to);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $escaped = addcslashes($this->toWesternDigits($search), '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('receipt_number', 'like', "%{$escaped}%")
                    ->orWhere('offline_reference', 'like', "%{$escaped}%")
                    ->orWhereHas('customer', function ($custQ) use ($escaped): void {
                        $custQ->where('name', 'like', "%{$escaped}%")
                            ->orWhere('phone', 'like', "%{$escaped}%")
                            ->orWhere('address', 'like', "%{$escaped}%");
                    });
            });
        }

        $summaryRow = (clone $query)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount_base), 0) as total_yer')
            ->first();

        $currencyRows = (clone $query)
            ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as currency_code, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_original, COALESCE(SUM(amount_base), 0) as total_yer, COUNT(*) as cnt")
            ->groupByRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END")
            ->get();

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 40;

        $paginator = $query->orderByDesc('id')->paginate($perPage);
        $now = now('Asia/Aden');

        return [
            'items' => $paginator->getCollection()->map(fn (Payment $pay): array => $this->formatPaymentItem($pay, $now))->values()->all(),
            'summary' => [
                'count' => (int) ($summaryRow?->cnt ?? 0),
                'total_amount_yer' => round((float) ($summaryRow?->total_yer ?? 0), 2),
                'by_currency' => $currencyRows->map(static fn ($row): array => [
                    'currency_code' => (string) $row->currency_code,
                    'total_original' => round((float) $row->total_original, 2),
                    'total_yer' => round((float) $row->total_yer, 2),
                    'count' => (int) $row->cnt,
                ])->values()->all(),
            ],
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    /**
     * Load complete payment receipt detail for preview and printing.
     *
     * @return array<string, mixed>
     */
    public function getPaymentDetail(Payment $payment): array
    {
        $payment->loadMissing([
            'customer:id,name,phone,region_id,address,current_balance',
            'customer.region:id,name',
            'distributor:id,name',
            'currency:code,name_ar,symbol',
            'invoice:id,invoice_number',
        ]);

        return $this->formatPaymentItem($payment, now('Asia/Aden'));
    }

    /**
     * Canonical invoice array shape shared across bootstrap Bell dropdown, archive list, and detail modal.
     *
     * @return array<string, mixed>
     */
    public function formatInvoiceItem(Invoice $invoice, ?CarbonInterface $now = null): array
    {
        $now = $now ?? now('Asia/Aden');
        $grandOrig = round((float) $invoice->grand_total_original, 2);
        $paidOrig = round((float) $invoice->paid_amount_original, 2);
        $remainingOrig = round(max(0.0, $grandOrig - $paidOrig), 2);

        $totalAmount = round((float) $invoice->grand_total_base, 2);
        $paidAmount = round((float) $invoice->paid_amount_base, 2);
        $remainingAmount = round(max(0.0, $totalAmount - $paidAmount), 2);
        $paymentType = $remainingOrig <= 0.0
            ? 'cash'
            : ($paidOrig > 0.0 ? 'partial' : 'credit');

        $issuedAt = ($invoice->device_created_at ?? $invoice->created_at ?? $now)
            ->copy()
            ->setTimezone('Asia/Aden')
            ->toIso8601String();

        $items = $invoice->items->map(static function ($item): array {
            $resolved = (new InvoiceItemResource($item))->resolve();

            return [
                'id' => (int) ($resolved['id'] ?? $item->id),
                'product_name' => (string) ($resolved['product_name'] ?? "صنف #{$item->product_id}"),
                'cartons_qty' => (int) ($resolved['cartons_qty'] ?? 0),
                'small_units_qty' => (int) ($resolved['small_units_qty'] ?? 0),
                'small_unit_name' => (string) ($resolved['small_unit_name'] ?? 'حبة'),
                'large_unit_name' => (string) ($resolved['major_unit_name'] ?? $resolved['large_unit_name'] ?? 'كرتون'),
                'major_unit_name' => (string) ($resolved['major_unit_name'] ?? $resolved['large_unit_name'] ?? 'كرتون'),
                'units_per_carton' => (int) ($resolved['units_per_carton'] ?? 1),
                'is_carton_only' => (bool) ($resolved['is_carton_only'] ?? ((int) ($resolved['units_per_carton'] ?? 1) === 1)),
                'carton_price' => round((float) ($resolved['carton_price'] ?? 0), 2),
                'small_unit_price' => round((float) ($resolved['small_unit_price'] ?? 0), 2),
                'is_clearance' => (bool) ($resolved['is_clearance'] ?? false),
                'discount_amount' => round((float) ($resolved['discount_amount_base'] ?? 0), 2),
                'line_total' => round((float) ($resolved['line_total_base'] ?? $item->line_total_base ?? 0.0), 2),
            ];
        })->values()->all();

        $rawNotes = $invoice->getAttribute('notes');

        return [
            'id' => (int) $invoice->id,
            'invoice_number' => (string) $invoice->invoice_number,
            'offline_reference' => $invoice->offline_reference !== null ? (string) $invoice->offline_reference : null,
            'distributor_id' => (int) $invoice->distributor_id,
            'distributor_name' => $invoice->distributor?->name ?? 'موزع غير معروف',
            'customer_id' => (int) $invoice->customer_id,
            'customer_name' => $invoice->customer?->name ?? 'بقالة غير معروفة',
            'customer_phone_local' => Customer::formatLocalPhone($invoice->customer?->phone),
            'customer_address' => $invoice->customer?->address,
            'region_id' => $invoice->customer?->region_id !== null ? (int) $invoice->customer->region_id : null,
            'region_name' => $invoice->customer?->region?->name,
            'settlement_cycle_id' => (int) $invoice->settlement_cycle_id,
            'customer_account_id' => $invoice->customer_account_id !== null ? (int) $invoice->customer_account_id : null,
            'account_currency_code' => $invoice->relationLoaded('customerAccount') ? $invoice->customerAccount?->currency_code : null,
            'checkout_group_uuid' => $invoice->checkout_group_uuid,
            'currency_code' => (string) ($invoice->currency_code ?: 'YER'),
            'exchange_rate' => round((float) $invoice->exchange_rate, 4),
            'subtotal_base' => round((float) $invoice->subtotal_base, 2),
            'discount_total_base' => round((float) $invoice->discount_total_base, 2),
            'grand_total_original' => $grandOrig,
            'paid_amount_original' => $paidOrig,
            'remaining_amount_original' => $remainingOrig,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_type' => $paymentType,
            'notes' => $rawNotes !== null ? (string) $rawNotes : null,
            'print_count' => (int) ($invoice->print_count ?? 0),
            'reprint_count' => (int) ($invoice->reprint_count ?? 0),
            'issued_at' => $issuedAt,
            'items_count' => count($items),
            'items' => $items,
        ];
    }

    /**
     * Canonical payment receipt array shape (supporting both distributor and direct office receipts).
     *
     * @return array<string, mixed>
     */
    public function formatPaymentItem(Payment $payment, ?CarbonInterface $now = null): array
    {
        $now = $now ?? now('Asia/Aden');
        $isOffice = $payment->distributor_id === null;
        $paidAt = ($payment->device_created_at ?? $payment->created_at ?? $now)
            ->copy()
            ->setTimezone('Asia/Aden')
            ->toIso8601String();

        return [
            'id' => (int) $payment->id,
            'receipt_number' => (string) $payment->receipt_number,
            'offline_reference' => $payment->offline_reference !== null ? (string) $payment->offline_reference : null,
            'is_office_payment' => $isOffice,
            'distributor_id' => $payment->distributor_id !== null ? (int) $payment->distributor_id : null,
            'distributor_name' => $isOffice
                ? 'الإدارة (مباشر)'
                : ($payment->distributor?->name ?? 'موزع غير معروف'),
            'customer_id' => (int) $payment->customer_id,
            'customer_name' => $payment->customer?->name ?? 'بقالة غير معروفة',
            'customer_phone_local' => Customer::formatLocalPhone($payment->customer?->phone),
            'region_id' => $payment->customer?->region_id !== null ? (int) $payment->customer->region_id : null,
            'region_name' => $payment->customer?->region?->name,
            'settlement_cycle_id' => $payment->settlement_cycle_id !== null ? (int) $payment->settlement_cycle_id : null,
            'customer_account_id' => $payment->customer_account_id !== null ? (int) $payment->customer_account_id : null,
            'account_currency_code' => $payment->relationLoaded('customerAccount') ? $payment->customerAccount?->currency_code : null,
            'invoice_id' => $payment->invoice_id !== null ? (int) $payment->invoice_id : null,
            'invoice_number' => $payment->invoice?->invoice_number,
            'amount' => round((float) $payment->amount_original, 2),
            'paid_amount' => round((float) ($payment->paid_amount ?? $payment->amount_original), 2),
            'currency_code' => (string) ($payment->currency_code ?: 'YER'),
            'paid_currency_code' => (string) ($payment->paid_amount !== null && $payment->paid_currency_code ? $payment->paid_currency_code : ($payment->currency_code ?: 'YER')),
            'currency_symbol' => $payment->currency?->symbol ?? 'ر.ي',
            'exchange_rate' => round((float) $payment->exchange_rate, 4),
            'amount_yer' => round((float) $payment->amount_base, 2),
            'account_amount' => round((float) ($payment->account_amount ?? $payment->amount_base), 2),
            'receipt_summary' => ($this->exchangeService ?? app(CurrencyExchangeService::class))->formatReceiptNote($payment),
            'print_count' => (int) ($payment->print_count ?? 0),
            'notes' => $payment->note,
            'paid_at' => $paidAt,
        ];
    }

    private function toWesternDigits(string $input): string
    {
        return str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $input
        );
    }
}
