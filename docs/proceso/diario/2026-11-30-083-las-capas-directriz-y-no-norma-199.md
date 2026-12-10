---
tipo: diario
fecha: 2026-11-30
sesion: 83
iteracion: "5 (v0.6.0)"
---

# #083 — Las capas, directriz y no norma (#199)

**Iteración:** 5 (v0.6.0)

## Hecho
- **Revisión de la #198 con el PO:** íbamos demasiado a lo estricto. Hacer las cosas por Actions es un criterio, no una norma: se entienden excepciones por criterio propio, y no todo se blinda con tests (el de las closures de `routes/` ya salió en la #198).
- **`CLAUDE.md`:** «Estructura» como directriz (Action cuando la lógica tiene peso o la usará la API; `app/Books` es vocabulario; sin `Services`; si algo no encaja, se explica en la PR). Los tests en local pasan a recomendados: siempre `format`, `lint` y `analyse`; la CI manda.
- **ADR-0020 retirado** (estado nuevo `Retirado` en el índice) y fuera las tres reglas de arquitectura con excepciones. Se queda «`app/Books` no usa Actions», que no necesita ninguna.
- **`CONTRIBUTING.md`:** un refactor grande en varias PRs con `Part of #nº` y una lista «Seguimiento» en la issue (#195 la estrena).
- #195: PR 1 marcada; las PRs 2–4 siguen la directriz, y la 4 solo si aporta.

## Aprendido
- Una regla que necesita excepciones apuntadas desde el primer día es una directriz. Se escribe como tal y se cuida en la revisión.

## Siguiente paso
El PO fusiona → refinamiento de la v0.6.0 con `0.6.0-dev` → PR 2 de la #195.

---

← [#082 — Capas: ADR-0020, test de arquitectura y closures (#195, 1 de 4)](2026-11-30-082-capas-adr-0020-test-de-arquitectura-y-closures-195.md) · [#084 — ZBID en la ruta y lecturas en Actions (#195, PR 2)](2026-11-30-084-zbid-en-la-ruta-y-lecturas-en-actions-195-pr-2.md) →
