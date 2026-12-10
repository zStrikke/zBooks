---
tipo: diario
fecha: 2026-11-30
sesion: 93
iteracion: "5 (v0.6.0)"
---

# #093 — Panel de administración con Filament (#220)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#228 y #229 fusionadas** (refinamiento y maquetas de la v0.6.0).
- **Filament 5 en `/admin`**, no la 3 del ADR-0002: es la que funciona con Laravel 13 y Livewire 4 (actualización en el ADR). Sin login propio: se entra con la cuenta de la web y `User::canAccessPanel()` deja pasar a moderadores y admins; el resto, 403. En español con el mismo `SetWebLocale` que la web.
- **Usuarios:** lista con búsqueda y filtro por rol, y detalle en lectura; la zona solo la ve el admin (`UserPolicy::viewZone`). **Roles:** solo el admin, y nunca los suyos, para no quitarse el de admin sin querer. Ni crear ni borrar cuentas.
- **Libros:** lista con filtro por estado y detalle, solo lectura.
- **Configuración** con `spatie/laravel-settings` (decisión del PO frente a una tabla propia): `ModerationSettings::$report_threshold`, 3 por defecto desde `database/settings`, en una página solo del admin (entero de 1 a 100).
- **Autorización estricta** de Filament: si a una Policy le falta un método, falla en vez de dejar pasar.
- **`/code-review medium`:** 404 también con un id que no cabe en un bigint, un usuario no se queda sin roles, el panel pide el email verificado, «—» cuando un libro no tiene quien lo registró o lo tiene, y `composer.json` con su formato (el `require` había pasado las tildes a `\u00e1`).
- **Dependencias:** con `-W`, Livewire pasa a 4.4.10 y Symfony a 8.2. Sin `-W` quedaba Symfony a medias (unos paquetes en 8.1 y otros en 8.2).

## Aprendido
- Con PostgreSQL, una ruta de Filament con `{record}` que no es un número (`/admin/users/create` cuando no hay página de crear) da un 500: el bigint no se compara con texto. `HasNumericRecordKey` devuelve 404.
- El generador `make:filament-settings-page` del plugin falla en esta versión (Nette: nombre de clase vacío): la página se escribe a mano.

## Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, reseñar un ejemplar (#221).

---

← [#092 — Refinamiento de la v0.6.0 (#219)](2026-11-30-092-refinamiento-de-la-v0-6-0-219.md) · [#094 — Reseñar un ejemplar (#221)](2026-11-30-094-resenar-un-ejemplar-221.md) →
