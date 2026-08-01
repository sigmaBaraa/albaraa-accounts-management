@php
    use App\Support\Money;

    $pageTitle = 'سلة المحذوفات';
@endphp

<x-layouts.app :page-title="$pageTitle">
    @if ($transactions->isEmpty())
        <section class="empty-state px-5 py-12 text-center">
            <p class="text-lg font-black text-slate-950">سلة المحذوفات فارغة</p>
            <p class="mt-2 text-sm text-slate-500">العمليات المحذوفة لا تدخل في الإجماليات ويمكن استعادتها من هنا.</p>
        </section>
    @else
        <section class="app-table">
            @foreach ($transactions as $transaction)
                <article class="app-table-row grid gap-3 px-4 py-4 last:border-b-0 lg:grid-cols-[140px_1fr_130px_220px] lg:items-center">
                    <time class="text-sm font-bold text-slate-500">{{ $transaction->occurred_at->format('Y-m-d H:i') }}</time>
                    <div>
                        <p class="font-black text-slate-950">{{ $transaction->description }}</p>
                        <p class="mt-1 text-xs font-bold text-slate-500">حذفت في {{ $transaction->deleted_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <p class="amount font-black">{{ Money::format($transaction->amount) }}</p>
                    <div class="flex gap-2">
                        <form method="post" action="{{ route('trash.restore', $transaction->id) }}">
                            @csrf
                            <button class="btn-primary">استعادة</button>
                        </form>
                        <form method="post" action="{{ route('trash.force-delete', $transaction->id) }}" onsubmit="return confirm('تأكيد الحذف النهائي؟')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger">حذف نهائي</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
        <div class="mt-5">{{ $transactions->links() }}</div>
    @endif
</x-layouts.app>
