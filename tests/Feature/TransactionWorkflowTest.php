<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountingSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_transactions_update_all_totals(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('transactions.store'), [
            'kind' => 'receipt',
            'amount' => 500000,
            'occurred_at' => '2026-07-31T10:00',
        ])->assertRedirect(route('transactions.index'));

        $this->post(route('transactions.store'), [
            'kind' => 'expense',
            'description' => 'حق الكهربائي',
            'amount' => 100000,
            'paid_by' => 'father',
            'occurred_at' => '2026-07-31T11:00',
        ])->assertRedirect(route('transactions.index'));

        $this->post(route('transactions.store'), [
            'kind' => 'expense',
            'description' => 'بترول',
            'amount' => 20000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'occurred_at' => '2026-07-31T12:00',
        ])->assertRedirect(route('transactions.index'));

        $this->post(route('transactions.store'), [
            'kind' => 'reimbursement',
            'amount' => 5000,
            'occurred_at' => '2026-07-31T13:00',
        ])->assertRedirect(route('transactions.index'));

        $totals = app(AccountingSummaryService::class)->totals();
        $this->assertSame(500000, $totals['total_received']);
        $this->assertSame(120000, $totals['total_expenses']);
        $this->assertSame(395000, $totals['available_project_funds']);
        $this->assertSame(15000, $totals['personal_due']);
        $this->assertSame(100000, Transaction::where('description', 'حق الكهربائي')->first()->amount);
        $this->assertSame('project', Transaction::where('description', 'حق الكهربائي')->first()->funding_source);
    }

    public function test_reimbursement_cannot_exceed_personal_due(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('transactions.store'), [
            'kind' => 'expense',
            'description' => 'بترول',
            'amount' => 20000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'occurred_at' => '2026-07-31T12:00',
        ]);

        $this->post(route('transactions.store'), [
            'kind' => 'reimbursement',
            'amount' => 25000,
            'occurred_at' => '2026-07-31T13:00',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseMissing('transactions', [
            'kind' => 'reimbursement',
            'amount' => 25000,
        ]);
    }

    public function test_editing_and_soft_deleting_recalculate_totals(): void
    {
        $this->actingAs(User::factory()->create());

        $transaction = Transaction::factory()->create([
            'amount' => 50000,
            'paid_by' => 'user',
            'funding_source' => 'project',
        ]);

        $this->put(route('transactions.update', $transaction), [
            'kind' => 'expense',
            'description' => 'سمنت معدل',
            'amount' => 20000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'occurred_at' => '2026-07-31T10:30',
        ])->assertRedirect(route('transactions.index'));

        $totals = app(AccountingSummaryService::class)->totals();
        $this->assertSame(20000, $totals['personal_due']);
        $this->assertSame(0, $totals['project_funded_expenses']);

        $this->delete(route('transactions.destroy', $transaction))->assertRedirect();
        $this->assertSame(0, app(AccountingSummaryService::class)->totals()['total_expenses']);

        $this->post(route('trash.restore', $transaction->id))->assertRedirect();
        $this->assertSame(20000, app(AccountingSummaryService::class)->totals()['total_expenses']);
    }
}
