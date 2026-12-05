---
title: "zBooks – Análisis funcional y planificación"
version: "1.6"
fecha: "28/11/2026"
lang: es
---

# zBooks {.unnumbered .unlisted .portada}

Clon de BookCrossing con Laravel

**Análisis funcional y planificación por iteraciones**

| | |
|---|---|
| Documento | Análisis funcional + Plan de entregas |
| Versión | 1.6 |
| Repositorio | github.com/zStrikke/zBooks |
| Fecha | 28/11/2026 |
| Stack | Laravel 13 · PHP 8.4 · PostgreSQL 16 + PostGIS · Docker · Blade + Alpine.js · Tailwind 4 · Fortify · Leaflet + OpenStreetMap |

## Historial de versiones {.unnumbered .unlisted}

| Versión | Fecha | Cambios |
|---|---|---|
| 1.0 | 30/10/2026 | Versión inicial: requisitos, modelo de datos, stack y 9 iteraciones. |
| 1.1 | 30/10/2026 | Gamificación, reseñas, blog personal, canales, eventos, zona de referencia del usuario, importación Goodreads, visualización del recorrido, admin con Filament, fase de diseño (UML/ER), proceso de trabajo y replanificación a 12 iteraciones. |
| 1.2 | 30/10/2026 | Nombre definitivo del proyecto: zBooks. Repositorio público en GitHub. |
| 1.3 | 30/10/2026 | PostgreSQL + PostGIS en lugar de MySQL; API REST versionada desde la It. 1 (preparación para app móvil); autenticación web por sesión + tokens Sanctum; verificación de email obligatoria; búsqueda con full-text de PostgreSQL; replanificación a ~22 semanas. |
| 1.4 | 30/10/2026 | Nomenclatura propia: BCID pasa a ZBID y OBCZ pasa a ZBZ (Zona zBooks). |
| 1.5 | 01/11/2026 | Cierre de la v0.1.0: privacidad del ciclo, idiomas, amigos, QR en la ficha, RGPD mínimo, observabilidad, preproducción y stack actualizado. |
| **1.6** | **28/11/2026** | **Cierre de la v0.4.0: MVP en una frase y alcance recortado, zonas con precisión a elegir, obra y ejemplar, ZBID, etiqueta para imprimir, ciclo del libro (liberar, capturar con o sin cuenta, reclamar) sin tabla de liberaciones, API a su propio hito y stack con Fortify, Blade y Alpine. Detalle en la página siguiente.** |

# Cambios en la versión 1.6 {.unnumbered .unlisted .cambios}

Cambios respecto a la v1.5, por sección. Cada número volado remite a la decisión (ADR), la issue o la nota que lo justifica, en las referencias del final.

**1. Objetivos**

- **Métrica principal:** libros capturados al mes<sup>15</sup>.

**2. Alcance**

- **El MVP en una frase:** «registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje». Lo que no ayude a que un libro llegue a su siguiente lector espera a después del MVP<sup>1</sup>.
- **Fuera del MVP:** la API (pasa a la v0.11.0)<sup>6</sup>, filtros y archivar, liberación controlada y en ZBZ, reproducir el viaje, búsqueda, zonas ZBZ y notificaciones en la web. Zona de viaje, inglés y catalán y zona por barrio pasan al hito Post-MVP<sup>1</sup>.
- **Dentro del MVP:** captura sin cuenta y un «Libros cerca» sencillo<sup>1</sup>; el email al capturar tu libro se adelanta a la v0.4.0<sup>13</sup>.

**4. Glosario**

- **ZBID:** 8 caracteres en Base32 de Crockford, `XXXX-XXXX`<sup>7</sup>.
- **Nuevos:** ubicación registrada, invitado y reclamar<sup>11, 12</sup>.

**5. Requisitos funcionales**

- **RF-01:** reglas del username y contraseña estándar de Laravel<sup>14</sup>.
- **RF-03:** el perfil deja de ser público: solo lo ve su dueño (y sus amigos cuando lleguen)<sup>10</sup>.
- **RF-05 (zona):** precisión a elegir (geolocalización, punto o buscador, redondeado a ~250 m, radio de 0,5 a 25 km); se puede apagar sin borrarla<sup>2</sup>.
- **RF-06 a RF-10 (libros):** obra y ejemplar; con ISBN, los datos de la obra vienen de zBooks u Open Library y no se corrigen desde un ejemplar<sup>8</sup>. Etiqueta como página para imprimir<sup>9</sup>. Ficha pública que no dice quién lo registró ni quién lo tiene; sin filtros ni archivar en el MVP<sup>10</sup>.
- **RF-11 a RF-14 (ciclo):** liberar en un punto con nombre y pista; capturar con o sin cuenta, desde cualquier estado salvo si ya lo tienes; el invitado puede reclamar su captura con un enlace mientras siga teniendo el libro<sup>11</sup>.
- **RF-20:** «Libros cerca» entra en el MVP en versión sencilla. **RF-21 y RF-22:** ZBZ y notificaciones internas, fuera del MVP; el email al capturar sí entra<sup>1, 13</sup>.

**9. Casos de uso**

- **CU-02 y CU-03** se reescriben con el ciclo de la v0.4.0<sup>11</sup>.

**10. Modelo de datos**

- Sin tabla `releases`: el diario guarda el sitio de cada entrada<sup>12</sup>.
- `user_zones` con `kind`, `mode` y `source`<sup>2</sup>; `books.zbid` de 8 caracteres<sup>7</sup>; `users.notify_catches`<sup>13</sup>.

**11 y 12. Stack y arquitectura**

- Fortify con pantallas propias<sup>3</sup>; Blade y Alpine en lugar de Livewire<sup>4</sup>; Leaflet y Nominatim desde el servidor<sup>4</sup>.
- `bacon/bacon-qr-code` y página para imprimir en lugar de dompdf y `chillerlan/php-qrcode`<sup>9</sup>; Open Library desde el servidor, con caché<sup>8</sup>.
- Textos de la web en inglés, traducidos en `lang/es.json`<sup>5</sup>.

**14. Proceso de trabajo**

- ADRs 0012 a 0018.

**15 y 16. Planificación y calendario**

