<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Customer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'phone' => '01' . fake()->numerify('#########'), // Egyptian phone format
            'city' => fake()->randomElement(['Cairo', 'Alexandria', 'Giza', 'Shubra El Kheima', 'Port Said']),
            'address' => fake()->address(),
        ];
    }
}
