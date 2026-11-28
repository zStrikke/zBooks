<?php

namespace Database\Factories;

use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Work>
 */
class WorkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isbn' => null,
            'title' => fake()->sentence(3, false),
            'author' => fake()->name(),
            'language' => 'es',
        ];
    }
}
