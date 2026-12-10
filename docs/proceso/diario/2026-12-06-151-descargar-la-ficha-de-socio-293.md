---
tipo: diario
fecha: 2026-12-06
sesion: 151
iteracion: "v0.7.x (consolidación)"
---

# #151 — Descargar la ficha de socio (#293)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **`GET /account/card`** (con sesión y email verificado): siempre tu propia ficha, porque la dirección no lleva nombre de usuario. Una vista para imprimir, como la etiqueta del libro (ADR-0016), con `@page { size: A4 landscape }`.
- **Las dos caras juntas** a tamaño tarjeta: el anverso (`<x-member-card>`) y el reverso (`card-back`, que con `$printing` enseña las 5 últimas insignias y no habla de la vitrina). Marcas de corte, la línea dorada para doblar y las instrucciones.
- **Aprendido:** a 85,6 mm la cabecera de la ficha no cabía. Se pinta a 400 px, el tamaño de la vista previa de Mi cuenta, y se reduce con `transform: scale()`. Y `print-color-adjust: exact`, para que la tela verde salga al imprimir.
- **El botón «Descargar para imprimir»** en tu perfil, junto a «Dar la vuelta», y en Mi cuenta, bajo «Así te ven».
- **Tras la revisión:** el factor de escala va como número (`scale(0.8088)`): dividir medidas en `calc()` solo lo entiende Chrome reciente, y en Firefox la ficha saldría cortada. «Volver» lleva a la página de donde vienes (perfil o Mi cuenta). Desde Mi cuenta se imprime lo guardado, no lo que se está escribiendo.
- **Comprobado** con capturas del perfil y de la hoja en modo impresión, y un PDF de prueba.

## Siguiente paso
Cerrar la consolidación v0.7.x: la etiqueta `v0.7.1`, su release y la retrospectiva.

---

← [#150 — El género en el registro (#281)](2026-12-06-150-el-genero-en-el-registro-281.md) · [#152 — La consolidación es la v0.8.0](2026-12-06-152-la-consolidacion-es-la-v0.8.0.md) →
