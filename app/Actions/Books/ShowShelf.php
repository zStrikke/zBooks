<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Mis libros (#109, #129, #224): los que tengo en la estantería, los que registré,
 * liberé o tuve y ahora están de viaje, y los que retiré. La usará también la API (v0.12.0).
 */
class ShowShelf
{
    /**
     * @return array{books: Collection<int, Book>, travelling: Collection<int, Book>, retired: Collection<int, Book>}
     */
    public function for(User $user): array
    {
        // Un libro retirado sigue siendo de su poseedor, pero ya no está en su estantería
        [$retired, $books] = $user->heldBooks()->with(['work', 'latestCatch'])->latest('id')->get()
            ->partition(fn (Book $book): bool => $book->status === BookStatus::Archived);

        return [
            'books' => $books->values(),
            'travelling' => $user->travellingBooks()->with(['work', 'latestEntry'])->latest('updated_at')->get(),
            'retired' => $retired->values(),
        ];
    }
}
