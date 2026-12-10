---
tipo: diario
fecha: 2026-12-06
sesion: 140
iteracion: "v0.7.x (consolidación)"
---

# #140 — Google Books de respaldo de Open Library (#328, PR 2 de 2)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **`App\Books\BookLookup`**, el contrato de los datos por ISBN. Lo implementan `OpenLibrary` y la nueva `GoogleBooks`, que comparten la caché en un trait (`RemembersLookups`).
- **`FallbackBookLookup`** pregunta a uno y, si no tiene el libro, al siguiente. Solo responde «no existe» si ninguno lo tiene; si alguno no respondió, «no responde».
- **`AdapterServiceProvider`** encadena los de `BOOK_LOOKUP` (por defecto `open_library,google_books`). Un nombre desconocido falla al arrancar, como con el geocoder.
- **`RegisterBook` e `IsbnLookupController` piden el contrato.** Un test de arquitectura impide usar `OpenLibrary` o `GoogleBooks` fuera del provider.
- **Google Books sin clave** (PO): un límite diario por IP, suficiente para unas pocas consultas. `GOOGLE_BOOKS_KEY` es opcional. La portada llega en http y se pasa a https.
- Los tests de `IsbnOpenLibraryTest` fijan `book_lookup = open_library`: son de Open Library sola.
- **Tras la revisión:**
  - Google Books solo acepta un resultado con el ISBN pedido.
  - Cada cliente espera 3 s como mucho (6 s con respaldo, antes 4).
  - Los clientes solo atrapan `ConnectionException`: el `Throwable` de antes escondía, en los tests, las peticiones sin simular (salió una en `RegistrarLibroTest`).

## Siguiente paso
#328 terminada. Siguiente, lo que diga el PO.

---

← [#139 — Contrato del buscador de direcciones (#328, PR 1 de 2)](2026-12-06-139-contrato-del-buscador-de-direcciones-328.md) · [#141 — Reportar sin salir de zBooks (#339)](2026-12-06-141-reportar-sin-salir-de-zbooks-339.md) →
