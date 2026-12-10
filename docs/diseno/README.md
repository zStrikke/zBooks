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
| [v0.7.x](v0.7.x/) | Consolidación, publicada como v0.8.0 (la carpeta conserva su nombre): sello «Capturado por ti» en Mis libros; punto del mapa ↔ fila en Libros cerca (seleccionar, foco de teclado y globo en móvil); editar un libro (datos en 5 minutos, solo el estado y reportar un error); el género en el registro para niveles e insignias; descargar la ficha de socio | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (filas v0.7.x, #291, #281 y #293) | #294 · #295 · #291 · #281 · #293 |
| [v0.7.0](v0.7.0/) | Perfil con la ficha de socio apaisada (anverso y reverso con giro), repercusiones, nivel e insignias; ficha con repercusión, aviso de nivel y «Me ha servido»/👍; tope de 3 libros al día al registrar | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (filas v0.7.0) | #82 · #264 · #265 · #268–#271 |
| [v0.6.0](v0.6.0/) | Ficha con reseñas y media de la obra, reseñar con foto, retirar, reportar, contenido oculto y marcas finales «Retirado» y «Perdido»; fotos en el diario y foto ampliada (#217); cambiar o quitar la foto al corregir la reseña (#249) | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (filas v0.6.0, #217 y #249) | #221–#226 · #230 · #217 · #249 |
| [v0.5.0](v0.5.0/) | Ficha con pestañas (Ficha · Viaje), pestaña Viaje con mapa y paradas, sus otros estados, Libros cerca (lista, mapa y «sin especificar») y sus otros estados | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (fila v0.5.0) | #170–#173 |
| [v0.4.0](v0.4.0/) | Liberar, capturar con y sin cuenta, libro capturado, reclamar, ficha de un libro liberado o con solo la ciudad, Mis libros con «De viaje» y el email del aviso | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (fila v0.4.0) | #129–#133 |
| [v0.3.0](v0.3.0/) | Registrar libro, Mis libros (con y sin libros), ficha del ejemplar (poseedor y pública) y hoja de etiquetas A4 | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (fila v0.3.0) | #108, #109, #32 |
| [v0.2.0](v0.2.0/) | Registro, iniciar sesión, verificar email, perfil público, Mi cuenta y Mi zona (móvil y escritorio) | [Abrir el lienzo](https://claude.ai/artifact/QBqaDvURaFcYWre4CRTsUz) (privado: hay que compartirlo para que otros lo vean) | #10, #11, #16, #17, #18 |


### v0.7.x

Decisiones al validarlas (2026-12-05): en Mis libros se marca la excepción, no la regla: el sello redondo «Capturado por ti» (mano con un libro, verde y dorado como el registro de insignias) solo sale en los libros que capturaste y no registraste tú, que solo pueden estar en «En tu estantería»; los que registraste siguen siempre en Mis libros, sin sello. En móvil el sello es solo icono, con texto para el lector de pantalla y una leyenda arriba. En Libros cerca, los puntos del mapa son botones (en el orden de la lista, con nombre «3. Título, a 450 m»); al pulsar uno se agranda con anillo dorado y su fila se resalta (fondo, filo dorado y «Marcado en el mapa») y la lista se desplaza hasta ella; pasar el ratón o el foco por una fila resalta su punto; en móvil, un globo con título, distancia y «Ver en la lista». Distancias reales de Gràcia y fechas en franja. A partir de aquí, el logo nuevo y la campana en la cabecera.

Editar un libro (#291, aprobadas el 2026-12-05): los datos (título, autor, idioma y nota) solo los corrige quien registró un libro sin ISBN, en los 5 minutos siguientes, con una pastilla «Te quedan N minutos»; con ISBN, el título, el autor y el idioma vienen de la API y no se editan, pero la nota sí, en esos 5 minutos. El estado lo cambia quien tenga el libro, en cualquier momento («Cambiar el estado»), y los datos se ven sin campos, con un enlace para reportar un error. En la ficha, «Reportar un error» abre un panel con el motivo fijo («datos erróneos») y un texto obligatorio para explicar qué falla; lo revisa un moderador.

El género y la ficha para imprimir (#281 y #293, aprobadas el 2026-12-06): el registro pregunta «Género» (Femenino, Masculino o Prefiero no decirlo), obligatorio y sin texto de ayuda; lo elegido no se cambia después, y «Prefiero no decirlo» usa el masculino. Los niveles e insignias salen en femenino o en masculino según el género (tabla de palabras). La ficha de socio se descarga en una A4 apaisada con las dos caras a tamaño tarjeta, para recortar y doblar; el botón «Descargar para imprimir» sale en tu perfil y en Mi cuenta. El borrador anterior de #293 (dos A4 a doble cara) se queda en el lienzo como referencia.

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Mis libros con el sello «Capturado por ti» | [captura](v0.7.x/capturas/movil-mis-libros.png) · [html](v0.7.x/html/movil-mis-libros.html) | [captura](v0.7.x/capturas/escritorio-mis-libros.png) · [html](v0.7.x/html/escritorio-mis-libros.html) | #294 |
| Libros cerca: punto pulsado y su fila (móvil: globo con «Ver en la lista») | [captura](v0.7.x/capturas/movil-libros-cerca-globo.png) · [html](v0.7.x/html/movil-libros-cerca-globo.html) | [captura](v0.7.x/capturas/escritorio-libros-cerca-seleccion.png) · [html](v0.7.x/html/escritorio-libros-cerca-seleccion.html) | #295 |
| Libros cerca: foco de teclado en una fila resalta su punto | — | [captura](v0.7.x/capturas/escritorio-libros-cerca-foco.png) · [html](v0.7.x/html/escritorio-libros-cerca-foco.html) | #295 |
| Corregir datos: quien lo registró, sin ISBN, en los 5 minutos | [captura](v0.7.x/capturas/movil-editar-datos.png) · [html](v0.7.x/html/movil-editar-datos.html) | [captura](v0.7.x/capturas/escritorio-editar-datos.png) · [html](v0.7.x/html/escritorio-editar-datos.html) | #291 |
| Cambiar el estado: el poseedor (los datos, sin campos) | [captura](v0.7.x/capturas/movil-editar-estado.png) · [html](v0.7.x/html/movil-editar-estado.html) | [captura](v0.7.x/capturas/escritorio-editar-estado.png) · [html](v0.7.x/html/escritorio-editar-estado.html) | #291 |
| Ficha: reportar un error en los datos | [captura](v0.7.x/capturas/movil-reportar-datos.png) · [html](v0.7.x/html/movil-reportar-datos.html) | [captura](v0.7.x/capturas/escritorio-reportar-datos.png) · [html](v0.7.x/html/escritorio-reportar-datos.html) | #291 |
| Registro con el género (escritorio: sin elegir, el error) | [captura](v0.7.x/capturas/movil-registro-genero.png) · [html](v0.7.x/html/movil-registro-genero.html) | [captura](v0.7.x/capturas/escritorio-registro-genero-error.png) · [html](v0.7.x/html/escritorio-registro-genero-error.html) | #281 |
| Niveles e insignias en femenino y en masculino | — | [captura](v0.7.x/capturas/escritorio-genero-palabras.png) · [html](v0.7.x/html/escritorio-genero-palabras.html) | #281 |
| Descargar la ficha: perfil (móvil) y Mi cuenta (escritorio) | [captura](v0.7.x/capturas/movil-perfil-descargar-ficha.png) · [html](v0.7.x/html/movil-perfil-descargar-ficha.html) | [captura](v0.7.x/capturas/escritorio-cuenta-descargar-ficha.png) · [html](v0.7.x/html/escritorio-cuenta-descargar-ficha.html) | #293 |
| La hoja para imprimir: A4 apaisada con las dos caras | — | [captura](v0.7.x/capturas/hoja-ficha-a4-apaisada.png) · [html](v0.7.x/html/hoja-ficha-a4-apaisada.html) | #293 |

### v0.7.0

Decisiones al validarlas (2026-12-03): de las tres opciones de ficha apaisada se elige la C (anverso con la identidad, el nivel y la bio; reverso «Registro de insignias» con «zBooks» y los sellos fechados por mes), que gira en 3D con un botón (sin animación con «reducir movimiento»); debajo, «Lo que han provocado tus libros», «Tu nivel» (barra y escalera) y la vitrina de insignias, solo las conseguidas. Las opciones A y B se quedan en el lienzo como referencia. «Me ha servido» en reseñas y 👍 en comentarios usan el mismo icono; en tu propia reseña solo se ve a cuántos les ha servido.

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Perfil · anverso | [captura](v0.7.0/capturas/movil-perfil.png) · [html](v0.7.0/html/movil-perfil.html) | [captura](v0.7.0/capturas/escritorio-perfil.png) · [html](v0.7.0/html/escritorio-perfil.html) | #82 · #268 · #269 · #270 |
| Perfil · reverso (insignias) | [captura](v0.7.0/capturas/movil-perfil-reverso.png) · [html](v0.7.0/html/movil-perfil-reverso.html) | [captura](v0.7.0/capturas/escritorio-perfil-reverso.png) · [html](v0.7.0/html/escritorio-perfil-reverso.html) | #82 · #269 |
| Ficha con repercusión, aviso de nivel y likes | [captura](v0.7.0/capturas/movil-ficha.png) · [html](v0.7.0/html/movil-ficha.html) | [captura](v0.7.0/capturas/escritorio-ficha.png) · [html](v0.7.0/html/escritorio-ficha.html) | #268 · #270 · #271 |
| Registrar (móvil: cuántos te quedan; escritorio: al llegar al tope) | [captura](v0.7.0/capturas/movil-registrar.png) · [html](v0.7.0/html/movil-registrar.html) | [captura](v0.7.0/capturas/escritorio-registrar.png) · [html](v0.7.0/html/escritorio-registrar.html) | #265 |

### v0.6.0

Decisiones al validarlas (2026-11-30): reseñas firmadas «un lector» (el autor ve «tú»), editables 5 minutos y borradas con aviso («por el usuario» o «por un moderador»); reportar con motivo (ofensiva, spam, datos personales u otro); retirar lleva el libro a «Retirados» en Mis libros, desde donde se puede volver a liberar, y una captura también lo devuelve a circulación; sin ocultar libros desde el panel. Añadida después (#230): la ficha pública no enseña el ZBID ni ofrece acciones; capturar y demás se hacen desde la vista por ZBID (la del QR). Añadidas después (#217, aprobadas el 2026-12-02): foto al liberar y al capturar (con el aviso de privacidad si no se marca el punto), en el diario y en «Dónde está», y la foto ampliada al pulsar una miniatura; en el lienzo, filas «#217 · Fotos en el diario». Al programar la #226, el campo de la foto pasó a invitar a enseñar el ejemplar y a usar un botón con cámara.

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Ficha · tienes el libro: reseñar y retirar | [captura](v0.6.0/capturas/movil-resenar.png) · [html](v0.6.0/html/movil-resenar.html) | [captura](v0.6.0/capturas/escritorio-resenar.png) · [html](v0.6.0/html/escritorio-resenar.html) | #221 · #222 · #224 · #226 |
| Ficha · tu reseña y reportar | [captura](v0.6.0/capturas/movil-reportar.png) · [html](v0.6.0/html/movil-reportar.html) | [captura](v0.6.0/capturas/escritorio-reportar.png) · [html](v0.6.0/html/escritorio-reportar.html) | #221 · #223 |
| Retirado y perdido | [captura](v0.6.0/capturas/movil-retirado-perdido.png) · [html](v0.6.0/html/movil-retirado-perdido.html) | [captura](v0.6.0/capturas/escritorio-retirado-perdido.png) · [html](v0.6.0/html/escritorio-retirado-perdido.html) | #224 · #225 |
| Ficha pública sin ZBID | [captura](v0.6.0/capturas/movil-ficha-publica.png) · [html](v0.6.0/html/movil-ficha-publica.html) | [captura](v0.6.0/capturas/escritorio-ficha-publica.png) · [html](v0.6.0/html/escritorio-ficha-publica.html) | #230 |
| Liberar con foto | [captura](v0.6.0/capturas/movil-liberar-foto.png) · [html](v0.6.0/html/movil-liberar-foto.html) | [captura](v0.6.0/capturas/escritorio-liberar-foto.png) · [html](v0.6.0/html/escritorio-liberar-foto.html) | #217 |
| Capturar con foto (móvil: me lo quedo, solo la ciudad; escritorio: ya lo he dejado) | [captura](v0.6.0/capturas/movil-capturar-foto.png) · [html](v0.6.0/html/movil-capturar-foto.html) | [captura](v0.6.0/capturas/escritorio-capturar-foto.png) · [html](v0.6.0/html/escritorio-capturar-foto.html) | #217 |
| Ficha con fotos en el diario y en «Dónde está» | [captura](v0.6.0/capturas/movil-ficha-fotos.png) · [html](v0.6.0/html/movil-ficha-fotos.html) | [captura](v0.6.0/capturas/escritorio-ficha-fotos.png) · [html](v0.6.0/html/escritorio-ficha-fotos.html) | #217 |
| Foto ampliada al pulsar una miniatura | [captura](v0.6.0/capturas/movil-foto-ampliada.png) · [html](v0.6.0/html/movil-foto-ampliada.html) | [captura](v0.6.0/capturas/escritorio-foto-ampliada.png) · [html](v0.6.0/html/escritorio-foto-ampliada.html) | #217 |
| Corregir tu reseña con foto (móvil: la foto actual; escritorio: quitada, se puede deshacer) | [captura](v0.6.0/capturas/movil-corregir-resena.png) · [html](v0.6.0/html/movil-corregir-resena.html) | [captura](v0.6.0/capturas/escritorio-corregir-resena.png) · [html](v0.6.0/html/escritorio-corregir-resena.html) | #249 |

### v0.5.0

Decisiones al validarlas (2026-11-29): el viaje es **público**, como el diario, y vive en una **pestaña «Viaje»** de la ficha: la ficha conserva el mapa pequeño de «Dónde está*» y un enlace con el resumen, y el mapa grande solo se carga al abrir la pestaña; diario y paradas en **orden cronológico**; una captura sin decir dónde es una **parada sin sitio** («?» y una curva que se difumina) y no suma kilómetros; las paradas de solo la ciudad, con círculo y kilómetros aproximados (≈); en «Libros cerca», los libros dejados solo con la ciudad van en una lista aparte, «Sin especificar por tu zona».

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Ficha con pestañas (Ficha · Viaje) | [captura](v0.5.0/capturas/movil-ficha-viaje.png) · [html](v0.5.0/html/movil-ficha-viaje.html) | [captura](v0.5.0/capturas/escritorio-ficha-viaje.png) · [html](v0.5.0/html/escritorio-ficha-viaje.html) | #171 |
| Pestaña Viaje | [captura](v0.5.0/capturas/movil-viaje.png) · [html](v0.5.0/html/movil-viaje.html) | [captura](v0.5.0/capturas/escritorio-viaje.png) · [html](v0.5.0/html/escritorio-viaje.html) | #170 · #171 |
| Viaje: una parada, lo tiene un lector y sin viaje | [captura](v0.5.0/capturas/movil-viaje-estados.png) · [html](v0.5.0/html/movil-viaje-estados.html) | [captura](v0.5.0/capturas/escritorio-viaje-estados.png) · [html](v0.5.0/html/escritorio-viaje-estados.html) | #171 |
| Libros cerca | [captura](v0.5.0/capturas/movil-libros-cerca.png) · [html](v0.5.0/html/movil-libros-cerca.html) | [captura](v0.5.0/capturas/escritorio-libros-cerca.png) · [html](v0.5.0/html/escritorio-libros-cerca.html) | #172 · #173 |
| Libros cerca: zona apagada, sin zona y sin libros | [captura](v0.5.0/capturas/movil-libros-cerca-estados.png) · [html](v0.5.0/html/movil-libros-cerca-estados.html) | [captura](v0.5.0/capturas/escritorio-libros-cerca-estados.png) · [html](v0.5.0/html/escritorio-libros-cerca-estados.html) | #172 |

### v0.4.0

Decisiones al validarlas: «No decirlo» como opción de dónde se encontró; cada ubicación lleva un asterisco: *es la última ubicación registrada*; si solo se sabe la ciudad, un círculo sobre ella en lugar de chincheta; el estado capturado se lee «En manos de un lector»; el email lleva «Dejar de recibir estos avisos».

**Al día con lo programado (#151):** la captura pregunta primero «¿Qué haces con él?» y después un solo «dónde» (#145, #148); el email del invitado, solo con «Me lo quedo»; reclamar solo mientras el libro siga en sus manos (#132); las fechas públicas van con franja (#33).

| Pantalla | Móvil | Escritorio | Issue |
|---|---|---|---|
| Liberar un libro | [captura](v0.4.0/capturas/movil-liberar.png) · [html](v0.4.0/html/movil-liberar.html) | [captura](v0.4.0/capturas/escritorio-liberar.png) · [html](v0.4.0/html/escritorio-liberar.html) | #129 |
| Capturar con cuenta | [captura](v0.4.0/capturas/movil-capturar-con-cuenta.png) · [html](v0.4.0/html/movil-capturar-con-cuenta.html) | [captura](v0.4.0/capturas/escritorio-capturar-con-cuenta.png) · [html](v0.4.0/html/escritorio-capturar-con-cuenta.html) | #130 |
| Capturar sin cuenta | [captura](v0.4.0/capturas/movil-capturar-sin-cuenta.png) · [html](v0.4.0/html/movil-capturar-sin-cuenta.html) | [captura](v0.4.0/capturas/escritorio-capturar-sin-cuenta.png) · [html](v0.4.0/html/escritorio-capturar-sin-cuenta.html) | #131 |
| Libro capturado | [captura](v0.4.0/capturas/movil-libro-capturado.png) · [html](v0.4.0/html/movil-libro-capturado.html) | [captura](v0.4.0/capturas/escritorio-libro-capturado.png) · [html](v0.4.0/html/escritorio-libro-capturado.html) | #130 |
| Captura sin cuenta, hecha | [captura](v0.4.0/capturas/movil-capturado-sin-cuenta.png) · [html](v0.4.0/html/movil-capturado-sin-cuenta.html) | [captura](v0.4.0/capturas/escritorio-capturado-sin-cuenta.png) · [html](v0.4.0/html/escritorio-capturado-sin-cuenta.html) | #131 |
| Reclamar una captura | [captura](v0.4.0/capturas/movil-reclamar-captura.png) · [html](v0.4.0/html/movil-reclamar-captura.html) | [captura](v0.4.0/capturas/escritorio-reclamar-captura.png) · [html](v0.4.0/html/escritorio-reclamar-captura.html) | #132 |
| Ficha de un libro liberado | [captura](v0.4.0/capturas/movil-ficha-liberado.png) · [html](v0.4.0/html/movil-ficha-liberado.html) | [captura](v0.4.0/capturas/escritorio-ficha-liberado.png) · [html](v0.4.0/html/escritorio-ficha-liberado.html) | #129 · #33 |
| Ficha, solo se sabe la ciudad | [captura](v0.4.0/capturas/movil-ficha-solo-ciudad.png) · [html](v0.4.0/html/movil-ficha-solo-ciudad.html) | [captura](v0.4.0/capturas/escritorio-ficha-solo-ciudad.png) · [html](v0.4.0/html/escritorio-ficha-solo-ciudad.html) | #130 · #33 |
| Mis libros con «De viaje» | [captura](v0.4.0/capturas/movil-mis-libros-de-viaje.png) · [html](v0.4.0/html/movil-mis-libros-de-viaje.html) | [captura](v0.4.0/capturas/escritorio-mis-libros-de-viaje.png) · [html](v0.4.0/html/escritorio-mis-libros-de-viaje.html) | #129 |
| Email del aviso | [captura](v0.4.0/capturas/email-aviso.png) · [html](v0.4.0/html/email-aviso.html) | — | #133 |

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
