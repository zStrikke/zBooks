---
tipo: diario
fecha: 2026-12-03
sesion: 110
iteracion: "6 (v0.7.0)"
---

# #110 — Avisos en crudo en el layout (#259)

**Iteración:** 6 (v0.7.0)  ·  **Bug**

## Hecho
- **La banda de avisos** pinta solo frases ya traducidas (lo que mandan Fortify y `VerifyEmailResponse`); un código en kebab-case (`book-retired`, `password-updated`…) nunca sale, aunque no esté en ninguna lista. Fuera la lista fija de 16 códigos que había que mantener a mano.
- **Test nuevo** (`StatusBannerTest`): una frase sí se ve; un código inventado, uno de una palabra, uno de Fortify y uno de zBooks, no.

## Decisiones
- Olvidar recoger un código en su página ahora deja el aviso sin enseñar en lugar de enseñarlo en crudo; eso lo cazan los tests de cada pantalla, que ya comprueban el texto del aviso.

## Siguiente paso
#265: registrar como mucho 3 libros al día.

---

← [#109 — Refinamiento de la v0.7.0: gamificación (#263)](2026-12-03-109-refinamiento-de-la-v0-7-0-gamificacion-263.md) · [#111 — Avisos con el componente `<x-notice>` (#276)](2026-12-03-111-avisos-con-el-componente-x-notice-276.md) →
