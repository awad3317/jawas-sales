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
    public const WARNING_ACTIONS = [
        'distributor_device_reset',
        'currency_updated',
        'cycle_closed',
        'office_payment_recorded',
        'invoice_reprint',
        'payment_reprint',
        'exchange_rate_mismatch',
    ];

    /**
     * Map action keys to Arabic labels consistently across logs & UI dropdown filters.
     *
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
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
            'cycle_stock_carried_over' => 'ترحيل مخزون للدورة الجديدة',
            'customer_created' => 'إضافة بقالة جديدة',
            'customer_updated' => 'تعديل بيانات بقالة',
            'customer_toggled' => 'تغيير حالة بقالة',
            'office_payment_recorded' => 'تسديد مباشر في الإدارة',
            'custody_mismatch' => 'فارق في مطابقة العهدة',
            'invoice_reprint' => 'إعادة طباعة فاتورة',
            'payment_reprint' => 'إعادة طباعة سند قبض',
            'exchange_rate_mismatch' => 'فرق سعر صرف عميل',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $labels = self::actionLabels();
        $actionLabel = $labels[$this->action] ?? $this->action;

        $severity = (bool) $this->is_red_flag
            ? 'danger'
            : (in_array($this->action, self::WARNING_ACTIONS, true) ? 'warning' : 'normal');

        $severityLabel = match ($severity) {
            'danger' => 'حرج',
            'warning' => 'تحذير',
            default => 'عادي',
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
            'severity' => $severity,
            'severity_label' => $severityLabel,
            'actor_id' => $this->user_id !== null ? (int) $this->user_id : null,
            'actor_name' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'summary' => $summary,
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
