---
tipo: diario
fecha: 2026-11-28
sesion: 40
iteracion: "1 (v0.2.0)"
---

# #040 — Avisos de seguridad en las dependencias (#101)

**Iteración:** 1 (v0.2.0)

## Hecho
- **`master` en rojo sin tocar código:** al fusionar la #100, PHP Insights encontró 14 problemas de seguridad que el 6 de noviembre no existían. `composer audit`: 18 avisos en Laravel, cinco paquetes de Symfony y webauthn-lib (llega por Fortify).
- **Solo esos paquetes y sus dependencias:** Laravel 13.39 → 13.44, Symfony a 8.1.12/8.1.13, webauthn-lib 5.3.12 → 5.3.17 y algunas menores (Guzzle, Monolog…). Nada baja de versión.

## Problemas / bloqueos
- El Composer del entorno de Claude es más antiguo y su PHP lleva una extensión `redis` vieja: sin `--ignore-platform-reqs` quería bajar `symfony/cache` a la 7.4, y además reformateaba todo el lock. Se actualizó ignorando la plataforma local y se rehízo el lock sobre el original, para que el diff solo muestre los paquetes que cambian.

## Aprendido
- **La CI puede romperse sin cambiar nada:** los avisos nuevos llegan solos. Mismo caso que la #60; Dependabot vigila las acciones, pero no las dependencias de Composer.

---

← [#039 — Interruptor de Mi zona (#99)](2026-11-06-039-interruptor-de-mi-zona-99.md) · [#041 — Cierre de la iteración 1 y v0.2.0 (#103)](2026-11-28-041-cierre-de-la-iteracion-1-y-v0-2-0-103.md) →
