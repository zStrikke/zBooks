---
tipo: diario
fecha: 2026-12-05
sesion: 127
iteracion: "v0.7.x (consolidación)"
---

# #127 — Comentarios etiquetados y revisión del código

**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

## Hecho
- **30 comentarios «Why this way» y «Good for learning»** en 20 ficheros: decisiones (bloquear la fila del usuario para el tope diario, la foto fuera de la transacción, la Policy frente a la comprobación bajo bloqueo, cuadrar los puntos de una reseña por estado, el nivel guardado, el ZBID aleatorio, la hora pública en franja, la rejilla de la zona en metros, el token de reclamar con hash) y técnicas (`lockForUpdate`, `insertOrIgnore` con clave de idempotencia, `increment` atómico, `ShouldDispatchAfterCommit`, `SerializesModels` y `deleteWhenMissingModels`, `handle…()` con el descubrimiento de eventos, `DISTINCT ON`, `LAG`, `ST_MakeLine` con geography, `chunkById`, `#[Locked]` de Livewire, `Crypt` con MAC).
- **Sin issue:** es didáctico y no cambia lo que hace la app (acordado con el PO).
- **Revisión de `app/` (modelos, consultas, controladores y el resto), sin tocar el código:** lo encontrado queda en issues.
  - v0.7.x: índices que faltan en las claves foráneas (#308), Open Library fuera de la transacción al registrar (#309), modo estricto fuera de producción (#310), controladores con `#[CurrentUser]`, `Route::pattern` y límites con nombre (#311), diagramas de clases por flujo (#312) y el bug de Nominatim, que guarda un error en caché 7 días y da 500 con un timeout (#316).
  - Backlog: partir `BookController` (#313, Propuesta), la última ubicación en `books` para que Libros cerca use el índice GiST (#314) y colas con prioridades, reintentos y backoff (#315).
  - Menor, sin issue: el límite del botón de likes comprueba y suma en dos pasos.
- **Revisión de las migraciones:**
  - Bien: `CHECK` en estados, tipos y ZBID; el índice único parcial de la zona habitual; `lower(username)` único; añadir `public_id` en tres pasos (columna nula, relleno por lotes, `NOT NULL` y único); los `down()` que deshacen también los datos.
  - Hay migraciones con fecha futura (`2026_12_06` a `2026_12_09`): una nueva con la fecha de hoy iría delante. La regla, en la guía del desarrollador.
  - `add_level_to_users_table` usa `App\Enums\Level`, en contra de la propia guía. No se toca (ya está en `master`); queda como ejemplo en la guía.
  - #308 corregida: `user_zones.user_id` ya tiene índice (el parcial de la zona habitual); se añade que borrar una cuenta (#218) recorrerá las tablas sin índice en sus claves hacia `users`.
  - Menor, sin issue: `reports.reason`, `point_transactions.action`, `user_badges.badge` y `users.level` no tienen `CHECK`, a diferencia de los demás enums de texto.
- **Revisión de las vistas Blade:**
  - Bien: los `{!! !!}` son SVG propios o traducciones con lo variable pasado por `e()`; las vistas públicas no dicen quién registró ni quién tiene un libro (ADR-0010); la nota oculta no sale en la etiqueta; imágenes con `alt`, botones de icono con texto para el lector de pantalla.
  - #317: Mi zona se consulta dos veces en cada página con sesión (el resumen de usuario se incluye en el menú y en el panel de móvil), la ficha llama a `Report::keysReportedBy()` desde la vista y `AchievementBanner` borra los avisos al pintar la página (un GET con efectos).
  - #234 (cursor de manita): comentario con una regla de CSS base, porque Tailwind v4 ya no pone `cursor: pointer` en los botones y solo 7 de 57 lo llevan.
  - Menor, sin issue: hay unos 70 SVG en línea y algunos se repiten (el candado, 6 veces); un componente de iconos los dejaría en un sitio.
- **Revisión de la configuración de Docker:**
  - Bien: usuario sin privilegios con el UID y el GID del host; versiones fijas; healthchecks en `db` y `redis`, y la app espera a que estén sanos; la base de tests y las extensiones se crean al iniciar el volumen, igual que en la CI; nginx solo ejecuta `index.php` y niega los ficheros ocultos; el límite de subida coincide en nginx y PHP (12 MB); Xdebug apagado salvo con `XDEBUG_MODE`.
  - #318: los puertos se publican en todas las interfaces (en una red compartida se llega a PostgreSQL con `secret` y a Mailpit), Mailpit va con `latest` y el `php.ini` dice `Europe/Madrid` mientras la app trabaja en UTC.
  - #319 (épica #28): solo hay imagen de desarrollo; la de producción, multi-etapa con app, worker y scheduler, como en *DevOps with Laravel*.
  - #315 corregida: el worker ya reintenta con `--tries=3 --backoff=10`; lo que falta es afinarlo por listener y separar las colas.

## Siguiente paso
Fusionar esta PR. Después, #295, #316, #309 y #308 en la terminal; los diagramas (#312), desde el chat.

---

← [#126 — Sello «Capturado por ti» en Mis libros (#294)](2026-12-05-126-sello-capturado-por-ti-en-mis-libros-294.md) · [#128 — Diagramas de clases por flujo (#312)](2026-12-05-128-diagramas-de-clases-por-flujo-312.md) →
