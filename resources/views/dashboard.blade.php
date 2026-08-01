@php
    use App\Models\Transaction;
    use App\Support\Money;

    $pageTitle = 'الرئيسية';

    $metrics = [
        [
            'label' => 'المتبقي من الأموال المستلمة',
            'value' => $totals['available_project_funds'],
            'currency' => 'ريال يمني',
            'note' => 'من إجمالي '.Money::format($totals['total_received']),
            'color' => 'text-emerald-700',
            'icon' => 'M20 7h-3a2 2 0 0 0 0 4h3v7H4V6h12',
        ],
        [
            'label' => 'إجمالي المصروفات',
            'value' => $totals['total_expenses'],
            'currency' => 'ريال يمني',
            'note' => Money::format($totals['project_funded_expenses']).' من أموال المشروع',
            'color' => 'text-slate-900',
            'icon' => 'M12 3v12M7 10l5 5 5-5M5 21h14',
        ],
        [
            'label' => 'المستحق لي',
            'value' => $totals['personal_due'],
            'currency' => 'ريال يمني',
            'note' => $totals['personal_due'] > 0 ? 'متأخر' : 'لا توجد مستحقات',
            'color' => 'text-[#c88a10]',
            'icon' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8',
        ],
        [
            'label' => 'إجمالي المرتجعات لي',
            'value' => $totals['total_reimbursements'],
            'currency' => 'ريال يمني',
            'note' => 'هذا الشهر '.Money::format($totals['total_reimbursements']),
            'color' => 'text-emerald-700',
            'icon' => 'M3 12a9 9 0 1 0 3-6.7M3 4v5h5M12 8v4l3 2',
        ],
    ];
@endphp

