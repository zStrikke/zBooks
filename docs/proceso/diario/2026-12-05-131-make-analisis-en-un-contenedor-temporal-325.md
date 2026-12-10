---
tipo: diario
fecha: 2026-12-05
sesion: 131
iteracion: "v0.7.x (consolidación)"
---

# #131 — `make analisis` en un contenedor temporal (#325)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **El problema:** al comprobar `make analisis` tras moverlo a `scripts/analisis/` (#322), no arrancaba: nunca había corrido en Docker y usaba el Node, el Playwright global y el pandoc del PC, que aquí no hay (ya lo decía la #087).
- **Contenedor temporal:** `scripts/analisis/Dockerfile` parte de la imagen de Playwright de la misma versión que `node_modules` y añade pandoc y DejaVu, la letra de `estilo.css`. Sin DejaVu, Chromium usaba otras letras y el PDF salía con 18 páginas en vez de 17. El Makefile construye la imagen y la ejecuta con `docker run --rm` y el usuario del PC, sin pasar por `docker-compose`.
- **PDF v1.6 regenerado:** las mismas 17 páginas, letras y texto que el de master, salvo la fila del diario, que cambió en #322 (`docs/diario/`). El pie pasa de Inter (la había en el PC donde se generó) a DejaVu.

## Siguiente paso
Cuando se fusione #325: #316, #309 y #308 en la terminal, y la maqueta de #291 (editar un libro).

---

← [#130 — `docs/` como bóveda de Obsidian (#322)](2026-12-05-130-docs-como-boveda-de-obsidian-322.md) · [#132 — Nominatim: los fallos, sin caché ni error 500 (#316)](2026-12-05-132-nominatim-fallos-sin-cache-ni-500-316.md) →
