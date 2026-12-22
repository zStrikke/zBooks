<?php

namespace Database\Seeders;

use App\Enums\JournalEntryType;
use App\Enums\LocationKind;

/**
 * Los libros de la demo (#34, #191): títulos y autores reales, viajes inventados
 * por sitios reales (DemoPlaces). Cada libro: [título, autor, quién lo registró,
 * hace cuántos días, pasos]. El estado sale del último paso (DemoSeeder).
 * En los pasos, `by` null es un invitado.
 */
class DemoBooks
{
    /**
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array<string, mixed>>}>
     */
    public static function all(): array
    {
        return [...self::aroundGracia(), ...self::aroundTheCity(), ...self::journeys(), ...self::onShelves()];
    }

    /**
     * Liberados dentro de la zona de demo_ana (2,5 km desde la plaça del Sol); los
     * cuatro primeros, también dentro de la de demo_carla (500 m desde la Virreina).
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array<string, mixed>>}>
     */
    private static function aroundGracia(): array
    {
        return [
            ['Nada', 'Carmen Laforet', 'laura', 40, [self::release('virreina', 'laura', 3, 11, 'En el banco de la esquina, junto a la iglesia.')]],
            ['La plaza del Diamante', 'Mercè Rodoreda', 'oriol', 50, [self::release('vila', 'oriol', 6, 19, 'Al pie del campanario.')]],
            ['Marina', 'Carlos Ruiz Zafón', 'laia', 30, [self::release('abaceria', 'laia', 9, 8)]],
            ['El túnel', 'Ernesto Sabato', 'sergi', 60, [self::release('bib-gracia', 'sergi', 12, 16, 'En la estantería de intercambio de la entrada.')]],
            ['Persépolis', 'Marjane Satrapi', 'lucia', 90, [self::release('fuster', 'lucia', 2, 17, 'En la estantería de novedades, abajo a la derecha.')]],
            ['El principito', 'Antoine de Saint-Exupéry', 'jordi', 60, [self::release('jardinets', 'jordi', 5, 9, 'En el banco junto a la fuente.')]],
            ['Mujercitas', 'Louisa May Alcott', 'marcos', 45, [self::release('llibertat', 'marcos', 18, 21)]],
            ['Cien años de soledad', 'Gabriel García Márquez', 'jordi', 70, [self::release('guell', 'jordi', 40, 12, 'Al lado del banco de mosaico, en una bolsa.')]],
            ['Ficciones', 'Jorge Luis Borges', 'pau', 35, [self::release('vicens', 'pau', 15, 13)]],
            ['Pedro Páramo', 'Juan Rulfo', 'laura', 80, [self::release('putget', 'laura', 20, 18, 'En el mirador, debajo del banco.')]],
            ['Patria', 'Fernando Aramburu', 'oriol', 25, [self::release('batllo', 'oriol', 4, 10)]],
            ['El infinito en un junco', 'Irene Vallejo', 'laia', 40, [self::release('clinic', 'laia', 7, 20)]],
            ['Sapiens', 'Yuval Noah Harari', 'sergi', 55, [self::release('universitat', 'sergi', 27, 15)]],
            ['1984', 'George Orwell', 'pau', 65, [self::release('catalunya', 'pau', 33, 11, 'Junto a la fuente, en el lado de la Rambla.')]],
            ['Fahrenheit 451', 'Ray Bradbury', 'laura', 75, [
                self::release('sant-pau', 'laura', 45, 9),
                self::catchAt('sant-pau', 'jordi', 40, 18),
                self::release('sagrada', 'jordi', 38, 10),
            ]],
            ['Momo', 'Michael Ende', 'carla', 85, [self::release('bunkers', 'carla', 50, 19, 'Al atardecer hay gente: está detrás del muro.')]],
            ['La ciudad y los perros', 'Mario Vargas Llosa', 'marcos', 30, [self::release('sagrada', 'marcos', 1, 22)]],
            ['El Hobbit', 'J. R. R. Tolkien', 'oriol', 45, [self::release('macba', 'oriol', 11, 17)]],
            ['El perfume', 'Patrick Süskind', 'oriol', 50, [self::release('vil-amelia', 'oriol', 13, 19)]],
            ['Siddhartha', 'Hermann Hesse', 'laia', 40, [self::release('cosmocaixa', 'laia', 17, 10)]],
        ];
    }

