<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class TransactionWriteService
{
    public function __construct(
        private readonly AccountingSummaryService $summaryService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Transaction
    {
        $data = $this->normalize($data);
        $this->guardReimbursement($data);

        $transaction = Transaction::create($data);

        $this->auditLogService->record(
            AuditLog::ACTION_CREATED,
            $transaction,
            null,
            $this->auditLogService->snapshot($transaction),
        );

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data): Transaction
    {
        $before = $this->auditLogService->snapshot($transaction);
        $data = $this->normalize($data, $transaction);
        $this->guardReimbursement($data, $transaction);
        $transaction->update($data);

        $transaction = $transaction->refresh();

        $this->auditLogService->record(
            AuditLog::ACTION_UPDATED,
            $transaction,
            $before,
            $this->auditLogService->snapshot($transaction),
        );

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalize(array $data, ?Transaction $existing = null): array
    {
        $kind = (string) $data['kind'];

        $normalized = [
            'kind' => $kind,
            'description' => trim((string) ($data['description'] ?? '')),
            'amount' => (int) $data['amount'],
            'paid_by' => $data['paid_by'] ?? null,
            'funding_source' => $data['funding_source'] ?? null,
            'contract_id' => $data['contract_id'] ?? null,
            'occurred_at' => Carbon::parse($data['occurred_at'], config('app.timezone'))->seconds(0),
            'notes' => blank($data['notes'] ?? null) ? null : trim((string) $data['notes']),
            'created_via' => $data['created_via'] ?? $existing?->created_via ?? Transaction::VIA_MANUAL,
            'source_text' => $data['source_text'] ?? $existing?->source_text,
            'ai_confidence' => $data['ai_confidence'] ?? $existing?->ai_confidence,
        ];

        if ($kind === Transaction::KIND_RECEIPT) {
            $normalized['description'] = $normalized['description'] ?: 'استلام من الأخ';
            $normalized['paid_by'] = null;
            $normalized['funding_source'] = null;
            $normalized['contract_id'] = null;
        }

        if ($kind === Transaction::KIND_EXPENSE) {
            if ($normalized['paid_by'] === Transaction::PAID_BY_FATHER) {
                $normalized['funding_source'] = Transaction::FUNDING_PROJECT;
            }
        }

        if ($kind === Transaction::KIND_REIMBURSEMENT) {
            $normalized['description'] = $normalized['description'] ?: 'تعويض مبلغ دفعته من مالي الشخصي';
            $normalized['paid_by'] = null;
            $normalized['funding_source'] = null;
            $normalized['contract_id'] = null;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guardReimbursement(array $data, ?Transaction $existing = null): void
    {
        if ($data['kind'] !== Transaction::KIND_REIMBURSEMENT) {
            return;
        }

        $availableDue = $this->summaryService->personalDue($existing);

        if ((int) $data['amount'] > $availableDue) {
            throw ValidationException::withMessages([
                'amount' => 'مبلغ التعويض أكبر من المبلغ المستحق لك.',
            ]);
        }
    }
}
