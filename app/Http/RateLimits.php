<?php

namespace App\Http;

/**
 * Los nombres de los límites de peticiones de la web (#311). Se registran en
 * AppServiceProvider::rateLimiters(), por usuario si ha iniciado sesión y si no por IP.
 *
 * Good for learning: un `throttle:30,1` sin nombre cuenta por persona, pero comparte el
 * contador con todos los demás límites sin nombre, aunque sean de rutas distintas. Con
 * nombre, cada grupo tiene su contador: buscar sitios no gasta los intentos de reseñar.
 */
final class RateLimits
{
    /**
     * Las páginas a las que se llega con un ZBID o un enlace de reclamar (buscador, ficha,
     * viaje, capturar, QR): Book::SEARCH_ATTEMPTS_PER_MINUTE entre todas, para que los
     * códigos no se puedan ir probando (ADR-0015)
     */
    public const ZBID_PAGES = 'zbid-pages';

    /** Las fotos de reseñas y del diario: 120 por minuto (una ficha puede tener muchas) */
    public const PHOTOS = 'photos';

    /** Buscadores de sitios (Mi zona, liberar, capturar): 30 por minuto */
    public const PLACES = 'places';

    /** Registrar, «Buscar datos» por ISBN, editar, liberar y retirar: 30 por minuto */
    public const BOOKS = 'books';

    /** Publicar, corregir o borrar una reseña: 10 por minuto */
    public const REVIEWS = 'reviews';

    /** Capturar (también sin cuenta) y reclamar una captura: 10 por minuto */
    public const CAPTURES = 'captures';

    /** Apagar los avisos desde el enlace del email: 10 por minuto */
    public const NOTICES = 'notices';
}
