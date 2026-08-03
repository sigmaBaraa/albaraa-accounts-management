<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_create_update_delete_and_restore_are_audited_with_before_and_after_values(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('transactions.store'), [
            'kind' => 'expense',
            'description' => 'سمنت',
            'amount' => 50000,
            'paid_by' => 'user',
            'funding_source' => 'project',
            'occurred_at' => '2026-08-03T10:00',
        ])->assertRedirect(route('transactions.index'));

        $transaction = Transaction::firstOrFail();
        $createdLog = AuditLog::where('action', AuditLog::ACTION_CREATED)->firstOrFail();

        $this->assertSame($user->id, $createdLog->user_id);
        $this->assertNull($createdLog->before_values);
        $this->assertSame('سمنت', $createdLog->after_values['description']);
        $this->assertSame(50000, $createdLog->after_values['amount']);

        $this->put(route('transactions.update', $transaction), [
            'kind' => 'expense',
            'description' => 'سمنت معدل',
            'amount' => 75000,
            'paid_by' => 'user',
            'funding_source' => 'personal',
            'occurred_at' => '2026-08-03T11:00',
        ])->assertRedirect(route('transactions.index'));

        $updatedLog = AuditLog::where('action', AuditLog::ACTION_UPDATED)->firstOrFail();

        $this->assertSame('سمنت', $updatedLog->before_values['description']);
        $this->assertSame(50000, $updatedLog->before_values['amount']);
        $this->assertSame('سمنت معدل', $updatedLog->after_values['description']);
        $this->assertSame(75000, $updatedLog->after_values['amount']);

        $this->delete(route('transactions.destroy', $transaction))->assertRedirect();

        $deletedLog = AuditLog::where('action', AuditLog::ACTION_DELETED)->firstOrFail();

        $this->assertNull($deletedLog->before_values['deleted_at']);
        $this->assertNotNull($deletedLog->after_values['deleted_at']);

        $this->post(route('trash.restore', $transaction->id))->assertRedirect();

        $restoredLog = AuditLog::where('action', AuditLog::ACTION_RESTORED)->firstOrFail();

        $this->assertNotNull($restoredLog->before_values['deleted_at']);
        $this->assertNull($restoredLog->after_values['deleted_at']);
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_audit_log_page_requires_authentication_and_lists_logs(): void
    {
        $this->get(route('audit-logs.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        AuditLog::create([
            'action' => AuditLog::ACTION_CREATED,
            'auditable_type' => Transaction::class,
            'auditable_id' => 1,
            'description' => 'تم إنشاء سمنت',
            'after_values' => ['description' => 'سمنت', 'amount' => 1000],
        ]);

        $this->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('سجل التدقيق')
            ->assertSee('تم إنشاء سمنت')
            ->assertSee('المبلغ قبل')
            ->assertSee('المبلغ بعد');
    }
}
