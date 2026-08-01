@php
    use App\Models\Transaction;
    use App\Support\Money;

    $pageTitle = 'العمليات';
@endphp

<x-layouts.app :page-title="$pageTitle">
    <section class="mb-6 grid gap-4 md:grid-cols-4">
        <div class="app-panel-flat px-4 py-4">
            <p class="metric-label">إجمالي المستلم</p>
            <p class="amount mt-2 text-xl font-black">{{ Money::format($totals['total_received']) }}</p>
        </div>
        <div class="app-panel-flat px-4 py-4">
            <p class="metric-label">إجمالي المصروفات</p>
            <p class="amount mt-2 text-xl font-black">{{ Money::format($totals['total_expenses']) }}</p>
        </div>
        <div class="app-panel-flat px-4 py-4">
            <p class="metric-label">المتبقي من الأموال المستلمة</p>
            <p class="amount mt-2 text-xl font-black">{{ Money::format($totals['available_project_funds']) }}</p>
        </div>
        <div class="app-panel-flat px-4 py-4">
            <p class="metric-label">المستحق لي</p>
            <p class="amount mt-2 text-xl font-black text-[#b98516]">{{ Money::format($totals['personal_due']) }}</p>
        </div>
    </section>

    <form method="get" action="{{ route('transactions.index') }}" class="app-panel mb-5 grid gap-3 p-4 lg:grid-cols-4">
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="بحث بالوصف أو الملاحظات" class="app-field text-sm">
        <select name="kind" class="app-field text-sm">
            <option value="">كل الأنواع</option>
            <option value="receipt" @selected(($filters['kind'] ?? '') === 'receipt')>استلام</option>
            <option value="expense" @selected(($filters['kind'] ?? '') === 'expense')>مصروف</option>
            <option value="reimbursement" @selected(($filters['kind'] ?? '') === 'reimbursement')>تعويض</option>
        </select>
        <select name="paid_by" class="app-field text-sm">
            <option value="">من قام بالصرف</option>
            <option value="user" @selected(($filters['paid_by'] ?? '') === 'user')>أنا</option>
            <option value="father" @selected(($filters['paid_by'] ?? '') === 'father')>أبي</option>
        </select>
        <select name="funding_source" class="app-field text-sm">
            <option value="">مصدر المال</option>
            <option value="project" @selected(($filters['funding_source'] ?? '') === 'project')>أموال المشروع</option>
            <option value="personal" @selected(($filters['funding_source'] ?? '') === 'personal')>مالي الشخصي</option>
        </select>
        <select name="contract_id" class="app-field text-sm">
            <option value="">كل العقود</option>
            @foreach ($contracts as $contract)
                <option value="{{ $contract->id }}" @selected((string) ($filters['contract_id'] ?? '') === (string) $contract->id)>{{ $contract->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="app-field text-sm">
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="app-field text-sm">
        <div class="grid grid-cols-2 gap-3">
            <input type="number" name="amount_min" value="{{ $filters['amount_min'] ?? '' }}" placeholder="من مبلغ" class="app-field text-sm">
            <input type="number" name="amount_max" value="{{ $filters['amount_max'] ?? '' }}" placeholder="إلى مبلغ" class="app-field text-sm">
        </div>
        <div class="flex gap-3 lg:col-span-4">
            <button class="btn-dark">تطبيق الفلاتر</button>
            <a href="{{ route('transactions.index') }}" class="btn-secondary">مسح</a>
            <a href="{{ route('export.xlsx', request()->query()) }}" class="btn-primary mr-auto">تصدير Excel</a>
        </div>
    </form>

    @if ($transactions->isEmpty())
        <section class="empty-state px-5 py-12 text-center">
            <p class="text-lg font-black text-slate-950">لا توجد عمليات مطابقة</p>
            <p class="mt-2 text-sm text-slate-500">غيّر الفلاتر أو أضف عملية جديدة.</p>
        </section>
    @else
        <section class="app-table">
            <div class="app-table-head hidden grid-cols-[135px_110px_1fr_130px_120px_120px_110px] gap-3 px-4 py-3 text-xs font-black lg:grid">
                <span>التاريخ والوقت</span>
                <span>النوع</span>
                <span>الوصف</span>
                <span>المبلغ</span>
                <span>من صرف</span>
                <span>المصدر</span>
                <span>إجراءات</span>
            </div>
            @foreach ($transactions as $transaction)
                <article class="app-table-row grid gap-3 px-4 py-4 last:border-b-0 lg:grid-cols-[135px_110px_1fr_130px_120px_120px_110px] lg:items-center">
                    <time class="text-sm font-bold text-slate-500">{{ $transaction->occurred_at->format('Y-m-d H:i') }}</time>
                    <span class="status-pill {{ $transaction->kind === Transaction::KIND_EXPENSE ? 'status-red' : 'status-green' }}">{{ ['receipt' => 'استلام', 'expense' => 'مصروف', 'reimbursement' => 'تعويض'][$transaction->kind] }}</span>
                    <div class="min-w-0">
                        <p class="font-black text-slate-950">{{ $transaction->description }}</p>
                        <p class="mt-1 text-xs font-bold text-slate-500">{{ $transaction->contract?->name ?: 'بدون عقد' }}</p>
                    </div>
                    <span class="amount text-base font-black">{{ Money::format($transaction->amount) }}</span>
                    <span class="text-sm font-bold text-slate-600">{{ ['user' => 'أنا', 'father' => 'أبي'][$transaction->paid_by] ?? '-' }}</span>
                    <span class="text-sm font-bold text-slate-600">{{ ['project' => 'أموال المشروع', 'personal' => 'مالي الشخصي'][$transaction->funding_source] ?? '-' }}</span>
                    <div class="flex gap-2">
                        <a href="{{ route('transactions.edit', $transaction) }}" class="btn-secondary min-h-0 px-3 py-2 text-xs">تعديل</a>
                        <form method="post" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('نقل العملية إلى سلة المحذوفات؟')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger min-h-0 px-3 py-2 text-xs">حذف</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>

        <div class="mt-5">
            {{ $transactions->links() }}
        </div>
    @endif
</x-layouts.app>
