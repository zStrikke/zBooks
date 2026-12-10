---
tipo: diario
fecha: 2026-12-06
sesion: 137
iteracion: "v0.7.x (consolidación)"
---

# #137 — Registrar: Open Library fuera de la transacción (#309)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **`RegisterBook`** consulta Open Library antes de `DB::transaction`, solo si hay ISBN y la obra aún no está en zBooks. Antes la llamada iba dentro, con la fila del usuario bloqueada por el tope diario (#265): una respuesta lenta lo dejaba bloqueado hasta el timeout.
- **Dentro de la transacción**, la obra se busca o se crea con `firstOrCreate`, que usa `createOrFirst`: si otro registro la creó mientras tanto, la violación del índice único de `works.isbn` se atrapa (con un savepoint) y se reutiliza.
- **Tests:**
  - la llamada sale con el mismo nivel de transacción que fuera de `register()`;
  - una obra que aparece mientras se pregunta se reutiliza;
  - con la obra ya en zBooks, no se pregunta;
  - quien ya llegó al tope diario no espera a Open Library: se comprueba antes, sin bloqueo, y otra vez dentro con él.

## Pendiente
- Una obra borrada (`works` usa SoftDeletes y el índice de `isbn` no es parcial) haría fallar el registro de su ISBN. Hoy ningún código borra obras.

## Siguiente paso
#308 o #328, según diga el PO.

---

← [#136 — Reportar un error en los datos de un libro (#291, H2)](2026-12-06-136-reportar-un-error-en-los-datos-291.md) · [#138 — Índices en las claves foráneas (#308)](2026-12-06-138-indices-en-las-claves-foraneas-308.md) →
