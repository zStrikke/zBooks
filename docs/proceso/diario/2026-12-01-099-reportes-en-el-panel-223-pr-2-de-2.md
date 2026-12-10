---
tipo: diario
fecha: 2026-12-01
sesion: 99
iteracion: "5 (v0.6.0)"
---

# #099 — Reportes en el panel (#223, PR 2 de 2)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#241 fusionada** (reportar, la web).
- **`ReportResource`** (Filament): una fila por contenido, que es su reporte más reciente (`whereIn max(id)` por contenido), con los pendientes en una subconsulta. Así la clave de la fila es un reporte de verdad y las acciones trabajan sobre su contenido. Filtro «con reportes pendientes» y contador en el menú.
- **Detalle:** el contenido, su autor, el libro (enlace a su ficha del panel) y todos sus reportes con quién, motivo, fecha y estado.
- **Actions** `HideContent`, `RestoreContent` y `DismissReports`, que comprueban `canModerate()` también fuera del panel (para la API). Ocultar a mano cierra los reportes y avisa al autor (`ContentHidden` con `byModerator`); restaurar usa `unhide()` (no `restore()`, que es el de `SoftDeletes`) y pone `restored_at`; descartar solo cierra los reportes.
- **`ReportPolicy`:** ver, solo moderadores; crear, editar y borrar, nunca.
- **`/code-review medium`:**
  - Volver a reportar tras un descarte no contaba (`resolved_at` se quedaba puesto).
  - Lo oculto por reportes solo se podía restaurar: ahora «Mantener oculto» lo confirma, pasa a «por un moderador» y cierra sus reportes, sin un segundo email.
  - Los reportes de un contenido borrado se quedaban pendientes para siempre: ahora se pueden descartar.
  - La fila se identifica por su último reporte: si llegaba uno nuevo, la ficha abierta daba 404. Ahora se abre y se actúa con cualquier reporte del contenido.
  - Ocultar y restaurar bloquean y recargan el contenido, como `ReportContent`.
  - Sin enlace a la ficha de un libro borrado.
  - `configure()` partidos para no pasar de 20 líneas.
- Tests: `ReportsPanelTest` (14).

## Aprendido
- `Livewire::test` no pasa por el middleware del idioma: los textos salen en inglés. Para comprobar un texto traducido del panel, una petición HTTP.
- En PostgreSQL, `count(distinct a, b)` no existe: se cuenta con una subconsulta.

## Siguiente paso
El PO revisa en local → `/code-review medium`, PR 2 (`Closes #223`) y, cuando se fusione, retirar un libro deteriorado (#224).

---

← [#098 — Reportar contenido, la web (#223, PR 1 de 2)](2026-12-01-098-reportar-contenido-la-web-223-pr-1-de-2.md) · [#100 — El estándar de estilo, escrito (#243)](2026-12-01-100-el-estandar-de-estilo-escrito-243.md) →
