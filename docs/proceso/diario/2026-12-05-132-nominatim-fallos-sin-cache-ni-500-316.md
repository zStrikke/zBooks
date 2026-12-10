---
tipo: diario
fecha: 2026-12-05
sesion: 132
iteracion: "v0.7.x (consolidación)"
---

# #132 — Nominatim: los fallos, sin caché ni error 500 (#316)

**Iteración:** v0.7.x (consolidación)  ·  **Bug**

## Hecho
- **Un fallo ya no se guarda en caché:** `request()` devuelve `null` con cualquier error (también un 403 si nos bloquean, para no esconderlo 7 días) o con una respuesta que no es una lista de sitios con nombre y coordenadas (antes, un objeto daba un `TypeError` y un 500). Solo se guardan las respuestas correctas, también las vacías. Antes, un 503 dejaba esa búsqueda en «sin resultados» para todos durante 7 días.
- **Tras un fallo, 30 segundos de descanso:** sin caché de fallos, durante una caída seguiríamos preguntando una vez por segundo, y la política de Nominatim permite bloquear a quien insiste después de un error.
- **Un timeout ya no da 500:** se captura la `ConnectionException`, como en `OpenLibrary`. Las rutas ya traducían `null` a un 429 con «Demasiadas búsquedas. Prueba de nuevo en un momento.».
- **El límite, en un paso:** `RateLimiter::hit(...) > 1` en vez de `tooManyAttempts()` y después `hit()`, como en `GuestCaptureGuard`.
- **Tests:** el que decía «si Nominatim falla devuelve una lista vacía» pasa a tres casos (503, 429 y 403 seguidos de una respuesta correcta, que sí llega pasada la pausa), uno de la pausa y nueve de timeout o respuesta rara en las tres rutas (Mi zona, sitio al liberar y ciudad al capturar). `search()` se parte en `ask()`, y los parámetros van a `params()`, para no pasar de 20 líneas.
- **La review** cazó los 4xx, la pausa, el objeto en vez de lista, la longitud de `search()` y que faltaban las rutas de liberar y capturar.

## Siguiente paso
Cuando se fusione #316: #309 (Open Library fuera de la transacción), #308 y la maqueta de #291.

---

← [#131 — `make analisis` en un contenedor temporal (#325)](2026-12-05-131-make-analisis-en-un-contenedor-temporal-325.md) · [#133 — Documentación técnica centrada en el código (#327)](2026-12-05-133-documentacion-tecnica-centrada-en-el-codigo-327.md) →
