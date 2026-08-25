<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->sentence(4);
        $startTime = $this->faker->dateTimeBetween('+1 days', '+1 month');
        $endTime = (clone $startTime)->modify('+3 hours');

        return [
            'title' => $title,
            'slug' => Str::slug($title) . '-' . $this->faker->unique()->numberBetween(1000, 9999),
            'description' => $this->faker->paragraph(3),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'location' => $this->faker->city . ', ' . $this->faker->streetAddress,
            'banner_image' => 'https://picsum.photos/seed/' . $this->faker->uuid . '/800/600',
            'registration_link' => $this->faker->url,
        ];
    }

    /**
     * Indicate that the event is upcoming.
     */
    public function upcoming(): static
    {
        return $this->state(fn (array $attributes) => [
            'start_time' => now()->addDays(5)->setTime(19, 0),
            'end_time' => now()->addDays(5)->setTime(22, 0),
        ]);
    }

    /**
     * Indicate that the event is in the past.
     */
    public function past(): static
    {
        return $this->state(fn (array $attributes) => [
            'start_time' => now()->subDays(5)->setTime(19, 0),
            'end_time' => now()->subDays(5)->setTime(22, 0),
        ]);
    }
}
