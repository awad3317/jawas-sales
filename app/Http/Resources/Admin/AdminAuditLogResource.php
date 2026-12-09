<?php

namespace App\Http\Resources\Admin;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditLog
 */
class AdminAuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $actionLabel = match ($this->action) {
            'region_created' => 'إضافة منطقة جديدة',
            'region_updated' => 'تعديل منطقة',
            'region_toggled' => 'تغيير حالة منطقة',
            'distributor_created' => 'إضافة موزع جديد',
            'distributor_updated' => 'تعديل بيانات موزع',
            'distributor_toggled' => 'تغيير حالة موزع',
            'distributor_regions_updated' => 'تحديث مناطق خط سير الموزع',
            'distributor_device_reset' => 'تصفير قفل جهاز الموزع',
            'product_created' => 'إضافة منتج جديد',
            'product_updated' => 'تعديل منتج وأسعار',
            'product_toggled' => 'تغيير حالة منتج',
            'currency_updated' => 'تحديث سعر صرف عملة',
            'cycle_opened' => 'فتح دورة تصفية جديدة',
            'cycle_closed' => 'تصفية وإغلاق دورة',
            'customer_updated' => 'تعديل بيانات بقالة',
            'custody_mismatch' => 'فارق في مطابقة العهدة',
            'invoice_reprint' => 'إعادة طباعة فاتورة',
            'payment_reprint' => 'إعادة طباعة سند قبض',
            'exchange_rate_mismatch' => 'فرق سعر صرف عميل',
            default => $this->action,
        };

        $summary = is_array($this->new_values) && isset($this->new_values['summary'])
            ? (string) $this->new_values['summary']
            : $actionLabel;

        return [
            'id' => $this->id,
            'action' => $this->action,
            'action_label' => $actionLabel,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'is_red_flag' => (bool) $this->is_red_flag,
            'actor_name' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'summary' => $summary,
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
