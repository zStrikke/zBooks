<?php

namespace Database\Seeders;

/**
 * ISBN y portada de los libros de la demo (#360): ediciones en español de Open Library,
 * comprobadas a mano. Se guardan aquí y no se buscan al crear la demo: sale igual cada
 * vez y sin red. Las imágenes sí se cargan de Open Library al ver la página. Los libros
 * que no están aquí se quedan sin ISBN ni portada, como un libro registrado a mano.
 */
class DemoCovers
{
    /** Título => [ISBN-13, id de la portada en Open Library] */
    private const ALL = [
        'Nada' => ['9780812977714', 12482868],
        'Marina' => ['9781101910580', 15158058],
        'El túnel' => ['9789686941210', 15240000],
        'Persépolis' => ['9788417910143', 15167498],
        'El principito' => ['9788418797453', 15108349],
        'Cien años de soledad' => ['9786070714863', 12808734],
        'Ficciones' => ['9789500428446', 14553265],
        'Pedro Páramo' => ['9788437502267', 10626596],
        'Patria' => ['9788483103456', 8179747],
        'El infinito en un junco' => ['9788419399151', 15138954],
        'Sapiens' => ['9788499926223', 7387235],
        '1984' => ['9788419260154', 15256133],
        'Fahrenheit 451' => ['9788401421105', 10720584],
        'Momo' => ['9789582401061', 8574580],
        'La ciudad y los perros' => ['9788432220630', 12518806],
        'El perfume' => ['9789875802452', 12335106],
        'Siddhartha' => ['9789586392938', 10806677],
        'Matilda' => ['9786070115219', 15133849],
        'Orgullo y prejuicio' => ['9788415083696', 13745414],
        'Don Quijote de la Mancha' => ['9788470392870', 15096296],
        'Tokio blues' => ['9788490667071', 13589200],
        'El olvido que seremos' => ['9789584215000', 2293071],
        'Rebelión en la granja' => ['9786070782633', 13712713],
        'La metamorfosis' => ['9789700750064', 14565224],
        'La sombra del viento' => ['9788408163435', 15156378],
        'Viaje al centro de la Tierra' => ['9781583487808', 1946666],
        'La vuelta al mundo en 80 días' => ['9781979183369', 11995299],
        'Demian' => ['9789681501235', 12569306],
        'La isla del tesoro' => ['9788467048483', 13481940],
        'Corazón tan blanco' => ['9780307951380', 15122516],
        'Rayuela' => ['9789681902001', 15103307],
        'Ensayo sobre la ceguera' => ['9786073139113', 12329495],
    ];

    /**
     * Los datos de la obra que dependen del ISBN, con la portada como la guarda
     * OpenLibrary (tamaño M); sin ISBN, nulos.
     *
     * @return array{isbn: string|null, cover_url: string|null}
     */
    public static function for(string $title): array
    {
        [$isbn, $cover] = self::ALL[$title] ?? [null, null];

        return ['isbn' => $isbn, 'cover_url' => $cover === null ? null : "https://covers.openlibrary.org/b/id/{$cover}-M.jpg"];
    }
}
