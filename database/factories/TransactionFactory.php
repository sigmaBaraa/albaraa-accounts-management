<?php

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => Transaction::KIND_EXPENSE,
            'description' => 'مصروف',
            'amount' => $this->faker->numberBetween(1000, 50000),
            'paid_by' => Transaction::PAID_BY_USER,
            'funding_source' => Transaction::FUNDING_PROJECT,
            'contract_id' => null,
            'occurred_at' => now(config('app.timezone'))->seconds(0),
            'notes' => null,
            'created_via' => Transaction::VIA_MANUAL,
        ];
    }
}
