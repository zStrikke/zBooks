---
tipo: diario
fecha: 2026-11-30
sesion: 84
iteracion: "5 (v0.6.0)"
---

# #084 — ZBID en la ruta y lecturas en Actions (#195, PR 2)

**Iteración:** 5 (v0.6.0)

## Hecho
- **Route binding de `{zbid}`** (`AppServiceProvider`): busca el ejemplar del código escrito como sea, con su obra, o 404. Sustituye a `BookController::find()` y a la búsqueda de `BookRequest::book()`.
- **Middleware `CanonicalZbid`**, solo en la ficha y su viaje: redirige (301) a la forma con guion, como hacía `page()`. El PO prefirió el middleware a redirigir desde el binding: queda más limpio.
- **Actions de lectura:** `ShowShelf` (Mis libros), `ShowBook` (ficha y viaje, con `TraceJourney`) y `FindCaughtEntry` (la confirmación de captura). `edit`, `label`, `releaseForm` y `catchForm` se quedan en el controlador: con el binding son autorizar y pintar.
- **Cambio visible:** el QR (`/c/`) de un ejemplar borrado da 404 directamente; antes redirigía a la ficha, que daba 404.
- Tests nuevos: `ZbidEnLaRutaTest` y `LecturasLibroTest`.

## Aprendido
- Montar en esta sesión un entorno con PHP 8.4 (Docker, imagen con el certificado del proxy, `redis` desde git, Composer desde git y PHPStan a mano en la caché) costó más que la PR. Los tests de esta rama **no se han ejecutado aquí**: los pasa el PO en su entorno, con Claude Code en su terminal.

## Siguiente paso
El PO pasa la suite mínima en local (los dos ficheros nuevos, las páginas de libros, `tests/Feature/Requests`, `critico` y `tests/Arch`) → se abre la PR → PR 3.

---

← [#083 — Las capas, directriz y no norma (#199)](2026-11-30-083-las-capas-directriz-y-no-norma-199.md) · [#085 — Claude en la terminal: Boost, permisos, hook de inicio y navegador en local (#202)](2026-11-30-085-claude-en-la-terminal-boost-permisos-hook-de-inici.md) →
