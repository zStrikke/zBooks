---
tipo: diario
fecha: 2026-10-30
sesion: 5
iteracion: "Fase D (diseño)"
---

# #005 — PostGIS, API v1 y autenticación

**Iteración:** Fase D (diseño)  ·  **Duración:** ~1 h

## Objetivo de la sesión
Preparar el diseño para una futura app móvil y aprovechar la experiencia previa del PO con datos geoespaciales.

## Hecho
- Rama por defecto en GitHub cambiada a `master` (PO).
- Diagramas actualizados en el PR #1:
  - ER con `geography(Point, 4326)`, índices GiST/GIN y tabla de tokens.
  - Despliegue con `postgis/postgis` y sin Meilisearch.
  - Nuevos: **08 arquitectura web + API** y **09 secuencia de autenticación**.
- Análisis funcional **v1.3**: RF-47 a RF-51 (API), RNF-10/11, planificación de ~22 semanas.

## Decisiones (→ ADR)
- **ADR-0006:** PostgreSQL 16 + PostGIS en lugar de MySQL.
  - Cercanía con `ST_DWithin`.
  - Rutas con `ST_MakeLine`.
  - Km con `ST_Length`.
  - Salida en GeoJSON.
- **ADR-0007:** API REST `/api/v1`, construida **junto a cada funcionalidad** (opción A).
  - Web y API comparten Actions.
  - Errores RFC 9457.
  - Documentación OpenAPI con Scramble.
- **ADR-0008:** autenticación.
  - Sesión en la web (Breeze).
  - Tokens Sanctum por dispositivo en la API.
  - Verificación de email obligatoria para escribir.
- La búsqueda usa el full-text de PostgreSQL; Meilisearch pasa al backlog.
- Relatos de casos típicos en los diagramas 03, 04 y 05 (petición del PO en la revisión).
- **Nomenclatura propia:** los términos heredados de BookCrossing pasan a ser de zBooks: `BCID` → **`ZBID`** (zBooks ID) y `OBCZ` → **`ZBZ`** (Zona zBooks). Las menciones a BookCrossing solo quedan donde se habla de la web original como inspiración.
- **Timestamps y soft deletes** definidos por tabla en el ER. Los usuarios no se borran lógicamente: se anonimizan (RGPD).
- **Estado «perdido»:** el registrador original puede marcar su libro como perdido tras 12 meses sin actividad. Desde la estantería, el poseedor puede hacerlo en cualquier momento.

## Aprendido
- Sanctum no hace falta para una web Livewire en el mismo dominio: basta la sesión. Sanctum aporta los tokens para clientes externos.

## Retro rápida
- ✅ Cambiar la base de datos antes de escribir código ha salido gratis.
- 🔧 La API añade ~3 semanas: vigilar que la lógica viva solo en Actions para no duplicar trabajo.

## Siguiente paso
Revisión y merge del PR #1 → PR con ADRs 0001–0008.

---

← [#004 — Fase D: diagramas](2026-10-30-004-fase-d-diagramas.md) · [#006 — Fase D: ADRs](2026-10-31-006-fase-d-adrs.md) →
