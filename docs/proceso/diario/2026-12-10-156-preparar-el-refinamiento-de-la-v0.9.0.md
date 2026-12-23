---
tipo: diario
fecha: 2026-12-10
sesion: 156
iteracion: "v0.9.0 (blog y páginas públicas)"
---

# #156 — Preparar el refinamiento de la v0.9.0

**Iteración:** v0.9.0 (blog y páginas públicas)  ·  **Planificación**

## Hecho
- **v0.8.0 publicada:** #367 fusionada, etiqueta `v0.8.0` sobre `6703146` y release. Hito v0.8.0 cerrado.
- La etiqueta se rehízo: al crear la release con un nombre de etiqueta que ya existía, GitHub la reutilizó y apuntaba al commit anterior al cierre. Para moverla hay que borrarla antes (`gh release delete v0.8.0 --cleanup-tag`).

## Antes de empezar
`make post-pull`: `master` trae Laravel 13.46 y el resto de dependencias al día.

## Siguiente paso: el refinamiento de la v0.9.0
- **La demo nueva (#360)**, primera tarea: decidir qué tiene que enseñar (género, libros editados, reportes de datos, Google Books, ficha para imprimir…).
- **Del backlog, qué entra:** #359 (singular y plural, con una regla general), #361 (Google Books en el texto de registrar), #364 (texto largo sin espacios) y #365 (avisar al registrar un ISBN repetido).
- **La portada (#296)**, con el caso de quien ya tiene sesión (pensada solo para quien llega nuevo), y la épica #299.
- **Más etiquetas** para los comentarios del diff (acción de la retro de la v0.8.0).

Esta nota va en la primera PR de la v0.9.0.

---

← [#155 — Cierre de la v0.8.0 y retro de la consolidación (#357)](2026-12-10-155-cierre-de-la-v0.8.0-y-retro.md) · [#157 — La demo nueva (#360)](2026-12-22-157-la-demo-nueva-360.md) →
