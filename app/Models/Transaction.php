<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    public const KIND_RECEIPT = 'receipt';

    public const KIND_EXPENSE = 'expense';

    public const KIND_REIMBURSEMENT = 'reimbursement';

    public const PAID_BY_USER = 'user';

    public const PAID_BY_FATHER = 'father';

    public const FUNDING_PROJECT = 'project';

    public const FUNDING_PERSONAL = 'personal';

    public const VIA_MANUAL = 'manual';

    public const VIA_AI = 'ai';

    protected $fillable = [
        'kind',
        'description',
        'amount',
        'paid_by',
        'funding_source',
        'contract_id',
        'occurred_at',
        'notes',
        'created_via',
        'source_text',
        'ai_confidence',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'datetime',
            'ai_confidence' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($filters['kind'] ?? null, fn (Builder $query, string $kind) => $query->where('kind', $kind))
            ->when($filters['paid_by'] ?? null, fn (Builder $query, string $paidBy) => $query->where('paid_by', $paidBy))
            ->when($filters['funding_source'] ?? null, fn (Builder $query, string $source) => $query->where('funding_source', $source))
            ->when($filters['contract_id'] ?? null, fn (Builder $query, string $contractId) => $query->where('contract_id', $contractId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->when($filters['amount_min'] ?? null, fn (Builder $query, string $amount) => $query->where('amount', '>=', (int) $amount))
            ->when($filters['amount_max'] ?? null, fn (Builder $query, string $amount) => $query->where('amount', '<=', (int) $amount));
    }
}
