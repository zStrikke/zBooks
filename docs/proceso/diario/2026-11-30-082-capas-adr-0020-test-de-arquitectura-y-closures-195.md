---
tipo: diario
fecha: 2026-11-30
sesion: 82
iteracion: "5 (v0.6.0)"
---

# #082 — Capas: ADR-0020, test de arquitectura y closures (#195, 1 de 4)

**Iteración:** 5 (v0.6.0)  ·  **Primera tarea**

## Hecho
- **ADR-0020:** controladores finos, Actions para los casos de uso, `app/Books` como vocabulario del dominio (las Actions lo usan, nunca al revés), sin capa `Services` y las lecturas a una Action solo si su consulta tiene lógica o la usará la API. Recoge la revisión del PO en la issue.
- **Test de arquitectura** (`tests/Arch`): `app/Books` sin `App\Actions` y controladores sin `Notification`, `Mail`, `ClaimLinks` ni `DB`. Tres excepciones nombradas (`BookController` y `ClaimController` con `ClaimLinks`, `HealthController` con `DB`) que se quitan en las PRs 3 y 4.
- **La closure de `/zbid`** pasa a `ZbidSearchController`, tal cual: mismo comportamiento y mismos tests. El route binding del ZBID es de la PR 2.
- **Tras la revisión del PO:** fuera el test de las closures de `routes/`. Basta con cuidarlo en la revisión, como «sin consultas en el controlador»: las reglas del ADR se aplican con criterio, no todo se blinda con tests.
- `CLAUDE.md` enlaza el ADR; CHANGELOG (`Unreleased`).

## Aprendido
- Empecé con una Action `SearchZbid` para la closure, antes de releer la revisión de la issue, que decide un route binding. La descarté sin llegar a subirla. Antes de programar una propuesta aprobada, releer sus comentarios.
- En esta sesión no hubo PHP 8.4 ni Docker, y `composer install` no pudo descargar las dependencias: **los tests, Pint y Larastan no se ejecutaron en local**, solo `php -l`. Lo dice la PR y queda para la CI.

## Siguiente paso
El PO revisa y fusiona → PR 2: route binding del ZBID y lecturas con lógica de `BookController` (`index`, `page`, `caught`).

---

← [#081 — Cierre de la v0.5.0 y retro de la iteración 4 (#196)](2026-11-30-081-cierre-de-la-v0-5-0-y-retro-de-la-iteracion-4-196.md) · [#083 — Las capas, directriz y no norma (#199)](2026-11-30-083-las-capas-directriz-y-no-norma-199.md) →
