---
tipo: diario
fecha: 2026-11-28
sesion: 45
iteracion: "2 (v0.3.0), como tarea técnica"
---

# #045 — Panel del proyecto (#115)

**Iteración:** 2 (v0.3.0), como tarea técnica

## Hecho
- **`make panel`** (`scripts/panel.sh` + `php artisan zbooks:panel`): ejecuta los tests y PHP Insights, apunta la actividad de git y genera `storage/app/panel/index.html`. Un solo fichero, con Mermaid dentro, que abre sin servidor ni internet.
- **Nueve pestañas:** resumen con gráficos SVG, tests, base de datos (esquema de `pg_catalog` y diagrama ER generado), datos, Actions, rutas, calidad, pantallas validadas y contenedores.
- **Tests críticos en el código:** `->group('critico')` en los 44 del informe de la v0.2.0 (64 casos con datasets), en la aleatoriedad del ZBID y en el acceso a registrar libros y a su ficha (#108).
- 14 tests nuevos del panel.

## Decisiones
- **Los tests no se lanzan desde el comando de artisan:** heredaría las variables del `.env` de desarrollo y `RefreshDatabase` podría vaciar la base de datos que no es. Los ejecuta el script en su propio proceso y el comando solo lee sus informes.
- **Commits desde el equipo del desarrollador, PRs desde la API de GitHub:** en el contenedor no hay git. Si falta alguno, la tarjeta lo dice en vez de poner un número inventado.
- **El código del panel queda fuera de PHP Insights** (`config/insights.php`): es una herramienta de desarrollo y bajaba las notas de la app (complejidad de 99 a 92). Pint y Larastan sí lo revisan.
- **Mermaid 12.3.0** como dependencia de desarrollo, incrustado en el HTML (unos 5,5 MB): a cambio, el panel funciona sin conexión.
- **Se hizo con la PR #114 abierta**, por petición del PO: una excepción a «una sola PR a la vez» (CONTRIBUTING §1).

---

← [#044 — Registrar un libro (#108)](2026-11-28-044-registrar-un-libro-108.md) · [#046 — Mis libros y ficha pública del ejemplar (#109)](2026-11-28-046-mis-libros-y-ficha-publica-del-ejemplar-109.md) →
