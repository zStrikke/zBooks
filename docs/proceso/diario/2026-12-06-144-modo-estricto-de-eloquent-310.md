---
tipo: diario
fecha: 2026-12-06
sesion: 144
iteracion: "v0.7.x (consolidación)"
---

# #144 — Modo estricto de Eloquent (#310)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **`Model::shouldBeStrict(! app()->isProduction())`** en `AppServiceProvider`, con un 🟢 Good for learning de lo que activa cada una de las tres opciones.
- **Ninguna carga perezosa** en la suite. Laravel solo avisa cuando el modelo llegó dentro de una lista de varios, y los tests suelen tener uno o dos. Por eso también se han recorrido 19 páginas con la demo (portada, Libros cerca, Mis libros, Mi cuenta, perfil, fichas, viajes y panel) con un test temporal: ninguna falla.
- **Lo único que salió**, en 143 tests: columnas de `users` que la factory no rellenaba (`avatar`, `bio`, `locale`, `notify_catches`…). Aprendido: `actingAs()` marca al usuario como no recién creado (`wasRecentlyCreated = false`), para que se parezca a uno leído en una sesión real, y entonces leer una columna que no tiene en memoria falla. Los valores por defecto (`locale`, `notify_catches`) van en `User::$attributes`, junto a `points_total` y `level`, y así valen también para `User::create()`. La factory solo añade las columnas que pueden ser null.
- **En el worker de la cola y los comandos**, una carga perezosa se apunta en el log en vez de lanzar: si no, el trabajo fallaría sin que se viera en ninguna página. En la web y en los tests sigue lanzando.
- **Guía del desarrollador:** qué hacer con cada una de las tres excepciones.

## Siguiente paso
Lo que diga el PO. Quedan en v0.7.x: #311, #317, #318, #320 y las mejoras #293 y #281.

---

← [#143 — Registrar el ISBN de una obra borrada (#340)](2026-12-06-143-isbn-de-una-obra-borrada-340.md) · [#145 — Las vistas solo pintan (#317)](2026-12-06-145-las-vistas-solo-pintan-317.md) →
