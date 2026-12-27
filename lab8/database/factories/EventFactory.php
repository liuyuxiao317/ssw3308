<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(['Sports', 'Technology', 'Academic', 'Culture']),
            'starts_at' => fake()->dateTimeBetween('+1 day', '+60 days'),
            'venue' => fake()->randomElement(['Main Hall', 'Sports Complex', 'Computer Lab 1', 'Auditorium']),
            'capacity' => fake()->numberBetween(10, 120),
            'status' => fake()->randomElement(['draft', 'open', 'open', 'closed']),
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => 'open']);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => 'closed']);
    }
}
