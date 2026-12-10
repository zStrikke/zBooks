---
tipo: diario
fecha: 2026-12-01
sesion: 98
iteracion: "5 (v0.6.0)"
---

# #098 — Reportar contenido, la web (#223, PR 1 de 2)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#240 fusionada** (límite de capturas de invitados). Issue nueva **#239** (v0.11.0): el límite por libro, compartido con la API si permite capturar sin cuenta.
- **Decisiones del PO** (en la issue): se reporta también desde la ficha pública (aclaración en el ADR-0022); dos PRs (web y panel); descartar cierra reportes y restaurar vuelve a enseñar lo oculto; aviso al autor por email.
- **Modelo:** tabla `reports` (polimórfica: `review`, `journal_entry` y `book` para su nota, con `Relation::morphMap`), `UNIQUE` por persona y contenido, `withdrawn_at` y `resolved_at` (este, para el panel). Cada contenido guarda `hidden_at`, `hidden_by_id` y `restored_at` (`note_…` en `books`), con el contrato `Reportable` y el trait `HasReports`.
- **`ReportContent`** bloquea el contenido, guarda el reporte (repetir cambia el motivo y lo reactiva) y, si llega al umbral de `ModerationSettings` y no fue restaurado, lo oculta y avisa al autor (`ContentHidden`, por email, en cola y tras el commit). **`WithdrawReport`** pone `withdrawn_at`: deja de contar, pero lo oculto sigue oculto.
- **Rutas** `/reports/{review|entry|note}/{id}` (la nota, por `public_id`), con su propio limitador (20/min). `AppServiceProvider::boot()` pasa sus limitadores a `rateLimiters()` para no pasar de 20 líneas.
- **Ficha:** «Reportar» abre el formulario con el motivo en línea (Alpine), como en la maqueta; si ya lo reportaste, «Lo has reportado · Retirar». Lo oculto deja su aviso sin el texto; la pista de «Dónde está» también se oculta. El diario enseña el comentario de las liberaciones (maqueta v0.6.0). `RateWork` no cuenta las reseñas ocultas.
- **`/code-review medium`:** la nota la puede reescribir quien tiene el libro, así que su autor ya no es `registered_by` sino `note_author_id` (lo ponen `RegisterBook` y `UpdateBook` al cambiar el texto); una nota oculta no se imprime en la etiqueta; `reportedBook()` encuentra el libro aunque se borre antes de enviar el aviso; una reseña o un comentario solo por id numérico (un ULID convertido a número sería otro); y quien hace llegar al umbral también ve «Gracias…».
- Tests: `ReportContentTest` (23) y `ReportTest` en el navegador.
- **Nombres de los tests en inglés** (ADR-0011, revisión de la #159), que se me habían pasado en esta tanda: `ReviewBookTest` y `ReviewTest` (#221), `WorkRatingTest` (#222) y `PublicBookPageTest` (#230, con su constante `STATION`), en un commit aparte.

## Aprendido
- El código de los tests también va en inglés, nombres de fichero incluidos; solo `it('...')` y los comentarios en español. Los tests antiguos en español no son la pauta: se traducirán en un refactor aparte.

## Siguiente paso
Cuando se fusione la PR 1, la PR 2 de la #223: el panel (lista por contenido, ocultar, restaurar y descartar).

---

← [#097 — El límite de capturas de invitados ya no gasta intentos fallidos (#205)](2026-12-01-097-el-limite-de-capturas-de-invitados-ya-no-gasta-int.md) · [#099 — Reportes en el panel (#223, PR 2 de 2)](2026-12-01-099-reportes-en-el-panel-223-pr-2-de-2.md) →
