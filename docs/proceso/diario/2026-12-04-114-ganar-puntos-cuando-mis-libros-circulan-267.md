---
tipo: diario
fecha: 2026-12-04
sesion: 114
iteracion: "6 (v0.7.0)"
---

# #114 — Ganar puntos cuando mis libros circulan (#267)

**Iteración:** 6 (v0.7.0)  ·  **Historia**

## Hecho
- **#279 fusionada** (#266, eventos de dominio).
- **Libro de cuentas** (`point_transactions`): usuario, acción (`PointAction`), puntos, sujeto (ejemplar, entrada del diario o reseña) e `idempotency_key` única; solo `created_at`. El modelo lanza una excepción si se intenta editar o borrar una fila. Total en `users.points_total`.
- **`RecordPoints`** (Action): `insertOrIgnore` con la clave y, si entra, suma el total en la misma transacción. Un reintento o una segunda captura del mismo ejemplar no apuntan nada.
- **`AwardPoints`** (listener en cola, descubierto solo): un método por evento. +2 a quien captura y +5 a quien lo registró, una vez por ejemplar y lector; ni el invitado (hasta que reclama) ni quien lo registró cuentan como lector.
- **Reseñas:** `reconcileReview()` relee la reseña y bloquea al autor, y apunta la diferencia entre lo que suma y lo que debe sumar según cómo está (lo que dio al publicarse si se ve; si no, 0). Lo usan publicar, quitar y restaurar (evento nuevo `ReviewRestored`, desde `RestoreContent`): da igual el orden de la cola, los reintentos o un cambio en la configuración. Cada vuelta, su clave (`review_removed:{review}:{n}`).
- **Cuentas borradas:** si quien registró el libro ya no existe, quien lo captura suma igual sus +2, y un evento sin autor no falla. Los +2 y los +5 de una captura van en una sola transacción.
- **Tests:** `PointsTest` recorre el ciclo con las Actions y comprueba en cada caso que el total coincide con la suma; también la cola fuera de orden, los reintentos, un cambio en la configuración y las cuentas borradas.
- **Probado con la cola real:** con `make queue-restart`, registrar desde tinker deja el total en 0 y, unos segundos después, el worker de `queue` apunta el +1. Quedó un libro de prueba («Prueba cola #267») en la base de datos local.
- ADR-0004 (revisión del 2026-12-04) y diagrama 05 al día.
- **`make post-pull`** reinicia el worker también si cambian `config/` o `lang/` (a petición del PO): el worker los lee al arrancar y, si no, seguiría con los puntos viejos.

## Decisiones
- **Restaurar una reseña devuelve los 2 puntos** (PO, con la recomendación de Claude): ocultarla fue un error.
- **Capturar y dejarlo en otro sitio** suma capturar y liberar (PO).
- **Capturar un libro que registraste tú** no da puntos (Claude, coherente con «no cuenta como lector»).
- Sin comando para recalcular `points_total` todavía (seguimiento de ADR-0004): el test comprueba en cada caso que el total coincide con la suma.

## Siguiente paso
#268: subir de nivel.

---

← [#113 — Eventos de dominio en las Actions (#266)](2026-12-04-113-eventos-de-dominio-en-las-actions-266.md) · [#115 — Subir de nivel (#268)](2026-12-04-115-subir-de-nivel-268.md) →
