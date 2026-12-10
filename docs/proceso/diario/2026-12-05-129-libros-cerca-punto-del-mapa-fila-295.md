---
tipo: diario
fecha: 2026-12-05
sesion: 129
iteracion: "v0.7.x (consolidación)"
---

# #129 — Libros cerca: punto del mapa ↔ fila (#295)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **Los puntos son botones:** en el orden de la lista y con nombre («3. Título, a 0,5 km»). Leaflet les da `tabindex` y `role="button"`, pero un `div` no responde a Intro como un `<button>`: el test de navegador lo cazó y se escuchan Intro y espacio a mano. El mapa pasa de `role="img"` a `role="group"`, porque una imagen esconde los botones que lleva dentro.
- **En los dos sentidos:** el estado de Alpine (`selected`, `lit`) sube al contenedor de mapa y lista. Pulsar un punto marca su fila. En escritorio, la lista (con scroll propio) va hasta la fila; en móvil se abre un globo con «Ver en la lista», que baja hasta la fila y le pone el foco. El ratón o el foco en una fila resaltan su punto.
- **El globo se monta con `textContent`:** el título lo escribe quien registró el libro.
- **La review:** un toque en una fila manda un `mouseenter` emulado sin `mouseleave`, y el punto se quedaba resaltado. Las filas escuchan `pointerenter`/`pointerleave` y descartan los toques. Además, un globo abierto en móvil se cierra si, tras ensanchar la ventana, se marca otro punto con el teclado (con el ratón ya lo cerraba Leaflet).
- **`make navegador`:** seis tests nuevos (pulsar, pasar por la fila, teclado, globo en móvil, toque y globo al ensanchar), 25 en verde.

## Siguiente paso
Cuando se fusione #295: #316, #309 y #308 en la terminal, y la maqueta de #291 (editar un libro).

---

← [#128 — Diagramas de clases por flujo (#312)](2026-12-05-128-diagramas-de-clases-por-flujo-312.md) · [#130 — `docs/` como bóveda de Obsidian (#322)](2026-12-05-130-docs-como-boveda-de-obsidian-322.md) →
