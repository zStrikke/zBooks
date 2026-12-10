---
tipo: diario
fecha: 2026-11-28
sesion: 49
iteracion: "2 (v0.3.0)"
---

# #049 — Autocompletar por ISBN con Open Library (#111)

**Iteración:** 2 (v0.3.0)

## Hecho
- **`App\Books\OpenLibrary`**: la API de libros de Open Library (`jscmd=details`) desde el servidor. Devuelve título, autor (varios, separados por comas), idioma (códigos MARC pasados a los nuestros) y portada. Guarda en caché 7 días lo que encuentra y lo que no; los fallos de red no se guardan.
- **«Buscar datos»** (`GET /books/isbn`) responde con un estado: `zbooks` (la obra ya existe y manda: los campos se rellenan y se bloquean), `found`, `not_found`, `unavailable` o `invalid`. Si cambias el ISBN, se vacía lo que rellenó la búsqueda.
- **Portada:** una obra nueva con ISBN guarda la portada de Open Library, que se ve en la ficha y en Mis libros; sin portada, la tapa de tela.
- **`Http::preventStrayRequests()`** en los tests: ninguno sale a internet por descuido.
- 27 tests nuevos (332 en total).

## Decisiones
- **Primero zBooks, luego Open Library:** si la obra ya existe, sus datos mandan (ADR-0017) y ni se pregunta fuera.
- **Lo de Open Library también manda** (PO, en la revisión): se bloquea igual que lo de zBooks, y el servidor guarda los datos de Open Library aunque se envíe otra cosa. Cambia el criterio de la issue, que decía que se podían corregir antes de guardar.
- **Mayúsculas** (PO): lo que llega todo en minúsculas o todo en mayúsculas se arregla. El título, solo la primera letra, como en español, sea cual sea el idioma; los autores, cada nombre, con «de» o «van» en minúscula. Lo que ya viene con mayúsculas y minúsculas no se toca.
- **Subir una portada propia, al backlog** (#124): en el refinamiento quedó fuera del MVP.
- **La portada se enlaza a `covers.openlibrary.org`**, sin descargarla, con `referrerpolicy="no-referrer"` para no contarle a Open Library desde qué ficha se pide. Descargarlas a nuestro almacenamiento queda para cuando haga falta.
- **Sin el botón cuando no hay JavaScript:** el formulario se ve y funciona igual, solo sin autocompletar.

---

← [#048 — Corregir los datos de un libro (#110)](2026-11-28-048-corregir-los-datos-de-un-libro-110.md) · [#050 — Cierre de la iteración 2 y v0.3.0 (#127)](2026-11-28-050-cierre-de-la-iteracion-2-y-v0-3-0-127.md) →
