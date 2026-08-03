<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(): View
    {
        return view('trash.index', [
            'transactions' => Transaction::onlyTrashed()
                ->with('contract')
                ->latest('deleted_at')
                ->paginate(20),
        ]);
    }

    public function restore(int $transaction, AuditLogService $auditLogService): RedirectResponse
    {
        $transaction = Transaction::onlyTrashed()->findOrFail($transaction);
        $before = $auditLogService->snapshot($transaction);
        $transaction->restore();
        $transaction = $transaction->refresh();

        $auditLogService->record(
            AuditLog::ACTION_RESTORED,
            $transaction,
            $before,
            $auditLogService->snapshot($transaction),
        );

        return back()->with('status', 'تمت استعادة العملية.');
    }

    public function forceDelete(int $transaction, AuditLogService $auditLogService): RedirectResponse
    {
        $transaction = Transaction::onlyTrashed()->findOrFail($transaction);
        $before = $auditLogService->snapshot($transaction);
        $auditLogService->record(
            AuditLog::ACTION_FORCE_DELETED,
            $transaction,
            $before,
            null,
        );
        $transaction->forceDelete();

        return back()->with('status', 'تم حذف العملية نهائيًا.');
    }
}
