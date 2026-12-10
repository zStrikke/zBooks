---
tipo: diario
fecha: 2026-11-28
sesion: 56
iteracion: "3 (v0.4.0)"
---

# #056 — Capturar sin cuenta (#131)

**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (1 de 3)**

## Hecho
- **Sin cuenta:** el formulario y la confirmación son públicos. La entrada sale como «un invitado» (`by_guest`, para no confundirla con una cuenta borrada). Si se lo queda, `caught` sin poseedor.
- **Antispam** (`GuestCaptureGuard`): campo trampa, 3 s mínimo, 3 capturas de invitados por libro y hora, más el límite por IP.
- **Buscador público** de sitios para marcar un punto sin sesión.
- Arreglo: en móvil, las filas del diario se pisaban (fecha, qué pasó y quién).
- 399 tests; 110 críticos.

## Cambio de alcance
- El email opcional para reclamar la captura pasa de la #131 a la #132, junto con el enlace que lo usa. Así ninguna PR deja un enlace que todavía no lleva a nada.

## Siguiente paso
#133 aviso por email → #132 reclamar una captura.

---

← [#055 — Capturar un libro con cuenta (#130)](2026-11-28-055-capturar-un-libro-con-cuenta-130.md) · [#057 — Aviso por email al capturar (#133)](2026-11-28-057-aviso-por-email-al-capturar-133.md) →
