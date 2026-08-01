<?php

namespace Database\Factories;

use App\Models\Contract;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    protected $model = Contract::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'عقد '.$this->faker->word(),
            'contractor_name' => $this->faker->name(),
            'total_amount' => $this->faker->numberBetween(50000, 500000),
            'agreed_at' => now(config('app.timezone'))->toDateString(),
            'notes' => null,
        ];
    }
}
