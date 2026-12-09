<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\AdminAuditLogResource;
use App\Models\AuditLog;
use Illuminate\Support\Carbon;

class AdminAuditLogService
{
    /**
     * Return latest N audit logs formatted via AdminAuditLogResource for offline snapshot bootstrap.
     *
     * @return list<array<string, mixed>>
     */
    public function getBootstrapLogs(int $limit = 50): array
    {
        $logs = AuditLog::query()
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return AdminAuditLogResource::collection($logs)->resolve();
    }

    /**
     * Search and filter the full audit log ledger with pagination and action dropdown options.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listAuditLogs(array $filters = []): array
    {
        $query = AuditLog::query()->with('user:id,name,role');

        if (! empty($filters['action']) && is_string($filters['action'])) {
            $query->where('action', trim($filters['action']));
        }

        if (isset($filters['user_id']) && is_numeric($filters['user_id']) && (int) $filters['user_id'] > 0) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        $severity = isset($filters['severity']) ? strtolower(trim((string) $filters['severity'])) : '';
        if ($severity === 'danger') {
            $query->where('is_red_flag', true);
        } elseif ($severity === 'warning') {
            $query->where('is_red_flag', false)
                ->whereIn('action', AdminAuditLogResource::WARNING_ACTIONS);
        } elseif ($severity === 'normal') {
            $query->where('is_red_flag', false)
                ->whereNotIn('action', AdminAuditLogResource::WARNING_ACTIONS);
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
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('action', 'like', "%{$escaped}%")
                    ->orWhere('entity_type', 'like', "%{$escaped}%")
                    ->orWhere('new_values->summary', 'like', "%{$escaped}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$escaped}%"));
            });
        }

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 50;

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $actionLabels = AdminAuditLogResource::actionLabels();
        $actionTypes = [];
        foreach ($actionLabels as $value => $label) {
            $actionTypes[] = ['value' => $value, 'label' => $label];
        }

        return [
            'items' => AdminAuditLogResource::collection($paginator->getCollection())->resolve(),
            'action_types' => $actionTypes,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
