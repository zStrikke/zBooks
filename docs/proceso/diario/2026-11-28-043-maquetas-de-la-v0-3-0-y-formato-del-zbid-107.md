---
tipo: diario
fecha: 2026-11-28
sesion: 43
iteracion: "2 (v0.3.0)"
---

# #043 — Maquetas de la v0.3.0 y formato del ZBID (#107)

**Iteración:** 2 (v0.3.0)

## Hecho
- **Maquetas de la v0.3.0** en el lienzo de diseño y en `docs/diseno/v0.3.0`: registrar libro, Mis libros (con y sin libros), ficha del ejemplar (poseedor y pública) y la hoja de etiquetas A4. Estilo biblioteca: ticket troquelado, fichas de catálogo y fechas selladas.
- **`App\Books\Zbid`**: lee el código como lo escriba una persona y lo muestra como `XXXX-XXXX`. **`App\Books\ZbidGenerator`**: códigos aleatorios con `random_int`, con reintento si alguno existe y error tras cinco colisiones seguidas.
- **El buscador de ZBID** de la cabecera y la portada usa el formato nuevo: enseña el código leído o avisa de que no es un ZBID, sin repetir lo escrito. Los ejemplos de la portada, el registro y el login pasan a `7K3M-Q9TD`.
- **ADR-0015 aceptado.** 18 tests nuevos.

## Decisiones
- **Cada pantalla, en móvil y en escritorio** (PO): la primera tanda mezclaba vistas y faltaban parejas.
- **La nota de quien registra es pública** (PO), corta (280 caracteres) y sin nombre: puede animar a respetar el viaje del libro. El formulario avisa de que no se pongan datos personales. Sale también en la etiqueta.
- **La ficha del poseedor enseña la etiqueta** antes del botón de descarga, para que se vea lo que se va a imprimir.
- **Hoja A4 por libro:** etiqueta grande para dentro de la cubierta, pegatinas para la contraportada y tiras para el lomo. Fuera la ficha de préstamo y la copia repetida.
- **La pantalla de libro capturado y el grupo «De viaje» de Mis libros**, a la v0.4.0 (apuntado en la épica #21).
- **La generación va en su propia clase:** PHP Insights no admite más de 5 de complejidad por clase, y así `Zbid` queda como un valor simple.

## Siguiente paso
#108: registrar un libro (tablas `works` y `books`, con el índice único del ZBID).

---

← [#042 — Refinamiento de la v0.3.0 con el MVP como marco (#106)](2026-11-28-042-refinamiento-de-la-v0-3-0-con-el-mvp-como-marco-10.md) · [#044 — Registrar un libro (#108)](2026-11-28-044-registrar-un-libro-108.md) →
