<?php

return [

    /*
    | Usuario admin de desarrollo (lo crea AdminUserSeeder, nunca en producción).
    */
    'dev_admin' => [
        'username' => 'admin',
        'email' => env('DEV_ADMIN_EMAIL', 'admin@zbooks.test'),
        'password' => env('DEV_ADMIN_PASSWORD', 'password'),
    ],

    /*
    | Nombres de usuario (#10): no se pueden registrar, sin distinguir mayúsculas.
    | Rutas, marcas y nombres que podrían confundirse con el equipo.
    */
    'reserved_usernames' => [
        'admin', 'administrator', 'api', 'app', 'docs', 'help', 'login', 'logout',
        'me', 'moderator', 'null', 'privacy', 'register', 'root', 'settings',
        'soporte', 'support', 'system', 'u', 'user', 'zbooks', 'zbid',
    ],

    /*
    | Lo que aún no existe y sale desactivado en la cabecera, la campana y el menú (#297).
    | Una versión solo cuando la funcionalidad tiene issue en ese hito; si no, null
    | («próximamente»).
    |
    | Why this way: en un solo sitio, para que un test compruebe que ninguna es una
    | versión ya publicada (la v0.5.0 se quedó anunciando cosas que no llegaron).
    */
    'coming_soon' => [
        'private_messages' => null,
        'books_caught' => null,      // la campana de verdad, #298
        'books_nearby' => null,
        'events' => '0.10.0',
        'friend_requests' => '0.11.0', // #37
        'friends' => '0.11.0',         // #37
        'zones' => null,             // zonas ZBZ, fuera del MVP
    ],

    /*
    | Mapa de Mi zona (#18). Las teselas de OpenStreetMap valen para desarrollo
    | y la demo; su política no admite tráfico de producción (ADR-0014).
    */
    'map' => [
        'tiles' => env('MAP_TILES_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_TILES_ATTRIBUTION', '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'),
    ],

    /*
    | Buscador de direcciones (#328, ADR-0025): qué proveedor responde al contrato
    | App\Geo\Geocoder. Los que hay, en AdapterServiceProvider::GEOCODERS.
    */
    'geocoder' => env('GEOCODER', 'nominatim'),

    /*
    | Nominatim (#18, App\Geo\Nominatim). Su política pide un User-Agent que
    | identifique la aplicación.
    */
    'nominatim' => [
        'url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'zBooks/0.2 (+https://github.com/zStrikke/zBooks)'),
    ],

    /*
    | Libros (#265): nadie registra más de estos al día (día natural, hora de Madrid),
    | para que no se llene de libros que no existen ni se inflen los puntos.
    */
    'books' => [
        'daily_limit' => 3,
    ],

    /*
    | Puntos (#267, ADR-0004): lo que vale cada acción. Liberar y capturar puntúan una
    | vez por ejemplar y persona, sin límites diarios (el tope es de registro). Una
    | reseña borrada u ocultada resta lo que dio. Hasta la iteración del panel (#273).
    */
    'points' => [
        'book_registered' => 1,
        'book_released' => 3,
        'book_caught' => 2,
        // A quien lo registró, cuando lo captura otra persona (una vez por lector)
        'own_book_caught' => 5,
        'review_published' => 2,
    ],

    /*
    | Niveles (#268): desde cuántos puntos se llega a cada uno. Un nivel conseguido
    | no se pierde aunque luego bajen los puntos.
    */
    'levels' => [
        'reader' => 0,
        'regular_reader' => 15,
        'liberator' => 50,
        'book_hunter' => 120,
        'librarian' => 250,
        'global_librarian' => 500,
    ],

    /*
    | Insignias (#269): cuánto hace falta para cada una. Las que no salen aquí se
    | consiguen a la primera (Primer vuelo, Primera captura, Rescatador).
    */
    'badges' => [
        'hunter' => 10,          // capturas de libros de otros
        'globetrotter' => 1000,  // más de estos km, un libro que registraste
        'marathon' => 5000,      // más de estos km, sumando los libros que registraste
        'critic' => 10,          // reseñas que se ven
        'relay' => 30,           // días como mucho entre capturarlo y volver a liberarlo
        'godparent' => 5,        // lectores de un libro que registraste
        'neighbour' => 6,        // libros que liberas dentro de tu zona
        'chronicler' => 10,      // entradas del diario que escribes con texto
    ],

    /*
    | Datos de un libro por ISBN (#328, ADR-0025): a qué proveedores se pregunta, en
    | orden, separados por comas; si uno no tiene el libro, se pregunta al siguiente.
    | Los que hay, en AdapterServiceProvider::BOOK_LOOKUPS.
    */
    'book_lookup' => env('BOOK_LOOKUP', 'open_library,google_books'),

    /*
    | Open Library (#111): datos de un libro por su ISBN, desde el servidor.
    */
    'open_library' => [
        'url' => env('OPEN_LIBRARY_URL', 'https://openlibrary.org/api/books'),
        'user_agent' => env('OPEN_LIBRARY_USER_AGENT', 'zBooks/0.3 (+https://github.com/zStrikke/zBooks)'),
    ],

    /*
    | Google Books (#328): el respaldo de Open Library. Sin clave funciona con un límite
    | diario por IP, suficiente para unas pocas consultas; la clave es opcional.
    */
    'google_books' => [
        'url' => env('GOOGLE_BOOKS_URL', 'https://www.googleapis.com/books/v1/volumes'),
        'key' => env('GOOGLE_BOOKS_KEY'),
        'user_agent' => env('GOOGLE_BOOKS_USER_AGENT', 'zBooks/0.7 (+https://github.com/zStrikke/zBooks)'),
    ],

    /*
    | Repositorio en GitHub: el panel del proyecto (#115) cuenta sus PRs.
    */
    'repository' => 'zStrikke/zBooks',
];