    /**
     * Liberados fuera de la zona de demo_ana: justo fuera del radio, en otros barrios
     * (algunos en la zona de demo_pau, en Poblenou) y todos en la de demo_jordi (10 km).
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array<string, mixed>>}>
     */
    private static function aroundTheCity(): array
    {
        return [
            ['Matilda', 'Roald Dahl', 'laia', 35, [self::release('sant-antoni', 'laia', 8, 12)]],
            ['Orgullo y prejuicio', 'Jane Austen', 'sergi', 45, [self::release('boqueria', 'sergi', 14, 10, 'En la barra del bar del fondo.')]],
            ['Don Quijote de la Mancha', 'Miguel de Cervantes', 'jordi', 90, [self::release('catedral', 'jordi', 22, 18)]],
            ['La casa de los espíritus', 'Isabel Allende', 'laura', 30, [
                self::release('barceloneta', 'laura', 6, 20, 'En el chiringuito, junto a la ducha.'),
                self::catchAt('barceloneta', 'laia', 3, 19),
                self::release('barceloneta', 'laia', 1, 10),
            ]],
            ['Tokio blues', 'Haruki Murakami', 'pau', 25, [self::release('rambla-poblenou', 'pau', 6, 21)]],
            ['Kafka en la orilla', 'Haruki Murakami', 'oriol', 40, [self::release('parc-poblenou', 'oriol', 10, 14)]],
            ['El olvido que seremos', 'Héctor Abad Faciolince', 'laia', 50, [self::release('bib-garcia-marquez', 'laia', 16, 11)]],
            ['Rebelión en la granja', 'George Orwell', 'sergi', 45, [self::release('espanya-industrial', 'sergi', 19, 9)]],
            ['La metamorfosis', 'Franz Kafka', 'carla', 55, [self::release('miro', 'carla', 24, 16)]],
            ['Crónica de una muerte anunciada', 'Gabriel García Márquez', 'pau', 60, [self::release('pedralbes', 'pau', 29, 12)]],
            ['El lector', 'Bernhard Schlink', 'laura', 70, [
                self::release('laberint', 'laura', 36, 17, 'En la entrada del laberinto, no dentro.'),
                self::catchAt('laberint', 'pau', 30, 12),
                self::release('parc-poblenou', 'pau', 28, 19),
            ]],
        ];
    }

