<?php

namespace Database\Factories;

use App\Books\ZbidGenerator;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'zbid' => (new ZbidGenerator)->generate(Book::zbidTaken(...))->value,
            'work_id' => Work::factory(),
            'registered_by' => User::factory(),
            'current_holder_id' => fn (array $attributes) => $attributes['registered_by'],
            'status' => BookStatus::OnShelf,
            'condition' => BookCondition::Good,
            'note' => null,
            'note_author_id' => fn (array $attributes) => $attributes['note'] === null ? null : $attributes['registered_by'],
        ];
    }
}
