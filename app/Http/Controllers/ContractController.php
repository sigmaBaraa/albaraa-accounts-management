<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\AuditLog;
use App\Models\Contract;
use App\Services\AccountingSummaryService;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(AccountingSummaryService $summaryService): View
    {
        return view('contracts.index', [
            'contracts' => Contract::with('transactions')->latest()->get(),
            'summaryService' => $summaryService,
        ]);
    }

    public function store(StoreContractRequest $request, AuditLogService $auditLogService): RedirectResponse
    {
        $contract = Contract::create($request->validated());

        $auditLogService->record(
            AuditLog::ACTION_CREATED,
            $contract,
            null,
            $auditLogService->snapshot($contract),
        );

        return back()->with('status', 'تم إنشاء العقد.');
    }

    public function update(UpdateContractRequest $request, Contract $contract, AuditLogService $auditLogService): RedirectResponse
    {
        $before = $auditLogService->snapshot($contract);
        $contract->update($request->validated());
        $contract = $contract->refresh();

        $auditLogService->record(
            AuditLog::ACTION_UPDATED,
            $contract,
            $before,
            $auditLogService->snapshot($contract),
        );

        return back()->with('status', 'تم تحديث العقد.');
    }

    public function destroy(Contract $contract, AuditLogService $auditLogService): RedirectResponse
    {
        $before = $auditLogService->snapshot($contract);
        $contract->delete();
        $contract = $contract->refresh();

        $auditLogService->record(
            AuditLog::ACTION_DELETED,
            $contract,
            $before,
            $auditLogService->snapshot($contract),
        );

        return back()->with('status', 'تم حذف العقد. لن تُحذف العمليات المرتبطة به.');
    }
}
