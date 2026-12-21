<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SalesReturn;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public const PREFIX_INVOICE = 'INV';

    public const PREFIX_PAYMENT = 'PAY';

    public const PREFIX_RETURN = 'RET';

    /**
     * Format distributor code padded to at least 2 digits (e.g. 4 -> D04, 12 -> D12, 105 -> D105).
     */
    public static function formatDistributorCode(int $distributorId): string
    {
        return 'D'.str_pad((string) max(0, $distributorId), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Build the deterministic distributor-scoped prefix for a given document type and date (e.g. INV-D04-261221-).
     */
    public static function buildPrefix(string $docPrefix, int $distributorId, CarbonInterface $date): string
    {
        $adenDate = $date->copy()->setTimezone('Asia/Aden')->format('ymd');

        return $docPrefix.'-'.self::formatDistributorCode($distributorId).'-'.$adenDate.'-';
    }

    /**
     * Format a full distributor-scoped document number with minimum 3-digit sequence padding.
     */
    public static function formatNumber(string $prefix, int $sequence): string
    {
        return $prefix.str_pad((string) max(1, $sequence), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Strictly validate a client-supplied document number against the authenticated distributor's exact prefix and date.
     */
    public static function isValidClientNumber(string $docPrefix, int $distributorId, ?string $candidate): bool
    {
        if ($candidate === null || $distributorId <= 0) {
            return false;
        }

        $trimmed = trim($candidate);
        if ($trimmed === '') {
            return false;
        }

        $idPattern = $distributorId < 10 ? '0?'.$distributorId : (string) $distributorId;
        $pattern = '/^'.preg_quote($docPrefix, '/').'-D'.$idPattern.'-(\d{6})-\d{3,5}$/';

        if (preg_match($pattern, $trimmed, $matches) !== 1) {
            return false;
        }

        $ymd = $matches[1];
        $year = 2000 + (int) substr($ymd, 0, 2);
        $month = (int) substr($ymd, 2, 2);
        $day = (int) substr($ymd, 4, 2);

        return checkdate($month, $day, $year);
    }

    /**
     * Resolve the authoritative invoice number inside an active transaction.
     * Preserves valid client numbers; handles multi-device collisions by assigning next free sequence
     * and saving the client-printed number in offline_reference; ignores spoofed or malformed candidates.
     *
     * @return array{number: string, offline_reference: ?string}
     */
    public static function resolveInvoiceNumber(int $distributorId, ?string $clientCandidate, CarbonInterface $now): array
    {
        return self::resolveDocumentNumber(
            Invoice::class,
            'invoice_number',
            self::PREFIX_INVOICE,
            $distributorId,
            $clientCandidate,
            $now
        );
    }

    /**
     * Resolve the authoritative payment receipt number inside an active transaction.
     *
     * @return array{number: string, offline_reference: ?string}
     */
    public static function resolvePaymentNumber(?int $distributorId, ?string $clientCandidate, CarbonInterface $now): array
    {
        if ($distributorId === null || $distributorId <= 0) {
            return [
                'number' => self::generateLegacySequential(Payment::class, 'receipt_number', 'PAY-'.$now->copy()->setTimezone('Asia/Aden')->format('Ymd').'-', 4),
                'offline_reference' => null,
            ];
        }

        return self::resolveDocumentNumber(
            Payment::class,
            'receipt_number',
            self::PREFIX_PAYMENT,
            $distributorId,
            $clientCandidate,
            $now
        );
    }

    /**
     * Resolve the authoritative sales return number inside an active transaction.
     *
     * @return array{number: string, offline_reference: ?string}
     */
    public static function resolveReturnNumber(int $distributorId, ?string $clientCandidate, CarbonInterface $now): array
    {
        return self::resolveDocumentNumber(
            SalesReturn::class,
            'return_number',
            self::PREFIX_RETURN,
            $distributorId,
            $clientCandidate,
            $now
        );
    }

    /**
     * Compute today's highest used sequence per document type for a distributor in one query (fallback when currencies table is empty).
     *
     * @return array{date: string, distributor_code: string, invoice_seq: int, payment_seq: int, return_seq: int}
     */
    public static function computeBootstrapSequences(int $distributorId, CarbonInterface $now): array
    {
        $adenNow = $now->copy()->setTimezone('Asia/Aden');
        $invPrefix = self::buildPrefix(self::PREFIX_INVOICE, $distributorId, $adenNow);
        $payPrefix = self::buildPrefix(self::PREFIX_PAYMENT, $distributorId, $adenNow);
        $retPrefix = self::buildPrefix(self::PREFIX_RETURN, $distributorId, $adenNow);

        $row = DB::selectOne(
            'SELECT '
            .'(SELECT COALESCE(MAX(CAST(SUBSTRING(inv.invoice_number, ?) AS UNSIGNED)), 0) FROM invoices inv WHERE inv.invoice_number LIKE ?) AS invoice_seq, '
            .'(SELECT COALESCE(MAX(CAST(SUBSTRING(pay.receipt_number, ?) AS UNSIGNED)), 0) FROM payments pay WHERE pay.receipt_number LIKE ?) AS payment_seq, '
            .'(SELECT COALESCE(MAX(CAST(SUBSTRING(sr.return_number, ?) AS UNSIGNED)), 0) FROM sales_returns sr WHERE sr.return_number LIKE ?) AS return_seq',
            [
                strlen($invPrefix) + 1, $invPrefix.'%',
                strlen($payPrefix) + 1, $payPrefix.'%',
                strlen($retPrefix) + 1, $retPrefix.'%',
            ]
        );

        return [
            'date' => $adenNow->format('ymd'),
            'distributor_code' => self::formatDistributorCode($distributorId),
            'invoice_seq' => (int) ($row->invoice_seq ?? 0),
            'payment_seq' => (int) ($row->payment_seq ?? 0),
            'return_seq' => (int) ($row->return_seq ?? 0),
        ];
    }

    /**
     * @param  class-string<Invoice|Payment|SalesReturn>  $modelClass
     * @return array{number: string, offline_reference: ?string}
     */
    private static function resolveDocumentNumber(
        string $modelClass,
        string $column,
        string $docPrefix,
        int $distributorId,
        ?string $clientCandidate,
        CarbonInterface $now
    ): array {
        $trimmedCandidate = is_string($clientCandidate) ? trim($clientCandidate) : null;

        if (self::isValidClientNumber($docPrefix, $distributorId, $trimmedCandidate)) {
            $exists = $modelClass::query()
                ->where($column, $trimmedCandidate)
                ->lockForUpdate()
                ->exists();

            if (! $exists) {
                return [
                    'number' => $trimmedCandidate,
                    'offline_reference' => null,
                ];
            }

            $lastDashPos = strrpos($trimmedCandidate, '-');
            $collisionPrefix = $lastDashPos !== false
                ? substr($trimmedCandidate, 0, $lastDashPos + 1)
                : self::buildPrefix($docPrefix, $distributorId, $now);

            $resolvedNumber = self::generateNextForPrefix($modelClass, $column, $collisionPrefix);

            return [
                'number' => $resolvedNumber,
                'offline_reference' => $trimmedCandidate,
            ];
        }

        $prefix = self::buildPrefix($docPrefix, $distributorId, $now);

        return [
            'number' => self::generateNextForPrefix($modelClass, $column, $prefix),
            'offline_reference' => null,
        ];
    }

    /**
     * @param  class-string<Invoice|Payment|SalesReturn>  $modelClass
     */
    public static function generateNextForPrefix(string $modelClass, string $column, string $prefix, int $minPad = 3): string
    {
        $prefixLen = strlen($prefix);

        $lastNumber = $modelClass::query()
            ->where($column, 'like', $prefix.'%')
            ->orderByRaw('CAST(SUBSTRING('.$column.', ?) AS UNSIGNED) DESC', [$prefixLen + 1])
            ->lockForUpdate()
            ->value($column);

        $nextSeq = 1;
        if (is_string($lastNumber) && str_starts_with($lastNumber, $prefix)) {
            $suffix = substr($lastNumber, $prefixLen);
            $nextSeq = (ctype_digit($suffix) ? (int) $suffix : 0) + 1;
        }

        $candidate = $prefix.str_pad((string) $nextSeq, $minPad, '0', STR_PAD_LEFT);
        while ($modelClass::query()->where($column, $candidate)->lockForUpdate()->exists()) {
            $nextSeq++;
            $candidate = $prefix.str_pad((string) $nextSeq, $minPad, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * @param  class-string<Invoice|Payment|SalesReturn>  $modelClass
     */
    private static function generateLegacySequential(string $modelClass, string $column, string $prefix, int $minPad): string
    {
        return self::generateNextForPrefix($modelClass, $column, $prefix, $minPad);
    }
}
