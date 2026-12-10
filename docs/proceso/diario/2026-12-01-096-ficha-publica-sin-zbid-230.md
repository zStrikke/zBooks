---
tipo: diario
fecha: 2026-12-01
sesion: 96
iteracion: "5 (v0.6.0)"
---

# #096 — Ficha pública sin ZBID (#230)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#236 fusionada** (media de la obra). El PO reordenó la iteración: #230 → #205 → #223 → #224 → #225 → #226.
- **`public_id`** en `books`: ULID con `HasUlids` (solo esa columna; la clave sigue siendo el id), rellenado para los existentes en la migración.
- **Ficha pública** (`PublicBookController`, rutas `books.public.show` y `books.public.journey` en `/books/{public_id}`): la misma vista con `$actionable = false`. Sin ticket del ZBID, sin el código en la cabecera del diario, sin acciones (tampoco corregir o borrar tu reseña) y con «¿Lo tienes en la mano?» (columna de la tapa en escritorio, al final en móvil). Sus pestañas y «Ver su viaje» se quedan en la pública. Mismo límite que el buscador.
- **«Libros cerca»** enlaza a la ficha pública. Lo del dueño (Mis libros, avisos, reclamar) sigue en la vista por ZBID.
- **`/code-review medium`:** la ficha pública tiene su propio contador de intentos (`Book::PUBLIC_PAGE_LIMITER`, mismo límite de 30/min): todas las rutas con `throttle:30,1` compartían uno, y curiosear desde «Libros cerca» gastaba los del buscador y de registrar. Los textos del poseedor ya no dicen que la nota y la ficha solo las ve «quien tenga el código».
- **ADR-0022** y diagrama 06 (ER). Tests nuevos en `FichaPublicaTest`; los de «no se filtra el ZBID», al grupo `critico`.

## Aprendido
- Un dato que es prueba de posesión hay que buscarlo en todo el HTML, no solo donde se pinta: estaba también en la cabecera del diario y en los enlaces de las pestañas, de «Ver su viaje» y de corregir o borrar la reseña.

## Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, el límite de capturas de invitados (#205).

---

← [#095 — Valoración media de la obra (#222)](2026-12-01-095-valoracion-media-de-la-obra-222.md) · [#097 — El límite de capturas de invitados ya no gasta intentos fallidos (#205)](2026-12-01-097-el-limite-de-capturas-de-invitados-ya-no-gasta-int.md) →
