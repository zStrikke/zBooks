# Cambios pendientes para la próxima versión del análisis

Lista de lo que cambia respecto al [análisis funcional vigente](analisis-funcional.md) (v1.6). Se va llenando durante las iteraciones y se vacía al publicar la siguiente versión: entonces pasa a la página «Cambios en la versión X» del documento.

Cada línea indica la sección afectada y la decisión que lo justifica (ADR, issue o diario).

## Pendientes

- **RF-23 y RF-24 (reseñas):** la reseña es de un **ejemplar**, solo mientras está en tu estantería, una por persona y ejemplar, firmada «un lector» (ADR-0010); editar 5 minutos, borrar siempre. La media de la obra va en la ficha del ejemplar. #221, #222.
- **RF-25 y RF-26 (panel y moderación):** «reportar» en lugar de «denunciar»; ocultado automático al llegar a un umbral configurable (ADR-0021). En el panel, zonas de usuarios solo para el admin; sin suspender cuentas. #220, #223.
- **Ciclo del libro:** «retirado» lo marca quien lo registró con el libro en su estantería, cuando quiera (no hace falta que esté estropeado); «perdido», una tarea a los 12 meses sin actividad de un libro liberado o en manos de un invitado; capturar reactiva los dos. Entran en la v0.6.0 (antes Post-MVP). #224, #225.
- **Ficha pública y reportes:** el ejemplar tiene una ficha pública sin el ZBID, que pasa a ser código de posesión (ADR-0022); desde ella también se reporta. #230.
- **Fotos en el diario:** al liberar y al capturar, solo miembros verificados, con aviso de no enseñar caras ni el sitio exacto; se abren ampliadas. Entran en la v0.6.0 (antes Post-MVP). #217, #249.
- **Gamificación (sección 6, RF-27 a RF-31):** enseña repercusiones (lectores, km, libros en circulación) más que puntos. Tabla de puntos revisada y sin límites diarios; nadie registra más de 3 libros al día; insignias y niveles nuevos; aviso en la web; likes sin puntos; sin rankings ni configuración en el panel (#273). ADR-0004 revisado, ADR-0023. Nota del refinamiento de la v0.7.0, #263.
- **Planificación (versiones):** la consolidación de la v0.7.0 se publica como v0.8.0, porque trae funciones nuevas (editar un libro, el género, la ficha para imprimir, Google Books). El plan se corre una versión: Blog y páginas públicas v0.9.0, Eventos v0.10.0, Importación y social v0.11.0, API v1 v0.12.0. `CONTRIBUTING.md` §6, PO 2026-12-06.
- **Planificación (iteraciones):** después de cada release, una iteración de consolidación para pulir la UX (la primera, la v0.8.0; su nombre `v0.X.x` lo sustituye la regla de `CONTRIBUTING.md` §6). La v0.9.0 es «Blog y páginas públicas» (portada, FAQ, guía e insignias; épicas #25 y #299); dónde van los canales se decide en su refinamiento. Retro de la v0.7.0, #301.
- **CU-04 y RF-15 (recorrido):** el viaje va en una pestaña «Viaje» de la ficha, pública; una captura sin decir dónde es una parada sin sitio que no suma km; las paradas de solo la ciudad suman km aproximados (≈). Sin «Reproducir viaje» en el MVP. ADR-0018 (revisión 2026-11-29), #175.
- **RF-20 (Libros cerca):** con Mi zona encendida, los libros **liberados** cuya última ubicación es un punto dentro del radio, del más cerca al más lejos y con distancia aproximada; sin zona o apagada, invita a activarla. La lista «sin especificar por tu zona» sale del MVP: ningún libro liberado tiene solo la ciudad (#173, Post-MVP). #172.
- **Arquitectura (sección técnica):** validación de formularios en Form Requests y reglas de dominio en las Actions (ADR-0019). Las capas (controladores finos, Actions cuando la lógica tiene peso o la usará la API, `app/Books` como vocabulario del dominio, sin `Services`) son una directriz de `CLAUDE.md`, no una norma: ADR-0020 retirado (#195, #199). El ZBID se resuelve con un route binding.
- **Calidad y entorno:** tests de navegador con Pest Browser y Playwright para los mapas (grupo `navegador`, `make navegador`, job propio en la CI). #167, #202.
- **Datos de demostración:** `zbooks:demo` (`make demo`), Barcelona con personas ficticias; nunca en producción. #34, #191.
