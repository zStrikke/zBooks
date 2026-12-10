---
tipo: diario
fecha: 2026-11-29
sesion: 63
iteracion: "3 (v0.4.0)"
---

# #063 — CLAUDE.md v2 y tests por área (#161)

**Iteración:** 3 (v0.4.0)  ·  **Cierre**

## Hecho
- El PO propone su versión del `CLAUDE.md`; repaso de puntos fuertes y débiles y se aplica con los ajustes: comandos reales, commits con tipo en inglés y descripción en español, la regla de `master` explícita y comprobaciones concretas.
- **Tests (decisión del PO):** se sigue escribiendo el test primero, pero antes del push solo estilo, análisis, tests de lo tocado y grupo `critico`. La suite completa la pasa la CI; si falla algo ajeno, se arregla en la misma PR. Cambios transversales: `make check` en local.
- Hook de pre-push versionado (`.githooks/pre-push`, `make lint analyse`); `make setup` lo activa y `make hooks` en copias ya instaladas.
- `master` no tiene protección de rama: aviso al PO.

## Siguiente paso
Activar la protección de `master` (PO) → prueba manual → retro de la iteración 3 → release 0.4.0.

---

← [#062 — CLAUDE.md y cómo trabajar con Claude (#159)](2026-11-29-062-claude-md-y-como-trabajar-con-claude-159.md) · [#064 — Prueba manual: el mapa de la ciudad salía vacío (#164)](2026-11-29-064-prueba-manual-el-mapa-de-la-ciudad-salia-vacio-164.md) →
