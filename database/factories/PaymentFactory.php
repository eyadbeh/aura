<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => fake()->randomElement(['cod', 'online']),
            'transaction_id' => fake()->optional()->uuid(),
            'payment_proof' => fake()->optional()->imageUrl(),
            'status' => fake()->randomElement(['pending', 'completed', 'failed']),
        ];
    }

    /**
     * Indicate that the payment is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'transaction_id' => fake()->uuid(),
        ]);
    }

    /**
     * Indicate that the payment is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Indicate that the payment uses COD.
     */
    public function cod(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => 'cod',
            'transaction_id' => null,
        ]);
    }

    /**
     * Indicate that the payment uses online payment.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => 'online',
            'transaction_id' => fake()->uuid(),
        ]);
    }
}
