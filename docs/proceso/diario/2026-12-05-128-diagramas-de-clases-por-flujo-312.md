---
tipo: diario
fecha: 2026-12-05
sesion: 128
iteracion: "v0.7.x (consolidación)"
---

# #128 — Diagramas de clases por flujo (#312)

**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

## Hecho
- **`docs/diagramas/10-clases-por-flujo.md`:** siete `classDiagram` de Mermaid, uno por flujo (cuenta y perfil; registrar y Mis libros; liberar, capturar y reclamar; ver un libro y Libros cerca; reseñas y likes; moderación; gamificación), con controladores, Form Requests, Policies, Actions, clases del dominio, eventos, listeners y notificaciones.
- **Las 33 Actions**, cada una en el flujo en que se usa aunque no sea la que lanza la petición (`RateWork` y `TraceJourney` desde `ShowBook`, `RaiseLevel` desde `RecordPoints`, `BadgeCriteria` desde `AwardBadges`), y una tabla final con quién llama a cada una.
- Comprobados con `mermaid-cli`: los siete se dibujan sin errores.
- **#320:** los detalles de código de la revisión que no tenían issue (límite de likes en un paso, `CHECK` en los enums que faltan, `$fillable` explícito y un componente de iconos), en la v0.7.x.
- **Diagrama de clases en las PRs (decisión del PO):** sección «Clases que intervienen» en la plantilla, con un `classDiagram` de solo las clases de la PR cuando añade o cambia clases; si cambia un flujo, también `10-clases-por-flujo.md`. En las issues no: como mucho, de borrador en el refinamiento de una historia grande. En `CONTRIBUTING.md` §5 y `CLAUDE.md`.
- **Documentación del proyecto:** se habla de Obsidian frente a Confluence; propuesta de Claude, abrir `docs/` como bóveda de Obsidian (pendiente de decidir).

## Siguiente paso
#295, #316, #309 y #308 en la terminal.

---

← [#127 — Comentarios etiquetados y revisión del código](2026-12-05-127-comentarios-etiquetados-y-revision-del-codigo.md) · [#129 — Libros cerca: punto del mapa ↔ fila (#295)](2026-12-05-129-libros-cerca-punto-del-mapa-fila-295.md) →
