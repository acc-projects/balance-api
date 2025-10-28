<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => $this->faker->randomElement(['deposit', 'withdraw']),
            'amount' => $this->faker->randomFloat(2, 1, 1000),
            'related_user_id' => null,
            'comment' => $this->faker->sentence(),
        ];
    }

    public function deposit(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'deposit',
            'amount' => abs($this->faker->randomFloat(2, 1, 1000)),
        ]);
    }

    public function withdrawal(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'withdraw',
            'amount' => -abs($this->faker->randomFloat(2, 1, 1000)),
        ]);
    }
}
