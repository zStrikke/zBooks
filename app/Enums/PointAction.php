<?php

namespace App\Enums;

/**
 * Por qué se mueven los puntos (#267). Lo que vale cada una está en
 * `config/zbooks.php` (`points`); las correcciones de una reseña valen lo que
 * haga falta para cuadrar su saldo (RecordPoints::reconcileReview).
 */
enum PointAction: string
{
    case BookRegistered = 'book_registered';
    case BookReleased = 'book_released';
    case BookCaught = 'book_caught';
    // A quien registró el libro, cuando lo captura otra persona
    case OwnBookCaught = 'own_book_caught';
    case ReviewPublished = 'review_published';
    case ReviewRemoved = 'review_removed';
    case ReviewRestored = 'review_restored';

    /** Lo que vale ahora según la configuración (0 en las correcciones, que no tienen valor fijo) */
    public function points(): int
    {
        return (int) config("zbooks.points.{$this->value}", 0);
    }
}
