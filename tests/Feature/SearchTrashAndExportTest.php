<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SearchTrashAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_and_filters_find_matching_transactions(): void
    {
        $this->actingAs(User::factory()->create());
        $contract = Contract::factory()->create(['name' => 'عقد الكهرباء']);

        Transaction::factory()->create([
            'description' => 'حق الكهربائي',
            'amount' => 100000,
            'paid_by' => 'father',
            'funding_source' => 'project',
            'contract_id' => $contract->id,
            'occurred_at' => '2026-07-25 10:00:00',
        ]);
        Transaction::factory()->create([
            'description' => 'بترول',
            'amount' => 3000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'occurred_at' => '2026-07-26 10:00:00',
        ]);

        $this->get(route('transactions.index', [
            'search' => 'كهربائي',
            'paid_by' => 'father',
            'contract_id' => $contract->id,
            'date_from' => '2026-07-24',
            'date_to' => '2026-07-25',
            'amount_min' => 90000,
            'amount_max' => 110000,
        ]))->assertOk()
            ->assertSee('حق الكهربائي')
            ->assertDontSee('بترول');
    }

    public function test_force_delete_removes_trashed_transaction(): void
    {
        $this->actingAs(User::factory()->create());
        $transaction = Transaction::factory()->create();
        $transaction->delete();

        $this->delete(route('trash.force-delete', $transaction->id))->assertRedirect();

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_excel_export_contains_expected_sheets(): void
    {
        $this->actingAs(User::factory()->create());
        Contract::factory()->create(['name' => 'عقد الحديد']);
        Transaction::factory()->create(['description' => 'سمنت', 'amount' => 50000]);

        $response = $this->get(route('export.xlsx'));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());

        $spreadsheet = IOFactory::load($path);

        $this->assertSame(['Summary', 'Transactions', 'Contracts'], $spreadsheet->getSheetNames());
        $this->assertSame('سمنت', $spreadsheet->getSheetByName('Transactions')->getCell('E2')->getValue());

        unlink($path);
    }
}
