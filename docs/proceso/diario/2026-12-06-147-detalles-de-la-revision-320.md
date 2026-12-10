---
tipo: diario
fecha: 2026-12-06
sesion: 147
iteracion: "v0.7.x (consolidación)"
---

# #147 — Detalles de la revisión de código (#320)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
Cuatro commits, uno por detalle:
- **Likes:** el límite se comprueba y se suma en un paso (`hit() > 30`), como en `GuestCaptureGuard`.
- **`CHECK` en los enums de texto** que no lo tenían: `reports.reason`, `point_transactions.action`, `user_badges.badge` y `users.level`, con los valores escritos en la migración. `EnumsEnBaseDeDatosTest` compara los nueve `CHECK` con sus enums y falla si un enum gana un caso sin migración.
- **`$fillable` explícito** en `Book`, `JournalEntry` y `Review`. Quedan fuera, a propósito, `status` y `current_holder_id`, el enlace para reclamar y la moderación: las Actions los cambian con `forceFill()`. Con el modo estricto (#310), los 51 tests que los asignaban en masa lo dijeron enseguida, y ahora preparan los casos con `forceFill()`/`forceCreate()`. `CamposProtegidosTest` fija la decisión.
- **`<x-app-icon>`** para el candado, la mano de 👍 y el ojo, que se repetían 12 veces. No se llama `<x-icon>` porque ese nombre ya lo registra blade-icons (lo trae Filament).

**Tras la revisión:**
- El test de los `CHECK` cubre también `journal_entries.location_kind`. `user_zones.mode` queda fuera, explicado: su `CHECK` es compuesto y aún no admite `area`.
- `<x-app-icon>` falla con un mensaje claro si el icono no existe, y cada icono conserva sus atributos (el candado, con esquinas rectas, como antes).
- En producción, una asignación en masa fuera de `$fillable` no lanza (sería un 500), pero se apunta como error en el log, en vez de perderse en silencio.

## Siguiente paso
Lo que diga el PO. Quedan en v0.7.x: #318 (Docker) y las mejoras sin refinar #293 y #281.

---

← [#146 — Controladores coherentes (#311)](2026-12-06-146-controladores-coherentes-311.md) · [#148 — Docker en desarrollo (#318)](2026-12-06-148-docker-en-desarrollo-318.md) →
