<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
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

    public function restore(int $transaction): RedirectResponse
    {
        Transaction::onlyTrashed()->findOrFail($transaction)->restore();

        return back()->with('status', 'تمت استعادة العملية.');
    }

    public function forceDelete(int $transaction): RedirectResponse
    {
        Transaction::onlyTrashed()->findOrFail($transaction)->forceDelete();

        return back()->with('status', 'تم حذف العملية نهائيًا.');
    }
}
