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

- **Contratos:** `App\Geo\Geocoder`, y `App\Books\BookLookup` en la segunda PR de #328. Viven con sus adaptadores, porque son vocabulario del dominio.
- **`App\Providers\AdapterServiceProvider`** enlaza cada contrato con la clase que nombra la configuración (`zbooks.geocoder`, por defecto `nominatim`). Un nombre desconocido falla al arrancar la aplicación (también en `php artisan migrate` al desplegar), con un mensaje que dice cuáles hay; uno vacío vale por el de siempre.
- **Quien los usa pide el contrato.** Un test de arquitectura impide que nadie más que el provider use `Nominatim`.
- **Cada adaptador conserva su caché y su límite.** Se valoró un decorador común y se descartó por ahora: el límite de una petición por segundo es de la política de Nominatim, no de cualquier proveedor, y con uno solo no hay nada que compartir. Se extraerá cuando llegue el segundo.

## Consecuencias

**Positivas**
- Cambiar de proveedor de geocodificación es escribir su adaptador, añadirlo a `AdapterServiceProvider::GEOCODERS` y cambiar `GEOCODER` en el `.env`.
- En los tests, el contrato se sustituye por uno falso (`app()->instance(Geocoder::class, …)`); los adaptadores se siguen probando con `Http::fake()`.

**Negativas / riesgos**
- Una pieza más que seguir: para saber qué responde hay que mirar el provider y la configuración.
- Un proveedor nuevo tendrá que devolver exactamente la forma del contrato (`name`, `label`, `latitude`, `longitude`), y `null` cuando haya que esperar.

## Referencias

- Issue #328 · ADR-0014 · `App\Geo\Geocoder` · `App\Providers\AdapterServiceProvider`
- [Service container](https://laravel.com/docs/container) y [service providers](https://laravel.com/docs/providers) de Laravel
