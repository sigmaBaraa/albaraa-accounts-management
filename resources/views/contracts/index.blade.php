@php
    use App\Support\Money;

    $pageTitle = 'العقود';
@endphp

<x-layouts.app :page-title="$pageTitle">
    <section class="grid gap-8 xl:grid-cols-[420px_1fr]">
        <form method="post" action="{{ route('contracts.store') }}" class="app-panel h-fit p-4 sm:p-6">
            @csrf
            <h2 class="section-title">إضافة عقد اختياري</h2>
            <div class="mt-5 space-y-4">
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">اسم العقد</span>
                    <input name="name" value="{{ old('name') }}" required class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">اسم المعلم</span>
                    <input name="contractor_name" value="{{ old('contractor_name') }}" class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">قيمة العقد</span>
                    <input type="number" min="1" step="1" name="total_amount" value="{{ old('total_amount') }}" required class="amount app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">تاريخ الاتفاق</span>
                    <input type="date" name="agreed_at" value="{{ old('agreed_at') }}" class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">ملاحظات</span>
                    <textarea name="notes" rows="3" class="app-field mt-2 text-base">{{ old('notes') }}</textarea>
                </label>
                <button class="btn-primary w-full">حفظ العقد</button>
            </div>
        </form>

        <div>
            @if ($contracts->isEmpty())
                <div class="empty-state px-5 py-12 text-center">
                    <p class="text-lg font-black text-slate-950">لا توجد عقود</p>
                    <p class="mt-2 text-sm text-slate-500">يمكنك استخدام النظام بالكامل دون عقود.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($contracts as $contract)
                        @php($totals = $summaryService->contractTotals($contract))
                        <details class="app-panel group p-4" {{ $loop->first ? 'open' : '' }}>
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-4">
                                <div>
                                    <p class="text-lg font-black text-slate-950">{{ $contract->name }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $contract->contractor_name ?: 'بدون اسم معلم' }}</p>
                                </div>
                                <div class="text-left">
                                    <p class="amount font-black text-slate-950">{{ Money::format($totals['paid']) }}</p>
                                    <p class="mt-1 text-xs font-bold {{ $totals['overrun'] > 0 ? 'text-amber-700' : 'text-slate-500' }}">
                                        {{ $totals['overrun'] > 0 ? 'تجاوز '.Money::format($totals['overrun']) : 'متبقي '.Money::format($totals['remaining']) }}
                                    </p>
                                </div>
                            </summary>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-emerald-700" style="width: {{ min(100, $totals['paid'] / max(1, $contract->total_amount) * 100) }}%"></div>
                            </div>
                            <form method="post" action="{{ route('contracts.update', $contract) }}" class="mt-5 grid gap-3 lg:grid-cols-2">
                                @csrf
                                @method('PUT')
                                <input name="name" value="{{ $contract->name }}" required class="app-field text-sm">
                                <input name="contractor_name" value="{{ $contract->contractor_name }}" placeholder="اسم المعلم" class="app-field text-sm">
                                <input type="number" min="1" step="1" name="total_amount" value="{{ $contract->total_amount }}" required class="amount app-field text-sm">
                                <input type="date" name="agreed_at" value="{{ $contract->agreed_at?->format('Y-m-d') }}" class="app-field text-sm">
                                <textarea name="notes" rows="2" class="app-field text-sm lg:col-span-2">{{ $contract->notes }}</textarea>
                                <div class="flex gap-2 lg:col-span-2">
                                    <button class="btn-dark">تحديث</button>
                                </div>
                            </form>
                            <form method="post" action="{{ route('contracts.destroy', $contract) }}" class="mt-3" onsubmit="return confirm('حذف العقد؟ العمليات المرتبطة ستبقى موجودة.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn-danger">حذف العقد</button>
                            </form>
                        </details>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.app>
