<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\CustodyResource;
use App\Models\AuditLog;
use App\Models\Custody;
use App\Models\CustodyItem;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Services\ImageStorageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class CustodyService
{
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
            ->with(['items.product:id,sku,name,small_unit_name,large_unit_name,units_per_carton'])
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Receive and lock a new custody atomically with van stock updates, stock movement ledger, and mismatch audit logging.
     *
     * @param  array{
     *     client_uuid: string,
     *     paper_invoice_number: string,
     *     paper_invoice_total: float|int|string,
     *     device_created_at: string,
     *     paper_photo_base64?: ?string,
     *     items: list<array{product_id: int|string, cartons_qty: int|string}>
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
        // 1. Idempotency Check FIRST
        $existing = Custody::query()
            ->where('client_uuid', $data['client_uuid'])
            ->with(['items.product:id,sku,name,small_unit_name,large_unit_name,units_per_carton'])
            ->first();

        if ($existing !== null) {
            if ((int) $existing->distributor_id !== (int) $distributor->id) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'المعرف المحلي للعهدة مستخدم مسبقاً.',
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

        // 2. Open Settlement Cycle Guard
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
            ];
        }

        // 3. Store Paper Invoice Image (Multipart UploadedFile or Base64)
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

        // 4. Atomic DB Transaction (Deletes stored image on rollback so no orphan files remain)
        try {
            $custody = DB::transaction(function () use ($distributor, $cycle, $data, $storedPhotoPath): Custody {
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

                $calculatedTotal = 0.0;
                $preparedLines = [];

                foreach ($sortedItems as $item) {
                    $productId = (int) $item['product_id'];
                    /** @var Product $product */
                    $product = $products->get($productId);
                    $cartonsQty = (int) $item['cartons_qty'];
                    $cartonPrice = (float) $product->carton_price;
                    $lineTotal = round($cartonsQty * $cartonPrice, 2);
                    $calculatedTotal = round($calculatedTotal + $lineTotal, 2);

                    $preparedLines[] = [
                        'product' => $product,
                        'cartons_qty' => $cartonsQty,
                        'base_units_qty' => $cartonsQty * (int) $product->units_per_carton,
                        'carton_price_snapshot' => $product->carton_price,
                        'line_total' => number_format($lineTotal, 2, '.', ''),
                    ];
                }

                $paperTotal = round((float) $data['paper_invoice_total'], 2);
                $isMatched = abs($calculatedTotal - $paperTotal) < 0.01;
                $deviceCreatedAt = Carbon::parse($data['device_created_at']);
                $now = now();

                $custody = Custody::query()->create([
                    'client_uuid' => $data['client_uuid'],
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'paper_invoice_number' => trim($data['paper_invoice_number']),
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
                        'cartons_qty' => $line['cartons_qty'],
                        'base_units_qty' => $baseUnitsQty,
                        'carton_price_snapshot' => $line['carton_price_snapshot'],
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
        } catch (Throwable $e) {
            $this->imageStorageService->delete($storedPhotoPath);

            throw $e;
        }

        $custody->load(['items.product:id,sku,name,small_unit_name,large_unit_name,units_per_carton']);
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
            ->with(['product:id,name,small_unit_name,large_unit_name,units_per_carton'])
            ->orderBy('product_id')
            ->get();
    }
}
