---
tipo: diario
fecha: 2026-11-30
sesion: 94
iteracion: "5 (v0.6.0)"
---

# #094 — Reseñar un ejemplar (#221)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#231 fusionada** (panel de administración con Filament).
- **Reseñas por ejemplar:** tabla `reviews` (`UNIQUE(book_id, user_id)`, `CHECK` de 1 a 5, soft delete), `ReviewBook` (bloquea el libro y comprueba que sigue en tu estantería y que no lo has reseñado, aunque sea con una reseña borrada), `ReviewPolicy` (corregir 5 minutos y borrar cuando quiera, aunque ya no tenga el libro) y `ReviewController` en `/b/{zbid}/review`, sin id: cada persona tiene como mucho una por ejemplar.
- **Ficha:** sección «Reseñas de este ejemplar» entre «Dónde está» y el diario, según las maquetas. El formulario, solo para quien lo tiene y aún no lo ha reseñado. Firmadas «Un lector» con el mes (ADR-0010); el autor ve «Tú», «ahora mismo» o «hace 3 min» y «Editar · quedan N min». Corregir, en una página aparte con los mismos campos; borrar, con una confirmación en la propia reseña (Alpine) que avisa de que no se podrá volver a reseñar ese ejemplar. Primero fue una página aparte, pero el PO la vio excesiva para un «¿seguro?» (sin maqueta: capturas validadas en el chat).
- **Estrellas sin JavaScript:** radios en orden y CSS con `:has()` (`.star-rating`) para pintar la elegida y las de su izquierda. Test de navegador nuevo (`ResenaTest`) que las elige y publica.
- **Que la borrada siga contando como reseñada** no estaba escrito en el refinamiento: lo propuse al programarlo y el PO lo confirma, porque si no, borrar y reescribir se salta los 5 minutos de corrección.
- **Diagrama 06 (ER):** las reseñas cuelgan del ejemplar, no de la obra.
- **Fuera de esta historia:** la media de la obra (#222), la foto (#226), reportar (#223) y «borrada por un moderador» (llega con la moderación).

## Aprendido
- El layout pinta cualquier `session('status')` que no esté en su lista: un estado nuevo hay que añadirlo ahí o sale su clave (`review-published`) en una banda arriba. Solo se vio en la captura del navegador.

## Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, la media de la obra (#222).

---

← [#093 — Panel de administración con Filament (#220)](2026-11-30-093-panel-de-administracion-con-filament-220.md) · [#095 — Valoración media de la obra (#222)](2026-12-01-095-valoracion-media-de-la-obra-222.md) →
