<?php

namespace App\Models;

use App\Enums\JournalEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Entrada del diario de un ejemplar. Cada cambio de estado deja una (diagrama 03).
 * Quién la escribió nunca se muestra en público (ADR-0010).
 *
 * @property int $book_id
 * @property int|null $user_id
 * @property JournalEntryType $type
 * @property string|null $body
 */
class JournalEntry extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => JournalEntryType::class,
        ];
    }
}
