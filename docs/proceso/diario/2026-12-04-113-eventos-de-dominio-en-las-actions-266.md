---
tipo: diario
fecha: 2026-12-04
sesion: 113
iteracion: "6 (v0.7.0)"
---

# #113 — Eventos de dominio en las Actions (#266)

**Iteración:** 6 (v0.7.0)  ·  **Técnica**

## Hecho
- **#278 fusionada** (#265, tope de 3 libros al día).
- **Seis eventos en `app/Events`**, con `SerializesModels` y `ShouldDispatchAfterCommit`: se lanzan dentro de la transacción pero solo salen si termina bien. Una regla de `tests/Arch` obliga a que todos lo implementen.
- **Quién lanza cada uno:** `RegisterBook` → `BookRegistered`; `ReleaseBook` → `BookReleased`; `CaptureBook` → `BookCaught` y, si lo deja en otro sitio, también `BookReleased`; `ClaimCapture` → `CaptureClaimed` (solo si de verdad la reclama); `ReviewBook` → `ReviewPublished`; `DeleteReview` (nueva, sale del controlador) y la moderación → `ReviewRemoved`.
- **`ReviewRemoved`** al ocultar una reseña: con `HideContent` solo si no estaba ya oculta y con `ReportContent` al pasar el umbral. Una oculta que luego se borra lo lanza otra vez; los listeners serán idempotentes (ADR-0004).
- **Invitados:** `BookCaught` sale igual, con `by_guest`; quien escuche decide no puntuar hasta `CaptureClaimed`.
- **De paso:** `ReviewBook::create`, `ReleaseBook::record`, `CaptureBook::record` y `HideContent::hide` bajan de 20 líneas.
- **`DeleteReview`** recarga y bloquea la reseña: dos envíos a la vez no la borran ni lanzan el evento dos veces.
- **Tests:** `DomainEventsTest`, con `Event::fake()` para cada Action y los casos en que no debe salir nada, y `DomainEventsAfterCommitTest`, sin fake: un evento lanzado en una transacción que se deshace no llega al listener (falla si se quita `ShouldDispatchAfterCommit`).

## Decisiones
- El aviso por email de la captura (`App\Notifications\BookCaught`) se queda en `CaptureBook` por ahora: pasarlo a un listener no aporta nada en esta historia.
- Restaurar una reseña oculta no lanza nada. Si debe devolver los 2 puntos, se decide en la #267.

## Siguiente paso
#267: ganar puntos cuando mis libros circulan (`point_transactions` y el listener en cola).

---

← [#112 — Registrar como mucho 3 libros al día (#265)](2026-12-03-112-registrar-como-mucho-3-libros-al-dia-265.md) · [#114 — Ganar puntos cuando mis libros circulan (#267)](2026-12-04-114-ganar-puntos-cuando-mis-libros-circulan-267.md) →
