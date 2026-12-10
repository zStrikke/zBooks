---
tipo: diario
fecha: 2026-12-01
sesion: 100
iteracion: "5 (v0.6.0)"
---

# #100 — El estándar de estilo, escrito (#243)

**Iteración:** 5 (v0.6.0)

## Hecho
- El PO preguntó si el proyecto sigue PSR-12. Se aplica con Pint (preset `laravel`) y PSR-4 en el autoload, pero no estaba escrito.
- `CLAUDE.md` y `CONTRIBUTING.md` lo dicen: Pint con el preset `laravel` manda; coincide con PSR-12 en lo esencial sin ser PSR-12 estricto.
- Sin cambios en `pint.json`, la CI ni el código.

## Aprendido
- El preset `laravel` de Pint no incluye el conjunto `@PSR12`: es una lista propia de reglas. Se comprobó en su código fuente, no se dio por supuesto.

## Siguiente paso
Retirar un libro deteriorado (#224), una vez fusionada esta PR.

---

← [#099 — Reportes en el panel (#223, PR 2 de 2)](2026-12-01-099-reportes-en-el-panel-223-pr-2-de-2.md) · [#101 — La demo empieza de cero cada vez (#245)](2026-12-02-101-la-demo-empieza-de-cero-cada-vez-245.md) →
