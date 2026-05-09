<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 100, 2000);
        $shippingFee = $subtotal >= 1000 ? 0 : 50;
        $discountAmount = 0;
        $totalPrice = $subtotal + $shippingFee - $discountAmount;

        return [
            'customer_id' => Customer::factory(),
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'discount_amount' => $discountAmount,
            'total_price' => $totalPrice,
            'payment_method' => fake()->randomElement(['cod', 'online']),
            'payment_status' => fake()->randomElement(['pending', 'paid', 'failed']),
            'order_status' => fake()->randomElement(['pending', 'confirmed', 'preparing', 'shipped', 'delivered', 'cancelled']),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the order is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Indicate that the order is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
    }

    /**
     * Indicate that the order uses COD payment.
     */
    public function cod(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => 'cod',
        ]);
    }

    /**
     * Indicate that the order uses online payment.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => 'online',
        ]);
    }
}
