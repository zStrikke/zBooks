---
tipo: diario
fecha: 2026-12-05
sesion: 126
iteracion: "v0.7.x (consolidación)"
---

# #126 — Sello «Capturado por ti» en Mis libros (#294)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **Se marca la excepción:** los libros que capturaste sin haberlos registrado llevan el sello «Capturado por ti» junto al título (`Book::isCaughtBy`, componente `x-caught-stamp`). Solo pueden estar en «En tu estantería»; los registrados van sin sello.
- **Debajo, dónde lo capturaste:** autor · «en <lugar>» y, en escritorio, la fecha. Sale de la última entrada del diario (ya cargada con `latestEntry` en `ShowShelf`).
- **No solo con color:** en escritorio el sello lleva el texto; en móvil, solo para el lector de pantalla (`sr-only lg:not-sr-only`) y con una leyenda arriba de la lista.
- **Privacidad:** test de que la ficha pública no dice quién lo registró ni quién lo capturó.

## Siguiente paso
#295 (punto del mapa ↔ fila en Libros cerca).

---

← [#125 — El interruptor de Mi zona, sin texto (#292)](2026-12-05-125-el-interruptor-de-mi-zona-sin-texto-292.md) · [#127 — Comentarios etiquetados y revisión del código](2026-12-05-127-comentarios-etiquetados-y-revision-del-codigo.md) →
