<?php

namespace App\Services;

use App\Http\Resources\Distributor\LedgerEntryResource;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class StatementService
{
    /**
     * Build a customer's account statement with period totals and paginated chronological ledger entries (zero N+1 queries).
     *
     * @param  array{from_date?: mixed, to_date?: mixed, type?: mixed, per_page?: mixed, page?: mixed}  $filters
     * @return array<string, mixed>
     */
    public function getCustomerStatement(Customer $customer, array $filters = []): array
    {
        $customer->loadMissing(['region:id,name']);

        $baseQuery = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id);

        if (! empty($filters['from_date']) && is_string($filters['from_date'])) {
            $from = Carbon::parse($filters['from_date'], 'Asia/Aden')->startOfDay();
            $baseQuery->where('created_at', '>=', $from);
        }

        if (! empty($filters['to_date']) && is_string($filters['to_date'])) {
            $to = Carbon::parse($filters['to_date'], 'Asia/Aden')->endOfDay();
            $baseQuery->where('created_at', '<=', $to);
        }

        if (! empty($filters['type']) && is_string($filters['type'])) {
            $type = strtolower(trim($filters['type']));
            if (in_array($type, ['invoice', 'payment', 'adjustment'], true)) {
                $baseQuery->where('entry_type', $type);
            } elseif ($type === 'debit') {
                $baseQuery->where('debit', '>', 0);
            } elseif ($type === 'credit') {
                $baseQuery->where('credit', '>', 0);
            }
        }

        $totalDebit = number_format((float) (clone $baseQuery)->sum('debit'), 2, '.', '');
        $totalCredit = number_format((float) (clone $baseQuery)->sum('credit'), 2, '.', '');

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 50;

        $paginator = $baseQuery
            ->orderBy('id')
            ->paginate($perPage);

        $entries = $paginator->getCollection();

        // Batch-resolve reference numbers (invoice_number / receipt_number) in at most 2 queries (zero N+1)
        $invoiceIds = $entries
            ->where('entry_type', 'invoice')
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        $paymentIds = $entries
            ->where('entry_type', 'payment')
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        $invoiceNumbers = $invoiceIds->isNotEmpty()
            ? Invoice::query()->whereIn('id', $invoiceIds)->pluck('invoice_number', 'id')
            : collect();

        $receiptNumbers = $paymentIds->isNotEmpty()
            ? Payment::query()->whereIn('id', $paymentIds)->pluck('receipt_number', 'id')
            : collect();

        foreach ($entries as $entry) {
            $referenceNumber = match ($entry->entry_type) {
                'invoice' => $invoiceNumbers->get($entry->reference_id),
                'payment' => $receiptNumbers->get($entry->reference_id),
                default => null,
            };
            $entry->setAttribute('resolved_reference_number', $referenceNumber);
        }

        return [
            'customer' => [
                'id' => $customer->id,
                'client_uuid' => $customer->client_uuid,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'phone_local' => Customer::formatLocalPhone($customer->phone),
                'address' => $customer->address,
                'region_id' => $customer->region_id,
                'region' => $customer->region?->name,
                'current_balance' => $customer->current_balance,
                'credit_limit' => $customer->credit_limit,
            ],
            'summary' => [
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'current_balance' => $customer->current_balance,
                'entries_count' => $paginator->total(),
            ],
            'entries' => LedgerEntryResource::collection($entries)->resolve(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
