<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountingSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_contract_payments_are_single_expenses_and_recalculate(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('contracts.store'), [
            'name' => 'عقد الحديد',
            'contractor_name' => 'طه',
            'total_amount' => 100000,
            'agreed_at' => '2026-07-31',
        ])->assertRedirect();

        $contract = Contract::firstOrFail();

        $this->post(route('transactions.store'), [
            'kind' => 'expense',
            'description' => 'دفعة عقد',
            'amount' => 60000,
            'paid_by' => 'user',
            'funding_source' => 'project',
            'contract_id' => $contract->id,
            'occurred_at' => '2026-07-31T10:00',
        ])->assertRedirect(route('transactions.index'));

        $summary = app(AccountingSummaryService::class);
        $this->assertSame(60000, $summary->totals()['total_expenses']);
        $this->assertSame(['paid' => 60000, 'remaining' => 40000, 'overrun' => 0], $summary->contractTotals($contract));

        $payment = Transaction::firstOrFail();
        $this->put(route('transactions.update', $payment), [
            'kind' => 'expense',
            'description' => 'دفعة عقد',
            'amount' => 120000,
            'paid_by' => 'user',
            'funding_source' => 'project',
            'contract_id' => $contract->id,
            'occurred_at' => '2026-07-31T10:00',
        ])->assertRedirect(route('transactions.index'));

        $this->assertSame(['paid' => 120000, 'remaining' => 0, 'overrun' => 20000], $summary->contractTotals($contract));

        $this->delete(route('transactions.destroy', $payment))->assertRedirect();
        $this->assertSame(['paid' => 0, 'remaining' => 100000, 'overrun' => 0], $summary->contractTotals($contract));
    }
}
