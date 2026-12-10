---
tipo: diario
fecha: 2026-12-06
sesion: 146
iteracion: "v0.7.x (consolidación)"
---

# #146 — Controladores coherentes (#311)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **`#[CurrentUser] User $user`** en vez del `user()` copiado en cinco controladores y escrito a mano en otros cinco. Las páginas que también ven los invitados (la ficha, capturar) siguen con `$request->user()`. Antes de cambiar `ClaimController` y `CatchNoticeController`, se comprobó que sus rutas exigen sesión. 🟢 Good for learning en `AccountController`.
- **`Route::pattern('zbid', …)`** en `AppServiceProvider`, y fuera los 14 `->where('zbid', …)` de `routes/web.php`. Las 93 rutas siguen iguales (métodos, direcciones, nombres y middleware), comparado con `route:list --json`.
- **Límites con nombre** (`App\Http\RateLimits`): páginas del ZBID, fotos, sitios, libros, reseñas, capturas y avisos. Ya no queda ningún `throttle:N,1` sin nombre. Las páginas del ZBID (buscador, ficha, viaje, capturar, QR, reclamar) siguen juntas, para que los códigos no se puedan ir probando (ADR-0015). Aprendido: los `throttle:N,1` sin nombre comparten el mismo contador por persona, aunque sean de rutas distintas; ahora cada grupo tiene el suyo.
- **`AnswersPlaceSearches`:** Mi zona y los buscadores de capturar comparten la respuesta.
- **Buscar el ZBID de un libro borrado** explica que no existe, en vez de llevar a una ficha que da 404.
- 🔵 Why this way en `BookRequest::holderOnly()`: 404 y no 403, para no revelar que el libro es de otra persona (ADR-0010).
- **Un test vigila** que toda acción que pide `#[CurrentUser] User` vaya tras `auth`: sin sesión daría un 500. Va en `tests/Feature`, porque los de `tests/Arch` no arrancan la aplicación.
- La tarea del `Referer` ya quedó hecha en #339.

## Siguiente paso
Lo que diga el PO. Quedan en v0.7.x: #318 (Docker), #320 (detalles) y las mejoras #293 y #281.

---

← [#145 — Las vistas solo pintan (#317)](2026-12-06-145-las-vistas-solo-pintan-317.md) · [#147 — Detalles de la revisión de código (#320)](2026-12-06-147-detalles-de-la-revision-320.md) →
