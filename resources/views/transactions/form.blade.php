@php
    use App\Models\Transaction;

    $isEdit = $transaction->exists;
    $pageTitle = $isEdit ? 'تعديل عملية' : 'إضافة عملية';
    $kind = old('kind', $transaction->kind ?: Transaction::KIND_EXPENSE);
    $paidBy = old('paid_by', $transaction->paid_by ?: Transaction::PAID_BY_USER);
    $occurredAt = old('occurred_at', $transaction->occurred_at?->format('Y-m-d\TH:i') ?: now(config('app.timezone'))->format('Y-m-d\TH:i'));
@endphp

<x-layouts.app :page-title="$pageTitle">
    <form method="post" action="{{ $isEdit ? route('transactions.update', $transaction) : route('transactions.store') }}" class="max-w-3xl space-y-6" x-data="{ kind: @js($kind), paidBy: @js($paidBy) }">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <section class="app-panel p-4 sm:p-6">
            <h2 class="section-title">{{ $pageTitle }}</h2>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                <label class="cursor-pointer rounded-md border px-4 py-3 transition" :class="kind === 'receipt' ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700'">
                    <input type="radio" name="kind" value="receipt" x-model="kind" class="sr-only">
                    <span class="font-black">استلام</span>
                </label>
                <label class="cursor-pointer rounded-md border px-4 py-3 transition" :class="kind === 'expense' ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700'">
                    <input type="radio" name="kind" value="expense" x-model="kind" class="sr-only">
                    <span class="font-black">مصروف</span>
                </label>
                <label class="cursor-pointer rounded-md border px-4 py-3 transition" :class="kind === 'reimbursement' ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700'">
                    <input type="radio" name="kind" value="reimbursement" x-model="kind" class="sr-only">
                    <span class="font-black">تعويض شخصي</span>
                </label>
            </div>
        </section>

        <section class="app-panel grid gap-4 p-4 sm:p-6">
            <label class="block">
                <span class="text-sm font-bold text-slate-700">الوصف</span>
                <input name="description" value="{{ old('description', $transaction->description) }}" class="app-field mt-2 text-base" placeholder="سمنت، حق الكهربائي، استلام من الأخ">
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">المبلغ بالريال اليمني</span>
                    <input type="number" min="1" step="1" name="amount" value="{{ old('amount', $transaction->amount) }}" required class="amount app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">التاريخ والوقت</span>
                    <input type="datetime-local" name="occurred_at" value="{{ $occurredAt }}" required class="app-field mt-2 text-base">
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2" x-show="kind === 'expense'">
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">من قام بالصرف</span>
                    <select name="paid_by" x-model="paidBy" :disabled="kind !== 'expense'" class="app-field mt-2 text-base">
                        <option value="user">أنا</option>
                        <option value="father">أبي</option>
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">مصدر المال</span>
                    <select name="funding_source" :disabled="kind !== 'expense' || paidBy === 'father'" class="app-field mt-2 text-base">
                        <option value="project" @selected(old('funding_source', $transaction->funding_source) === 'project')>أموال المشروع</option>
                        <option value="personal" @selected(old('funding_source', $transaction->funding_source) === 'personal')>مالي الشخصي</option>
                    </select>
                    <p class="mt-2 text-xs font-bold text-slate-500" x-show="paidBy === 'father'">عند اختيار أبي يكون المصدر أموال المشروع تلقائيًا.</p>
                </label>
            </div>

            <label class="block" x-show="kind === 'expense'">
                <span class="text-sm font-bold text-slate-700">العقد</span>
                <select name="contract_id" :disabled="kind !== 'expense'" class="app-field mt-2 text-base">
                    <option value="">بدون عقد</option>
                    @foreach ($contracts as $contract)
                        <option value="{{ $contract->id }}" @selected((string) old('contract_id', $transaction->contract_id) === (string) $contract->id)>{{ $contract->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="text-sm font-bold text-slate-700">ملاحظات</span>
                <textarea name="notes" rows="3" class="app-field mt-2 text-base">{{ old('notes', $transaction->notes) }}</textarea>
            </label>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('transactions.index') }}" class="btn-secondary">رجوع</a>
            <button class="btn-primary">حفظ</button>
        </div>
    </form>
</x-layouts.app>