- **It. 1 a 3** publicadas. #14 y #19 pasaron a la v0.3.0 y la #43 se dividió<sup>15</sup>; después, la #19 y la #53 al hito Post-MVP<sup>1</sup>.
- **API v1:** su propio hito, v0.11.0, después de la v0.10.0<sup>6</sup>.
- **It. 3:** suma el email al capturar (#133); los comentarios libres en el diario quedan fuera (#134)<sup>13</sup>.

**Referencias**

1. Nota «Alcance del MVP» (2026-11-28) · Diario #041 y #042.
2. ADR-0013 · Issues #18, #54 y #99.
3. ADR-0012.
4. ADR-0014 · Issue #69.
5. Issues #43 y #53.
6. ADR-0007 · Issue #74.
7. ADR-0015 · Issue #107.
8. ADR-0017 · Issues #108, #110 y #111.
9. ADR-0016 · Issue #32.
10. ADR-0010 · Issues #93 y #109.
11. Issues #129 a #132 · Nota «Refinamiento de la v0.4.0» (2026-11-28).
12. ADR-0018 · Issue #129.
13. Issues #133 y #134.
14. Issue #10.
15. Diario #018.

# Índice {.unnumbered .unlisted .indice}

1. Introducción y objetivo
2. Alcance
3. Actores y roles
4. Glosario
5. Requisitos funcionales
6. Gamificación
7. Comunidad: blog, canales y eventos
8. Requisitos no funcionales
9. Casos de uso principales
10. Modelo de datos
11. Stack tecnológico
12. Arquitectura y entorno Docker
13. Diagramas (fase de diseño)
14. Proceso de trabajo
15. Planificación por iteraciones
16. Calendario resumen
17. Definición de terminado (DoD)
18. Riesgos y mitigaciones
19. Backlog futuro

# Introducción y objetivo

El proyecto consiste en desarrollar una aplicación web inspirada en BookCrossing.com: una plataforma que convierte el mundo en una «biblioteca global». Los usuarios registran sus libros, obtienen un identificador único (ZBID), los etiquetan y los «liberan» en lugares públicos o los intercambian con otros miembros. Quien encuentra el libro introduce el ZBID y deja una entrada en su diario, de modo que se puede seguir el recorrido de cada ejemplar indefinidamente.

Es un proyecto personal y no comercial, con un doble objetivo: que funcione y que sirva para aprender, simulando con la mayor fidelidad posible el proceso de un proyecto real.

**Objetivos**

- Ciclo completo del libro: registrar, etiquetar, liberar, capturar, diario y visualización del viaje.
- Comunidad: espacio personal (blog), canales de conversación, eventos/quedadas, reseñas y amigos.
- Motivación mediante gamificación sin incentivar trampas.
- Privacidad por defecto: el ciclo del libro no revela quién libera ni quién captura.
- Construcción incremental con un entregable funcional y una versión etiquetada por iteración.
- API REST versionada y documentada, preparada para una futura app móvil.
- Aprovechar PostGIS para búsquedas por cercanía, rutas y distancias.
- Buenas prácticas: tests, CI, Docker, documentación, ADRs, diario de desarrollo.

**Métrica principal:** libros capturados al mes. Es la que dice si los libros circulan de verdad.

# Alcance

**MVP – versión 0.5.0 (iteraciones 0–4)**

> *Registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.*

Pregunta filtro: ¿esto ayuda a que un libro llegue a su siguiente lector? Lo que no, espera a que la frase funcione de principio a fin.

- Usuarios con verificación de email, Mi cuenta y Mi zona; aviso legal y política de privacidad. Web en español.
- Registrar un libro (ISBN opcional), ZBID, Mis libros, ficha pública, etiqueta para imprimir con QR y URL corta.
- Liberar en un punto del mapa, capturar con o sin cuenta, reclamar la captura de invitado y diario, con autores anónimos y horas en franjas.
- Email cuando capturan tu libro.
- Mapa del viaje con km, «Libros cerca» sencillo y datos de demostración en Barcelona.

**Post-MVP (sin ordenar)**

- Zona de viaje, inglés y catalán, zona por barrio o ciudad.
- Filtros y archivar en Mis libros, liberación controlada y en ZBZ, marcar perdido, reproducir el viaje, búsqueda, zonas ZBZ, notificaciones en la web, comentarios libres en el diario.
- Se ordenará y repartirá cuando el MVP esté completo.

**Versión 1.0.0 (iteraciones 5–10)**

- Panel de administración (Filament) y moderación; reseñas y valoraciones.
- Gamificación: puntos, insignias, niveles y rankings.
- Blog personal y canales (incluye mensajes directos).
- Eventos/quedadas, también oficiales desde el panel; importación desde Goodreads; wishlist y seguimiento; amigos; estadísticas.
- Puesta en producción, con preproducción y observabilidad.
- API REST v1 para la app móvil (v0.11.0).

**Fuera de alcance**

- App móvil (la API la deja preparada; se abordará en otro proyecto).
- Pagos, membresías o venta de libros.
- Me gusta y comentarios en el blog (a estudiar en el futuro).

# Actores y roles

| Actor | Descripción | Permisos principales |
|---|---|---|
| Visitante | Persona sin cuenta, normalmente alguien que ha encontrado un libro. | Ver libros, diarios, blogs, eventos públicos y zonas; capturar un libro (entrada anónima); registrarse. |
| Miembro | Usuario registrado y verificado. | Estantería, libros, diarios, reseñas, blog, canales privados, eventos, wishlist, importación, amigos. |
| Moderador | Miembro de confianza. | Crear canales públicos y eventos oficiales, moderar contenido, aprobar zonas, gestionar denuncias. |
| Administrador | Gestor de la plataforma. | Todo lo anterior + usuarios, roles, configuración de gamificación. Ve autor y hora exacta del ciclo. |
| Cliente API | App móvil futura, Postman o tests. | Lo mismo que el usuario al que pertenece el token, limitado por sus abilities. |
| Sistema | Procesos automáticos. | Emails, colas, puntos e insignias, rankings, fin de zona temporal, recordatorios. |

# Glosario

| Término | Definición |
|---|---|
| ZBID | zBooks ID. Código único, aleatorio e inmutable de un ejemplar físico: 8 caracteres en Base32 de Crockford, `XXXX-XXXX`. |
| Obra / Ejemplar | Obra = el libro como título (ISBN). Ejemplar = una copia física concreta con su ZBID. |
| Liberar (release) | Dejar un libro en un lugar público para que lo encuentre otra persona. La entrega a alguien concreto («controlada») queda para después del MVP. |
| Capturar (catch) | Encontrar un libro e introducir su ZBID (o escanear el QR) para registrar el hallazgo. Quien captura se lo queda o lo deja en otro sitio. |
| Invitado | Quien captura sin cuenta. En el diario aparece como «Un invitado». |
| Reclamar | Pasar a tu cuenta una captura hecha como invitado, con el enlace que llega al email que dejaste. Solo mientras sigas teniendo el libro. |
| Ubicación registrada | El último sitio que consta en el diario. En la ficha, «Dónde está*»: alguien puede haberlo movido sin contarlo. |
| Entrada de diario | Registro del viaje de un ejemplar (registrado, liberado, capturado), con su sitio si lo hay. |
| Franja | Parte del día que se muestra en público en lugar de la hora: madrugada (0–7 h), mañana (7–14 h), tarde (14–21 h) y noche (21–24 h). |
| Amigo | Miembro con amistad aceptada por las dos partes; ve el nombre del autor en el diario. |
| Reseña | Opinión y valoración (1–5) sobre una obra; se agrega entre todos sus ejemplares. |
| ZBZ | Zona zBooks: lugar fijo y oficial (cafetería, biblioteca) donde se liberan libros. |
| Zona de referencia (Mi zona) | Área aproximada del usuario (redondeada a ~250 m, con radio de 0,5 a 25 km) para «Libros cerca». Se puede apagar. |
| Canal | Espacio de conversación tipo Slack, público o privado. |
| Reputación | Puntos acumulados por el usuario mediante la gamificación. |
| ADR | Architecture Decision Record: ficha que documenta una decisión técnica. |
| API v1 | Interfaz REST en /api/v1 que expone las mismas funciones que la web, siempre en inglés. |
| Token Sanctum | Credencial por dispositivo para usar la API; revocable. |
| PostGIS | Extensión de PostgreSQL para datos geográficos (puntos, rutas, distancias). |
| GeoJSON | Formato estándar (RFC 7946) para intercambiar datos geográficos en JSON. |

# Requisitos funcionales

Prioridad MoSCoW: M = Must, S = Should, C = Could. «It.» = iteración prevista; «Post» = hito Post-MVP, sin ordenar; «API» = hito v0.11.0.

| ID | Módulo | Requisito | Prio. | It. |
|---|---|---|---|---|
| RF-01 | Usuarios | Registro con username, email y contraseña. Username único sin distinguir mayúsculas (se muestran como se escribió), con nombres reservados y no editable de momento; contraseña con las reglas estándar de Laravel. Verificación de email obligatoria para escribir datos. Aceptación de la política de privacidad. | M | 1 |
| RF-02 | Usuarios | Login, logout y recuperación de contraseña. | M | 1 |
| RF-03 | Usuarios | Perfil con avatar, bio y estadísticas en cifras (nunca qué libros). Solo lo ve su dueño, y sus amigos cuando lleguen (RF-52). | M | 1 |
| RF-04 | Usuarios | Privacidad y preferencias de notificación. Autores anónimos en el ciclo del libro salvo entre amigos («Tú», «Un usuario», «Un invitado»); horas en franjas y, pasados 30 días, solo la fecha. | M | 3 |
| RF-05 | Usuarios | Mi zona: geolocalización, punto en el mapa o buscador de direcciones, redondeado a ~250 m y con radio de 0,5 a 25 km; o barrio/ciudad del catálogo (Post). Se puede apagar sin borrarla. Zona temporal de viaje: Post. | M | 1 |
| RF-06 | Libros | Registrar un libro sin ISBN (título, autor, idioma, estado y nota pública de hasta 280 caracteres). Cada registro es un ejemplar de una obra. Género y portada propia: Post. | M | 2 |
| RF-07 | Libros | ISBN opcional: con él, los datos de la obra vienen de zBooks o de Open Library y no se corrigen desde un ejemplar (el ISBN manda). | S | 2 |
| RF-08 | Libros | Generar ZBID único, aleatorio e inmutable (`XXXX-XXXX`). | M | 2 |
| RF-09 | Libros | Etiqueta como página para imprimir en A4 (el PDF lo hace el navegador), con ZBID y QR hacia la URL corta `/c/{ZBID}`; QR también en la ficha. | M | 2 |
| RF-10 | Libros | Mis libros y ficha pública del ejemplar, que nunca dice quién lo registró ni quién lo tiene; buscador por ZBID y ficha con límite de intentos. Filtros y archivar (el ZBID nunca se reutiliza): Post. | M | 2 |
| RF-11 | Ciclo | Liberar en un punto del mapa con el nombre del sitio y una pista opcional, con aviso de usar solo sitios públicos. Liberación controlada y en ZBZ: Post. | M | 3 |
| RF-12 | Ciclo | Capturar introduciendo el ZBID o escaneando el QR, en cualquier estado salvo si ya lo tienes. «Me lo quedo», con dónde lo encontró opcional (ciudad autocompletada o punto), o «ya lo he dejado en otro sitio», con el punto obligatorio. | M | 3 |
| RF-13 | Ciclo | Captura sin cuenta: comentario corto sin enlaces, con campo trampa, tiempo mínimo y límites por libro e IP. Email opcional que no se guarda: recibe un enlace para reclamar la captura mientras siga teniendo el libro, y el registro lo trae relleno. | M | 3 |
| RF-14 | Ciclo | Diario cronológico del ejemplar (registrado, liberado, capturado) con el sitio de cada entrada. Comentarios libres del poseedor: Post. | M | 3 |
| RF-15 | Recorrido | Mapa del recorrido con la ruta ordenada y los km. «Reproducir viaje»: Post. | M | 4 |
| RF-16 | Recorrido | Línea temporal sincronizada con el mapa. | S | Post |
| RF-17 | Recorrido | Estadísticas del viaje: km, países, lectores, días en libertad. | S | 4 |
| RF-18 | Recorrido | Tarjeta compartible del viaje (imagen para redes). | C | 9 |
| RF-19 | Búsqueda | Búsqueda por título, autor, ZBID, idioma, ciudad. | M | Post |
| RF-20 | Búsqueda | Libros liberados en el radio de Mi zona, en lista por distancia y en un mapa. Versión completa (agrupar, filtros, buscar en otro sitio, avisos): Post. | S | 4 |
| RF-21 | Zonas | Zonas ZBZ: alta por miembros, aprobación por moderadores, libros presentes. | S | Post |
| RF-22 | Notif. | Email cuando capturan tu libro (al registrador, al último que lo liberó y al anterior poseedor), con baja en un clic. Resto de notificaciones email e internas: Post. | M | 3 |
| RF-23 | Reseñas | Reseña con valoración 1–5 por obra (una por usuario y obra, longitud mínima). | M | 5 |
| RF-24 | Reseñas | Ficha de obra con valoración media y reseñas de todos sus ejemplares. | S | 5 |
| RF-25 | Admin | Panel Filament: usuarios, libros, zonas, canales, eventos, denuncias, roles. | M | 5 |
| RF-26 | Admin | Denuncias de contenido y moderación. | S | 5 |
| RF-27 | Gamific. | Puntos por acciones (ver sección 6), con límites diarios. | M | 6 |
| RF-28 | Gamific. | Insignias por logros. | M | 6 |
| RF-29 | Gamific. | Niveles según puntos acumulados. | S | 6 |
| RF-30 | Gamific. | Rankings mensuales por zona/ciudad y global. | S | 6 |
| RF-31 | Gamific. | Configuración de puntos e insignias desde el admin. | C | 6 |
| RF-32 | Blog | Blog personal: entradas en Markdown, borrador/publicada, imágenes. Sin me gusta ni comentarios. | M | 7 |
| RF-33 | Canales | Canales privados creados por cualquier miembro, por invitación. | M | 7 |
| RF-34 | Canales | Canales públicos creados solo por moderadores/admin. | M | 7 |
| RF-35 | Canales | Mensajes con Markdown, menciones y edición; aviso de no leídos. | M | 7 |
| RF-36 | Canales | Mensajes directos (canal privado de dos personas). | S | 7 |
| RF-37 | Canales | Futuro: crear canales privados requiere una reputación mínima configurable. | C | — |
| RF-38 | Eventos | Crear evento: título, fecha, lugar o zona ZBZ, descripción, plazas máximas. | M | 8 |
| RF-39 | Eventos | Eventos abiertos (unirse libremente) o solo por invitación. | M | 8 |
| RF-40 | Eventos | Inscripción con control de plazas y lista de espera; exportar a calendario (.ics). | S | 8 |
| RF-41 | Eventos | Sugerir eventos de la zona de referencia del usuario. | S | 8 |
| RF-42 | Import. | Importar CSV de Goodreads: obras, valoraciones/reseñas y «to-read» a la wishlist. | S | 9 |
| RF-43 | Social | Wishlist con aviso si un libro deseado se libera en mi zona. | S | 9 |
| RF-44 | Social | Seguir libros y usuarios; feed de actividad. | C | 9 |
| RF-45 | General | Interfaz en el idioma del usuario con una sola URL por recurso. Español en el MVP; inglés y catalán: Post. | M | 1 |
| RF-46 | General | Estadísticas globales. | C | 9 |
| RF-47 | API | API REST /api/v1 con los casos de uso ya hechos en la web. | M | API |
| RF-48 | API | Login por API con token Sanctum por dispositivo y abilities. | M | API |
| RF-49 | API | Ver y revocar dispositivos conectados desde el perfil. | S | API |
| RF-50 | API | Documentación OpenAPI 3.1 navegable (Scramble). | M | API |
| RF-51 | API | Endpoints geográficos en GeoJSON: recorrido, libros cerca, zonas, eventos. | M | API |
| RF-52 | Social | Amigos: solicitar, aceptar y deshacer la amistad. Entre amigos se ve quién liberó o capturó. | S | 9 |
| RF-53 | Eventos | Eventos oficiales creados por moderadores y admins desde el panel. | M | 8 |

# Gamificación

Principio: los puntos importantes llegan cuando otra persona interactúa con tus libros, así se premia la circulación real y se desincentivan las trampas.

**Tabla de puntos (valores iniciales, configurables)**

| Acción | Puntos | Límite |
|---|---|---|
| Registrar un libro | +1 | 10 / día |
| Liberar un libro | +3 | 10 / día |
| Capturar un libro | +2 | Una vez por ejemplar |
| Alguien captura un libro tuyo | +5 | Sin límite |
| Entrada de diario | +1 | Una por ejemplar y poseedor |
| Reseña de una obra | +2 | Una por obra; longitud mínima |
| Asistir a un evento (confirmado por el organizador) | +3 | — |
| Organizar un evento con asistentes | +5 | — |

**Insignias (ejemplos)**

- Primer vuelo: primera liberación. Cazador: 10 capturas. Trotamundos: un libro tuyo en 5 países.
- Maratón: un libro tuyo recorre 1.000 km. Crítico: 10 reseñas. Anfitrión: organizar 3 eventos.
- Fundador de zona: zona ZBZ aprobada. Cronista: 10 entradas de blog.

**Niveles**

Lector → Lector habitual → Liberador → Cazador de libros → Bibliotecario → Bibliotecario global. Se calculan a partir de los puntos acumulados.

**Diseño técnico**

Cada acción dispara un evento de dominio (BookReleased, BookCaught, ReviewPublished…). Un listener en cola registra una transacción de puntos (libro de cuentas inmutable) y evalúa insignias. Los rankings se calculan con una tarea programada y se cachean.

# Comunidad: blog, canales y eventos

**Blog personal**

- Es la página principal del perfil: un espacio propio, no orientado a recibir reacciones.
- Entradas en Markdown con imágenes, borrador o publicada, URL amigable.
- Sin me gusta ni comentarios en esta versión (decisión revisable en el futuro).

**Canales**

| Tipo | Quién lo crea | Quién entra |
|---|---|---|
| Público | Moderadores y administradores (también desde Filament) | Cualquier miembro |
| Privado | Cualquier miembro (en el futuro, con reputación mínima) | Solo invitados |
| Directo | Cualquier miembro | Las dos personas implicadas |

Mensajes con Markdown, menciones (@usuario), edición y contador de no leídos. Tiempo real opcional con Laravel Reverb (websockets); en la primera versión basta con actualización periódica.

**Eventos / quedadas**

- Datos: título, descripción, fecha y hora, lugar en mapa o zona ZBZ, plazas máximas.
- Modo abierto (unirse libremente) o por invitación.
- Lista de espera cuando se llenan las plazas; exportación .ics; recordatorio por email.
- Se sugieren a los usuarios de la misma zona de referencia.
- Eventos oficiales: los crean moderadores y admins desde el panel, como motor de captación.

**Zona de referencia del usuario**

- Cada usuario se vincula a una zona (área/ciudad en el mapa, opcionalmente una ZBZ favorita).
- Mudanza: cambio permanente. Viaje: cambio temporal con fecha de fin; al terminar vuelve sola a la habitual.
- Se usa para «libros cerca», sugerencias de eventos, avisos de wishlist y rankings por zona.

**Amigos**

- Amistad aceptada por las dos partes. Se puede deshacer; más adelante, también bloquear.
- Entre amigos se ve quién registró, liberó o capturó un libro, también en el historial anterior. Al deshacer la amistad se vuelve a ocultar.

# Requisitos no funcionales

| ID | Categoría | Requisito |
|---|---|---|
| RNF-01 | Usabilidad | Responsive (móvil primero): capturar un libro desde el móvil en menos de 1 min. |
| RNF-02 | Rendimiento | Páginas principales < 500 ms en servidor; paginación y caché. |
| RNF-03 | Seguridad | Hash de contraseñas, CSRF en web, tokens con hash y caducidad en API, validación en servidor, rate limiting en login, captura y mensajes. |
| RNF-04 | Privacidad | RGPD: aviso legal, política de privacidad y consentimiento desde el registro (v0.2.0); exportar y borrar cuenta (v1.0.0); ubicaciones de usuario aproximadas; autores anónimos y horas en franjas en el ciclo del libro. |
| RNF-05 | Disponibilidad | Entorno reproducible con Docker; copias de seguridad diarias. |
| RNF-06 | Mantenibilidad | Pint, Larastan nivel 6+, PHP Insights ≥ 90 por categoría, cobertura de tests > 70% en dominio. |
| RNF-07 | Escalabilidad | Emails, puntos, geocodificación e importaciones en colas (Redis). |
| RNF-08 | Accesibilidad | WCAG 2.1 AA en formularios y navegación. |
| RNF-09 | Integridad | Puntos como transacciones inmutables; el total se puede recalcular. |
| RNF-10 | API | Versionado en URL, errores RFC 9457, paginación por cursor, rate limiting, tests de contrato por endpoint; siempre en inglés. |
| RNF-11 | Geodatos | Coordenadas en geography(Point, 4326) con índices GiST; consultas de cercanía < 200 ms. |
| RNF-12 | Observabilidad | Logs diarios conservados 7 días y errores enviados a Slack en preproducción y producción. |

# Casos de uso principales

**CU-01 – Registrar un libro**

| | |
|---|---|
| Actor | Miembro |
| Precondición | Sesión iniciada. |
| Flujo principal | 1. Pulsa «Registrar libro» e introduce el ISBN. 2. El sistema trae los datos de la obra (zBooks u Open Library). 3. Indica estado y una nota; el sistema genera el ZBID y la entrada de diario. 4. Imprime la etiqueta. 5. Recibe +1 punto (v0.7.0). |
| Alternativas | 1a. Sin ISBN o no encontrado: datos a mano. |

**CU-02 – Liberar un libro**

| | |
|---|---|
| Actor | Poseedor actual |
| Precondición | El libro está en su estantería. |
| Flujo principal | 1. Pulsa «Liberar» y ve el aviso de usar solo sitios públicos. 2. Marca el punto en el mapa (tocando, con su ubicación o con el buscador), escribe el nombre del sitio y, si quiere, una pista. 3. El libro pasa a «liberado, esperando lector» y deja de estar en su estantería (sigue en «De viaje»); se crea la entrada de diario con el sitio. 4. La ficha muestra «Dónde está*» a cualquiera, sin decir quién lo dejó. |
| Alternativas | Post-MVP: liberación controlada o en una ZBZ; +3 puntos (v0.7.0); aviso a quien tenga la obra en su wishlist. |

**CU-03 – Capturar un libro**

| | |
|---|---|
| Actor | Visitante o Miembro |
| Precondición | Tiene el ZBID o el QR. |
| Flujo principal | 1. Introduce el ZBID o escanea el QR y ve la ficha y el diario. 2. Pulsa «Lo he encontrado» y elige qué hace con él: «Me lo quedo» (y, si quiere, en qué ciudad o punto lo encontró) o «Ya lo he dejado en otro sitio» (marca el punto). Puede dejar un comentario corto. 3. Se crea la entrada «capturado» (y «liberado» si ya lo dejó). 4. Reciben un email el registrador, el último que lo liberó y el anterior poseedor: dónde, nunca quién. 5. Miembro que se lo queda: el libro pasa a su estantería. |
| Alternativas | 1a. ZBID inexistente: error y límite de intentos. 1b. Ya lo tiene él: no puede capturarlo. 2a. Invitado: aparece como «Un invitado»; si se lo queda puede dejar su email y recibe un enlace para reclamar la captura al crear su cuenta, mientras siga teniendo el libro. Post-MVP: +2 puntos para él y +5 para el registrador. |

**CU-04 – Ver el recorrido de un libro**

| | |
|---|---|
| Actor | Cualquiera |
| Precondición | El libro tiene al menos una liberación. |
| Flujo principal | 1. Abre la ficha del ejemplar y la pestaña «Viaje». 2. Ve el mapa con la ruta y la línea temporal, con fechas y franjas. 3. Pulsa «Reproducir viaje»: la ruta se dibuja en orden y la línea temporal avanza sincronizada. 4. Consulta km, países, lectores y días en libertad. |
| Alternativas | — |

**CU-05 – Crear un evento**

| | |
|---|---|
| Actor | Miembro (o moderador/admin desde el panel, para eventos oficiales) |
| Precondición | Sesión iniciada. |
| Flujo principal | 1. Pulsa «Nuevo evento» y rellena título, fecha, lugar o zona y plazas. 2. Elige abierto o por invitación. 3. Si es por invitación, selecciona a los invitados, que reciben aviso. 4. Los asistentes se inscriben hasta completar plazas; después, lista de espera. |
| Alternativas | 4a. Si alguien se da de baja, entra el primero de la lista de espera. |

**CU-06 – Cambiar de zona por un viaje**

| | |
|---|---|
| Actor | Miembro |
| Precondición | Tiene zona habitual. |
| Flujo principal | 1. En su perfil pulsa «Estoy de viaje». 2. Elige la zona temporal y la fecha de vuelta. 3. Ve libros cerca y eventos de la zona temporal. 4. En la fecha de fin, el sistema restaura la zona habitual. |
| Alternativas | 1a. Mudanza: cambia la zona habitual de forma permanente. |

# Modelo de datos

Entidades principales (PostgreSQL + PostGIS). Las coordenadas son columnas location geography(Point, 4326). Se omiten timestamps y soft deletes. El diagrama ER completo está en `docs/diagramas/` (sección 13).

| Entidad | Campos clave | Relaciones |
|---|---|---|
| users | username, email, password, avatar, bio, locale, notify_catches, privacy_accepted_at · después: points_total, level | 1:N books, posts, user_zones… |
| user_zones | user_id, kind (radio/área), mode, source, location (~250 m), radius_m, is_active | N:1 users |
| areas | Catálogo de barrios y ciudades para la zona por área (propuesta, Post-MVP) | 1:N user_zones |
| friendships | requester_id, addressee_id, status (pending/accepted), accepted_at | N:M users–users |
| works | isbn? (único), title, author, language, cover_url | 1:N books, 1:N reviews |
| books | zbid (8 caracteres, único), work_id, registered_by, current_holder_id, status, condition, note | 1:N journal_entries |
| journal_entries | book_id, user_id?, by_guest, type (registered/released/caught), body, place_name, location, location_kind (point/city), claim_token_hash, claim_expires_at | N:1 books |
| reviews | work_id, user_id, rating, body (único: work_id+user_id) | N:1 works, users |
| zones | name, address, city, location, hours, approved, created_by | 1:N events |
| point_transactions | user_id, action, points, subject_type/id, created_at | N:1 users (inmutable) |
| badges / user_badges | code, name, icon, rule · user_id, badge_id, awarded_at | N:M users–badges |
| posts | user_id, title, slug, body_md, status, published_at | N:1 users |
| channels | name, slug, type (public/private/direct), created_by | 1:N channel_members, messages |
| channel_members | channel_id, user_id, role, last_read_at | N:M users–channels |
| messages | channel_id, user_id, body_md, edited_at | N:1 channels |
| events | organizer_id, title, starts_at, zone_id?, location, capacity, visibility (open/invite), is_official | 1:N event_attendees |
| event_attendees | event_id, user_id, status (invited/going/waitlist/declined/attended) | N:M users–events |
| wishlists / follows | user_id, work_id · follower_id, followable (polimórfica) | — |
| imports | user_id, source (goodreads), file, status, stats | N:1 users |
| reports | reporter_id, reportable (polimórfica), reason, status | — |
| personal_access_tokens | tokenable, name (dispositivo), token (hash), abilities, expires_at | N:1 users (Sanctum) |

Estados del ejemplar, según quién lo tiene: **en estantería** (un miembro), **liberado** (nadie) y **capturado** (un invitado). Se puede capturar desde cualquier estado salvo si ya lo tienes. Archivado y perdido: Post-MVP.

No hay tabla de liberaciones: cada entrada del diario guarda su sitio, y «Dónde está» es la última con sitio (ADR-0018). Las horas se guardan exactas en UTC; la web solo muestra la fecha y la franja (ADR-0010). El email del invitado no se guarda: solo el hash del token para reclamar.

# Stack tecnológico

| Capa | Tecnología | Motivo |
|---|---|---|
| Backend | Laravel 13 (PHP 8.4) | Framework base. ADR-0009. |
| Base de datos | PostgreSQL 16 + PostGIS 3 | Geodatos de primera clase: cercanía, rutas, distancias, GeoJSON. ADR-0006. |
| Geo en Laravel | clickbar/laravel-magellan | Tipos Point/LineString y funciones PostGIS en Eloquent. |
| Frontend | Blade + Alpine.js + Tailwind CSS 4 | Interactividad sin API ni SPA; Livewire solo si hace falta. |
| Admin | Filament | Mismo stack (Tailwind/Livewire); CRUDs rápidos. ADR-0002. |
| Contenedores | Docker Compose | Entorno idéntico en local y producción. |
| Auth / permisos | Fortify con pantallas propias + spatie/laravel-permission; Sanctum (tokens API) con la v0.11.0 | Una cuenta, dos accesos. ADR-0008 y ADR-0012. |
| API | API Resources + spatie/laravel-query-builder | Respuestas consistentes, filtros y orden. ADR-0007. |
| Docs API | Scramble (OpenAPI 3.1) | Documentación generada desde el código. |
| Colas / caché | Redis (+ Laravel Horizon más adelante) | Emails (aviso de captura), puntos, importaciones en segundo plano. |
| Tiempo real | Laravel Reverb (opcional) | Canales y notificaciones en vivo. |
| Búsqueda | Full-text de PostgreSQL (tsvector + unaccent) | Sin servicio extra; Meilisearch como opción futura. |
| Mapas | Leaflet + teselas de OpenStreetMap; Nominatim desde el servidor (caché y límite) | Liberar, Mi zona, ciudad al capturar y libros cerca; sin coste en desarrollo. Proveedor de producción por decidir antes de la v1.0.0. ADR-0014. |
| Datos de libros | Open Library API desde el servidor (caché, User-Agent) | Datos de la obra por ISBN; el ISBN manda (ADR-0017). |
| Etiqueta / QR | Página para imprimir + bacon/bacon-qr-code | El PDF lo hace el navegador; QR en SVG. ADR-0016. |
| Markdown | league/commonmark | Blog y mensajes. |
| Idiomas | Traducciones JSON de Laravel (`lang/es.json`; en y ca después) | Textos fuente en inglés; web en el idioma del usuario. ADR-0011. |
| Calidad / CI | Pest, Larastan, Pint, PHP Insights, GitHub Actions | Tests, análisis estático, estilo y puntuación del código. |
| Diagramas | Mermaid (en el repositorio) | Diagramas como código, versionados. |

# Arquitectura y entorno Docker

| Servicio | Imagen | Función |
|---|---|---|
| app | php:8.4-fpm | Aplicación Laravel |
| web | nginx:alpine | Servidor web |
| db | postgis/postgis:16-3.4 | PostgreSQL + PostGIS (bases `zbooks` y `zbooks_testing`) |
| redis | redis:alpine | Colas, caché, sesiones |
| queue | imagen app | Horizon (workers) |
| scheduler | imagen app | Tareas programadas (rankings, zonas temporales) |
| mailpit | axllent/mailpit | Emails en desarrollo |
| reverb | imagen app | Websockets (opcional) |
| node | node:22 (dev) | Vite |

**Organización del código**

- Dos entradas, un dominio: controladores web (Blade) y, con la v0.11.0, controladores /api/v1 llaman a las mismas Actions.
- Actions: RegisterBook, ReleaseBook, CaptureBook, ClaimCapture… y después AwardPoints, ImportGoodreads.
- Notificaciones en cola tras el commit: BookCaught (aviso de captura), ClaimYourCatch (enlace para reclamar).
- Policies para autorización (quién libera, quién crea canales públicos, quién ve al autor de una entrada…).
- Blade + Alpine por pantalla; Filament para /admin.
- Enums PHP: BookStatus, JournalEntryType, LocationKind… y después ChannelType, EventVisibility, AttendeeStatus.
- Clases, rutas y textos fuente en inglés; tests, comentarios y documentación en español.

# Diagramas (fase de diseño)

Se elaboran en Mermaid dentro de docs/diagramas/ antes de programar, y se actualizan cuando el diseño cambie. Al terminar el MVP se generará el ER desde las migraciones para comparar diseño y realidad.

| Diagrama | Tipo | Para qué sirve |
|---|---|---|
| Casos de uso | UML | Visión de qué puede hacer cada actor. |
| Modelo de dominio / clases | UML | Entidades, atributos y relaciones a nivel de código. |
| Estados del ejemplar | UML (máquina de estados) | Transiciones válidas del libro. |
| Secuencia: capturar un libro | UML | Interacción entre controlador, acciones, eventos y colas. |
| Secuencia: otorgar puntos | UML | Flujo de gamificación de evento a insignia. |
| Entidad-relación | ER | Tablas, claves e índices de PostgreSQL + PostGIS. |
| Despliegue | UML | Contenedores Docker y su comunicación. |
| Arquitectura web + API | Capas | Cómo web y API comparten el dominio; convenciones de la API. |
| Secuencia: autenticación | UML | Registro, verificación de email, sesión web y tokens. |

# Proceso de trabajo

Equipo: el autor (product owner y desarrollador) y Claude (desarrollador y arquitecto).

| Práctica | Cómo se aplica |
|---|---|
| Historias de usuario | «Como [rol] quiero [acción] para [beneficio]» + criterios de aceptación. |
| Issues + tablero | Una issue por historia en GitHub Projects: Backlog → Todo → In Progress → In Review → Done. Épicas para el trabajo futuro, refinadas antes de cada iteración. |
| Ramas y PR | master siempre estable y protegida: solo se fusiona mediante pull request revisado y con la CI en verde. Una rama por issue (feature/…, fix/…, docs/…, chore/…). |
| Commits convencionales | feat:, fix:, docs:, refactor:, test:, chore: |
| SemVer + CHANGELOG | Una versión menor por iteración (0.1.0 … 0.5.0 = MVP … 1.0.0), con etiqueta y release en GitHub. |
| ADRs | docs/adr/NNNN-titulo.md: contexto, decisión, consecuencias. |
| Diario de desarrollo | docs/proceso/diario/: una nota por sesión. |
| Retrospectiva | Al cerrar cada iteración: qué fue bien, qué fue mal, qué mejoramos. |
| Análisis funcional | Versión nueva de este documento al cerrar una iteración con cambios relevantes. Entre versiones, los cambios se acumulan en `docs/analisis/cambios-pendientes.md`. |
| Entornos | Local (Docker), preproducción y producción. La preproducción usa copias anonimizadas de producción. |

**ADRs**

| ADR | Decisión |
|---|---|
| 0001 | Stack: Laravel + Livewire + Docker (sin mezclar Vue) |
| 0002 | Panel de administración con Filament en lugar de AdminLTE |
| 0003 | Diagramas como código con Mermaid |
| 0004 | Puntos como transacciones inmutables |
| 0005 | Mensajes directos como canales privados de dos miembros |
| 0006 | PostgreSQL + PostGIS en lugar de MySQL |
| 0007 | API REST versionada construida junto a cada funcionalidad |
| 0008 | Autenticación: sesión en web, tokens Sanctum en API, verificación de email |
| 0009 | Laravel 13 y PHP 8.4 |
| 0010 | Privacidad en el ciclo del libro: anonimato por defecto y horas en franjas |
| 0011 | Idiomas: código y API en inglés, web en el idioma de cada usuario |
| 0012 | Paquetes de la v0.2.0: Fortify, laravel-permission y laravel-magellan |
| 0013 | Zonas de usuario: radio o área, con la precisión que elija cada persona |
| 0014 | Mapas: Leaflet, teselas de OpenStreetMap y Nominatim desde el servidor |
| 0015 | Formato del ZBID: 8 caracteres aleatorios en Base32 de Crockford |
| 0016 | La etiqueta es una página para imprimir; el PDF lo hace el navegador |
| 0017 | Obra y ejemplar: el ISBN manda sobre los datos de la obra |
| 0018 | La ubicación vive en el diario, no en el libro ni en una tabla de liberaciones |

# Planificación por iteraciones

Iteraciones de 1–2 semanas a tiempo parcial (~10–15 h/semana). Cada una cierra con entregable, versión etiquetada, retrospectiva y entrada en el diario.

**Fase D – Diseño** · 1 semana · ✅ completada

- Diagramas UML y ER en Mermaid (incluye arquitectura web + API).
- ADRs 0001–0008.
- Backlog de historias en GitHub Projects.

Entregable: Diseño aprobado y backlog listo.

**Iteración 0 – Entorno** · 1 semana · v0.1.0 · ✅ publicada el 01/11/2026 (2 días)

- Repositorio, convenciones, docker-compose con PostGIS.
- Laravel + Tailwind + Vite, layout base.
- Esqueleto /api/v1 en inglés, formato de errores RFC 9457, Scramble.
- Pest, Pint, Larastan, PHP Insights y GitHub Actions.
- README con instalación en un comando (`make setup`).

Entregable: Proyecto arranca con un comando; CI en verde; /docs/api visible.

**Iteración 1 – Usuarios, autenticación y zona** · 2 semanas · v0.2.0 · ✅ publicada el 28/11/2026

- Fortify con pantallas propias y verificación de email obligatoria.
- Mi cuenta, perfil privado y Mi zona con la precisión que elija cada persona.
- Web en español (textos fuente en inglés).
- Aviso legal, política de privacidad y consentimiento en el registro.

Entregable: Cuentas verificadas y Mi zona. La API pasó a la v0.11.0.

**Iteración 2 – Libros, ZBID y etiquetas** · 2 semanas · v0.3.0 · ✅ publicada el 28/11/2026

- Obras y ejemplares; ISBN opcional con Open Library.
- ZBID aleatorio en Base32 de Crockford, con tests.
- Mis libros, ficha pública, etiqueta para imprimir con QR y URL corta `/c/{ZBID}`.

Entregable: Registrar libros e imprimir etiquetas.

**Iteración 3 – Liberar, capturar y diario** · 2 semanas · v0.4.0 · ✅ completada

- Liberar en un punto del mapa, con el sitio en el diario (sin tabla de liberaciones).
- Capturar por ZBID o QR, con o sin cuenta; reclamar la captura de invitado.
- Email cuando capturan tu libro, con baja en un clic.
- Diario y policies; autores anónimos y horas en franjas.

Entregable: Ciclo completo del libro, probado de principio a fin por un test.

**Iteración 4 – Viaje y libros cerca** · 3 semanas · v0.5.0 (MVP)

- Mapa del viaje con ST_MakeLine y km con ST_Length.
- «Libros cerca» sencillo con ST_DWithin en el radio de Mi zona.
- Datos de demostración en Barcelona.

Entregable: MVP público: la frase funciona de principio a fin.

**Después del MVP**

Los hitos v0.6.0 a v0.10.0 se mantienen, pero no se tocan ni se reordenan hasta completar el MVP. Entonces se revisan con lo aprendido, junto con el hito Post-MVP y el de la API.

**Iteración 5 – Admin y reseñas** · 2 semanas · v0.6.0

- Filament: recursos, roles y denuncias.
- Reseñas y valoración media por obra.

Entregable: Plataforma moderable y con reseñas.

**Iteración 6 – Gamificación** · 2 semanas · v0.7.0

- Transacciones de puntos y límites.
- Insignias, niveles y rankings por zona.
- Configuración en Filament.

Entregable: Sistema de puntos e insignias visible en perfiles.

**Iteración 7 – Blog y canales** · 2 semanas · v0.8.0

- Blog personal en Markdown como portada del perfil.
- Canales públicos, privados y directos; menciones y no leídos.

Entregable: Espacio personal y conversación.

**Iteración 8 – Eventos** · 2 semanas · v0.9.0

- Eventos abiertos/por invitación, plazas y lista de espera.
- Eventos oficiales desde el panel.
- Vinculación a zona, .ics y recordatorios.

Entregable: Quedadas de liberación.

**Iteración 9 – Importación y social** · 2 semanas · v0.10.0

- Importación Goodreads en cola.
- Wishlist con avisos, seguir, feed.
- Amigos: solicitar, aceptar y deshacer.
- Estadísticas.

Entregable: Producto completo.

**Iteración API – API v1** · v0.11.0

- Registro, tokens Sanctum por dispositivo y gestión de dispositivos.
- Endpoints de cada funcionalidad ya hecha en la web, en inglés, con errores RFC 9457 y tests de contrato.
- GeoJSON: recorrido, libros cerca, zonas, eventos. Documentación con Scramble.

Entregable: API lista para la app móvil.

**Iteración 10 – Producción** · 1 semana · v1.0.0

- Rendimiento (EXPLAIN, índices GiST/GIN), accesibilidad, SEO.
- RGPD: exportar y anonimizar la cuenta.
- Preproducción y despliegue en VPS con HTTPS, backups y monitorización.
- Observabilidad: logs diarios y errores a Slack.

Entregable: Versión 1.0 en producción.

# Calendario resumen

| Iteración | Semanas | Versión |
|---|---|---|
| Fase D – Diseño | 1 | — |
| It. 0 – Entorno | 2 | 0.1.0 |
| It. 1 – Usuarios/Auth | 3–4 | 0.2.0 |
| It. 2 – Libros/ZBID | 5–6 | 0.3.0 |
| It. 3 – Ciclo | 7–8 | 0.4.0 |
| It. 4 – Viaje/MVP | 9–11 | 0.5.0 |
| It. 5 – Admin/Reseñas | 12–13 | 0.6.0 |
| It. 6 – Gamificación | 14–15 | 0.7.0 |
| It. 7 – Blog/Canales | 16–17 | 0.8.0 |
| It. 8 – Eventos | 18–19 | 0.9.0 |
| It. 9 – Import./Social | 20–21 | 0.10.0 |
| It. API – API v1 | por decidir | 0.11.0 |
| It. 10 – Producción | 22 | 1.0.0 |

Duración total estimada: ~22 semanas (≈ 5 meses a tiempo parcial), sin contar la API ni el hito Post-MVP. Las iteraciones 0 a 3 han ido bastante más rápido de lo previsto; el calendario se revisa al completar el MVP.

| Hito | Semana | Versión | Contenido |
|---|---|---|---|
| H0 – Diseño | 1 | — | Diagramas, ADRs, backlog |
| H1 – Base técnica | 4 | 0.2.0 | Entorno, autenticación, Mi zona |
| H2 – Ciclo del libro | 8 | 0.4.0 | Registrar, liberar, capturar, diario |
| H3 – MVP público | 11 | 0.5.0 | Mapa del viaje, libros cerca, email de captura, datos de demo |
| H4 – Comunidad | 19 | 0.9.0 | Admin, reseñas, gamificación, blog, canales, eventos |
| H5 – v1.0 | 22 | 1.0.0 | Importación, social, producción |

# Definición de terminado (DoD)

- Cumple los criterios de aceptación de la historia (en web; en la API desde la v0.11.0, documentada en OpenAPI y con tests de contrato).
- Maquetas en móvil y escritorio antes de programar cada pantalla.
- Tests de feature (Pest) para el flujo principal y los errores.
- Pint, Larastan, PHP Insights y CI en verde.
- Funciona en móvil y escritorio; textos traducibles.
- Fusionado mediante pull request revisado.
- Diagramas, ADR, CHANGELOG y diario actualizados si aplica.

# Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Alcance que crece | Alto | La frase del MVP y su pregunta filtro; nada post-MVP antes de la 0.5.0. |
| La iteración 1 es la más grande (auth, tokens, roles, perfil, zonas, idiomas, RGPD) | Alto | Refinamiento antes de empezar; mover a la iteración 2 lo que no sea imprescindible. |
| Trampas en la gamificación | Medio | Puntos ligados a acciones de terceros, límites diarios, transacciones auditables. |
| Abuso de captura de ZBID | Medio | Rate limiting, ZBID no predecible. |
| Spam en canales y blog | Medio | Verificación de email, rate limiting, denuncias, futura reputación mínima. |
| Privacidad de ubicaciones y rutinas | Alto | Zonas de usuario aproximadas; autores anónimos salvo entre amigos; horas en franjas (ADR-0010). |
| Curva de aprendizaje de PostGIS | Medio | Encapsular consultas en scopes/servicios; tests con datos geográficos reales. |
| La API llega tarde y obliga a reescribir | Medio | Lógica solo en Actions; controladores finos (ADR-0007). |
| Formato del CSV de Goodreads | Bajo | Importación tolerante, informe de errores, en cola. |
| Límites de APIs externas | Medio | Caché, colas y entrada manual. |
| Uso de la marca «BookCrossing» | Medio | Nombre propio del proyecto: zBooks. |

# Backlog futuro

- Reputación mínima para crear canales privados (RF-37).
- Bloquear usuarios.
- Me gusta y comentarios en el blog (a estudiar).
- Book rings / book rays.
- App móvil que consuma la API v1.
- PWA con escáner QR por cámara.
- Retos de lectura y listas curadas.
- Resumen semanal por email.
- Meilisearch si el full-text de PostgreSQL se queda corto.
- Difuminar la ubicación de liberación en zonas sensibles (cerca de casa).
- Capturar y liberar a la vez dejando también dónde se encontró (#147).
- Estimación por puntos de historia.
- Seguimiento de errores (Sentry o Flare), monitor de disponibilidad y métricas.
