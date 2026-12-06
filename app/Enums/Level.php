<?php

namespace App\Enums;

/**
 * Niveles (#268): suben con los puntos. Cada uno, desde su umbral en
 * `config/zbooks.php` (`levels`); el usuario guarda el más alto alcanzado.
 */
enum Level: string
{
    case Reader = 'reader';
    case RegularReader = 'regular_reader';
    case Liberator = 'liberator';
    case BookHunter = 'book_hunter';
    case Librarian = 'librarian';
    case GlobalLibrarian = 'global_librarian';

    /** El nivel que corresponde a unos puntos: el último, en orden, cuyo umbral alcanzan */
    public static function for(int $points): self
    {
        $reached = array_filter(self::cases(), fn (self $level) => $points >= $level->threshold());

        return array_reduce($reached, fn (self $best, self $level) => $level->isAbove($best) ? $level : $best, self::Reader);
    }

    /** El orden lo da el enum, no la configuración: los umbrales suben en ese mismo orden (lo comprueba un test) */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    public function threshold(): int
    {
        return (int) config("zbooks.levels.{$this->value}");
    }

    /** El número del nivel, desde 1: «Liberador · nivel 3» */
    public function number(): int
    {
        return $this->rank() + 1;
    }

    /** El siguiente nivel, o null en el más alto */
    public function next(): ?self
    {
        return self::cases()[$this->rank() + 1] ?? null;
    }

    public function isAbove(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    /**
     * Su nombre según el género de quien lo tiene (#281). El género es obligatorio a
     * propósito: olvidarlo enseñaría el masculino a una lectora sin que nada avisara.
     *
     * Good for learning: los textos fuente están en inglés, que no tiene género, así que la
     * forma en femenino lleva su propia clave de traducción («Reader (female)»).
     */
    public function label(Gender $gender): string
    {
        return $gender->isFemale() ? $this->femaleLabel() : match ($this) {
            self::Reader => __('Reader'),
            self::RegularReader => __('Regular reader'),
            self::Liberator => __('Liberator'),
            self::BookHunter => __('Book hunter'),
            self::Librarian => __('Librarian'),
            self::GlobalLibrarian => __('Global librarian'),
        };
    }

    private function femaleLabel(): string
    {
        return match ($this) {
            self::Reader => Gender::femaleOr('Reader'),
            self::RegularReader => Gender::femaleOr('Regular reader'),
            self::Liberator => Gender::femaleOr('Liberator'),
            self::BookHunter => Gender::femaleOr('Book hunter'),
            self::Librarian => Gender::femaleOr('Librarian'),
            self::GlobalLibrarian => Gender::femaleOr('Global librarian'),
        };
    }
}
