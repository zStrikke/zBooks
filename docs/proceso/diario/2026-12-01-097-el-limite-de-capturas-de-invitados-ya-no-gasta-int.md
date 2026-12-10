---
tipo: diario
fecha: 2026-12-01
sesion: 97
iteracion: "5 (v0.6.0)"
---

# #097 — El límite de capturas de invitados ya no gasta intentos fallidos (#205)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#237 fusionada** (ficha pública sin ZBID). Issue nueva **#238** (Post-MVP): las rutas con el mismo `throttle:N,1` comparten un único contador.
- **#205:** `GuestCaptureGuard::check()` reserva el intento del libro con `RateLimiter::hit`, que suma y devuelve el total en un paso, y si se pasa del máximo lo devuelve y da 429. Si `CaptureBook` falla (bloqueo, base de datos), `BookController::capture` lo devuelve con `refund()` y vuelve a lanzar el error.
- **`/code-review medium`:** la primera versión comprobaba antes y sumaba después de guardar. Con capturas a la vez (un bot que cambia de IP) todas leían el mismo total y se pasaban del máximo, y un fallo de la caché después de guardar daba un 500 con la captura hecha. El PO prefirió ser cauto: reservar y devolver.
- **Issue #239** (v0.11.0): si la API permite capturar sin cuenta, el límite por libro pasa a `CaptureBook` para compartirlo.
- Tests nuevos: tres capturas que fallan (con `CaptureBook` simulado) y la cuarta, ya bien, se guarda; y la reserva al comprobar (tres `check()` sin terminar y el cuarto, 429).

## Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, reportar contenido (#223).

---

← [#096 — Ficha pública sin ZBID (#230)](2026-12-01-096-ficha-publica-sin-zbid-230.md) · [#098 — Reportar contenido, la web (#223, PR 1 de 2)](2026-12-01-098-reportar-contenido-la-web-223-pr-1-de-2.md) →