    /**
     * Las variantes del viaje: el de la maqueta, km cortos, viajes largos, paradas sin
     * sitio (seguidas, al principio y al final), solo ciudad seguidas, uno que vuelve
     * a casa, uno en una estantería y otros en manos de un lector.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array<string, mixed>>}>
     */
    private static function journeys(): array
    {
        return [
            ['La sombra del viento', 'Carlos Ruiz Zafón', 'lucia', 75, [
                self::release('ciutadella', 'lucia', 25, 17),
                self::catchAt('girona', 'marcos', 22, 18, city: true, comment: 'Estaba en un banco de la estación.'),
                self::catchNowhere(null, 3, 10),
                self::release('perpignan', null, 2, 10, 'En la sala de espera, junto a las taquillas.'),
            ]],
            ['Las ciudades invisibles', 'Italo Calvino', 'marcos', 90, [
                self::release('batllo', 'marcos', 30, 11),
                self::catchAt('universitat', null, 28, 12),
                self::release('sant-antoni', null, 28, 13),
                self::catchAt('catalunya', 'laura', 20, 18),
                self::release('macba', 'laura', 19, 10),
            ]],
            ['Viaje al centro de la Tierra', 'Julio Verne', 'jordi', 120, [
                self::release('sants', 'jordi', 80, 8),
                self::catchAt('atocha', 'sergi', 70, 12, comment: 'Lo encontré en el tren, en el asiento de al lado.'),
                self::release('atocha', 'sergi', 68, 9),
                self::catchAt('valencia', null, 50, 18),
                self::release('valencia', null, 50, 19),
            ]],
            ['La vuelta al mundo en 80 días', 'Julio Verne', 'laia', 110, [
                self::release('franca', 'laia', 60, 10),
                self::catchAt('perpignan', null, 55, 16, city: true),
                self::catchNowhere('oriol', 40, 20),
                self::release('gare-lyon', 'oriol', 39, 11, 'En el café del vestíbulo.'),
            ]],
            ['El nombre de la rosa', 'Umberto Eco', 'sergi', 95, [
                self::release('guell', 'sergi', 50, 12),
                self::catchNowhere(null, 44, 9),
                self::catchNowhere('pau', 38, 20),
                self::catchNowhere(null, 30, 15),
                self::catchAt('girona', null, 29, 16, city: true),
                self::release('girona', null, 29, 17),
            ]],
            ['Demian', 'Hermann Hesse', 'oriol', 60, [
                self::catchNowhere(null, 45, 11, 'Estaba en una mesa del bar.'),
                self::release('clinic', null, 45, 12),
            ]],
            ['Los pilares de la Tierra', 'Ken Follett', 'laura', 100, [
                self::release('sants', 'laura', 70, 9),
                self::catchAt('sabadell', null, 60, 18, city: true),
                self::catchAt('terrassa', null, 40, 12, city: true),
                self::catchAt('badalona', null, 20, 20, city: true, comment: 'Lo termino y lo vuelvo a soltar.'),
            ]],
            ['La isla del tesoro', 'Robert Louis Stevenson', 'carla', 90, [
                self::release('virreina', 'carla', 60, 10),
                self::catchAt('sitges', 'jordi', 55, 12),
                self::release('sitges', 'jordi', 54, 10),
                self::catchAt('sitges', null, 30, 11, city: true),
                self::release('virreina', null, 29, 18, 'Ha vuelto a casa: el mismo banco donde empezó.'),
            ]],
            ['Corazón tan blanco', 'Javier Marías', 'pau', 50, [
                self::release('nord', 'pau', 30, 19),
                self::catchAt('lleida', null, 26, 11),
                self::release('lleida', null, 26, 12),
            ]],
            ['Rayuela', 'Julio Cortázar', 'ana', 70, [
                self::release('fuster', 'ana', 40, 18),
                self::catchNowhere('carla', 10, 21),
            ]],
            ['El nombre del viento', 'Patrick Rothfuss', 'lucia', 100, [
                self::release('sants', 'lucia', 60, 8),
                self::catchAt('barcelona', 'ana', 50, 19, city: true),
            ]],
            ['Ensayo sobre la ceguera', 'José Saramago', 'jordi', 80, [
                self::release('franca', 'jordi', 35, 13),
                self::catchAt('tarragona', null, 12, 20, city: true, comment: '¡Qué buena idea! Me lo quedo.'),
            ]],
        ];
    }

    /**
     * Sin liberar: en la estantería de quien los registró.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array<string, mixed>>}>
     */
    private static function onShelves(): array
    {
        return [
            ['El amor en los tiempos del cólera', 'Gabriel García Márquez', 'ana', 15, []],
            ['Niebla', 'Miguel de Unamuno', 'ana', 8, []],
            ['Entre visillos', 'Carmen Martín Gaite', 'lucia', 20, []],
            ['Bodas de sangre', 'Federico García Lorca', 'marcos', 12, []],
            ['Platero y yo', 'Juan Ramon Jiménez', 'sergi', 5, []],
        ];
    }

    /** @return array<string, mixed> */
    private static function release(string $place, ?string $by, int $days, int $hour, ?string $hint = null): array
    {
        return ['type' => JournalEntryType::Released, 'place' => $place, 'by' => $by, 'days' => $days, 'hour' => $hour, 'body' => $hint];
    }

    /** @return array<string, mixed> */
    private static function catchAt(string $place, ?string $by, int $days, int $hour, bool $city = false, ?string $comment = null): array
    {
        return ['type' => JournalEntryType::Caught, 'place' => $place, 'kind' => $city ? LocationKind::City : LocationKind::Point,
            'by' => $by, 'days' => $days, 'hour' => $hour, 'body' => $comment];
    }

    /** @return array<string, mixed> */
    private static function catchNowhere(?string $by, int $days, int $hour, ?string $comment = null): array
    {
        return ['type' => JournalEntryType::Caught, 'place' => null, 'by' => $by, 'days' => $days, 'hour' => $hour, 'body' => $comment];
    }
}
