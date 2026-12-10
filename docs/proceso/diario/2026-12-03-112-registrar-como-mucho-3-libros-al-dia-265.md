---
tipo: diario
fecha: 2026-12-03
sesion: 112
iteracion: "6 (v0.7.0)"
---

# #112 — Registrar como mucho 3 libros al día (#265)

**Iteración:** 6 (v0.7.0)  ·  **Historia**

## Hecho
- **#277 fusionada** (#276, avisos con `<x-notice>`).
- **El tope en `RegisterBook`:** cuenta los libros con `registered_by` del miembro desde la medianoche de Madrid (`app.display_timezone`, pasada a UTC para comparar) y, en el cuarto, lanza un error de validación `daily_limit`: vuelve al formulario con lo escrito. Bloquea la fila del miembro dentro de la transacción, como el límite de invitados (#205), para que dos envíos a la vez no se cuelen.
- **El formulario** (maquetas de la v0.7.0): con alguno registrado hoy, «Hoy puedes registrar 2 libros más.»; con el tope alcanzado, el recuadro granate ya al abrirlo («Ya llevas 3 hoy. Vuelve mañana.») y, tras enviar el cuarto, «…lo que has escrito se queda aquí.». Dice cuántos llevas de verdad, aunque se baje el tope.
- **Un libro borrado sigue contando** (`withTrashed()`, como las estadísticas del perfil): borrarlo no devuelve el hueco.
- **`config/zbooks.php`:** `books.daily_limit` = 3. Vale para todos los roles.
- **Tests:** `DailyRegistrationLimitTest` (el cuarto, la medianoche de Madrid y no la de UTC, solo los tuyos, admin y moderadores, la configuración y cuántos quedan). Capturas en Chromium comparadas con las maquetas.

## Decisiones
- Con ninguno registrado hoy no se dice nada: «Hoy puedes registrar 3 libros más» sobra en el primero.

## Siguiente paso
#266: eventos de dominio en las Actions (ADR-0023).

---

← [#111 — Avisos con el componente `<x-notice>` (#276)](2026-12-03-111-avisos-con-el-componente-x-notice-276.md) · [#113 — Eventos de dominio en las Actions (#266)](2026-12-04-113-eventos-de-dominio-en-las-actions-266.md) →
