---
tipo: diario
fecha: 2026-12-06
sesion: 139
iteracion: "v0.7.x (consolidación)"
---

# #139 — Contrato del buscador de direcciones (#328, PR 1 de 2)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **ADR-0025:** contratos en el dominio para los adaptadores externos, enlazados en un service provider según la configuración; sin capa `Services`.
- **`App\Geo\Geocoder`**, que `Nominatim` implementa sin cambiar lo que hace.
- **`AdapterServiceProvider`** lo enlaza con el proveedor de `zbooks.geocoder` (`GEOCODER`, por defecto `nominatim`). Un nombre desconocido falla con un mensaje que dice cuáles hay.
- **`ZoneController` y `PlaceController` piden el contrato.** Un test de arquitectura impide que nadie más que el provider use `Nominatim`. Un `GEOCODER` mal escrito falla al arrancar, no en la primera búsqueda.
- **Tests:** un Geocoder falso responde en los tres buscadores, y un `null` sigue dando 429. Los de Nominatim siguen con `Http::fake()`.
- **Decorador común** para caché y límite: valorado y descartado por ahora. El límite es de la política de Nominatim y no hay segundo proveedor.

## Siguiente paso
PR 2 de #328: `App\Books\BookLookup`, con `OpenLibrary` y `GoogleBooks` de respaldo, y `RegisterBook` e `IsbnLookupController` pidiendo el contrato.

---

← [#138 — Índices en las claves foráneas (#308)](2026-12-06-138-indices-en-las-claves-foraneas-308.md) · [#140 — Google Books de respaldo de Open Library (#328, PR 2 de 2)](2026-12-06-140-google-books-de-respaldo-328.md) →
