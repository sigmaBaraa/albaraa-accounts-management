<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Transaction;
use App\Services\AccountingSummaryService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AccountingSummaryService $summaryService): View
    {
        return view('dashboard', [
            'totals' => $summaryService->totals(),
            'recentTransactions' => Transaction::with('contract')->latest('occurred_at')->limit(8)->get(),
            'contracts' => Contract::latest()->limit(4)->get(),
            'summaryService' => $summaryService,
        ]);
    }
}
