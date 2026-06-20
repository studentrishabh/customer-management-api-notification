<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'phone_number' => $this->faker->numerify('9#########'),
            'email' => $this->faker->unique()->safeEmail(),
            'payment_amount' => $this->faker->randomFloat(2, 100, 5000),
            'payment_status' => $this->faker->randomElement(['Pending', 'Paid']),
        ];
    }
}
