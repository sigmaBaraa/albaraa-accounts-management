<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\Contract;
use App\Services\AccountingSummaryService;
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

    public function store(StoreContractRequest $request): RedirectResponse
    {
        Contract::create($request->validated());

        return back()->with('status', 'تم إنشاء العقد.');
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $contract->update($request->validated());

        return back()->with('status', 'تم تحديث العقد.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $contract->delete();

        return back()->with('status', 'تم حذف العقد. لن تُحذف العمليات المرتبطة به.');
    }
}
