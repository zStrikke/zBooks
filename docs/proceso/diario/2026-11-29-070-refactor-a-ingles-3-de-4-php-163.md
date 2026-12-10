---
tipo: diario
fecha: 2026-11-29
sesion: 70
iteracion: "4 (v0.5.0)"
---

# #070 — Refactor a inglés, 3 de 4: PHP (#163)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

## Hecho
- **Entorno de Claude con PHP 8.4:** compilado desde `php-src` (el proxy deja clonar por git, no bajar zips), con las extensiones de la CI, PostgreSQL 16 + PostGIS + `unaccent` y Redis. Composer instala desde git y PHPStan se mete a mano en la caché. Desde ahora, los tests del área tocada y el grupo `critico` se pasan en local antes del push.
- Variables PHP en inglés en Actions, controladores, notificaciones y clases de apoyo (`OpenLibrary`, `Nominatim`, `PublicMoment`, `AvatarImage`…), también en sus PHPDoc.
- Lo que la PR 2 dejó acoplado: vista y ruta `zbid.search` con `?code=`, anclas de Mi cuenta (`#profile`, `#password-section`, `#zone`, `#notices`), ids (`zbid-mobile`, `how-it-works`…) y el panel del proyecto (variables, clases, ids y JS).
- **Arreglado:** el renombrado de la PR 2 había cambiado el id de la sección «Avisos por email» (`avisos`→`open`), y el enlace volvía a Mi cuenta sin bajar a ella. Ahora es `#notices`, con un test que comprueba ancla e id.
- El panel se generó antes y después con los mismos datos: el texto visible es idéntico salvo el nombre de la ruta.
- Separada la #180 (Form Requests) de la #163, a petición del PO. Abierta la #179 para mejorar la CI más adelante.

## Aprendido
- Un renombrado por palabras no distingue un estado de Alpine de un id con el mismo nombre (`avisos`): el ancla rota no la vio ningún test. Cuando un id se usa como ancla desde PHP, conviene un test que compruebe las dos puntas.

## Siguiente paso
El PO fusiona → PR 4 (nombres en los tests; cierra la #163) → #180 (Form Requests con tests).

---

← [#069 — Refactor a inglés, 2 de 4: vistas, componentes y JS (#163)](2026-11-29-069-refactor-a-ingles-2-de-4-vistas-componentes-y-js-1.md) · [#071 — Refactor a inglés, 4 de 4: tests (#163)](2026-11-29-071-refactor-a-ingles-4-de-4-tests-163.md) →
