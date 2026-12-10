---
tipo: diario
fecha: 2026-11-28
sesion: 46
iteracion: "2 (v0.3.0)"
---

# #046 — Mis libros y ficha pública del ejemplar (#109)

**Iteración:** 2 (v0.3.0)

## Hecho
- **Mis libros** (`/books`), activado en el menú: lista de fichas de catálogo con lomo, ZBID y sello de estado; vacía, con el cajón del fichero y una invitación a registrar el primero.
- **Ficha pública** en `/b/{ZBID}`: sin sesión se ve título, autor, estado («en la estantería de un usuario»), nota, diario («un usuario», fecha solo con mes y año) y «¿Lo tienes en la mano?», desactivado hasta la v0.4.0.
- **Vista del poseedor:** migas, vista previa de la etiqueta, el ZBID en los datos, el diario con «Tú» y la fecha completa. «Descargar etiqueta», «Corregir datos» y «Liberar» salen desactivados hasta la #32, la #110 y la v0.4.0.
- **Buscador:** si el libro existe, va a la ficha; si no, avisa. El buscador y la ficha comparten un límite de 30 peticiones por minuto.
- **Perfil:** los libros registrados ya cuentan de verdad.
- 18 tests nuevos (282 en total).

## Decisiones
- **Dos etiquetas de estado:** una para el poseedor («En tu estantería») y otra pública que nunca habla de nadie («En la estantería de un usuario»).
- **Fechas en público, solo mes y año** para el registro, en la línea del ADR-0010; las franjas horarias llegan con liberar y capturar (#33).
- **El límite de intentos protege el ZBID:** junto con el formato del ADR-0015, hace inviable ir probando códigos.

## Problemas / bloqueos
- Un test de «nunca enseña el nombre de usuario» fallaba sin motivo: el nombre de prueba, `zStrikke`, aparece en el enlace del pie a GitHub. Los tests de privacidad usan ahora un nombre que no sale en ningún otro sitio.

---

← [#045 — Panel del proyecto (#115)](2026-11-28-045-panel-del-proyecto-115.md) · [#047 — Etiqueta para imprimir con su QR (#32)](2026-11-28-047-etiqueta-para-imprimir-con-su-qr-32.md) →
