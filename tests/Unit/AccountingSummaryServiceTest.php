<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\AccountingSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mandatory_500000_example_totals_are_exact(): void
    {
        Transaction::factory()->create([
            'kind' => Transaction::KIND_RECEIPT,
            'description' => 'استلام من الأخ',
            'amount' => 500000,
            'paid_by' => null,
            'funding_source' => null,
        ]);
        Transaction::factory()->create([
            'description' => 'كهربائي',
            'amount' => 100000,
            'paid_by' => Transaction::PAID_BY_FATHER,
            'funding_source' => Transaction::FUNDING_PROJECT,
        ]);
        Transaction::factory()->create([
            'description' => 'سمنت',
            'amount' => 50000,
            'paid_by' => Transaction::PAID_BY_USER,
            'funding_source' => Transaction::FUNDING_PROJECT,
        ]);
        Transaction::factory()->create([
            'description' => 'بترول',
            'amount' => 20000,
            'paid_by' => Transaction::PAID_BY_USER,
            'funding_source' => Transaction::FUNDING_PERSONAL,
        ]);
        Transaction::factory()->create([
            'kind' => Transaction::KIND_REIMBURSEMENT,
            'description' => 'تعويض',
            'amount' => 5000,
            'paid_by' => null,
            'funding_source' => null,
        ]);

        $totals = app(AccountingSummaryService::class)->totals();

        $this->assertSame(500000, $totals['total_received']);
        $this->assertSame(170000, $totals['total_expenses']);
        $this->assertSame(150000, $totals['project_funded_expenses']);
        $this->assertSame(20000, $totals['personal_funded_expenses']);
        $this->assertSame(5000, $totals['total_reimbursements']);
        $this->assertSame(15000, $totals['personal_due']);
        $this->assertSame(345000, $totals['available_project_funds']);
        $this->assertSame(100000, $totals['father_expenses']);
        $this->assertSame(70000, $totals['user_expenses']);
    }
}
