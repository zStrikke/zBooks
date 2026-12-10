---
tipo: diario
fecha: 2026-11-29
sesion: 64
iteracion: "3 (v0.4.0)"
---

# #064 — Prueba manual: el mapa de la ciudad salía vacío (#164)

**Iteración:** 3 (v0.4.0)  ·  **Cierre**

## Hecho
- En la prueba manual, el PO elige «Madrid» al capturar y el recuadro del mapa sale vacío, sin errores en la consola.
- Reproducido aislando `ciudadBuscador` con Alpine y Leaflet en Playwright: `pintar()` no encontraba `$refs.mapa` porque `elegir()` se llama desde un botón dentro de `x-for`, y salía sin avisar.
- Arreglo: el componente guarda su raíz en `init()` y busca ahí el contenedor del mapa.

## Aprendido
- Un `return` silencioso escondió el fallo: ni error en consola ni test. Los tests de Pest no ejecutan JavaScript; para los mapas, la comprobación es en el navegador.

## Siguiente paso
Seguir con la prueba manual del PO → retro → release 0.4.0.

---

← [#063 — CLAUDE.md v2 y tests por área (#161)](2026-11-29-063-claude-md-v2-y-tests-por-area-161.md) · [#065 — Cierre de la v0.4.0 y retro de la iteración 3 (#166)](2026-11-29-065-cierre-de-la-v0-4-0-y-retro-de-la-iteracion-3-166.md) →
