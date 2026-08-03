<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuditLogService
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(string $action, Model $model, ?array $before, ?array $after, ?Request $request = null): AuditLog
    {
        $request ??= request();

        return AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'description' => $this->description($action, $model, $before, $after),
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Model $model): array
    {
        $attributes = $model->getAttributes();

        return collect($attributes)
            ->except(['password', 'remember_token'])
            ->map(fn (mixed $value) => $this->normalizeValue($value))
            ->all();
    }

    private function description(string $action, Model $model, ?array $before, ?array $after): string
    {
        $name = $after['description'] ?? $before['description'] ?? $after['name'] ?? $before['name'] ?? '#'.$model->getKey();

        return match ($action) {
            AuditLog::ACTION_CREATED => "تم إنشاء {$name}",
            AuditLog::ACTION_UPDATED => "تم تعديل {$name}",
            AuditLog::ACTION_DELETED => "تم نقل {$name} إلى سلة المحذوفات",
            AuditLog::ACTION_RESTORED => "تمت استعادة {$name}",
            AuditLog::ACTION_FORCE_DELETED => "تم حذف {$name} نهائيًا",
            default => "تم تنفيذ {$action} على {$name}",
        };
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof Carbon) {
            return $value->toDateTimeString();
        }

        return $value;
    }
}
