<?php

namespace Database\Factories;

use App\Models\Ad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ad>
 */
class AdFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['Pengumuman', 'Promo', 'Info Terbaru', 'Tips', 'Berita']),
            'title' => fake()->sentence(4),
            'summary' => fake()->sentence(12),
            'image' => 'ads/'.fake()->unique()->uuid().'.jpg',
            'link' => fake()->optional()->url(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the ad is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
