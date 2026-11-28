# Diseño

Maquetas de las pantallas antes de programarlas. Son la **referencia visual**, no el código: cada pantalla se construye después en Blade y Livewire con Tailwind, dentro de su issue.

## Cómo se trabaja

1. Las pantallas se diseñan en un **lienzo de diseño** (equivalente a Figma), donde se comentan y se ajustan.
2. Cuando están aprobadas, se guardan aquí, por versión:
   - **`capturas/`:** imágenes PNG, para verlas en GitHub o enlazarlas en una issue o un PR;
   - **`html/`:** cada pantalla exportada como HTML estático. Se abre en el navegador y permite consultar colores, tamaños y textos exactos.
3. La issue que construye la pantalla enlaza su diseño. Si al programarla algo cambia, se actualiza el diseño o se explica el motivo en el PR.

Criterios comunes: **mobile-first** (el móvil se diseña primero), los colores y tipografías de la portada (`resources/css/app.css`) y la accesibilidad básica (etiquetas en los campos, contraste suficiente y zonas táctiles de 44 px como mínimo).

## Versiones

| Versión | Pantallas | Lienzo | Issues |
|---|---|---|---|
| [v0.3.0](v0.3.0/) | Registrar libro, Mis libros (con y sin libros), ficha del ejemplar (poseedor y pública) y hoja de etiquetas A4 | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (fila v0.3.0) | #108, #109, #32 |
| [v0.2.0](v0.2.0/) | Registro, iniciar sesión, verificar email, perfil público, Mi cuenta y Mi zona (móvil y escritorio) | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (privado: hay que compartirlo para que otros lo vean) | #10, #11, #16, #17, #18 |


### v0.3.0

Regla desde esta versión: **cada pantalla, en móvil y en escritorio**.

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Registrar un libro | [captura](v0.3.0/capturas/movil-registrar-libro.png) · [html](v0.3.0/html/movil-registrar-libro.html) | [captura](v0.3.0/capturas/escritorio-registrar-libro.png) · [html](v0.3.0/html/escritorio-registrar-libro.html) | #108 |
| Mis libros | [captura](v0.3.0/capturas/movil-mis-libros.png) · [html](v0.3.0/html/movil-mis-libros.html) | [captura](v0.3.0/capturas/escritorio-mis-libros.png) · [html](v0.3.0/html/escritorio-mis-libros.html) | #109 |
| Mis libros, vacía | [captura](v0.3.0/capturas/movil-mis-libros-vacia.png) · [html](v0.3.0/html/movil-mis-libros-vacia.html) | [captura](v0.3.0/capturas/escritorio-mis-libros-vacia.png) · [html](v0.3.0/html/escritorio-mis-libros-vacia.html) | #109 |
| Ficha del ejemplar (poseedor) | [captura](v0.3.0/capturas/movil-ficha-ejemplar.png) · [html](v0.3.0/html/movil-ficha-ejemplar.html) | [captura](v0.3.0/capturas/escritorio-ficha-ejemplar.png) · [html](v0.3.0/html/escritorio-ficha-ejemplar.html) | #109, #32 |
| Ficha del ejemplar (pública) | [captura](v0.3.0/capturas/movil-ficha-ejemplar-publica.png) · [html](v0.3.0/html/movil-ficha-ejemplar-publica.html) | [captura](v0.3.0/capturas/escritorio-ficha-ejemplar-publica.png) · [html](v0.3.0/html/escritorio-ficha-ejemplar-publica.html) | #109 |
| Hoja de etiquetas (A4, por libro) | [captura](v0.3.0/capturas/etiqueta-a4.png) · [html](v0.3.0/html/etiqueta-a4.html) | | #32 |

**Ideas:** el ZBID como ticket troquelado; el formulario de alta, Mis libros y el diario como fichas de catálogo de biblioteca, con la raya roja y la fecha sellada; la nota de quien lo registró, pública y corta, como cita; la etiqueta grande con agujero de etiqueta de equipaje. La hoja A4 es en blanco y negro, para imprimirla en casa. El QR de las maquetas es un dibujo y `[dominio]` está pendiente de producción.

### v0.2.0

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Registro | [captura](v0.2.0/capturas/movil-registro.png) · [html](v0.2.0/html/movil-registro.html) | [captura](v0.2.0/capturas/escritorio-registro.png) · [html](v0.2.0/html/escritorio-registro.html) | #10 |
| Iniciar sesión | [captura](v0.2.0/capturas/movil-login.png) · [html](v0.2.0/html/movil-login.html) | [captura](v0.2.0/capturas/escritorio-login.png) · [html](v0.2.0/html/escritorio-login.html) | #11 |
| Verifica tu email | [captura](v0.2.0/capturas/movil-verificar-email.png) · [html](v0.2.0/html/movil-verificar-email.html) | [captura](v0.2.0/capturas/escritorio-verificar-email.png) · [html](v0.2.0/html/escritorio-verificar-email.html) | #10 |
| Perfil público | [captura](v0.2.0/capturas/movil-perfil-publico.png) · [html](v0.2.0/html/movil-perfil-publico.html) | [captura](v0.2.0/capturas/escritorio-perfil-publico.png) · [html](v0.2.0/html/escritorio-perfil-publico.html) | #16 |
| Mi cuenta | [captura](v0.2.0/capturas/movil-mi-cuenta.png) · [html](v0.2.0/html/movil-mi-cuenta.html) | [captura](v0.2.0/capturas/escritorio-mi-cuenta.png) · [html](v0.2.0/html/escritorio-mi-cuenta.html) | #17 |
| Mi zona | [captura](v0.2.0/capturas/movil-mi-zona.png) · [html](v0.2.0/html/movil-mi-zona.html) · sin zona: [captura](v0.2.0/capturas/movil-mi-zona-vacia.png) · [html](v0.2.0/html/movil-mi-zona-vacia.html) | [captura](v0.2.0/capturas/escritorio-mi-zona.png) · [html](v0.2.0/html/escritorio-mi-zona.html) | #18 |
| Menú de usuario | [captura](v0.2.0/capturas/movil-menu-usuario.png) (de la página real) | [captura](v0.2.0/capturas/escritorio-menu-usuario.png) (de la página real) | #95 |
| Notificaciones (campana) | [captura](v0.2.0/capturas/movil-notificaciones.png) (de la página real) | [captura](v0.2.0/capturas/escritorio-notificaciones.png) (de la página real) | #95 |

**Ideas de cada pantalla en escritorio:** la tarjeta de viaje con sellos (registro), la etiqueta troquelada con el buscador de código (login), el matasellos (verificación), la ficha de socio (perfil; en el lienzo están las tres opciones que se valoraron) y su vista previa a tamaño real (Mi cuenta). En Mi zona, el mapa de las maquetas es un dibujo: la página usa las teselas de OpenStreetMap. Las cifras, lugares y textos entre corchetes son datos de ejemplo.
