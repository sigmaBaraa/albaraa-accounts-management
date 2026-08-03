<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->only(['action', 'auditable_type', 'search']);

        return view('audit-logs.index', [
            'logs' => AuditLog::with('user')
                ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
                ->when($filters['auditable_type'] ?? null, fn (Builder $query, string $type) => $query->where('auditable_type', $type))
                ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('description', 'like', "%{$search}%")
                            ->orWhere('before_values', 'like', "%{$search}%")
                            ->orWhere('after_values', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
