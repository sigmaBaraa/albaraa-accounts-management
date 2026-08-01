@php
    use App\Support\Money;

    $pageTitle = 'إدخال ذكي';
@endphp

<x-layouts.app :page-title="$pageTitle">
    <section class="grid gap-8 xl:grid-cols-[460px_1fr]">
        <form method="post" action="{{ route('smart-input.preview') }}" class="app-panel h-fit p-4 sm:p-6">
            @csrf
            <h2 class="section-title">تحليل نص</h2>
            <p class="mt-2 text-sm leading-7 text-slate-600">اكتب النص أو استخدم إملاء الآيفون داخل الحقل. لن يتم حفظ أي نتيجة قبل مراجعتها واعتمادها.</p>
            <textarea name="source_text" rows="10" required class="app-field mt-5 text-base leading-8" placeholder="مثال: أبي دفع ١٠٠ ألف للكهربائي وأنا دفعت ٣ آلاف بترول من جيبي">{{ $sourceText }}</textarea>
            <button class="btn-primary mt-4 w-full">تحليل للمراجعة</button>
            @if ($message)
                <p class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">{{ $message }}</p>
            @endif
        </form>

        <div>
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 class="section-title">المعاينة قبل الحفظ</h2>
                @if ($proposals)
                    <span class="text-sm font-bold text-slate-500">{{ count($proposals) }} عملية مقترحة</span>
                @endif
            </div>

            @if (! $proposals)
                <div class="empty-state px-5 py-12 text-center">
                    <p class="text-lg font-black text-slate-950">لا توجد معاينة</p>
                    <p class="mt-2 text-sm text-slate-500">نتائج الذكاء الاصطناعي ستظهر هنا كعمليات قابلة للتفعيل أو الاستبعاد.</p>
                </div>
            @else
                <form method="post" action="{{ route('smart-input.confirm') }}" class="space-y-3">
                    @csrf
                    @foreach ($proposals as $index => $proposal)
                        @php
                            $kind = $proposal['kind'] ?? 'expense';
                            $occurredAt = \Illuminate\Support\Carbon::parse($proposal['occurred_at'])->format('Y-m-d\TH:i');
                        @endphp
                        <article class="app-panel smart-preview-card p-4" x-data="{ kind: @js($kind), paidBy: @js($proposal['paid_by'] ?? '') }">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" name="selected[]" value="{{ $index }}" checked class="mt-2 h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="status-pill" :class="kind === 'expense' ? 'status-red' : 'status-green'" x-text="kind === 'receipt' ? 'استلام' : (kind === 'reimbursement' ? 'تعويض' : 'مصروف')"></span>
                                        <span class="status-pill status-green">ثقة {{ $proposal['ai_confidence'] ?? 0 }}%</span>
                                    </div>

                                    <div class="mt-4 grid grid-cols-2 gap-3">
                                        <label class="block">
                                            <span class="text-xs font-bold text-slate-500">نوع العملية</span>
                                            <select name="proposals[{{ $index }}][kind]" x-model="kind" class="app-field mt-1 text-sm">
                                                <option value="receipt">استلام</option>
                                                <option value="expense">مصروف</option>
                                                <option value="reimbursement">تعويض</option>
                                            </select>
                                        </label>
                                        <label class="block">
                                            <span class="text-xs font-bold text-slate-500">المبلغ</span>
                                            <input type="number" min="1" step="1" name="proposals[{{ $index }}][amount]" value="{{ $proposal['amount'] }}" required class="amount app-field mt-1 text-sm font-black">
                                        </label>
                                    </div>

                                    <label class="mt-3 block">
                                        <span class="text-xs font-bold text-slate-500">الوصف</span>
                                        <input name="proposals[{{ $index }}][description]" value="{{ $proposal['description'] }}" class="app-field mt-1 text-sm font-black" placeholder="وصف العملية">
                                    </label>

                                    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-3">
                                        <label class="block" x-show="kind === 'expense'">
                                            <span class="text-xs font-bold text-slate-500">من صرف</span>
                                            <select name="proposals[{{ $index }}][paid_by]" x-model="paidBy" :disabled="kind !== 'expense'" class="app-field mt-1 text-sm">
                                                <option value="">-</option>
                                                <option value="user" @selected(($proposal['paid_by'] ?? null) === 'user')>أنا</option>
                                                <option value="father" @selected(($proposal['paid_by'] ?? null) === 'father')>أبي</option>
                                            </select>
                                        </label>
                                        <label class="block" x-show="kind === 'expense'">
                                            <span class="text-xs font-bold text-slate-500">مصدر المال</span>
                                            <select name="proposals[{{ $index }}][funding_source]" :disabled="kind !== 'expense' || paidBy === 'father'" class="app-field mt-1 text-sm">
                                                <option value="">-</option>
                                                <option value="project" @selected(($proposal['funding_source'] ?? null) === 'project')>أموال المشروع</option>
                                                <option value="personal" @selected(($proposal['funding_source'] ?? null) === 'personal')>مالي الشخصي</option>
                                            </select>
                                        </label>
                                        <label class="block" x-show="kind === 'expense'">
                                            <span class="text-xs font-bold text-slate-500">العقد</span>
                                            <select name="proposals[{{ $index }}][contract_id]" :disabled="kind !== 'expense'" class="app-field mt-1 text-sm">
                                                <option value="">بدون عقد</option>
                                                @foreach ($contracts as $contract)
                                                    <option value="{{ $contract->id }}" @selected((string) ($proposal['contract_id'] ?? '') === (string) $contract->id)>{{ $contract->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>

                                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                        <label class="block">
                                            <span class="text-xs font-bold text-slate-500">التاريخ والوقت</span>
                                            <input type="datetime-local" name="proposals[{{ $index }}][occurred_at]" value="{{ $occurredAt }}" required class="app-field mt-1 text-sm">
                                        </label>
                                        <label class="block">
                                            <span class="text-xs font-bold text-slate-500">ملاحظات</span>
                                            <input name="proposals[{{ $index }}][notes]" value="{{ $proposal['notes'] ?? '' }}" class="app-field mt-1 text-sm" placeholder="اختياري">
                                        </label>
                                    </div>

                                    <p class="mt-4 text-sm leading-7 text-amber-700">{{ $proposal['review_reason'] ?? 'يرجى المراجعة قبل الحفظ.' }}</p>
                                    @if (! empty($proposal['amount_suggestions']))
                                        <p class="mt-2 text-xs font-bold text-slate-500">اقتراحات المبلغ: {{ implode('، ', $proposal['amount_suggestions']) }}</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                    <button class="btn-primary">حفظ العمليات المختارة</button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.app>
