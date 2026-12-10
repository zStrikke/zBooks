---
tipo: diario
fecha: 2026-11-28
sesion: 55
iteracion: "3 (v0.4.0)"
---

# #055 — Capturar un libro con cuenta (#130)

**Iteración:** 3 (v0.4.0)  ·  **Primera tanda (3 de 3)**

## Hecho
- **Capturar** desde «Lo he encontrado» en la ficha, en cualquier estado menos si ya lo tengo (diagrama 03). Mismo bloqueo de fila que al liberar.
- **Dónde lo encontré:** ciudad o pueblo con autocompletado (`/places/cities`, Nominatim solo con poblaciones, público para la #131), un punto con el aviso de sitios públicos, o no decirlo.
- **«¿Qué haces con él?»:** me lo quedo (a mi estantería) o ya lo he dejado (entradas «capturado» y «liberado», con su punto).
- **Libro capturado:** matasellos con la ciudad, su viaje hasta ahora y qué hacer.
- El mapa para marcar un punto y el aviso de sitios públicos son ahora piezas compartidas con liberar.
- Mis libros: si alguien captura un libro que tenía otro usuario, a este le sigue en «De viaje». El perfil cuenta los capturados.
- Diagrama 04 al día. 386 tests; 102 críticos.

## Siguiente paso
Fin de la primera tanda: revisión del PO. Después, la segunda: #131 capturar sin cuenta → #133 aviso por email → #132 reclamar.

---

← [#054 — Privacidad del ciclo (#33)](2026-11-28-054-privacidad-del-ciclo-33.md) · [#056 — Capturar sin cuenta (#131)](2026-11-28-056-capturar-sin-cuenta-131.md) →
