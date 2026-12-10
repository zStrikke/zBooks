---
tipo: diario
fecha: 2026-11-28
sesion: 47
iteracion: "2 (v0.3.0)"
---

# #047 — Etiqueta para imprimir con su QR (#32)

**Iteración:** 2 (v0.3.0)

## Hecho
- **`/b/{ZBID}/label`**: la hoja A4 de la maqueta (etiqueta grande, pegatinas, tiras para el lomo y cómo prepararlo), con el botón «Imprimir o guardar como PDF». Solo la ve el poseedor.
- **QR de verdad** en la etiqueta, las pegatinas y la vista previa de la ficha. Comprobado con un lector: dice `…/c/HDTC06ZE`.
- **URL corta `/c/{ZBID}`** → ficha, con el mismo límite de intentos que el buscador.
- **ADR-0016.** 13 tests nuevos (293 en total). Al imprimir a PDF desde Chromium sale una sola página.

## Decisiones
- **Página para imprimir, no PDF en el servidor** (PO, ADR-0016): igual que la maqueta y sin dependencias; dompdf no habría respetado el diseño y Chrome sin pantalla pedía otro contenedor.
- **`bacon/bacon-qr-code` en lugar de `chillerlan/php-qrcode`:** ya estaba instalado por Fortify. Se declara como dependencia directa para no depender de que Fortify lo siga trayendo.
- **El QR no se comprueba leyéndolo en los tests:** haría falta un lector como dependencia solo para eso. Los tests comprueban la URL que lleva y el SVG; la lectura se comprobó a mano con OpenCV.

---

← [#046 — Mis libros y ficha pública del ejemplar (#109)](2026-11-28-046-mis-libros-y-ficha-publica-del-ejemplar-109.md) · [#048 — Corregir los datos de un libro (#110)](2026-11-28-048-corregir-los-datos-de-un-libro-110.md) →
