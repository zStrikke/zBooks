---
tipo: diario
fecha: 2026-12-04
sesion: 121
iteracion: "6 (v0.7.0)"
---

# #121 — La demo con puntos, niveles e insignias (#272)

**Iteración:** 6 (v0.7.0)  ·  **Técnica**

## Hecho
- **#289 fusionada** (#285, la vista previa de Mi cuenta con la ficha apaisada).
- **La demo vive su historia en orden:** primero crea los libros; luego cada paso del diario de todos ellos, ordenado por fecha, con el reloj en ese momento (`Carbon::setTestNow`) y su evento de dominio (`BookRegistered`, `BookReleased`, `BookCaught`). Los puntos y las insignias salen de los mismos listeners que en la web, y `earned_at` es el día real: el «Registro de insignias» enseña meses distintos.
- **En síncrono:** `zbooks:demo` pone la cola en `sync` y quita la transacción que envolvía el seeder. Con ella, los eventos (`ShouldDispatchAfterCommit`) esperaban al final y salían todos con la hora de ahora; cada paso va en su propia transacción.
- **Resultado:** 110 movimientos de puntos; nueve personas en Lector habitual y demo_ana en Lector; Primer vuelo, Primera captura y Relevo repartidas. Al entrar, cada una ve el aviso de su nivel y sus insignias.
- **Tests:** cuatro en `DemoTest`, con la cola en `null` para que fallen si los eventos no salen en síncrono: total = suma del libro de cuentas y nivel acorde, «Primer vuelo» con la fecha de la primera liberación, cada insignia cumple sus reglas y un invitado no da puntos.

## Siguiente paso
#286: `/u/{username}` pasa a `/user/{username}`.

---

← [#120 — La vista previa de Mi cuenta, con la ficha apaisada (#285)](2026-12-04-120-la-vista-previa-de-mi-cuenta-con-la-ficha-apaisada.md) · [#122 — Cierre de la v0.7.0 y retro de la iteración 6 (#301)](2026-12-04-122-cierre-de-la-v0-7-0-y-retro-de-la-iteracion-6-301.md) →
