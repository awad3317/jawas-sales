<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\CustodyResource;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\CustodyItem;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Services\ImageStorageService;
use App\Support\CurrencyMath;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class CustodyService
{
    public const DUPLICATE_INVOICE_MESSAGE = 'رقم الفاتورة الورقية مسجّل مسبقاً في النظام.';

    public function __construct(public ImageStorageService $imageStorageService) {}

    /**
     * Return all custodies for the authenticated distributor, latest first, with items & product details.
     *
     * @return Collection<int, Custody>
     */
    public function listDistributorCustodies(User $distributor): Collection
    {
        return Custody::query()
            ->where('distributor_id', $distributor->id)
            ->with(['items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,currency_code'])
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Receive and lock a new custody atomically with invoice-number normalization, mixed-unit math, van stock updates, and audit logging.
     *
     * @param  array{
     *     client_uuid: string,
     *     paper_invoice_number: string,
     *     paper_invoice_total: float|int|string,
     *     device_created_at: string,
     *     paper_photo_base64?: ?string,
     *     items: list<array{product_id: int|string, cartons_qty?: int|string|null, small_units_qty?: int|string|null}>
     * }  $data
     * @return array{
     *     success: bool,
     *     status: int,
     *     message: string,
     *     resource?: CustodyResource,
     *     validation_errors?: array<string, list<string>>
     * }
     */
    public function receiveCustody(User $distributor, array $data, ?UploadedFile $paperPhoto = null): array
    {
        $clientUuid = trim((string) $data['client_uuid']);
        $normalizedInvoiceNumber = Custody::normalizePaperInvoiceNumber((string) ($data['paper_invoice_number'] ?? ''));

        // 1. Idempotency Check FIRST (by client_uuid)
        $existing = Custody::query()
            ->where('client_uuid', $clientUuid)
            ->with(['items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,currency_code'])
            ->first();

        if ($existing !== null) {
            if ((int) $existing->distributor_id !== (int) $distributor->id) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'المعرف المحلي للعهدة مستخدم مسبقاً.',
                    'validation_errors' => [
                        'client_uuid' => ['المعرف المحلي للعهدة مستخدم مسبقاً.'],
                    ],
                ];
            }

            $vanStocks = $this->loadDistributorVanStocks($distributor->id);

            return [
                'success' => true,
                'status' => 200,
                'message' => 'العهدة مسجلة مسبقاً.',
                'resource' => (new CustodyResource($existing))->withVanStocks($vanStocks),
            ];
        }

        // 2. Global Paper Invoice Number Uniqueness Guard (after client_uuid idempotency check)
        if ($normalizedInvoiceNumber === '') {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'رقم الفاتورة الورقية مطلوب.',
                'validation_errors' => [
                    'paper_invoice_number' => ['رقم الفاتورة الورقية مطلوب.'],
                ],
            ];
        }

        if (Custody::query()->where('paper_invoice_number', $normalizedInvoiceNumber)->exists()) {
            return [
                'success' => false,
                'status' => 422,
                'message' => self::DUPLICATE_INVOICE_MESSAGE,
                'validation_errors' => [
                    'paper_invoice_number' => [self::DUPLICATE_INVOICE_MESSAGE],
                ],
            ];
        }

        // 3. Defensive Mixed-Unit Quantity Guard (cartons_qty + small_units_qty >= 1)
        foreach ($data['items'] as $index => $item) {
            $cartonsQty = (int) ($item['cartons_qty'] ?? 0);
            $smallUnitsQty = (int) ($item['small_units_qty'] ?? 0);

            if ($cartonsQty < 0 || $smallUnitsQty < 0 || ($cartonsQty + $smallUnitsQty) < 1) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'بيانات الإدخال غير صالحة.',
                    'validation_errors' => [
                        "items.{$index}" => ['يجب إدخال كمية أكبر من صفر (كرتون أو وحدة صغرى) لهذا الصنف.'],
                    ],
                ];
            }
        }

        // 4. Open Settlement Cycle Guard
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if ($cycle === null) {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'لا توجد دورة تصفية مفتوحة للموزع حالياً.',
                'validation_errors' => [
                    'settlement_cycle_id' => ['لا توجد دورة تصفية مفتوحة للموزع حالياً.'],
                ],
            ];
        }

        // 4b. Carton-Only Guard (reject small_units_qty > 0 before touching disk)
        $requestedProductIds = array_values(array_unique(array_map(
            static fn (array $item): int => (int) ($item['product_id'] ?? 0),
            $data['items']
        )));
        $preloadedProducts = Product::query()
            ->whereIn('id', $requestedProductIds)
            ->where('is_active', true)
            ->get(['id', 'name', 'units_per_carton', 'is_carton_only', 'currency_code'])
            ->keyBy('id');

        foreach ($data['items'] as $index => $item) {
            /** @var Product|null $checkedProduct */
            $checkedProduct = $preloadedProducts->get((int) ($item['product_id'] ?? 0));
            if ($checkedProduct === null) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'الصنف المحدد غير موجود أو غير نشط.',
                    'validation_errors' => [
                        "items.{$index}.product_id" => ['الصنف المحدد غير موجود أو غير نشط.'],
                    ],
                ];
            }

            $smallUnitsQty = (int) ($item['small_units_qty'] ?? 0);
            if ($checkedProduct->isCartonOnly() && $smallUnitsQty > 0) {
                $msg = "المنتج ({$checkedProduct->name}) يُباع بالكرتون فقط ولا يقبل إدخال وحدات صغرى.";

                return [
                    'success' => false,
                    'status' => 422,
                    'message' => $msg,
                    'validation_errors' => [
                        "items.{$index}.small_units_qty" => [$msg],
                    ],
                ];
            }
        }

        // 5. Store Paper Invoice Image (Multipart UploadedFile or Base64)
        try {
            $storedPhotoPath = $paperPhoto !== null
                ? $this->imageStorageService->storeUploadedFile($paperPhoto, 'custodies')
                : $this->imageStorageService->storeBase64Image((string) ($data['paper_photo_base64'] ?? ''), 'custodies');
        } catch (InvalidArgumentException $e) {
            $errorField = $paperPhoto !== null ? 'paper_photo' : 'paper_photo_base64';

            return [
                'success' => false,
                'status' => 422,
                'message' => $e->getMessage(),
                'validation_errors' => [
                    $errorField => [$e->getMessage()],
                ],
            ];
        }

        // 6. Atomic DB Transaction (Deletes stored image on rollback so no orphan files remain)
        try {
            $custody = DB::transaction(function () use (
                $distributor,
                $cycle,
                $data,
                $clientUuid,
                $normalizedInvoiceNumber,
                $storedPhotoPath
            ): Custody {
                $sortedItems = $data['items'];
                usort(
                    $sortedItems,
                    fn (array $a, array $b): int => ((int) $a['product_id']) <=> ((int) $b['product_id'])
                );

                $productIds = array_map(
                    fn (array $item): int => (int) $item['product_id'],
                    $sortedItems
                );

                /** @var Collection<int, Product> $products */
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id');

                $productCurrencies = $products
                    ->map(static fn (Product $p): string => strtoupper((string) ($p->currency_code ?: CurrencyMath::BASE_CURRENCY)))
                    ->unique()
                    ->values();
                $explicitCurrency = isset($data['currency_code']) && is_string($data['currency_code']) && trim($data['currency_code']) !== ''
                    ? strtoupper(trim($data['currency_code']))
                    : null;
                $custodyCurrency = in_array($explicitCurrency, ['SAR', 'YER'], true)
                    ? $explicitCurrency
                    : ($productCurrencies->count() === 1 && $productCurrencies->first() === 'YER' ? 'YER' : CurrencyMath::BASE_CURRENCY);

                $yerCurrency = Currency::query()->where('code', 'YER')->first();
                $yerRate = max(0.0001, (float) ($yerCurrency?->exchange_rate ?? 530.0));
                $yerRateMode = $yerCurrency?->resolvedRateMode() ?? CurrencyMath::MODE_UNITS_PER_SAR;

                $calculatedTotal = 0.0;
                $preparedLines = [];

                foreach ($sortedItems as $item) {
                    $productId = (int) $item['product_id'];
                    /** @var Product $product */
                    $product = $products->get($productId);
                    $productCurrency = strtoupper((string) ($product->currency_code ?: CurrencyMath::BASE_CURRENCY));

                    $cartonsQty = (int) ($item['cartons_qty'] ?? 0);
                    $smallUnitsQty = (int) ($item['small_units_qty'] ?? 0);
                    $baseUnitsQty = ($cartonsQty * (int) $product->units_per_carton) + $smallUnitsQty;

                    $rawCartonPrice = (float) $product->carton_price;
                    $rawSmallPrice = (float) $product->small_unit_price;

                    if ($productCurrency === $custodyCurrency) {
                        $cartonPrice = round($rawCartonPrice, 2);
                        $smallUnitPrice = round($rawSmallPrice, 2);
                    } elseif ($productCurrency === 'SAR' && $custodyCurrency === 'YER') {
                        $cartonPrice = CurrencyMath::fromSar($rawCartonPrice, 'YER', $yerRate, $yerRateMode, false);
                        $smallUnitPrice = CurrencyMath::fromSar($rawSmallPrice, 'YER', $yerRate, $yerRateMode, false);
                    } else {
                        $cartonPrice = CurrencyMath::toSar($rawCartonPrice, 'YER', $yerRate, $yerRateMode);
                        $smallUnitPrice = CurrencyMath::toSar($rawSmallPrice, 'YER', $yerRate, $yerRateMode);
                    }

                    $lineTotal = round(($cartonsQty * $cartonPrice) + ($smallUnitsQty * $smallUnitPrice), 2);
                    $calculatedTotal = round($calculatedTotal + $lineTotal, 2);

                    $preparedLines[] = [
                        'product' => $product,
                        'currency_code' => $custodyCurrency,
                        'cartons_qty' => $cartonsQty,
                        'small_units_qty' => $smallUnitsQty,
                        'base_units_qty' => $baseUnitsQty,
                        'carton_price_snapshot' => number_format($cartonPrice, 2, '.', ''),
                        'small_unit_price_snapshot' => number_format($smallUnitPrice, 2, '.', ''),
                        'line_total' => number_format($lineTotal, 2, '.', ''),
                    ];
                }

                $paperTotal = round((float) $data['paper_invoice_total'], 2);
                $isMatched = abs($calculatedTotal - $paperTotal) < 0.01;
                $deviceCreatedAt = $this->parseDeviceTimestamp(
                    isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
                );
                $now = now('Asia/Aden');

                $custody = Custody::query()->create([
                    'client_uuid' => $clientUuid,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'paper_invoice_number' => $normalizedInvoiceNumber,
                    'currency_code' => $custodyCurrency,
                    'paper_invoice_total' => number_format($paperTotal, 2, '.', ''),
                    'calculated_total' => number_format($calculatedTotal, 2, '.', ''),
                    'is_matched' => $isMatched,
                    'paper_photo_path' => $storedPhotoPath,
                    'is_locked' => true,
                    'device_created_at' => $deviceCreatedAt,
                    'synced_at' => $now,
                ]);

                foreach ($preparedLines as $line) {
                    /** @var Product $product */
                    $product = $line['product'];
                    $baseUnitsQty = $line['base_units_qty'];

                    CustodyItem::query()->create([
                        'custody_id' => $custody->id,
                        'product_id' => $product->id,
                        'currency_code' => $line['currency_code'],
                        'cartons_qty' => $line['cartons_qty'],
                        'small_units_qty' => $line['small_units_qty'],
                        'base_units_qty' => $baseUnitsQty,
                        'carton_price_snapshot' => $line['carton_price_snapshot'],
                        'small_unit_price_snapshot' => $line['small_unit_price_snapshot'],
                        'line_total' => $line['line_total'],
                    ]);

                    $vanStock = VanStock::query()
                        ->where('distributor_id', $distributor->id)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    if ($vanStock === null) {
                        $vanStock = VanStock::query()->create([
                            'distributor_id' => $distributor->id,
                            'product_id' => $product->id,
                            'quantity_base_units' => $baseUnitsQty,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $vanStock->update([
                            'quantity_base_units' => (int) $vanStock->quantity_base_units + $baseUnitsQty,
                            'updated_at' => $now,
                        ]);
                    }

                    StockMovement::query()->create([
                        'distributor_id' => $distributor->id,
                        'product_id' => $product->id,
                        'settlement_cycle_id' => $cycle->id,
                        'movement_type' => 'custody_in',
                        'reference_type' => 'custody',
                        'reference_id' => $custody->id,
                        'quantity_change' => $baseUnitsQty,
                        'balance_after' => (int) $vanStock->quantity_base_units,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                if (! $isMatched) {
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'custody_mismatch',
                        'entity_type' => 'Custody',
                        'entity_id' => $custody->id,
                        'old_values' => null,
                        'new_values' => [
                            'paper_invoice_number' => $custody->paper_invoice_number,
                            'currency_code' => $custodyCurrency,
                            'paper_invoice_total' => number_format($paperTotal, 2, '.', ''),
                            'calculated_total' => number_format($calculatedTotal, 2, '.', ''),
                            'variance' => number_format($calculatedTotal - $paperTotal, 2, '.', ''),
                        ],
                        'is_red_flag' => true,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                return $custody;
            });
        } catch (UniqueConstraintViolationException) {
            $this->imageStorageService->delete($storedPhotoPath);

            // Race-condition fallback: check if a concurrent retry with the same client_uuid succeeded first
            $concurrentExisting = Custody::query()
                ->where('client_uuid', $clientUuid)
                ->where('distributor_id', $distributor->id)
                ->with(['items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only'])
                ->first();

            if ($concurrentExisting !== null) {
                $vanStocks = $this->loadDistributorVanStocks($distributor->id);

                return [
                    'success' => true,
                    'status' => 200,
                    'message' => 'العهدة مسجلة مسبقاً.',
                    'resource' => (new CustodyResource($concurrentExisting))->withVanStocks($vanStocks),
                ];
            }

            return [
                'success' => false,
                'status' => 422,
                'message' => self::DUPLICATE_INVOICE_MESSAGE,
                'validation_errors' => [
                    'paper_invoice_number' => [self::DUPLICATE_INVOICE_MESSAGE],
                ],
            ];
        } catch (Throwable $e) {
            $this->imageStorageService->delete($storedPhotoPath);

            throw $e;
        }

        $custody->load(['items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only']);
        $vanStocks = $this->loadDistributorVanStocks($distributor->id);

        return [
            'success' => true,
            'status' => 201,
            'message' => 'تم اعتماد وقفل العهدة بنجاح.',
            'resource' => (new CustodyResource($custody))->withVanStocks($vanStocks),
        ];
    }

    /**
     * Load updated van stocks for the distributor with product unit metadata.
     *
     * @return Collection<int, VanStock>
     */
    private function loadDistributorVanStocks(int $distributorId): Collection
    {
        return VanStock::query()
            ->select(['id', 'distributor_id', 'product_id', 'quantity_base_units', 'updated_at'])
            ->where('distributor_id', $distributorId)
            ->with(['product:id,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only'])
            ->orderBy('product_id')
            ->get();
    }

    private function parseDeviceTimestamp(?string $value): Carbon
    {
        if (blank($value)) {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTimezone = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTimezone
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
