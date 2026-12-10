---
tipo: diario
fecha: 2026-12-06
sesion: 138
iteracion: "v0.7.x (consolidación)"
---

# #138 — Índices en las claves foráneas (#308)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **Cuatro índices**, con su `down`: `books (registered_by, created_at)`, `books.work_id`, `journal_entries (user_id, type)` y `reviews.user_id`. Un 🟢 Good for learning en la migración explica por qué PostgreSQL no indexa las claves foráneas y en qué orden van las columnas de un índice compuesto.
- **`EXPLAIN` antes y después** con la demo (48 libros, 123 entradas). Con tan pocas filas, PostgreSQL recorre la tabla igual: le sale más barato. Con `enable_seqscan = off`, antes no había índice que usar y ahora las cuatro consultas usan el suyo, tres sin tocar la tabla (Index Only Scan). Aprendido: el índice único `reviews (book_id, user_id)` «servía» para buscar por `user_id`, pero recorriéndolo entero.
- **Un test** comprueba que los cuatro índices existen.
- **Obsidian**, en un commit aparte (decisión del PO): de `docs/.obsidian/` solo se versiona `app.json`; plugins, apariencia y estado, al `.gitignore`. Lo que genera Obsidian (notas, bases) no se ignora.

## Pendiente
- Los índices de `*hidden_by_id` y `note_author_id` esperan a borrar la cuenta (#218), como decía la issue.

## Siguiente paso
#328 (contratos y service provider para la geocodificación y el ISBN).

---

← [#137 — Registrar: Open Library fuera de la transacción (#309)](2026-12-06-137-open-library-fuera-de-la-transaccion-309.md) · [#139 — Contrato del buscador de direcciones (#328, PR 1 de 2)](2026-12-06-139-contrato-del-buscador-de-direcciones-328.md) →
