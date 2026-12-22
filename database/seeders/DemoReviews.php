<?php

namespace Database\Seeders;

use App\Enums\ReportReason;

/**
 * Reseñas, likes y reportes de la demo (#360). Cada reseña la escribe quien tenía el
 * libro en su estantería ese día, como en la web: si no, la demo no se crea (DemoSeeder).
 * Los likes llegan uno al día desde el siguiente a la reseña.
 */
class DemoReviews
{
    /**
     * [título, quién, hace cuántos días, hora, estrellas, texto, quién le da like]
     *
     * @return list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: string, 6: list<string>}>
     */
    public static function reviews(): array
    {
        return [
            ['La sombra del viento', 'lucia', 60, 21, 4, 'Mi favorito de Zafón. Lo libero para que alguien lo disfrute como yo.', ['laura']],
            ['La sombra del viento', 'marcos', 20, 22, 5, 'Leído en el tren de vuelta de Girona. Ahora quiero encontrar el Cementerio de los Libros Olvidados.', ['lucia', 'laia', 'ana']],
            ['Las ciudades invisibles', 'laura', 20, 22, 5, 'Cada ciudad es un cuento corto: perfecto para leerlo a trozos en el metro.', ['marcos', 'ana']],
            ['Nada', 'laura', 10, 20, 4, 'Barcelona en la posguerra, oscura y preciosa. Andrea me ha acompañado toda la semana.', ['ana', 'carla']],
            ['Pedro Páramo', 'laura', 50, 22, 5, 'Corto, pero hay que leerlo dos veces. A la segunda, todo encaja.', ['oriol']],
            ['Viaje al centro de la Tierra', 'sergi', 69, 21, 4, 'Lo empecé en el AVE y lo acabé esa misma noche.', ['jordi']],
            ['La vuelta al mundo en 80 días', 'oriol', 40, 22, 5, 'Me lo llevo a París, que es donde le toca.', ['laia']],
            ['Rayuela', 'carla', 8, 22, 3, 'Lo he leído en orden y saltando. Me quedo con el orden, pero vale la pena.', ['ana']],
            ['El nombre de la rosa', 'pau', 35, 22, 4, 'Las primeras cien páginas cuestan; luego, imposible soltarlo.', ['sergi']],
            ['Cien años de soledad', 'jordi', 60, 20, 5, 'Una maravilla. Si alguien lo captura y quiere comentarlo, que me llame al 600 00 00 00.', []],
        ];
    }

    /**
     * Para el panel: reportes de una reseña, por debajo del umbral (no la ocultan).
     * [título, autor de la reseña, quién reporta, motivo, hace cuántos días]
     *
     * @return list<array{0: string, 1: string, 2: string, 3: ReportReason, 4: int}>
     */
    public static function reports(): array
    {
        return [
            ['Cien años de soledad', 'jordi', 'laura', ReportReason::PersonalData, 58],
            ['Cien años de soledad', 'jordi', 'pau', ReportReason::PersonalData, 45],
        ];
    }

    /**
     * Para «Datos erróneos» del panel: uno pendiente y otro ya revisado.
     * [título, quién reporta, hace cuántos días, texto, revisado hace cuántos días o null]
     *
     * @return list<array{0: string, 1: string, 2: int, 3: string, 4: int|null}>
     */
    public static function detailsReports(): array
    {
        return [
            ['Platero y yo', 'laura', 2, 'Falta una tilde en el autor: es Juan Ramón Jiménez.', null],
            ['Momo', 'pau', 20, '¿El autor no es Michael Ende con otro nombre? Revisadlo, por si acaso.', 18],
        ];
    }
}
