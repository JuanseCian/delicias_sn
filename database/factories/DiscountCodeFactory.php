<?php

namespace Database\Factories;

use App\Models\DiscountCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountCode>
 */
class DiscountCodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO##??')),
            'description' => fake()->optional()->sentence(4),
            'type' => DiscountCode::TYPE_PERCENTAGE,
            'value' => 10,
            'minimum_subtotal' => 0,
            'max_uses' => null,
            'starts_on' => null,
            'ends_on' => null,
            'active' => true,
        ];
    }

    public function percentage(int $percentage): static
    {
        return $this->state(fn (): array => ['type' => DiscountCode::TYPE_PERCENTAGE, 'value' => $percentage]);
    }

    public function fixed(int $amount): static
    {
        return $this->state(fn (): array => ['type' => DiscountCode::TYPE_FIXED, 'value' => $amount]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['ends_on' => now()->subDay()->toDateString()]);
    }

    public function limitedTo(int $uses): static
    {
        return $this->state(fn (): array => ['max_uses' => $uses]);
    }

    public function withMinimumSubtotal(int $amount): static
    {
        return $this->state(fn (): array => ['minimum_subtotal' => $amount]);
    }
}
