@php
    use App\Models\AuditLog;
    use App\Models\Contract;
    use App\Models\Transaction;
    use App\Support\Money;

    $pageTitle = 'سجل التدقيق';

    $actionLabels = [
        AuditLog::ACTION_CREATED => 'إنشاء',
        AuditLog::ACTION_UPDATED => 'تعديل',
        AuditLog::ACTION_DELETED => 'حذف مؤقت',
        AuditLog::ACTION_RESTORED => 'استعادة',
        AuditLog::ACTION_FORCE_DELETED => 'حذف نهائي',
    ];

    $typeLabels = [
        Transaction::class => 'عملية مالية',
        Contract::class => 'عقد',
    ];

    $fieldLabels = [
        'kind' => 'النوع',
        'description' => 'الوصف',
        'amount' => 'المبلغ',
        'paid_by' => 'من صرف',
        'funding_source' => 'مصدر المال',
        'contract_id' => 'العقد',
        'occurred_at' => 'تاريخ العملية',
        'notes' => 'ملاحظات',
        'created_via' => 'طريقة الإدخال',
        'source_text' => 'النص الأصلي',
        'ai_confidence' => 'ثقة التحليل',
        'name' => 'اسم العقد',
        'contractor_name' => 'المقاول',
        'total_amount' => 'قيمة العقد',
        'agreed_at' => 'تاريخ الاتفاق',
        'deleted_at' => 'تاريخ الحذف',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'آخر تحديث',
    ];

    $valueLabel = function (string $field, mixed $value): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($field, ['amount', 'total_amount'], true)) {
            return Money::format((int) $value);
        }

        return match ((string) $value) {
            'receipt' => 'استلام',
            'expense' => 'مصروف',
            'reimbursement' => 'تعويض',
            'user' => 'أنا',
            'father' => 'أبي',
            'project' => 'أموال المشروع',
            'personal' => 'مالي الشخصي',
            'manual' => 'يدوي',
            'ai' => 'ذكاء اصطناعي',
            default => (string) $value,
        };
    };

    $changedFields = function (?array $before, ?array $after): array {
        $before ??= [];
        $after ??= [];

        return collect(array_unique(array_merge(array_keys($before), array_keys($after))))
            ->reject(fn (string $field) => in_array($field, ['id', 'created_at', 'updated_at'], true))
            ->filter(fn (string $field) => ($before[$field] ?? null) !== ($after[$field] ?? null))
            ->values()
            ->all();
    };

    $amountField = function (?array $before, ?array $after): ?string {
        $before ??= [];
        $after ??= [];

        if (array_key_exists('amount', $before) || array_key_exists('amount', $after)) {
            return 'amount';
        }

        if (array_key_exists('total_amount', $before) || array_key_exists('total_amount', $after)) {
            return 'total_amount';
        }

        return null;
    };
@endphp

