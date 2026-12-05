---
tipo: adr
numero: 16
estado: aceptado
fecha: 2026-11-28
---

# ADR-0016: La etiqueta es una página para imprimir; el PDF lo hace el navegador

- **Estado:** Aceptado
- **Fecha:** 2026-11-28
- **Decisores:** PO, Claude

## Contexto

Cada libro necesita una etiqueta imprimible (#32, RF-09): una hoja A4 con la etiqueta grande, el ZBID, el QR, pegatinas y tiras para el lomo, según la maqueta de la v0.3.0. El análisis decía «etiqueta en PDF».

## Opciones consideradas

1. **Página HTML para imprimir:** estilos de impresión A4 y un botón «Imprimir o guardar como PDF». El PDF lo crea el navegador.
2. **PDF en el servidor con dompdf:** descarga directa de un `.pdf`. Dompdf no entiende flex ni grid y se lleva mal con las fuentes variables, así que la etiqueta habría que maquetarla aparte, con un diseño aproximado. Además, es una dependencia nueva.
3. **PDF en el servidor con Chrome sin pantalla** (Gotenberg o Browsershot): idéntico a la maqueta, pero añade un contenedor con Chrome en desarrollo y en producción.

## Decisión

Elegimos la **opción 1** (decisión del PO): `/b/{ZBID}/label`, solo para el poseedor, con `@page { size: A4 }`.

- **El QR** se genera al vuelo como SVG con `bacon/bacon-qr-code`, que ya llegaba con Fortify y ahora es una dependencia directa. Por eso no se añade `chillerlan/php-qrcode`, como proponía la issue. Usa corrección de errores M y apunta a la URL corta `/c/{ZBID}`, que no cambia aunque cambie la ficha.
- **En blanco y negro**, para imprimirla en casa.

## Consecuencias

**Positivas**
- Es la maqueta tal cual, con las mismas fuentes y estilos que la web. Sin dependencias nuevas ni contenedores.
- Si mañana hiciera falta un `.pdf` de verdad (por ejemplo, para enviarlo por email), la misma página sirve de plantilla para Chrome sin pantalla.

**Negativas / riesgos**
- No hay un fichero para descargar: hay que pasar por la ventana de impresión. La página explica cómo guardarlo como PDF.
- Cada navegador imprime con pequeñas diferencias. Se ha comprobado en Chromium que cabe en un A4.

**Seguimiento**
- Si alguien pide la etiqueta por email o en lote (varios libros en una hoja), revisar la opción 3.

## Referencias

- RF-09 · Issue #32 · ADR-0015 (formato del ZBID) · `docs/diseno/v0.3.0` (hoja de etiquetas A4)
