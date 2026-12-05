# Changelog

Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [SemVer](https://semver.org/lang/es/).

## [Unreleased]

### Added
- Maquetas y refinamiento de editar un libro (#291) en `docs/diseno/v0.7.x` y `docs/proceso/notas/`: «Corregir datos» para quien registró el libro, en los 5 minutos siguientes («Te quedan N minutos»; con ISBN, solo la nota); «Cambiar el estado» para quien lo tiene, con los datos sin campos; y «Reportar un error» en los datos desde la ficha.
- Documentación técnica centrada en el código (#327): [glosario](docs/glosario.md) del dominio en español ↔ el código en inglés, [capas](docs/arquitectura/capas.md) (por dónde pasa una petición y qué vigilan los tests), [plantilla de nota de módulo](docs/modulos/_plantilla.md) y la nota piloto del [módulo Viaje](docs/modulos/viaje.md) (liberar, capturar, reclamar y perdidos), que recoge su diagrama de clases. La plantilla de PR recuerda actualizar la nota del módulo y el glosario.
- `docs/` como bóveda de Obsidian (#322): ajustes compartidos en `docs/.obsidian/app.json` (enlaces Markdown relativos, adjuntos en `_adjuntos/`, carpetas `html/` de las maquetas excluidas), portada `docs/Inicio.md` y frontmatter en diario, notas, ADRs y diagramas de flujo para filtrarlos.
- Libros cerca: el punto del mapa unido a su fila (#295). Los puntos son botones, en el orden de la lista y con nombre («3. La sombra del viento, a 0,5 km»), que se alcanzan con el tabulador y se pulsan con Intro o espacio. Al pulsar uno, crece con anillo dorado y su fila se resalta («Marcado en el mapa»). En escritorio la lista, que ahora se desplaza por dentro, va hasta la fila; en móvil sale un globo con el título, la distancia y «Ver en la lista». Pasar el ratón o el foco por una fila resalta su punto. Bajo el mapa, una ayuda dice que los números se pueden pulsar.
- Diagramas de clases por flujo (#312) en `docs/diagramas/10-clases-por-flujo.md`: cuenta y perfil, registrar y Mis libros, liberar, capturar y reclamar, ver un libro y Libros cerca, reseñas y likes, moderación, y gamificación. Entre los siete salen las 33 Actions, con una tabla de dónde está cada una y quién la llama. Las PRs que añaden o cambian clases llevan un `classDiagram` con esas clases en la descripción (plantilla de PR, `CONTRIBUTING.md` §5 y `CLAUDE.md`).
- Sello «Capturado por ti» en Mis libros (#294): en «En tu estantería», los libros que capturaste sin haberlos registrado llevan un sello redondo junto al título (verde y dorado, con una mano que sostiene un libro). Debajo, el autor y dónde lo capturaste, y en escritorio la fecha. En móvil el sello va sin texto: el texto queda para el lector de pantalla y una leyenda arriba lo explica. Los que registraste tú no llevan sello, estén donde estén. Solo en Mis libros, nunca en la ficha pública (ADR-0010).
- Maquetas de la consolidación v0.7.x (#294, #295) en `docs/diseno/v0.7.x`: en Mis libros, el sello «Capturado por ti» en los libros que capturaste sin haberlos registrado (se marca la excepción; la issue pedía marcar los registrados); en Libros cerca, el punto del mapa unido a su fila (al pulsarlo, al pasar por la fila y, en móvil, un globo con «Ver en la lista»). Desde aquí, el logo actual y la campana en la cabecera.

### Changed
- Diario, notas y aprendizajes pasan a `docs/proceso/` (#327): son la historia del proyecto, no la referencia técnica. El hook de inicio de Claude lee `docs/proceso/diario/`. `docs/Inicio.md` se reorganiza en torno al código.
- El diario pasa de `docs/DIARIO.md` a una nota por sesión en `docs/diario/` (#322); el hook de inicio de Claude lee la última. Las clases por flujo, una nota por flujo en `docs/diagramas/clases-por-flujo/`. Las guías, a `docs/guias/`; las herramientas del PDF del análisis, a `scripts/analisis/`; las capturas de la v0.1.0, a `docs/diseno/v0.1.0/`.
- `make analisis` genera el PDF del análisis en un contenedor temporal con pandoc y Chromium (`scripts/analisis/Dockerfile`), sin instalar nada en el PC (#325).
- El interruptor de Mi zona va sin texto, solo el switch (#292), en el menú del perfil, el panel de móvil y Mi cuenta. Salen «activa» y «apagada» y sus claves de `lang/es.json`. El lector de pantalla sigue anunciando «Mi zona, interruptor, activado» (`role="switch"`, `aria-checked` y `aria-labelledby`). Sin zona guardada sigue diciendo «elígela».
- Guía del desarrollador: tres reglas para las migraciones (la fecha del nombre decide el orden y hay migraciones con fecha futura, sin usar clases de la app y un `CHECK` para cada enum de texto).
- Primeros comentarios etiquetados en el código, con fin didáctico y sin cambiar nada de lo que hace: 30 «Why this way» y «Good for learning» en los flujos principales (registrar, liberar, capturar y reclamar, puntos y niveles, Libros cerca y viaje con PostGIS, moderación, likes y privacidad). Se encuentran con `grep -rn "Why this way\|Good for learning" app`.
- Comentarios etiquetados (#297): «Why this way» y «Good for learning» van en el código, como comentarios permanentes; «Must see» y «Should see», en el diff de la PR (`CONTRIBUTING.md` §5). Versión `0.7.1-dev` (consolidación v0.7.x).

### Fixed
- Buscadores de sitio (Mi zona, liberar y capturar) cuando Nominatim falla (#316): un error ya no se guarda en caché 7 días como «sin resultados», y un timeout o una respuesta que no es una lista de sitios ya no dan un error 500. En todos los casos se pide probar en un momento, como con el límite propio, y durante 30 segundos no se vuelve a preguntar a Nominatim. El límite de una búsqueda por segundo se comprueba y se suma en un solo paso, para que dos a la vez no pasen las dos.
- La cabecera, la campana y el menú ya no anuncian versiones que han salido sin traer lo anunciado (#297). «Capturas de tus libros», «Libros liberados cerca» y «Zonas» dicen «próximamente», como «Mensajes privados» (antes «pronto»), y el pie de la campana dice que de momento avisamos por email (si los avisos están activados). Las versiones anunciadas están en `config/zbooks.php` (`coming_soon`) y un test falla si alguna es igual o anterior a la última publicada en el CHANGELOG.

### Removed
- PDFs del análisis funcional v1.4 y v1.5 (quedan en el historial de git) (#322).

## [0.7.0] - 2026-12-04

**Gamificación:** lo que han provocado tus libros en otras personas, a la vista. Puntos, niveles e insignias por hacer circular libros, en un perfil con la ficha de socio apaisada, y «Me ha servido» en las reseñas. Debajo, eventos de dominio y listeners en cola (ADR-0023), y un tope de 3 libros registrados al día.

### Added
- «Me ha servido» en las reseñas y 👍 en los comentarios del diario (#271): un botón Livewire que cambia sin recargar, uno por persona y contenido, que se puede quitar. Solo miembros verificados, nunca en lo propio ni en lo oculto o borrado (los likes se conservan, pero no se ven). Solo se ve el número, nunca quién; su autor ve «Le ha servido a N personas» y sin sesión solo sale el número. Sin puntos. En el perfil, «Tus reseñas han ayudado a N personas» (personas distintas, sin las reseñas ocultas o borradas). Hechos a mano: tabla `likes` polimórfica, la Action `ToggleLike` y su evento `LikeToggled`.
- Perfil con la ficha de socio apaisada (#82), según las maquetas de la v0.7.0: el anverso lleva la foto, el nombre, el nivel («Liberador · nivel 3»), la bio, el número de socio y la firma; el reverso, el «Registro de insignias» con cada sello fechado por mes. Gira en 3D con el botón «Dar la vuelta: tus insignias», sin animación con «reducir movimiento», y la cara oculta no la lee el lector de pantalla. Debajo, «Lo que han provocado tus libros», «Tu nivel» (puntos hacia el siguiente, barra y escalera; los puntos, solo para su dueño) y la vitrina con las insignias conseguidas, sin libro ni día (ADR-0010). Las cifras de registrados, liberados y capturados se quedan, bajo la ficha. Sale el hueco del blog.
- Lo que han provocado tus libros (#270): en el perfil, a cuántos lectores han llegado los libros que registraste (personas distintas con cuenta, sin contarte a ti; un invitado, si reclamó), cuántos km han viajado entre todos y cuántos siguen en circulación (ni en tu estantería, ni perdidos, ni retirados). En la ficha del libro, pública y privada, «Ha llegado a N lectores · X km», sin decir quién. Todo sale de lo que ya había (`MeasureImpact`, `Book::readersCount()`); la ficha apaisada del perfil llega con la #82.
- Insignias (#269): Primer vuelo, Primera captura, Cazador (10 capturas), Trotamundos (un libro tuyo pasa de 1.000 km), Maratón (5.000 km sumando tus libros), Crítico (10 reseñas), Relevo (capturar y volver a liberar en menos de 30 días), Rescatador (capturar un libro perdido), Padrino (un libro tuyo llega a 5 lectores), Vecino (6 libros liberados en tu zona) y Cronista (10 entradas del diario con texto), con los umbrales en `config/zbooks.php` (`badges`). Las comprueba el listener en cola `CheckBadges` con cada evento de dominio, mirando el diario, los km, las reseñas y la zona; se guardan en `user_badges` (sin el libro, ADR-0010) y nunca se pierden. Capturar un libro que registraste tú no cuenta, y un invitado no cuenta hasta que reclama. Aviso en la web en la misma banda que el nivel: «Has conseguido la insignia Primer vuelo.». La vitrina del perfil llega con la #82.
- Niveles (#268): Lector (0), Lector habitual (15), Liberador (50), Cazador de libros (120), Bibliotecario (250) y Bibliotecario global (500), en `config/zbooks.php` (`levels`). Suben con los puntos en la misma transacción y se guarda el más alto alcanzado (`users.level`): no se pierde aunque luego bajen. Al subir, un aviso en la web (tabla `notifications`, sin email) sale arriba al cargar la siguiente página, «Ahora eres Liberador. Ver tu ficha», y se borra al verlo; si sube varios de golpe, solo el más alto.
- Puntos (#267, ADR-0004): un libro de cuentas inmutable (`point_transactions`, con `idempotency_key` única) y el total en `users.points_total`, que llena el listener en cola `AwardPoints`. Registrar +1, liberar +3 (una vez por ejemplar y persona), capturar +2 (una vez por ejemplar) y +5 a quien lo registró (una vez por lector), reseñar +2; sin límites diarios. Capturar un libro que registraste tú no da puntos. La captura de un invitado puntúa al reclamarla. Una reseña borrada u ocultada resta 2 con un movimiento negativo y, si un moderador la restaura, se le devuelven (evento nuevo `ReviewRestored`). Retirar o perder un libro no resta nada. Valores en `config/zbooks.php` (`points`). Aún no se ven: llegan con el perfil (#82).
- Eventos de dominio (#266, ADR-0023): `RegisterBook`, `ReleaseBook`, `CaptureBook`, `ClaimCapture`, `ReviewBook`, la nueva `DeleteReview` y la moderación lanzan `BookRegistered`, `BookReleased` (también al capturar y dejarlo en otro sitio), `BookCaught` (marcado si es de un invitado), `CaptureClaimed`, `ReviewPublished` y `ReviewRemoved` (borrada u ocultada, a mano o por reportes). Todos se lanzan tras el commit (`ShouldDispatchAfterCommit`, comprobado en `tests/Arch`). Aún no hay listeners: no cambia nada que se vea.
- Registrar como mucho 3 libros al día (#265): cuenta los que has registrado tú desde la medianoche en hora de Madrid, para todo el mundo (también admin y moderadores). Al llegar al tope, el formulario lo dice antes de enviarlo («Puedes registrar hasta 3 libros al día. Ya llevas 3 hoy. Vuelve mañana: lo que has escrito se queda aquí.») y, si se envía igual, no se registra y no se pierde lo escrito. Con alguno ya registrado hoy, dice cuántos te quedan. El tope está en `config/zbooks.php` (`books.daily_limit`) y dos envíos a la vez no se cuelan con el último hueco.
- Refinamiento de la v0.7.0, gamificación (#263): nota en `docs/notas/2026-12-03-refinamiento-v0.7.0.md`, ADR-0023 (efectos secundarios con eventos de dominio y listeners en cola), ADR-0004 y ADR-0010 revisados y diagrama 05 al día. Versión `0.7.0-dev`.
- Maquetas de la v0.7.0 (#264) en `docs/diseno/v0.7.0`: perfil con la ficha de socio apaisada (anverso y reverso), ficha con repercusión, aviso de nivel y likes, y el tope de 3 libros al día al registrar.

### Changed
- Retro de la v0.7.0 (#301): cada PR lleva comentarios en las líneas clave del diff, con su etiqueta (🔴 Must see, 🟠 Should see, 🔵 Why this way, 🟢 Good for learning), y capturas si cambia una pantalla; antes de cada cierre, un recorrido por la web entera, y después de la release, un hito de consolidación `vX.Y.x` (`CONTRIBUTING.md` §5 y §6).
- `make demo` deja a cada persona con los puntos, el nivel y las insignias de su historia (#272): recorre los pasos de todos los libros en orden de fecha, con el reloj en cada uno, y lanza sus eventos de dominio en síncrono, sin la cola. Salen de las mismas reglas que en la web y cada insignia lleva el día en que se consiguió; al entrar, cada persona ve el aviso de su nivel y sus insignias. Sin la transacción que envolvía la demo: los eventos esperarían a confirmarla.
- La vista previa de Mi cuenta enseña el anverso de la ficha apaisada, el mismo del perfil, y sigue cambiando mientras se escribe la bio o se elige la foto (#285). La ficha mide su contenedor (`@container`) y no la pantalla, así que sirve a cualquier tamaño; el borde dorado de la foto ya no sale recortado.
- `make post-pull` reinicia el worker de la cola también si cambian `config/` o `lang/`, que lee al arrancar: por ejemplo, los valores de los puntos (#267).
- Avisos tras una acción con el componente `<x-notice at="…">` (#276): el controlador manda la frase ya traducida y dónde va (`->with(Notice::at('book', …))`) y la página solo marca el sitio. Fuera las 17 constantes de estado de los controladores y sus comparaciones en las vistas. Si la página no tiene ese sitio, el aviso sale en la banda de arriba en lugar de perderse: por ejemplo, apagar la zona desde el menú de usuario ya se confirma. El cambio de contraseña usa una respuesta propia de Fortify con el mismo aviso. «Zona quitada» salía dos veces y ahora sale una, y «¡Registrado!» lleva el ✓ como los demás.
- `CLAUDE.md` comprueba la protección de `master` con `rules/branches/master`, que ve el ruleset. La API de la protección clásica respondía 404 aunque `master` estaba protegida (#262).
- `CLAUDE.md` más corto: fuera lo que ya dicen `CONTRIBUTING.md`, el hook de pre-push y el ruleset de `master`, sin perder ninguna regla (#263).

### Fixed
- La banda de avisos del layout ya no enseña en crudo un código de estado que no conoce (`review-published` en la #221, `book-retired` en la #224): pinta solo las frases ya traducidas, sin lista fija de códigos que mantener (#259).

## [0.6.0] - 2026-12-03

**Panel de administración y reseñas:** la plataforma ya se puede moderar (panel Filament, reportes con ocultado automático) y los libros tienen opiniones (reseñas por ejemplar con foto y la media de la obra). Además, el ciclo tiene final: un libro se puede retirar y se da por perdido tras un año sin noticias.

### Added
- Nota de perspectivas de usuario y de negocio (#253): qué ve bien, mal y qué añadiría cada tipo de usuario (por edad, entusiastas, curiosos, escépticos, detractores) y qué podrían sacar de zBooks administración, fundador y comerciales, en `docs/notas/2026-12-03-perspectivas-usuarios.md`. De ella salen tres propuestas en Post-MVP: del QR a capturar (#254), «Libros cerca» sin cuenta (#255) y compartir el viaje (#256).
- Cambiar o quitar la foto al corregir la reseña (#249): en «Corregir tu reseña», durante los mismos 5 minutos, se ve la foto actual con «Cambiar foto» y «Quitar foto», o «Añadir una foto» si no tenía. Quitarla no borra nada hasta guardar: avisa de que se quitará y se puede deshacer. Mismas reglas que al publicarla; la anterior se borra del disco al guardar, y si la nueva no vale, la reseña se queda como estaba.
- Fotos en el diario (#217): un miembro verificado puede añadir una foto del sitio al liberar («Enseña dónde lo dejas») y al capturar («Enseña dónde lo encontraste» o, si ya lo ha dejado, «dónde lo has dejado»), con el mismo campo, aviso y tratamiento que la de la reseña. Al capturar, va con la entrada que dice dónde está ahora el libro: la captura si se lo queda, la liberación si ya lo ha dejado. Con «Solo la ciudad» o «Prefiero no decirlo», avisa de que la foto puede enseñar el sitio (ADR-0010). Los invitados siguen solo con texto. Sale en el diario y la de una liberación también junto a la pista en «Dónde está*»; se ve mientras la entrada se ve, una entrada con solo foto también se puede reportar y el moderador la ve en el panel.
- Foto ampliada (#217): al pulsar cualquier miniatura (reseñas y diario) se abre en grande, con un título que la abre en una pestaña nueva; se cierra con la ✕, con Esc o tocando fuera.
- Imagen en la reseña (#226): al reseñar, una foto opcional del ejemplar («Enséñanos tu ejemplar»: la cubierta, una dedicatoria, una esquina gastada…), con un botón con cámara en lugar del campo de fichero del navegador y el aviso de no enseñar caras ni datos personales (JPG, PNG o WebP, hasta 5 MB). Al elegirla se previsualiza en el navegador, sin subirla, y «Quitar foto» la descarta. Se guarda reducida (1200 px el lado largo, sin ampliar), en WebP y sin EXIF, en el disco privado, y se sirve desde `/reviews/{id}/photo` solo mientras la reseña se ve: borrada u oculta, 404, salvo a quien modera, que la ve en el detalle del reporte en el panel. En la ficha sale como miniatura que abre la foto entera. Borrarla definitivamente la borra del disco. El avatar y la foto comparten la lectura y la codificación (`App\Images\UploadedImage`).
- Perdido a los 12 meses (#225): cada noche, una tarea programada (`zbooks:mark-lost`) da por perdido (`lost`) un libro liberado o en manos de un invitado sin entradas en el diario en 12 meses. El diario termina con la marca «Perdido» («Un año sin noticias.», sin autor y solo con la fecha) y deja de salir en «Libros cerca». En la estantería de un usuario, o retirado, nunca se pierde. Si alguien lo captura, vuelve a circular y el diario sigue con «Ha vuelto a aparecer: el viaje sigue.». Repetirla no hace nada nuevo. Docker tiene un servicio `scheduler` nuevo (`schedule:work`) para las tareas programadas.
- Retirar un libro de zBooks (#224): quien lo registró, con el libro en su estantería, lo saca de circulación cuando quiera desde la ficha («Retirar de zBooks») tras confirmarlo. Pasa a `archived`: el diario termina con la marca «Retirado» («Fuera de circulación: fin del viaje.», sin decir quién), sale de su estantería y de «Libros cerca», ya no se puede reseñar y queda en Mis libros bajo «Retirados», desde donde solo él lo vuelve a liberar. Los demás, también los invitados, pueden capturarlo. Viaje, diario y reseñas se conservan. Si alguien lo captura, vuelve a circular, el diario sigue con «Ha vuelto a aparecer: el viaje sigue.» y avisa a quien lo registró.
- Reportes en el panel (#223, segunda PR): una fila por contenido reportado, con su tipo, su texto, su estado y cuántos reportes pendientes tiene, y en el detalle quién lo reportó y por qué (solo moderadores). Ocultar a mano (se ve «oculto por un moderador», se cierran sus reportes y se avisa al autor), restaurar (vuelve a verse y ya no se oculta solo) y descartar (sus reportes dejan de contar; los nuevos vuelven a contar). El menú dice cuántos contenidos tienen reportes pendientes.
- Reportar contenido (#223, primera de dos PRs; ADR-0021): un miembro verificado reporta una reseña, un comentario del diario o la nota de un libro con un motivo (ofensiva, spam, datos personales u otro), también desde la ficha pública. Uno por persona y contenido, nunca lo propio, y se puede retirar. Al llegar al umbral de la configuración (3 por defecto), el contenido se oculta solo («… oculto por acumulación de reportes»), deja de contar en la media de la obra y el autor, si es miembro, recibe un email sin saber quién lo reportó. Lo restaurado por un moderador ya no se oculta solo. El diario enseña también el comentario de las liberaciones, como en la maqueta.
- Ficha pública del ejemplar sin ZBID (#230, ADR-0022): cada ejemplar tiene un identificador público (ULID) y su ficha en `/books/{id}`, con su pestaña «Viaje», de solo lectura y sin el código en ninguna parte. En lugar de «Lo he encontrado», «¿Lo tienes en la mano?» lleva al buscador de ZBID. «Libros cerca» enlaza a ella; la ficha por ZBID (la del QR) sigue con el código y las acciones. Maqueta en `docs/diseno/v0.6.0`.
- Valoración media de la obra en la ficha del ejemplar (#222): en «Reseñas de este ejemplar», la media con un decimal («4,3»), sus estrellas y cuántas reseñas suma y de cuántos ejemplares, con las de todos los ejemplares de la obra. Las borradas no cuentan. Sin reseñas, la ficha dice «Aún no hay reseñas de esta obra», y si las hay de otros ejemplares pero no de este, «Este ejemplar aún no tiene reseñas».
- Reseñar un ejemplar (#221): quien lo tiene en su estantería lo valora de 1 a 5 con un texto (mínimo 30 caracteres, sin enlaces). Una por persona y ejemplar, también si la borró. En la ficha va firmada «un lector» y con el mes (el autor ve «Tú» y cuánto hace); se corrige en los 5 minutos siguientes y se borra cuando quiera, tras confirmarlo en la propia reseña, que avisa de que es definitivo, y entonces queda «Reseña borrada por el usuario» (soft delete). Al liberar el libro, la reseña se queda.
- Panel de administración en `/admin` con Filament 5 (#220): entran moderadores y admins con su cuenta de la web (el resto, 403). Usuarios en lista y detalle (la zona solo la ve el admin), libros solo en lectura, roles que solo asigna el admin (nunca los suyos) y una página de configuración, solo del admin, con el umbral de reportes para ocultar contenido (3 por defecto), guardado con `spatie/laravel-settings`.
- Refinamiento de la v0.6.0: nota, siete historias (#220–#226), maquetas de reseñas, reportes y libro retirado en `docs/diseno/v0.6.0` (#227) y ADR-0021, reportes con ocultado automático (#219).
- `make status`: resumen del entorno en un segundo, con una línea por cosa: contenedores (estado, salud y puertos), web, Mailpit, Vite, Xdebug, migraciones pendientes, cola (worker, jobs en espera y fallidos), rama frente a `origin`, hook de pre-push, assets y Chromium. Cada problema dice el comando que lo arregla; con el entorno parado, enseña lo que no depende de él (#212).
- `make xdebug-off`: apaga Xdebug sin depender de que `make up` lo haga de paso (#212).
- Xdebug en la imagen de desarrollo, apagado por defecto: `make xdebug` lo enciende en la app hasta el próximo `make up`, `make xdebug-test c="…"` depura unos tests, y la guía del desarrollador explica cómo usarlo con VS Code (#210).
- Claude Code en la terminal, preparado para el proyecto: Laravel Boost como dependencia de desarrollo con su servidor MCP dentro de Docker (`.mcp.json`), permisos compartidos para los tests y las comprobaciones (`.claude/settings.json`), un hook que al empezar cada sesión le da a Claude la rama, la PR abierta y la última entrada del diario, una barra de estado (modelo · rama · PR · entorno), `/code-review` antes de abrir cada PR y, en la guía del desarrollador, cuándo usar la terminal, VS Code o la app de escritorio (#202).
- `make navegador`: los tests de navegador en local. La imagen trae Node y las dependencias de Chromium, que se descarga en un volumen; los tests usan los assets compilados aunque Vite esté en marcha. Con Node en la imagen, `make test` sin filtros vuelve a funcionar en local: antes fallaba al arrancar Playwright (#202).

### Changed
- `make demo` borra todos los datos y crea la demo de cero (`zbooks:demo --fresh`, que hace `migrate:fresh --seed` después de comprobar que no es producción): solo sirve para enseñarlo antes de tener datos de verdad. Ya no falla cuando un libro tiene reseñas o reportes, y `DemoSeeder` deja de borrar la demo anterior a mano. `zbooks:demo` solo no duplica nada: si ya hay una demo, avisa y pide `make demo` (#245).
- El estándar de estilo, escrito (#243): Pint con el preset `laravel` manda, coincide con PSR-12 en lo esencial sin ser PSR-12 estricto, y el autoload es PSR-4 (`CLAUDE.md` y `CONTRIBUTING.md`). Solo documentación.
- Claude programa y prueba en local y para con un resumen antes de subir: review, commit, push y PR solo con el visto bueno del PO (`CLAUDE.md` y guía del desarrollador, #212).
- Versión `0.6.0-dev`; cambios pendientes del análisis al día y lecciones del arranque de la v0.6.0 (#208).
- La captura envía ella misma el enlace para reclamarla (#195, PR 3): `CaptureBook` lo manda si un invitado se lo queda y deja su email, así la API lo tendrá sin repetirlo. El antispam de los invitados pasa a la capa HTTP (`App\Http\Antispam\GuestCaptureGuard`, llamado desde `CaptureBookRequest` después de validar) y `BookController::capture` queda en recibir, llamar y redirigir. Mismo comportamiento.
- Lecturas de libros y ZBID en la ruta (#195, PR 2): un route binding busca el ejemplar del `{zbid}` escrito como sea (o 404) y el middleware `CanonicalZbid` lleva la ficha y su viaje a la forma con guion (301); Mis libros, la ficha y la confirmación de captura leen con las Actions `ShowShelf`, `ShowBook` y `FindCaughtEntry`. Mismo comportamiento, salvo que el QR (`/c/`) de un ejemplar borrado da 404 directamente.
- Las capas pasan a ser una directriz en `CLAUDE.md` que se aplica con criterio: Action cuando la lógica tiene peso o la usará la API, sin excepciones apuntadas. ADR-0020 retirado y fuera las reglas de arquitectura de los controladores (avisos, `ClaimLinks`, `DB`); se queda «`app/Books` no usa Actions». Los tests en local, recomendados; la CI manda. `CONTRIBUTING.md`: un refactor grande puede ir en varias PRs con `Part of #nº` y una lista de seguimiento (#199).
- Capas escritas y comprobadas (#195, primera de cuatro PRs): ADR-0020 (controladores finos, Actions para los casos de uso, `app/Books` para el vocabulario del dominio y sin capa `Services`), tests de arquitectura (`app/Books` sin Actions, controladores sin avisos, `ClaimLinks` ni `DB`) y el buscador de ZBID, que era una closure de `routes/web.php`, ahora en `ZbidSearchController`. Mismo comportamiento.

### Fixed
- El máximo de capturas de invitados por libro (3 por hora) solo cuenta las capturas que se guardan: si una falla después del antispam, ya no gasta el intento (#205). `GuestCaptureGuard::check()` reserva el intento de forma atómica (capturas a la vez no se pasan del máximo) y `BookController::capture` lo devuelve con `refund()` si la captura falla.
- `make front` ya no cambia `package-lock.json`: `package.json` lleva `"name": "zbooks"` y npm deja de usar el nombre de la carpeta del contenedor (`html`) (#214).
- Las variables del `Makefile` (`c`, `s`, `destino`, `desde`, `ver`) ya no pueden ejecutar nada en el PC: un `|`, un `;`, un `*` o un `$(shell …)` van tal cual. En `c`, las comillas simples o dobles agrupan un argumento con espacios (`c='--filter="sin sesión"'`), una comilla sin cerrar para con error y el eco enseña los argumentos tal como llegan. `make test c="--filter=A|B"` ya funciona (#206).

## [0.5.0] - 2026-11-30

**El MVP:** el viaje del libro en un mapa, con sus km, y «Libros cerca» de tu zona. La frase *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje* funciona de principio a fin.

### Added
- Plantilla de issue «Propuesta» y sección 8 de `CONTRIBUTING.md`: una vía corta para mejoras y refactors espontáneos, propios o de fuera, que se revisan antes de hacerlos (#193).
- Demo de Barcelona: `php artisan zbooks:demo` (`make demo`) crea cuatro personas ficticias, nueve libros reales con viajes por la ciudad (uno hasta Perpiñán) y una zona en Gràcia con «Libros cerca» lleno. Nunca en producción; repetirlo rehace la demo sin tocar lo demás (#34).
- «Libros cerca» (`/nearby`, en el menú): con Mi zona encendida, los libros liberados cuya última ubicación cae en el radio (`ST_DWithin`), del más cerca al más lejos, con distancia aproximada, fecha en franja y un mapa con el radio y marcadores numerados. Sin zona o apagada, invita a activarla; sin libros, estado vacío (#172).
- Pestaña «Viaje» en la ficha (`/b/{zbid}/journey`, pública): mapa con paradas numeradas, línea recta, círculo para las de solo ciudad y «?» con curva punteada para las sin sitio; km totales, número de paradas y las paradas en orden. La ficha enlaza al viaje desde «Dónde está*» y cuenta las capturas (#171).
- Recorrido y kilómetros de un libro (`TraceJourney`): paradas en orden desde el diario, línea entre las paradas con sitio y km en línea recta con PostGIS (`ST_MakeLine`, `ST_Length`); las de solo ciudad, aproximadas, y las capturas sin sitio, sin sumar (#170).
- Tests de navegador con Pest Browser y Playwright (grupo `navegador`, job propio en la CI): liberar, capturar con «Ciudad o pueblo» y la ficha comprueban que el mapa arranca y pinta su chincheta o su círculo (#167).
- Maquetas de la v0.5.0 (móvil y escritorio): ficha con pestañas, pestaña «Viaje» con sus estados y «Libros cerca» con la lista «sin especificar por tu zona» (#175).

### Fixed
- `composer install` fallaba en Docker tras la #184: la imagen no tenía `ext-sockets`, que pide el plugin de tests de navegador. Añadida a la imagen y a la CI, con un test que compara las extensiones que piden las dependencias con las instaladas (#189).
- Los mapas de liberar, capturar y la ficha no arrancaban: el renombrado a inglés dejó una variable sin cambiar en `maps.js` (`...opciones`). Mi zona sí funcionaba. Lo detectó el test de navegador nuevo (#167).
- El enlace «Avisos por email» volvía a Mi cuenta sin bajar a su sección: el ancla había cambiado en el renombrado de las vistas (#163).

### Changed
- La demo de Barcelona, más completa: diez personas, 48 libros por barrios y fuera de la ciudad, todas las variantes del viaje (km cortos, Madrid, València, París, paradas sin sitio seguidas, al principio y al final, solo ciudad seguidas, uno que vuelve a casa) y de «Libros cerca» (zona normal, pequeña, grande, apagada y sin zona). `zbooks:demo` lista qué enseña cada persona (#191).
- Tokens de Tailwind y clases propias en inglés (`ink`, `stamp`, `paper`, `route`, `cloth`, `gilt`, `catalog`…; `field`, `label-edge`): mismo CSS compilado, solo cambian los nombres (#163).
- Vistas, componentes y JS en inglés: partials y componentes renombrados (`<x-mini-avatar>`, `<x-zone-toggle>`…), estado de Alpine, funciones de los mapas (`zone.js`, `maps.js`) y variables locales de las vistas (#163).
- PHP en inglés: variables de Actions, controladores, notificaciones y clases de apoyo; ruta `zbid.search` con `?code=`; anclas de Mi cuenta (`#profile`, `#zone`, `#notices`…) y el panel del proyecto (#163).
- Tests en inglés: variables, funciones auxiliares y constantes; las descripciones `it('...')` siguen en español (#163).
- Validación en Form Requests (`app/Http/Requests`) para registrar, corregir, liberar y capturar un libro, el perfil y Mi zona; las Actions se quedan con las reglas de dominio. ADR-0019 (#180).
- ADR-0018 revisado: una captura sin decir dónde es una parada sin sitio, que no suma km (#175).
- Versión `0.5.0-dev` y refinamiento de la v0.5.0: el viaje del libro y «Libros cerca» (#169).

## [0.4.0] - 2026-11-29

### Fixed
- Capturar: el mapa pequeño de la ciudad elegida salía vacío; `$refs` no encontraba el contenedor desde la lista de resultados (#164).
- La portada tenía «Registrar mi primer libro» desactivado: ahora lleva a crear la cuenta o, con sesión, a registrar el libro. Fuera «Mis capturas (v0.4.0)» del menú de usuario, porque lo capturado está en Mis libros, y el «(próximamente en la 0.4.0)» de registrar un libro (#137).

### Added
- Liberar un libro (`/b/{ZBID}/release`, solo su poseedor): punto exacto en el mapa (con «Usar mi ubicación» y buscador), nombre del sitio y pista opcional, sin enlaces, con el aviso de solo sitios públicos. Deja la entrada «liberado» en el diario y el libro se queda sin poseedor (#129).
- La ubicación vive en cada entrada del diario (`place_name`, `location`, `location_kind`), sin tabla `releases` (ADR-0018) (#129).
- «Dónde está*» en la ficha de un libro liberado: mapa, sitio y pista, con la nota de que es la última ubicación registrada. No se enseña si el libro está en la estantería de alguien (#129).
- Mis libros con el grupo «De viaje»: los que registré o liberé y ya no tengo, con lo último que les pasó y dónde (#129).
- El perfil cuenta los libros liberados (#129).
- Capturar un libro con cuenta (`/b/{ZBID}/catch`, desde «Lo he encontrado» en la ficha): en cualquier estado menos si ya lo tengo. Comentario sin enlaces; dónde lo encontré, opcional (ciudad con autocompletado de Nominatim, un punto con el aviso de sitios públicos, o no decirlo); y «¿Qué haces con él?»: me lo quedo (pasa a mi estantería) o ya lo he dejado en otro sitio (deja también «liberado» con su punto). Pantalla de libro capturado con matasellos. Si lo tenía otro usuario, a él le sigue en «De viaje». El perfil cuenta los capturados (#130).
- Capturar sin cuenta: «Lo he encontrado» ya no pide registrarse. La entrada sale como «un invitado» y, si se lo queda, el libro queda «En manos de un lector». Antispam: campo trampa, tiempo mínimo de envío y máximo de capturas de invitados por libro y hora, además del límite por IP. La confirmación invita a crear una cuenta (#131).
- Aviso por email cuando capturan tu libro, en cola y tras guardar la captura: a quien lo registró, a quien lo liberó por última vez y a quien lo tenía, nunca a quien lo captura. Dice dónde y el comentario, nunca quién, en el idioma de cada cuenta. «Dejar de recibir estos avisos» con enlace firmado (confirmar con un botón, sin sesión) y se vuelven a encender en Mi cuenta (#133).
- Reclamar una captura hecha sin cuenta: email opcional al capturar; se envía el enlace en el momento y el email no se guarda (solo el hash del token). El enlace (`/claims/{token}`) sirve una vez y caduca a los 30 días; sin sesión pide entrar o crear una cuenta y vuelve. Solo mientras el libro siga en manos del invitado: la captura y el libro pasan a su cuenta; si alguien lo ha movido después, el enlace ya no sirve. Con «Ya lo he dejado» no se pide el email (#132).
- Buscador público de sitios (`/places/search`) para marcar un punto sin sesión (#131).
- Privacidad del ciclo (ADR-0010): las fechas públicas del diario y de «Dónde está» van con la franja del día («28 nov. 2026 · tarde»), nunca la hora, y pasados 30 días solo la fecha. Quien escribió una entrada se ve como «Tú»; los demás, como «Un usuario». La regla vive en `PublicMoment` y `JournalEntryPolicy` (#33).

### Changed
- `CLAUDE.md` v2 (stack y comandos, idioma de los commits, comprobaciones por herramienta) y tests por área antes del push: en local, estilo, análisis, tests de lo tocado y grupo `critico`; la suite completa, en la CI. Hook de pre-push versionado en `.githooks/` (`make hooks`) (#161).
- `CLAUDE.md` con las reglas de trabajo con Claude, y la guía del desarrollador explica cómo trabajar con él (cuándo abrir un chat nuevo, cómo se mantiene el contexto). Convención del código (ADR-0011): todo en inglés salvo comentarios y descripciones de tests (#159).
- Análisis funcional v1.6 (`docs/analisis/zBooks_Analisis_Funcional_v1.6.pdf`): MVP en una frase y alcance recortado, requisitos, casos de uso del ciclo, modelo de datos sin `releases`, stack, ADRs 0012–0018 y planificación con la API en la v0.11.0. `cambios-pendientes.md` vacío (#136).
- Reclamar una captura: «Crear una cuenta» lleva al registro con el email ya puesto. Viaja cifrado en el enlace del mensaje, nunca en claro, y no se guarda en la base de datos ni en la sesión (#155).
- Al capturar, elegir la ciudad enseña un mapa pequeño con su círculo, el mismo que en la ficha, para confirmar que es la buena (#153).
- La cabecera ya no enlaza a «Cómo funciona», en escritorio ni en el menú del móvil: está en la portada y en el pie (#151).
- Un test crítico recorre el ciclo entero (registrar, liberar, capturar sin cuenta, reclamar, liberar y capturar dejándolo), con avisos, privacidad y perfiles; y las maquetas de la v0.4.0 están al día con lo programado (#151).
- Versión `0.4.0-dev` y refinamiento de la v0.4.0: liberar y capturar (#135).
- Capturar: primero «¿Qué haces con él?» y después un solo «dónde». Si me lo quedo, dónde lo encontré (opcional); si ya lo he dejado, solo dónde (punto obligatorio, «marca el sitio exacto o lo más aproximado que puedas») (#145, #148). Contar también dónde lo encontré al dejarlo, al backlog (#147).
- En el diario, en móvil, la fecha y quién van en una línea y lo que pasó debajo: no se pisan (#131).
- En la ficha pública, el estado liberado se lee «Liberado, esperando lector» y el capturado, «En manos de un lector» (#129).

## [0.3.0] - 2026-11-28

### Changed
- Los ejemplos de código de la portada, el registro y el login usan el formato nuevo (`7K3M-Q9TD` en lugar de `ZB-4K7Q-92XM`) (#107).

### Added
- «Buscar datos» al registrar un libro: con el ISBN, rellena título, autor e idioma desde zBooks, si la obra ya existe, o desde Open Library (desde el servidor, con caché de 7 días, 4 s de espera y User-Agent propio), y los bloquea: el ISBN manda (ADR-0017), también en el servidor. Arregla las mayúsculas de lo que viene todo en minúsculas o en mayúsculas: el título, solo la primera letra; los autores, cada nombre. Es opcional: sin JavaScript, sin ISBN o si Open Library no lo tiene o no responde, se registra a mano (#111).
- Portada de Open Library en la obra, visible en la ficha y en Mis libros; sin portada, la tapa de tela (#111).

### Changed
- Ningún test sale a internet: `Http::preventStrayRequests()` en la clase base de los tests (#111).
- Corregir los datos de un libro (`/b/{ZBID}/edit`, solo el poseedor, desde «Corregir datos» en su ficha), con el mismo formulario que registrar. El ZBID no cambia, así que la etiqueta sigue valiendo. El ISBN manda (ADR-0017): con ISBN, título, autor e idioma son los de la obra y solo se corrigen el estado y la nota; sin ISBN se corrige todo (#110).
- Etiqueta para imprimir (`/b/{ZBID}/label`, solo para el poseedor, enlazada desde su ficha): una hoja A4 con la etiqueta grande (ZBID, QR, qué hacer al encontrarlo y la nota), pegatinas para la contraportada, tiras para el lomo y cómo prepararlo. «Imprimir o guardar como PDF» usa el navegador (ADR-0016). El QR, en SVG con corrección de errores M, lleva a la URL corta `/c/{ZBID}`, que redirige a la ficha; también sale en la vista previa de la ficha del poseedor (#32).
- `bacon/bacon-qr-code` como dependencia directa; antes llegaba con Fortify (#32).
- Mis libros (`/books`, en el menú de usuario): los ejemplares que tienes, del más reciente al más antiguo, con título, autor, ZBID y estado; vacía, invita a registrar el primero (#109).
- La ficha del ejemplar (`/b/{ZBID}`) es pública: título, autor, estado, la nota de quien lo registró y el diario, sin decir nunca quién lo registró ni quién lo tiene (ADR-0010). Su poseedor ve además la vista previa de la etiqueta. El buscador de ZBID lleva a la ficha si el libro existe, y avisa si no; búsquedas y fichas tienen un límite de 30 por minuto (#109).
- El perfil cuenta los libros registrados (#109).
- `make panel`: genera `storage/app/panel/index.html`, un panel del proyecto en un solo fichero que abre sin servidor ni internet. Tiene resumen con gráficos, tests por fichero (los críticos en rojo), esquema real de la base de datos con diagrama ER generado, filas por tabla, Actions con sus reglas y quién las usa, rutas con su middleware, avisos de PHP Insights, pantallas validadas y mapa de contenedores. Los tests críticos se marcan en el código con `->group('critico')`; ya lo están los 44 del informe de la v0.2.0 (#115).
- Registrar un libro (`/books/new`, con sesión y email verificado, enlazado desde el menú de usuario): título y autor obligatorios; ISBN (10 o 13 cifras, con su dígito de control), idioma, estado y una nota pública de hasta 280 caracteres, opcionales. Crea la obra (o la reutiliza si el ISBN ya existe), el ejemplar con su ZBID en la estantería de quien lo registra y la primera entrada de su diario. Lleva a la ficha del ejemplar (`/b/{ZBID}`, de momento solo para su poseedor), que acepta el código como se escriba y redirige a su forma con guion (#108).
- Tablas `works`, `books` y `journal_entries`, con borrado lógico: un ZBID nunca vuelve a quedar libre. Estados del ejemplar, estados físicos y tipos de entrada del diario como enums, y restricciones en la base de datos (#108).
- ZBID con el formato del ADR-0015: `App\Books\Zbid` lee el código como lo escriba una persona (sin distinguir mayúsculas, sin guiones ni espacios, O como 0 e I o L como 1) y `App\Books\ZbidGenerator` genera códigos aleatorios con `random_int`, reintentando si alguno ya existe. El buscador de la cabecera y la portada lo usa: muestra el código con su guion o avisa si lo escrito no es un ZBID, sin repetirlo en la página (#107).
- Maquetas de la v0.3.0 (registrar libro, Mis libros con y sin libros, ficha del ejemplar del poseedor y pública, y la hoja de etiquetas A4) en `docs/diseno/v0.3.0` (#108, #109, #32).
- ADR-0015 (formato del ZBID, aceptado) y [alcance del MVP](docs/proceso/notas/2026-11-28-alcance-mvp.md) de la v0.3.0 a la v0.5.0 (#106).

## [0.2.0] - 2026-11-28

### Added
- Interruptor de Mi zona, en el menú de usuario y en Mi cuenta: apagarlo desactiva la zona sin borrarla y encenderlo la reactiva tal como estaba; sin zona, lleva a elegirla. Columna `user_zones.is_active` (#99).
- `make descargar-docs`: baja la carpeta `docs/` de `master` en GitHub a un zip con la fecha (#97).
- Web traducible: todos los textos de las vistas se escriben en inglés con `__()` y se traducen en `lang/es.json` (cabecera, pie, portada y búsqueda de ZBID incluidos); traducciones de paginación; columna `users.locale` (por defecto `es`) para el selector de idioma de la #53; un test falla si un texto no tiene traducción al español (#43).
- Mi zona (sección de Mi cuenta): zona habitual con un punto y un radio de 0,5 a 25 km (2,5 por defecto). El punto se elige con la ubicación del navegador, tocando el mapa (Leaflet + OpenStreetMap) o con un buscador de direcciones que busca mientras se escribe (Nominatim, desde el servidor, con caché y como mucho una petición por segundo), con un indicador tipo radar mientras localiza o busca. Se guarda **redondeado a ~250 m**, nunca la dirección exacta, y no aparece en el perfil público. Una sola zona habitual por miembro, garantizada por la base de datos (#18).
- Primera tabla con PostGIS: `user_zones` (`geography(Point, 4326)`, índice espacial) con `clickbar/laravel-magellan` (#18).
- `make post-pull`: tras un `git pull`, ejecuta en orden los comandos que hacen falta (imagen de Docker, Composer, front, migraciones, worker de la cola) y resume qué hizo; `make fresh` y el `.env` quedan como aviso y `ver=1` solo lista. Sección «Después de un `git pull`» en la guía del desarrollador (#78, #86).
- Mi cuenta (`/account`, con sesión y email verificado): cambiar o quitar el avatar (JPG, PNG o WebP hasta 2 MB, recortado cuadrado a 256 px y guardado como WebP), la bio (hasta 500 caracteres, con contador) y la contraseña (pide la actual). Vista previa de la ficha de socio, con pestañas Móvil y Escritorio, que cambia mientras se escribe. Enlace «Mi cuenta» en la cabecera; Mi zona queda reservada para la #18 (#17).
- Perfil en `/u/{username}`. Cualquier otra forma del username redirige (301) a la original. Muestra una ficha de socio (tapa de tela, número de socio, sello de alta y el username firmado) con avatar (iniciales si no hay), bio, fecha de alta, las cifras de libros registrados, liberados y capturados (0 hasta la v0.3.0) y el espacio reservado para el blog. Nunca el email ni la zona. La cabecera enlaza al perfil propio (#16).
- Login en la web (`/login`) con email o nombre de usuario, sin distinguir mayúsculas, y «Mantener la sesión iniciada»; bloqueo tras 5 intentos fallidos en un minuto; logout que invalida la sesión. «Entrar» y «Salir» en la cabecera (#11).
- «He olvidado mi contraseña» (`/forgot-password`) y nueva contraseña desde el enlace del email (`/reset-password/{token}`), con las mismas reglas que el registro. El email va en cola y en el idioma de la web, y la respuesta no revela si un email tiene cuenta (#11).
- Registro en la web (`/register`) con Fortify y pantallas propias según las maquetas: username (3–20 letras, números o `_`, único sin distinguir mayúsculas y con nombres reservados), email, contraseña (`Password::defaults()`, con comprobación de filtraciones en producción) y aceptación de la privacidad. La cuenta nueva recibe el rol `member` y la sesión queda iniciada (#10).
- Verificación del email: enlace firmado que caduca en 60 minutos, enviado en cola y en el idioma de la web; aviso «Revisa tu correo» (`/email/verify`) con reenvío limitado a uno por minuto; banda de aviso mientras no se verifique y confirmación al verificar. El middleware `verified` lleva al aviso desde las rutas que escriben (#10).
- Servicio `queue` en Docker Compose, que procesa la cola (emails), y `make queue-restart` (#10).
- Primeras traducciones al español (`lang/es.json` y `lang/es/validation.php`) y middleware `SetWebLocale`, que fija el español en la web; la API sigue en inglés (#10, adelanta parte de #43).
- Roles base `member`, `moderator` y `admin` con spatie/laravel-permission, enum `App\Enums\Role`, `RoleSeeder` idempotente y un admin de desarrollo que nunca se crea en producción (`DEV_ADMIN_*` en `.env.example`) (#15, #65).
- `make check` resume cada comprobación con ✓/✗, su tiempo y cómo arreglar lo que falla; el hook de pre-push muestra lo mismo (#63).
- Aviso legal y política de privacidad (`/legal-notice`, `/privacy`), escritos en Markdown por idioma y enlazados desde el pie, con los datos del responsable en `config/legal.php`; consentimiento versionado en `users` y `App\Legal\PrivacyPolicy` para el registro (#48).
- Maquetas de la v0.2.0 (registro, login, verificación de email y perfil público, en móvil y escritorio) en `docs/diseno/`.
- Ayuda sobre issues, tablero, etiquetas y flujos (#56).
- ADR-0012 (Fortify, laravel-permission y laravel-magellan) y ADR-0013 (zonas de usuario por radio o por área).
- Guía del desarrollador: comandos, flujo de issue a PR, archivos de referencia y casos frecuentes (#51).

### Changed
- `CONTRIBUTING`: reglas de alcance de una iteración (el MVP en una frase, las ideas nuevas van a una issue, una sola PR abierta a la vez) (#103).
- Cabecera: con sesión, el avatar abre un menú de usuario (en escritorio, un desplegable; en móvil, un panel lateral desde la izquierda que también lleva la navegación y el buscador de ZBID) (saludo, libros liberados y capturados, estado de Mi zona, Mi perfil, Mi cuenta, Cerrar sesión). Lo que aún no existe sale desactivado con su versión: Mis libros, Mis capturas, Amigos y Dar feedback. Al lado, una campana abre «Tus notificaciones» con los tipos que llegarán, desactivados: mensajes privados, capturas de tus libros, libros liberados cerca, eventos y solicitudes de amistad (#95).
- El perfil (`/u/{username}`) deja de ser público: pide sesión y solo lo ve el propio miembro (y sus amigos, cuando llegue la #37). Los demás reciben un 404, como si no existiera (#93).
- Portada: «Cómo funciona» muestra el ciclo del libro con una línea que vuelve del último paso al primero, y la línea discontinua lleva menos guiones (#91).
- La API v1 se aplaza a su propio hito (v0.11.0) para priorizar la web; la plantilla de PR y el ADR-0007 lo recogen (#74).
- Los roles base se crean con una migración, no con un seeder: existen en todos los entornos tras `migrate`. Se quita `RoleSeeder` (#71).
- Las pantallas de cuenta (registro y «Revisa tu correo») pasan de Livewire a Blade y Alpine, y envían a las rutas de Fortify. El límite de reenvío del email es el mismo para el registro, el aviso y Fortify, y sin página de error (#69).
- `users.name` pasa a `users.username`, con índice único sobre `lower(username)` (#10).
- Los tests fijan `APP_LOCALE=en` en `phpunit.xml` y ya no dependen del `.env` local (#60).
- Diagrama ER: `user_zones` con modo radio o área y nueva tabla `areas`.

### Security
- Laravel 13.44, Symfony 8.1.12/8.1.13 y webauthn-lib 5.3.17 por 18 avisos de seguridad publicados en noviembre, que ponían `master` en rojo; `composer audit` limpio (#101).
- Symfony 8.1.11 y contratos 3.8.1 por avisos de seguridad; `composer audit` limpio (#60).

### Fixed
- Las fotos de perfil daban 403 en los entornos montados antes de la #17: faltaba el enlace `public/storage`. `make post-pull` lo comprueba siempre y lo crea si falta (#89).
- «Así te ven» (Mi cuenta) muestra una sola vista previa de la ficha, a tamaño real, en lugar de las pestañas Móvil y Escritorio: la ficha es casi igual en las dos y la columna del blog de la pestaña Escritorio parecía un fallo (#80).

## [0.1.0] - 2026-11-01

Primera versión: entorno de desarrollo, calidad, CI y esqueleto de la API. Todavía sin funcionalidades para usuarios.

### Added
- Análisis funcional v1.5, con su fuente en Markdown, `make analisis` para generar el PDF y lista de cambios pendientes.
- CI fijada en Ubuntu 24.04, con acciones en Node 24 y Dependabot para mantenerlas al día (#46).
- README con cómo arrancar el proyecto: requisitos, `make setup`, comandos habituales, tests y problemas frecuentes. Nuevos atajos `make setup` y `make assets` (#9).
- La API responde siempre en inglés (errores, validación y documentación), sin depender del idioma de la web (#42).
- ADR-0011: código y API en inglés (`APP_LOCALE=en`); web en español, inglés o catalán según el usuario, con una sola URL por recurso.
- Esqueleto de la API v1: rutas por versión, errores en Problem Details (RFC 9457), límite de 60 peticiones/min, `GET /api/v1/health` y documentación OpenAPI con Scramble en `/docs/api` (#8).
- Integración continua con GitHub Actions: Pint, Larastan y PHP Insights en un job; Pest contra PostGIS y Redis en otro. Badge en el README (#7).
- Calidad desde el primer día: Pest 5 con tests de Feature contra PostGIS y tests de arquitectura, Pint, Larastan nivel 6 y PHP Insights (mínimo 90 por categoría); `composer check` y `make check` (#6).
- Livewire 4, Tailwind 4 con identidad visual propia, layout base y portada con buscador de ZBID (#5).
- Entorno Docker: PHP 8.4, nginx, PostgreSQL 16 + PostGIS 3.4, Redis, Mailpit y Vite; `Makefile` con atajos (#4).
- Esqueleto de Laravel 13 configurado para PostgreSQL, Redis y Mailpit (#4).
- ADR-0009: Laravel 13 y PHP 8.4.
- Plantillas de issues y pull request, `CONTRIBUTING.md` y backlog en GitHub (#3).
- ADRs 0001–0008, índice y plantilla (`docs/adr/`).
- Análisis funcional y planificación v1.4 (nomenclatura propia ZBID/ZBZ, PostgreSQL + PostGIS, API REST v1, autenticación web + Sanctum).
- Diario de desarrollo, README y estructura de documentación.
- Diagramas UML y ER en Mermaid (`docs/diagramas/`), incluida la arquitectura web + API y la secuencia de autenticación.

[Unreleased]: https://github.com/zStrikke/zBooks/compare/v0.7.0...HEAD
[0.7.0]: https://github.com/zStrikke/zBooks/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/zStrikke/zBooks/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/zStrikke/zBooks/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/zStrikke/zBooks/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/zStrikke/zBooks/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/zStrikke/zBooks/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/zStrikke/zBooks/releases/tag/v0.1.0