<x-layouts.app :page-title="$pageTitle">
    <section class="mb-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div class="app-panel px-5 py-5">
            <p class="text-sm font-black text-emerald-700">مراقبة التغييرات</p>
            <h2 class="mt-2 text-2xl font-black text-slate-950">سجل واضح لكل إنشاء وتعديل وحذف</h2>
            <p class="mt-2 max-w-3xl text-sm font-bold leading-7 text-slate-500">
                كل سجل يحفظ القيم قبل العملية وبعدها حتى يمكن مراجعة أثر أي تغيير على العمليات المالية والعقود.
            </p>
        </div>
        <div class="app-panel-flat px-5 py-5">
            <p class="metric-label">عدد السجلات المعروضة</p>
            <p class="amount mt-3 text-3xl font-black text-emerald-800">{{ $logs->total() }}</p>
        </div>
    </section>

    <form method="get" action="{{ route('audit-logs.index') }}" class="app-panel mb-5 grid gap-3 p-4 lg:grid-cols-4">
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="بحث في الوصف أو القيم" class="app-field text-sm">
        <select name="action" class="app-field text-sm">
            <option value="">كل الإجراءات</option>
            @foreach ($actionLabels as $action => $label)
                <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="auditable_type" class="app-field text-sm">
            <option value="">كل الأنواع</option>
            @foreach ($typeLabels as $type => $label)
                <option value="{{ $type }}" @selected(($filters['auditable_type'] ?? '') === $type)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-3">
            <button class="btn-dark flex-1">تطبيق</button>
            <a href="{{ route('audit-logs.index') }}" class="btn-secondary">مسح</a>
        </div>
    </form>

    @if ($logs->isEmpty())
        <section class="empty-state px-5 py-12 text-center">
            <p class="text-lg font-black text-slate-950">لا توجد سجلات حتى الآن</p>
            <p class="mt-2 text-sm text-slate-500">ستظهر هنا العمليات بعد أول إنشاء أو تعديل أو حذف.</p>
        </section>
    @else
        <section class="space-y-3">
            @foreach ($logs as $log)
                @php
                    $fields = $changedFields($log->before_values, $log->after_values);
                    $isDelete = $log->action === AuditLog::ACTION_FORCE_DELETED;
                    $moneyField = $amountField($log->before_values, $log->after_values);
                @endphp

                <article class="app-panel overflow-hidden">
                    <div class="grid gap-4 px-4 py-4 lg:grid-cols-[150px_130px_1fr_260px_110px] lg:items-center">
                        <time class="amount text-sm font-black text-slate-500">{{ $log->created_at->format('Y-m-d H:i') }}</time>
                        <div class="flex flex-wrap gap-2">
                            <span class="status-pill {{ in_array($log->action, [AuditLog::ACTION_DELETED, AuditLog::ACTION_FORCE_DELETED], true) ? 'status-red' : 'status-green' }}">
                                {{ $actionLabels[$log->action] ?? $log->action }}
                            </span>
                            <span class="status-pill status-gold">{{ $typeLabels[$log->auditable_type] ?? class_basename($log->auditable_type) }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-black text-slate-950">{{ $log->description }}</p>
                            <p class="mt-1 text-xs font-bold text-slate-500">
                                {{ $log->user?->name ?? 'النظام' }} · {{ $log->ip_address ?? '-' }}
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 rounded-md border border-slate-100 bg-slate-50 px-3 py-2">
                            <div>
                                <p class="text-[11px] font-black text-slate-500">المبلغ قبل</p>
                                <p class="amount mt-1 text-sm font-black text-slate-800">{{ $moneyField ? $valueLabel($moneyField, $log->before_values[$moneyField] ?? null) : '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-black text-slate-500">المبلغ بعد</p>
                                <p class="amount mt-1 text-sm font-black text-emerald-800">{{ $moneyField ? $valueLabel($moneyField, $log->after_values[$moneyField] ?? null) : '-' }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-black text-slate-500">{{ count($fields) }} تغيير</p>
                    </div>

                    <details class="border-t border-slate-100 px-4 py-3">
                        <summary class="cursor-pointer text-sm font-black text-emerald-800">عرض القيم قبل وبعد</summary>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full min-w-[680px] text-right text-sm">
                                <thead class="border-b border-slate-100 text-xs font-black text-slate-500">
                                    <tr>
                                        <th class="py-2 pl-4">الحقل</th>
                                        <th class="py-2 pl-4">قبل</th>
                                        <th class="py-2">بعد</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($fields as $field)
                                        <tr>
                                            <td class="py-3 pl-4 font-black text-slate-700">{{ $fieldLabels[$field] ?? $field }}</td>
                                            <td class="py-3 pl-4 text-slate-500">{{ $valueLabel($field, $log->before_values[$field] ?? null) }}</td>
                                            <td class="py-3 font-black {{ $isDelete ? 'text-red-700' : 'text-slate-950' }}">{{ $valueLabel($field, $log->after_values[$field] ?? null) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="py-3 text-center text-slate-500">لا توجد فروقات في الحقول الأساسية.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </details>
                </article>
            @endforeach
        </section>

        <div class="mt-5">
            {{ $logs->links() }}
        </div>
    @endif
</x-layouts.app>
