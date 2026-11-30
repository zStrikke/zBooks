<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Mis libros (#109, #129): los que tengo en la estantería y los que registré, liberé
 * o tuve y ahora están de viaje. La usará también la API (v0.11.0).
 */
class ShowShelf
{
    /**
     * @return array{books: Collection<int, Book>, travelling: Collection<int, Book>}
     */
    public function for(User $user): array
    {
        return [
            'books' => $user->heldBooks()->with('work')->latest('id')->get(),
            'travelling' => $user->travellingBooks()->with(['work', 'latestEntry'])->latest('updated_at')->get(),
        ];
    }
}
