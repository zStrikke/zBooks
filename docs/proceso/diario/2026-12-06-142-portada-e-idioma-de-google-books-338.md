---
tipo: diario
fecha: 2026-12-06
sesion: 142
iteracion: "v0.7.x (consolidación)"
---

# #142 — Portada e idioma de Google Books cuando faltan (#338)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **`FallbackBookLookup`:** si el primero tiene el libro pero sin portada o sin idioma, pregunta al respaldo y rellena **solo** esos huecos. El título y el autor siguen siendo los del primero.
- Si el primero no tiene huecos, no se pregunta al respaldo. Si el respaldo no lo tiene, no responde o también le faltan, se queda lo del primero.
- **Tests:** las combinaciones en `GoogleBooksTest`, y registrar un ISBN que Open Library tiene sin portada, que acaba con la de Google Books y el título de Open Library.
- **Tras la revisión:**
  - Con la cuota de Google agotada (429), Google Books descansa una hora, como Nominatim tras un fallo. Así no se espera ni se gasta una petición por cada libro sin portada.
  - El idioma que rellena Google manda sobre el escrito, como el de Open Library (ADR-0017): «Buscar datos» ya lo enseña bloqueado. Un test lo deja claro.
  - Los avisos de «Buscar datos» ya no nombran solo a Open Library.
- ADR-0025, con el coste en espera.

## Siguiente paso
Lo que diga el PO: queda #340 (registrar el ISBN de una obra borrada), que hoy no puede pasar.

---

← [#141 — Reportar sin salir de zBooks (#339)](2026-12-06-141-reportar-sin-salir-de-zbooks-339.md) · [#143 — Registrar el ISBN de una obra borrada (#340)](2026-12-06-143-isbn-de-una-obra-borrada-340.md) →
