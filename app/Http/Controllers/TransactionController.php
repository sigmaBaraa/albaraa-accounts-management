<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\Transaction;
use App\Services\AccountingSummaryService;
use App\Services\AuditLogService;
use App\Services\TransactionWriteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request, AccountingSummaryService $summaryService): View
    {
        $filters = $this->filters($request);

        return view('transactions.index', [
            'transactions' => Transaction::with('contract')
                ->filtered($filters)
                ->latest('occurred_at')
                ->paginate(20)
                ->withQueryString(),
            'contracts' => Contract::orderBy('name')->get(),
            'totals' => $summaryService->totals(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('transactions.form', [
            'transaction' => new Transaction([
                'kind' => Transaction::KIND_EXPENSE,
                'occurred_at' => now(config('app.timezone')),
                'paid_by' => Transaction::PAID_BY_USER,
                'funding_source' => Transaction::FUNDING_PROJECT,
            ]),
            'contracts' => Contract::orderBy('name')->get(),
        ]);
    }

    public function store(StoreTransactionRequest $request, TransactionWriteService $writeService): RedirectResponse
    {
        $writeService->create($request->validated());

        return redirect()->route('transactions.index')->with('status', 'تم حفظ العملية.');
    }

    public function edit(Transaction $transaction): View
    {
        return view('transactions.form', [
            'transaction' => $transaction,
            'contracts' => Contract::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction, TransactionWriteService $writeService): RedirectResponse
    {
        $writeService->update($transaction, $request->validated());

        return redirect()->route('transactions.index')->with('status', 'تم تحديث العملية.');
    }

    public function destroy(Transaction $transaction, AuditLogService $auditLogService): RedirectResponse
    {
        $before = $auditLogService->snapshot($transaction);
        $transaction->delete();
        $transaction = $transaction->refresh();

        $auditLogService->record(
            AuditLog::ACTION_DELETED,
            $transaction,
            $before,
            $auditLogService->snapshot($transaction),
        );

        return back()->with('status', 'تم نقل العملية إلى سلة المحذوفات.');
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->only([
            'search',
            'kind',
            'paid_by',
            'funding_source',
            'contract_id',
            'date_from',
            'date_to',
            'amount_min',
            'amount_max',
        ]);
    }
}
