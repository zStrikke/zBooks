---
tipo: diario
fecha: 2026-12-01
sesion: 95
iteracion: "5 (v0.6.0)"
---

# #095 — Valoración media de la obra (#222)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#233 fusionada** (reseñar un ejemplar). Antes, rescate del trabajo de reseñas: estaba sin commit, guardado en un stash y aplicado sobre `tmp/demo-ngrok` con conflictos. Se aplicó limpio en su rama.
- **Media de la obra:** `RateWork` (Action) calcula en una consulta la media, el número de reseñas y de cuántos ejemplares salen, con las de todos los ejemplares de la obra; `WorkRating` (`app/Books`) la formatea con un decimal («4,0» también) y redondea las estrellas. Las borradas no cuentan por el soft delete; las ocultas, cuando lleguen los reportes (#223).
- **Ficha:** la media va dentro de «Reseñas de este ejemplar», bajo el título, como en las maquetas. La sección sale siempre: sin reseñas, «Aún no hay reseñas de esta obra»; si la obra tiene pero este ejemplar no, «Este ejemplar aún no tiene reseñas» (esto no estaba en la maqueta).
- **`/code-review medium`:** el lector de pantalla oye la media («4,3 de 5»), no las estrellas redondeadas; respaldo si `Number::format` falla; la pestaña «Viaje» ya no carga reseñas ni calcula la media; y las reseñas de un ejemplar borrado no cuentan, con su test.
- **Issue #235** (Post-MVP): página de la obra con sus reseñas y dónde circulan sus ejemplares. Lo recogía RF-24 y se recortó en el refinamiento.

## Siguiente paso
Cuando se fusione la PR de la #222, reportar contenido (#223).

---

← [#094 — Reseñar un ejemplar (#221)](2026-11-30-094-resenar-un-ejemplar-221.md) · [#096 — Ficha pública sin ZBID (#230)](2026-12-01-096-ficha-publica-sin-zbid-230.md) →
