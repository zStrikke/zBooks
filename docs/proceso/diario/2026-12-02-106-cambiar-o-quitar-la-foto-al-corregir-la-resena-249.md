---
tipo: diario
fecha: 2026-12-02
sesion: 106
iteracion: "5 (v0.6.0)"
---

# #106 — Cambiar o quitar la foto al corregir la reseña (#249)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#217 fusionada** (PR #251). `master` al día y `make post-pull`.
- **Maquetas aprobadas** en el lienzo (fila «#249»): móvil con la foto actual (cambiar o quitar) y escritorio con la foto quitada, que se puede deshacer. Exportadas a `docs/diseno/v0.6.0`.
- **Código:** la Action nueva `CorrectReview` sustituye al `update` directo del controlador. Guarda la foto nueva antes, actualiza la reseña y solo entonces borra la anterior del disco; si algo falla, se borra la nueva. `UpdateReviewRequest` usa `AcceptsPhoto` y acepta `remove_photo`.
- El parcial `photo-field` acepta `$current`, la foto que ya tiene. Quitarla manda `remove_photo` al guardar, con el aviso y «Deshacer»; el estado sale del servidor para que no parpadee.
- **`/code-review medium`:** la dirección de la foto de una reseña cambia con la foto (`Review::photoUrl()`, `?v=`), para que el navegador no enseñe la anterior de su caché; `CorrectReview` bloquea la fila para que dos correcciones a la vez no dejen una foto suelta en el disco.
- Tests: `CorrectReviewPhotoTest` (10) y un test de navegador para quitar, deshacer y guardar. Sobra el de «corregir no toca la foto».

## Siguiente paso
Visto bueno del PO → `/code-review medium` y PR de la #249. Con ella se cierra el hito v0.6.0.

---

← [#105 — Fotos en el diario (#217)](2026-12-02-105-fotos-en-el-diario-217.md) · [#107 — Nota: perspectivas de usuario y de negocio (#253)](2026-12-03-107-nota-perspectivas-de-usuario-y-de-negocio-253.md) →
