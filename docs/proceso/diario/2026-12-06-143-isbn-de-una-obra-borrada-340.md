---
tipo: diario
fecha: 2026-12-06
sesion: 143
iteracion: "v0.7.x (consolidación)"
---

# #143 — Registrar el ISBN de una obra borrada (#340)

**Iteración:** v0.7.x (consolidación)  ·  **Bug**

## Hecho
- **Índice único parcial** en `works.isbn` (`WHERE deleted_at IS NULL`), con su `down`. Una obra borrada conserva su ISBN para el historial, y registrarlo otra vez crea una obra nueva con los datos de la API. Antes, el índice único normal hacía fallar el registro con un error 500.
- **Elegido frente a restaurar la obra borrada:** restaurarla podría devolver los datos por los que se borró, y el resto del código ya ignora las obras borradas.
- `firstOrCreate` sigue cubriendo la carrera (#309): `createOrFirst` atrapa la violación del índice parcial y encuentra la obra viva.
- **Test:** con la obra borrada, registrar su ISBN crea otra y la borrada sigue ahí. Hoy no podía pasar (nada borra obras); pasará con el panel o al borrar una cuenta (#218).
- **Tras la revisión:**
  - `Book::work()` incluye las obras borradas: el ejemplar sigue siendo esa edición, y sin eso su ficha daría un 500.
  - El `down()` de la migración comprueba antes de tocar nada que ningún ISBN se repita entre una obra borrada y otra viva; si se repite, lo dice y no deja la tabla a medias.
- Resuelve el «Pendiente» del diario #137.

## Pendiente
- **Restaurar una obra borrada** cuando ya hay otra viva con su ISBN chocaría con el índice. Hoy nada restaura obras; cuando el panel lo permita (#273), hay que comprobarlo antes.

## Siguiente paso
Lo que diga el PO. Quedan en v0.7.x: #310, #311, #317, #318, #320 (técnicas) y #293, #281 (mejoras sin refinar).

---

← [#142 — Portada e idioma de Google Books cuando faltan (#338)](2026-12-06-142-portada-e-idioma-de-google-books-338.md) · [#144 — Modo estricto de Eloquent (#310)](2026-12-06-144-modo-estricto-de-eloquent-310.md) →
