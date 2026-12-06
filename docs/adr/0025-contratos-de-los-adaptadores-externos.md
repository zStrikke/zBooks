---
tipo: adr
numero: 25
estado: aceptado
fecha: 2026-12-06
---

# ADR-0025: Contratos para los adaptadores externos, enlazados en un service provider

- **Estado:** Aceptado
- **Fecha:** 2026-12-06
- **Decisores:** PO, Claude

## Contexto

zBooks habla con dos servicios externos: Nominatim para buscar direcciones (ADR-0014) y Open Library para los datos de un libro por su ISBN (#111). Los controladores y `RegisterBook` dependían de esas clases concretas, así que cambiar de proveedor obligaba a tocar a quien las usa. El PO quiere aprender el patrón de contrato y service provider de Laravel, y estos dos son buenos candidatos: hay alternativas a Nominatim (Photon, LocationIQ, Geoapify, OpenCage), y Google Books puede respaldar a Open Library cuando no tiene un ISBN (#328).

## Opciones consideradas

1. **Seguir con las clases concretas.** Es lo más simple, pero cambiar de proveedor toca a todos los que lo usan.
2. **Una capa `Services`** con las llamadas externas. Es otra capa que `CLAUDE.md` descarta.
3. **Contratos en el dominio** (`app/Geo`, `app/Books`), junto a sus adaptadores, y un service provider que los enlaza según la configuración.

## Decisión

Elegimos la **opción 3**.

- **Contratos:** `App\Geo\Geocoder` y `App\Books\BookLookup`. Viven con sus adaptadores, porque son vocabulario del dominio.
- **`App\Providers\AdapterServiceProvider`** enlaza cada contrato con la clase que nombra la configuración (`zbooks.geocoder`, por defecto `nominatim`). Para los libros, `zbooks.book_lookup` es una lista en orden (por defecto `open_library,google_books`), y el provider la encadena con `FallbackBookLookup`: si uno no tiene el libro, pregunta al siguiente. Si lo tiene sin portada o sin idioma, el siguiente rellena solo eso; el título y el autor siguen siendo los del primero (#338). Un nombre desconocido falla al arrancar la aplicación (también en `php artisan migrate` al desplegar), con un mensaje que dice cuáles hay; uno vacío vale por el de siempre.
- **Quien los usa pide el contrato.** Un test de arquitectura impide que nadie más que el provider use `Nominatim`, `OpenLibrary` o `GoogleBooks`.
- **Google Books funciona sin clave**, con un límite diario por IP, suficiente para unas pocas consultas; `GOOGLE_BOOKS_KEY` es opcional (PO).
- **Caché y límite.** Los clientes de libros comparten la caché en un trait (`RemembersLookups`). Nominatim se queda con la suya y con su límite de una petición por segundo, que es de su política y no de cualquier proveedor. Se valoró un decorador común para la geocodificación y se descartó mientras solo haya un proveedor.

## Consecuencias

**Positivas**
- Cambiar de proveedor de geocodificación es escribir su adaptador, añadirlo a `AdapterServiceProvider::GEOCODERS` y cambiar `GEOCODER` en el `.env`. Para los libros, lo mismo con `BOOK_LOOKUPS` y `BOOK_LOOKUP`.
- Un ISBN que Open Library no tiene, pero Google Books sí, rellena el registro.
- En los tests, el contrato se sustituye por uno falso (`app()->instance(Geocoder::class, …)`); los adaptadores se siguen probando con `Http::fake()`.

**Negativas / riesgos**
- Una pieza más que seguir: para saber qué responde hay que mirar el provider y la configuración.
- Con respaldo, la espera se suma: si Open Library no responde, se pregunta a Google Books. Cada uno espera como mucho 3 segundos, así que «Buscar datos» y registrar con ISBN pueden tardar hasta 6 (antes, 4). También cuando Open Library tiene el libro sin portada o sin idioma y se pregunta a Google para rellenarlo (#338). Tras un 429 (sin clave, la cuota diaria), Google Books descansa una hora, para no esperarle ni gastar peticiones en balde.
- Google Books busca por texto: solo se acepta un resultado cuyo ISBN sea el pedido, para no rellenar con otra edición.
- Un proveedor nuevo tendrá que devolver exactamente la forma del contrato (`name`, `label`, `latitude`, `longitude`), y `null` cuando haya que esperar.

## Referencias

- Issue #328 · ADR-0014 · `App\Geo\Geocoder` · `App\Books\BookLookup` · `App\Books\FallbackBookLookup` · `App\Providers\AdapterServiceProvider`
- [Service container](https://laravel.com/docs/container) y [service providers](https://laravel.com/docs/providers) de Laravel
