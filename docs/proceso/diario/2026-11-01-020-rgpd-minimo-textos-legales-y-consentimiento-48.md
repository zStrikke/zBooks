---
tipo: diario
fecha: 2026-11-01
sesion: 20
iteracion: "1 (v0.2.0)"
---

# #020 — RGPD mínimo: textos legales y consentimiento (#48)

**Iteración:** 1 (v0.2.0)  ·  **Duración:** ~45 min

## Objetivo de la sesión
Tener listos los textos legales y el consentimiento antes de guardar el primer dato personal (#10).

## Hecho
- **Aviso legal** (`/legal-notice`) y **política de privacidad** (`/privacy`), enlazados desde el pie de página.
- **`config/legal.php`:** versión vigente de la política y datos del responsable, con huecos `[nombre]`, `[email de contacto]` y `[país]` hasta que se rellenen en el `.env`.
- **Consentimiento:** columnas `privacy_accepted_at` y `privacy_version` en `users`, y `App\Legal\PrivacyPolicy` con la regla de validación, cómo se guarda la aceptación y si sigue vigente.
- 13 tests nuevos (41 en total), incluido uno que comprueba que los datos de la configuración no se interpretan como HTML. Se comprobó que el de cambio de versión falla si no se compara la versión.

## Decisiones
- **Contenido en Markdown, un fichero por idioma** (`resources/markdown/legal/es/…`), y una sola vista Blade para la presentación. Primera versión en Blade por idioma; el PO preguntó en la revisión por qué no `__()` y se comparó con una tabla. `__()` trocearía el documento en decenas de claves; Markdown separa el texto de los estilos y se reutilizará en otras páginas de texto. Si falta el idioma activo, se muestra el español.
- **`legal/es/` es el idioma, no el país:** la ley aplicable es una (España, RGPD). Un catalanoparlante leerá ese mismo texto en catalán cuando exista `legal/ca/` (#53).
- **La política tiene versión** (su fecha). Si cambia de forma relevante, se sube y se pedirá aceptarla de nuevo.
- **Rutas en inglés** (`/privacy`, `/legal-notice`), como dice el ADR-0011.
- **Edad mínima de 14 años**, la habitual en España para consentir el tratamiento de datos. Confirmada por el PO.
- La casilla del formulario la pone la #10 con `PrivacyPolicy::rules()` y `PrivacyPolicy::recordAcceptance()`.

## Siguiente paso
Revisión del PR → #10 (registro web), cuando la #15 del PO esté fusionada.

---

← [#019 — Diseño de pantallas de la v0.2.0 y ayuda del tablero (#56)](2026-11-01-019-diseno-de-pantallas-de-la-v0-2-0-y-ayuda-del-table.md) · [#021 — Roles base (#15), make check y revisión del PO](2026-11-05-021-roles-base-15-make-check-y-revision-del-po.md) →