<x-layouts.app :page-title="$pageTitle">
    <section class="dashboard-card-grid enter-soft">
        @foreach ($metrics as $metric)
            <div class="app-panel metric-card px-7 py-7">
                <div class="metric-top">
                    <span class="metric-icon {{ $metric['color'] }}">
                        <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $metric['icon'] }}"/></svg>
                    </span>
                    <p class="metric-label">{{ $metric['label'] }}</p>
                </div>
                <p class="amount metric-value {{ $metric['color'] }} mt-5">{{ number_format($metric['value']) }}</p>
                <p class="metric-currency {{ $metric['color'] }}">{{ $metric['currency'] }}</p>
                <p class="metric-note">{{ $metric['note'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="dashboard-grid mt-5">
        <div class="app-panel dashboard-table">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-5">
                <a href="{{ route('transactions.index') }}" class="text-sm font-bold text-emerald-700">عرض جميع العمليات</a>
                <div class="flex items-center gap-3">
                    <h2 class="section-title">آخر العمليات</h2>
                    <svg viewBox="0 0 24 24" class="h-6 w-6 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg>
                </div>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="px-5 py-14 text-center">
                    <p class="text-lg font-black text-slate-950">لا توجد عمليات بعد</p>
                    <p class="mt-2 text-sm text-slate-500">ابدأ بإضافة استلام أو مصروف أو تعويض.</p>
                </div>
            @else
                <div class="overflow-x-auto px-4 pb-3 pt-4">
                    <div class="min-w-[760px] overflow-hidden rounded-md border border-slate-200">
                        <div class="grid grid-cols-[120px_1fr_95px_130px_120px_110px] gap-3 border-b border-slate-200 px-4 py-3 text-sm font-bold text-slate-600">
                            <span>التاريخ</span>
                            <span>الوصف</span>
                            <span>النوع</span>
                            <span>الطرف</span>
                            <span>المبلغ</span>
                            <span>طريقة الدفع</span>
                        </div>
                        @foreach ($recentTransactions as $transaction)
                            @php
                                $isIncome = in_array($transaction->kind, [Transaction::KIND_RECEIPT, Transaction::KIND_REIMBURSEMENT], true);
                                $kindLabel = ['receipt' => 'إيراد', 'expense' => 'مصروف', 'reimbursement' => 'مرتجع'][$transaction->kind] ?? $transaction->kind;
                            @endphp
                            <div class="grid grid-cols-[120px_1fr_95px_130px_120px_110px] items-center gap-3 border-b border-slate-200 px-4 py-3 text-sm last:border-b-0">
                                <time class="font-medium text-slate-700">{{ $transaction->occurred_at->format('Y/m/d') }}</time>
                                <span class="font-bold text-slate-900">{{ $transaction->description }}</span>
                                <span class="status-pill {{ $isIncome ? 'status-green' : 'status-red' }}">{{ $kindLabel }}</span>
                                <span class="text-slate-700">{{ $transaction->contract?->contractor_name ?: ($transaction->paid_by === 'father' ? 'الوالد' : 'العميل الرئيسي') }}</span>
                                <span class="amount font-bold {{ $isIncome ? 'text-emerald-700' : 'text-red-600' }}">{{ $isIncome ? '+' : '-' }}{{ number_format($transaction->amount) }}</span>
                                <span class="text-slate-700">{{ $transaction->funding_source === 'personal' ? 'نقدًا' : 'تحويل بنكي' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <aside class="app-panel contracts-card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-5">
                <div class="flex items-center gap-3">
                    <h2 class="section-title">العقود النشطة</h2>
                    <svg viewBox="0 0 24 24" class="h-6 w-6 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4v13h16zM8 7h8"/></svg>
                </div>
            </div>

            @if ($contracts->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="font-black text-slate-950">لا يوجد عقد بعد</p>
                    <p class="mt-2 text-sm leading-7 text-slate-500">العقود اختيارية. أضفها عند وجود اتفاق تريد متابعة دفعاته.</p>
                </div>
            @else
                @foreach ($contracts as $contract)
                    @php
                        $contractTotals = $summaryService->contractTotals($contract);
                        $percent = min(100, (int) round($contractTotals['paid'] / max(1, $contract->total_amount) * 100));
                    @endphp
                    <div class="contract-row">
                        <div class="flex items-center justify-between gap-4">
                            <span class="amount text-xl font-black text-emerald-700">{{ $percent }}%</span>
                            <div class="min-w-0 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <span class="h-3 w-3 rounded-full bg-emerald-700"></span>
                                    <p class="truncate text-base font-black text-slate-950">{{ $contract->name }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-[1fr_88px] items-center gap-4">
                            <div class="contract-progress"><span style="width: {{ $percent }}%"></span></div>
                            <span></span>
                        </div>
                        <div class="mt-3 flex justify-between gap-4 text-xs font-medium text-slate-500">
                            <span>إجمالي العقد: {{ Money::format($contract->total_amount) }}</span>
                            <span>تم الاستلام: {{ Money::format($contractTotals['paid']) }}</span>
                        </div>
                    </div>
                @endforeach
            @endif
        </aside>
    </section>

    <section class="app-panel mt-5 p-3">
        <form method="post" action="{{ route('smart-input.preview') }}" class="dashboard-command">
            @csrf
            <button class="quick-link justify-between text-right" type="submit">
                <div>
                    <p class="font-black">إدخال ذكي</p>
                    <p class="mt-1 text-xs font-medium text-slate-500">حلل النص المكتوب في الحقل</p>
                </div>
                <svg viewBox="0 0 24 24" class="h-7 w-7 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v4M12 17v4M3 12h4M17 12h4M6.3 6.3l2.8 2.8M14.9 14.9l2.8 2.8M17.7 6.3l-2.8 2.8M9.1 14.9l-2.8 2.8"/>
                </svg>
            </button>
            <input name="source_text" required class="app-field quick-input text-sm" placeholder="اكتب وصف العملية بشكل مختصر...">
            <a href="{{ route('transactions.create') }}" class="btn-primary min-h-[3.6rem] text-xl">
                <svg viewBox="0 0 24 24" class="ml-4 h-7 w-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                إضافة عملية
            </a>
        </form>
    </section>
</x-layouts.app>
