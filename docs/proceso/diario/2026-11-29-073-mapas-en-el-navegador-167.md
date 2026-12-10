---
tipo: diario
fecha: 2026-11-29
sesion: 73
iteracion: "4 (v0.5.0)"
---

# #073 — Mapas en el navegador (#167)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

## Hecho
- **Pest Browser** (Playwright y Chromium) y cuatro tests en `tests/Browser/MapasTest.php`, en el grupo `navegador`:
  - liberar: el mapa arranca y la chincheta va donde se toca;
  - capturar con «Ciudad o pueblo»: el mapa pequeño pinta el círculo (el fallo de #164);
  - la ficha: chincheta si se liberó en un punto, círculo si solo se sabe la ciudad.
- Nada sale a internet: teselas en línea (una imagen transparente) y `Http::fake` para Nominatim, con `Http::preventStrayRequests()`.
- El grupo `navegador` queda fuera de la suite normal (`phpunit.xml`) y tiene su propio job en la CI, con caché de Chromium y las capturas de los fallos como artefacto.
- **El test pilló un fallo real en `master`:** desde la #178, los mapas de liberar, capturar y la ficha no arrancaban. El script de renombrado no tocó `...opciones` (excluía lo que va detrás de un punto) y `node --check` no lo ve, porque es un error de ejecución. Arreglado. Lo vi fallar con el fallo y pasar con el arreglo.
- En `composer.lock` solo entran los paquetes nuevos: se rehízo sobre el original para no actualizar nada más.

## Aprendido
- La acción de la retro funcionó a la primera: el fallo es justo del tipo de #164 (JS que no ejecuta ningún test). Un renombrado automático de JS necesita una prueba que lo ejecute, no solo `node --check`.
- En el contenedor de PHP no hay Node ni Chromium, así que hoy los tests de navegador se ejecutan en la CI o fuera de Docker.

## Siguiente paso
El PO fusiona → tanda 2: #170 (recorrido y km).

---

← [#072 — Form Requests (#180)](2026-11-29-072-form-requests-180.md) · [#074 — Recorrido y kilómetros (#170)](2026-11-29-074-recorrido-y-kilometros-170.md) →
