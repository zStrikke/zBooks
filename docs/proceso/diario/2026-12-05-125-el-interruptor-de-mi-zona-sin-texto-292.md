---
tipo: diario
fecha: 2026-12-05
sesion: 125
iteracion: "v0.7.x (consolidación)"
---

# #125 — El interruptor de Mi zona, sin texto (#292)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **Solo el switch:** fuera «activa» y «apagada» en el menú del perfil, el panel de móvil y Mi cuenta, y sus claves de `lang/es.json`. La accesibilidad no cambia: `role="switch"`, `aria-checked` y el nombre «Mi zona» por `aria-labelledby`. Sin zona sigue «elígela».
- **Test más fino:** el anterior buscaba «activa» en toda la página y lo habría encontrado igual en «activados» (pie de la campana). Ahora mira el texto dentro del botón.

## Siguiente paso
#294 (sello «Capturado por ti» en Mis libros) y después #295 (punto del mapa ↔ fila en Libros cerca).
