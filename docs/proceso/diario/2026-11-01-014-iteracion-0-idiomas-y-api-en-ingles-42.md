---
tipo: diario
fecha: 2026-11-01
sesion: 14
iteracion: "0 (v0.1.0)"
---

# #014 — Iteración 0: idiomas y API en inglés (#42)

**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~40 min

## Objetivo de la sesión
Decidir los idiomas antes de cerrar la v0.1.0 y dejar el contrato de la API en inglés.

## Hecho
- **ADR-0011:** código y API en inglés; web en español, inglés o catalán según cada usuario.
- Issues **#42** (API en inglés, v0.1.0) y **#43** (web multiidioma, v0.2.0).
- `APP_LOCALE=en` y textos de Problem Details en inglés.
- Descripción de `/docs/api` y PHPDoc del endpoint de salud en inglés.
- Test nuevo: la API responde en inglés aunque exista la traducción española y el cliente la pida. Se comprobó que falla con `APP_LOCALE=es`.

## Decisiones
- **Primera versión descartada:** prefijo en la URL (`/es/...`) y un middleware que forzaba el inglés en la API. El PO señaló que daba varias URL al mismo recurso y que el middleware sobraba si el idioma base es el inglés.
- **Una URL por recurso** y el idioma como preferencia: perfil → cookie → navegador → español. Lo que se busca en Google es el contenido de los libros, que no se traduce, así que el prefijo aportaba poco.
- **Español como idioma de reserva:** el público inicial está en España y el rastreador de Google indexará la web en ese idioma.
- **Sin `mcamara/laravel-localization`:** está pensado para prefijos; un middleware propio basta.
- **Catalán** por las demos en Barcelona.

## Siguiente paso
Revisión del PR → #9 (README: cómo arrancar el proyecto) y cierre de la iteración 0.

---

← [#013 — Iteración 0: esqueleto de la API v1 (#8)](2026-11-01-013-iteracion-0-esqueleto-de-la-api-v1-8.md) · [#015 — Iteración 0: README para arrancar el proyecto (#9)](2026-11-01-015-iteracion-0-readme-para-arrancar-el-proyecto-9.md) →
