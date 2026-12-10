---
tipo: diario
fecha: 2026-11-01
sesion: 16
iteracion: "0 (v0.1.0)"
---

# #016 — Cierre de la iteración 0 y v0.1.0

**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~1 h

## Objetivo de la sesión
Cerrar la v0.1.0 y revisar el estado del proyecto antes de la iteración 1.

## Hecho
- **#46:** la CI pasa a `ubuntu-24.04` fijo y a acciones con Node 24, y Dependabot vigila sus versiones.
- **[Análisis del cierre](../notas/2026-11-01-cierre-iteracion-0.md)** de issues, diario y estado.
- **[Análisis funcional v1.5](../../analisis/analisis-funcional.md)**, con la página «Cambios en la versión 1.5». La fuente pasa a Markdown (`analisis-funcional.md`) y `make analisis` genera el PDF.
- Backlog al día: títulos de #5 y #6, cambio de alcance en la épica #27 y issues nuevas #48 (RGPD mínimo, v0.2.0) y #49 (logs y errores a Slack, v1.0.0).
- Diario #002 cerrado.
- Versión `0.1.0` en `config/app.php`, CHANGELOG con su sección, etiqueta `v0.1.0` y release en GitHub.

## Decisiones
- **Histórico de versiones del análisis:** versión nueva al cerrar una iteración con cambios relevantes, con los cambios en su primera página. Las versiones anteriores se conservan, y entre versiones los cambios se apuntan en `cambios-pendientes.md`. La fuente de la v1.4 (ReportLab) no estaba en el repo, así que la v1.5 se rehízo en Markdown.
- **RGPD:** lo habitual del sector, adelantado a la v0.2.0, antes del registro.
- **Observabilidad por escalones:** primero logs diarios y Slack; después seguimiento de errores; por último métricas.
- **Mapas en desarrollo:** OpenStreetMap y Nominatim, como ya decía la #18. El proveedor de producción, antes de la #28.

## Retro de la iteración 0
- ✅ Ninguna issue planificada cambió de alcance: la fase D compensó.
- ✅ Los checks son los mismos en local y en la CI, y `master` los exige.
- ✅ La revisión del PO cambió decisiones de verdad (privacidad, idiomas, preproducción).
- ✅ Validar los tests rompiendo el código a propósito.
- 🔧 Las entradas del diario y los títulos de las issues se quedaron desfasados sin que nadie lo viera. Revisarlos en cada cierre.
- 🔧 La primera versión de la ADR-0011 se escribió antes de entender del todo lo que quería el PO. En decisiones de producto, preguntar antes de escribir.
- 🔧 La rama de la #8 se creó antes de fusionar la CI (#40) y hubo que rebasarla. Empezar cada rama desde el `master` ya actualizado.

## Siguiente paso
Sesión de refinamiento de la v0.2.0 (alcance, orden, paquetes y métrica principal) → iteración 1.

---

← [#015 — Iteración 0: README para arrancar el proyecto (#9)](2026-11-01-015-iteracion-0-readme-para-arrancar-el-proyecto-9.md) · [#017 — Presentación del avance y guía del desarrollador (#51)](2026-11-01-017-presentacion-del-avance-y-guia-del-desarrollador-5.md) →
