<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AccountingSummaryService
{
    /**
     * @return array<string, int>
     */
    public function totals(?Transaction $excluding = null): array
    {
        $base = Transaction::query();

        if ($excluding?->exists) {
            $base->whereKeyNot($excluding->getKey());
        }

        $sum = fn (callable $callback): int => (int) (clone $base)
            ->tap($callback)
            ->sum('amount');

        $totalReceived = $sum(fn (Builder $query) => $query->where('kind', Transaction::KIND_RECEIPT));
        $totalExpenses = $sum(fn (Builder $query) => $query->where('kind', Transaction::KIND_EXPENSE));
        $projectFundedExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->where('funding_source', Transaction::FUNDING_PROJECT));
        $personalFundedExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->where('funding_source', Transaction::FUNDING_PERSONAL));
        $totalReimbursements = $sum(fn (Builder $query) => $query->where('kind', Transaction::KIND_REIMBURSEMENT));
        $fatherExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->where('paid_by', Transaction::PAID_BY_FATHER));
        $userExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->where('paid_by', Transaction::PAID_BY_USER));

        $today = Carbon::today(config('app.timezone'));
        $monthStart = Carbon::now(config('app.timezone'))->startOfMonth();

        $todayExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->whereDate('occurred_at', $today));
        $monthExpenses = $sum(fn (Builder $query) => $query
            ->where('kind', Transaction::KIND_EXPENSE)
            ->where('occurred_at', '>=', $monthStart));

        return [
            'total_received' => $totalReceived,
            'total_expenses' => $totalExpenses,
            'project_funded_expenses' => $projectFundedExpenses,
            'personal_funded_expenses' => $personalFundedExpenses,
            'total_reimbursements' => $totalReimbursements,
            'personal_due' => $personalFundedExpenses - $totalReimbursements,
            'available_project_funds' => $totalReceived - $projectFundedExpenses - $totalReimbursements,
            'father_expenses' => $fatherExpenses,
            'user_expenses' => $userExpenses,
            'today_expenses' => $todayExpenses,
            'month_expenses' => $monthExpenses,
        ];
    }

    public function personalDue(?Transaction $excluding = null): int
    {
        return $this->totals($excluding)['personal_due'];
    }

    /**
     * @return array<string, int>
     */
    public function contractTotals(Contract $contract): array
    {
        $paid = (int) $contract->transactions()
            ->where('kind', Transaction::KIND_EXPENSE)
            ->sum('amount');

        $remaining = max(0, $contract->total_amount - $paid);
        $overrun = max(0, $paid - $contract->total_amount);

        return [
            'paid' => $paid,
            'remaining' => $remaining,
            'overrun' => $overrun,
        ];
    }
}
