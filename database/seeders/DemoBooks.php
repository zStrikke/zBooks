<?php

namespace Database\Seeders;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;

/**
 * Los libros de la demo (#34): títulos y autores reales, viajes inventados. Cada
 * uno: [obra, quién lo registró, hace cuántos días, pasos, estado, quién lo tiene].
 * En los pasos, sin «by» lo hizo un invitado.
 */
class DemoBooks
{
    private const RELEASED = JournalEntryType::Released;

    private const CAUGHT = JournalEntryType::Caught;

    /**
     * @return list<array{0: array{0: string, 1: string, 2: string}, 1: string, 2: int, 3: list<array<string, mixed>>, 4: BookStatus, 5: string|null}>
     */
    public static function all(): array
    {
        return [...self::nearby(), ...self::travellers()];
    }

    /**
     * Liberados por Gràcia: salen en «Libros cerca» de demo_ana.
     *
     * @return list<array{0: array{0: string, 1: string, 2: string}, 1: string, 2: int, 3: list<array<string, mixed>>, 4: BookStatus, 5: string|null}>
     */
    private static function nearby(): array
    {
        return [
            [['Persépolis', 'Marjane Satrapi', 'es'], 'lucia', 90, [
                ['type' => self::RELEASED, 'by' => 'lucia', 'days' => 2, 'hour' => 17, 'place' => 'fuster', 'body' => 'En la estantería de novedades, abajo a la derecha.'],
            ], BookStatus::Released, null],
            [['El principito', 'Antoine de Saint-Exupéry', 'es'], 'jordi', 60, [
                ['type' => self::RELEASED, 'by' => 'jordi', 'days' => 5, 'hour' => 9, 'place' => 'jardinets', 'body' => 'En el banco junto a la fuente.'],
            ], BookStatus::Released, null],
            [['Mujercitas', 'Louisa May Alcott', 'es'], 'marcos', 45, [
                ['type' => self::RELEASED, 'by' => 'marcos', 'days' => 18, 'hour' => 21, 'place' => 'llibertat'],
            ], BookStatus::Released, null],
            [['Cien años de soledad', 'Gabriel García Márquez', 'es'], 'jordi', 70, [
                ['type' => self::RELEASED, 'by' => 'jordi', 'days' => 40, 'hour' => 12, 'place' => 'guell', 'body' => 'Al lado del banco de mosaico, en una bolsa.'],
            ], BookStatus::Released, null],
            [['La ciudad y los perros', 'Mario Vargas Llosa', 'es'], 'marcos', 30, [
                ['type' => self::RELEASED, 'by' => 'marcos', 'days' => 1, 'hour' => 22, 'place' => 'sagrada'],
            ], BookStatus::Released, null],
        ];
    }

    /**
     * Viajes más largos: el de la maqueta (hasta Perpiñán), uno en una estantería y uno con un lector.
     *
     * @return list<array{0: array{0: string, 1: string, 2: string}, 1: string, 2: int, 3: list<array<string, mixed>>, 4: BookStatus, 5: string|null}>
     */
    private static function travellers(): array
    {
        return [
            [['La sombra del viento', 'Carlos Ruiz Zafón', 'es'], 'lucia', 75, [
                ['type' => self::RELEASED, 'by' => 'lucia', 'days' => 25, 'hour' => 17, 'place' => 'ciutadella'],
                ['type' => self::CAUGHT, 'by' => 'marcos', 'days' => 22, 'hour' => 18, 'place' => 'girona', 'kind' => LocationKind::City, 'body' => 'Estaba en un banco de la estación.'],
                ['type' => self::CAUGHT, 'days' => 3, 'hour' => 10],
                ['type' => self::RELEASED, 'days' => 2, 'hour' => 10, 'place' => 'perpignan', 'body' => 'En la sala de espera, junto a las taquillas.'],
            ], BookStatus::Released, null],
            [['El nombre del viento', 'Patrick Rothfuss', 'es'], 'lucia', 100, [
                ['type' => self::RELEASED, 'by' => 'lucia', 'days' => 60, 'hour' => 8, 'place' => 'sants'],
                ['type' => self::CAUGHT, 'by' => 'ana', 'days' => 50, 'hour' => 19, 'place' => 'barcelona', 'kind' => LocationKind::City],
            ], BookStatus::OnShelf, 'ana'],
            [['Ensayo sobre la ceguera', 'José Saramago', 'es'], 'jordi', 80, [
                ['type' => self::RELEASED, 'by' => 'jordi', 'days' => 35, 'hour' => 13, 'place' => 'franca'],
                ['type' => self::CAUGHT, 'days' => 12, 'hour' => 20, 'place' => 'tarragona', 'kind' => LocationKind::City, 'body' => '¡Qué buena idea! Me lo quedo.'],
            ], BookStatus::Caught, null],
            [['Rayuela', 'Julio Cortázar', 'es'], 'ana', 20, [], BookStatus::OnShelf, 'ana'],
        ];
    }
}
