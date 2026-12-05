# Diario de desarrollo — zBooks

> Equipo: Yo (product owner + dev) y Claude (dev + arquitecto).
> Una entrada por sesión de trabajo. Las decisiones importantes se registran además como ADR en `docs/adr/`.

---

## Plantilla de entrada

```
## [AAAA-MM-DD] #NNN — Título corto
**Iteración:** X  ·  **Duración:** ~h

### Objetivo de la sesión
### Hecho
### Decisiones (→ ADR si aplica)
### Problemas / bloqueos
### Aprendido
### Siguiente paso
```

---

## [2026-10-30] #001 — Arranque y análisis funcional
**Iteración:** Pre-0 (análisis)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Entender qué es BookCrossing y producir un primer análisis funcional con planificación por iteraciones.

### Hecho
- Investigación de BookCrossing.com: objetivo (biblioteca global) y funcionalidades (BCID, liberar, capturar, diario, OBCZ, rings).
- Documento **Análisis funcional y planificación v1.0** (PDF): 29 RF, RNF, casos de uso, modelo de datos, stack, 9 iteraciones (~14 semanas).

### Decisiones
- Stack base: Laravel 12, MySQL 8, Docker, Livewire 3 + Alpine.js, Tailwind.
- No mezclar Vue y Livewire (Vue + Inertia solo si se quisiera SPA).
- Añadidos aceptados: Redis/Horizon, Leaflet + OSM, Open Library, Meilisearch, Pest/Larastan/Pint, GitHub Actions.

### Siguiente paso
Debatir y afinar funcionalidades antes de empezar a programar.

---

## [2026-10-30] #002 — Debate de funcionalidades
**Iteración:** Pre-0 (análisis)  ·  **Duración:** varias conversaciones el mismo día

> Corregido en el cierre de la iteración 0: la entrada se escribió mientras el debate seguía abierto y no se cerró al terminar.

### Objetivo de la sesión
Ampliar el alcance con nuevas funcionalidades y simular un proceso de proyecto real.

### Propuestas del PO
- Sistema de gamificación.
- Panel de administración (preferencia inicial: AdminLTE).
- Visualización del recorrido de un libro.
- Diagramas UML y ER de la base de datos.
- Funcionalidades de comunidad (foros, blog…).

### Decisiones tomadas
- [x] **Admin: Filament** (mismo stack Tailwind/Livewire) → ADR-0002.
- [x] **Gamificación completa:** puntos, insignias, niveles y rankings. Los puntos fuertes llegan cuando otro captura tu libro; habrá límites diarios contra trampas.
- [x] **Reseñas con puntos.** Reseña ≠ entrada de diario: la reseña opina sobre la *obra* y es agregada; el diario registra el *viaje del ejemplar*.
- [x] **Comunidad:**
  - Canales tipo Slack para debatir.
  - Blog personal como espacio principal del usuario.
  - Eventos/quedadas abiertos o solo por invitación.
  - Reseñas y valoraciones.
  - Importación desde Goodreads.

- [x] **Canales:**
  - Los privados los crea cualquier miembro. En el futuro, solo con reputación mínima.
  - Los públicos solo los crean moderadores/admin.
  - Los mensajes directos son canales privados de dos personas.
- [x] **Blog:** espacio propio, sin «me gusta» ni comentarios por ahora (a estudiar en el futuro).
- [x] **Eventos:** con límite de plazas y lista de espera; se pueden vincular a una zona ZBZ.
- [x] **Nuevo — zona de referencia del usuario:** se puede cambiar de forma permanente (mudanza) o temporal con fecha de vuelta (viaje).
- [x] **Diagramas:** Mermaid, en una fase de diseño previa a programar.
- [x] **Proceso:**
  - Historias de usuario, issues + tablero, ramas/PR, commits convencionales.
  - SemVer + CHANGELOG, ADRs, retrospectivas.
  - Sin staging ni estimación.
- [x] Replanificación: Fase D + 11 iteraciones, ~19 semanas. MVP = v0.5.0 (semana 9).

### Hecho
- Documento **Análisis funcional v1.1** (PDF, 14 págs.): 46 RF, gamificación, comunidad, diagramas, proceso, backlog futuro.

### Pendiente
- [x] Confirmar cuenta de GitHub para crear repo y tablero (hecho en #003).

### Retro rápida
- ✅ Debatir antes de programar ha evitado rehacer el plan.
- 🔧 El alcance ha crecido bastante: vigilar no tocar nada post-MVP antes de la v0.5.0.

### Siguiente paso
Fase D: diagramas UML/ER en Mermaid + ADRs 0001–0005 + backlog de historias.

---

## [2026-10-30] #003 — Nombre definitivo y repositorio
**Iteración:** Pre-0 (análisis)  ·  **Duración:** ~30 min

### Objetivo de la sesión
Crear el repositorio y dejar la documentación versionada.

### Hecho
- El proyecto pasa a llamarse **zBooks**.
- Repositorio público: https://github.com/zStrikke/zBooks
- Estructura `docs/` con análisis funcional v1.2, diario, `adr/` y `diagramas/`.
- README y CHANGELOG iniciales.

### Decisiones
- Repositorio público (portafolio).
- La documentación vive en el repo; el diario es `docs/DIARIO.md`.

### Siguiente paso
Fase D: diagramas UML/ER en Mermaid + ADRs 0001–0005 + backlog de historias como issues.

---

## [2026-10-30] #004 — Fase D: diagramas
**Iteración:** Fase D (diseño)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Diagramas UML y ER del sistema en Mermaid, entregados mediante el primer pull request.

### Hecho
- Rama principal renombrada a `master` (falta cambiar la rama por defecto en GitHub).
- 7 diagramas en `docs/diagramas/`: casos de uso, dominio, estados del ejemplar, secuencia de captura, secuencia de puntos, ER y despliegue.
- Sintaxis validada con el parser oficial de Mermaid.

### Decisiones
- Estados del ejemplar: `ON_SHELF`, `RELEASED`, `CAUGHT` (solo captura anónima), `LOST`, `ARCHIVED`. Una captura de un miembro devuelve el libro a `ON_SHELF` con nuevo poseedor.
- Puntos idempotentes mediante `idempotency_key` única.
- Mensajes directos = canal `direct` de dos miembros.

### Problemas / bloqueos
- El cambio de la rama por defecto en GitHub no se puede hacer desde la sesión de Claude; lo hace el PO.

### Aprendido
- Mermaid no tiene diagrama de casos de uso nativo; se simula con `flowchart`.

### Siguiente paso
Revisión del PR por el PO → ADRs 0001–0005.

---

## [2026-10-30] #005 — PostGIS, API v1 y autenticación
**Iteración:** Fase D (diseño)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Preparar el diseño para una futura app móvil y aprovechar la experiencia previa del PO con datos geoespaciales.

### Hecho
- Rama por defecto en GitHub cambiada a `master` (PO).
- Diagramas actualizados en el PR #1:
  - ER con `geography(Point, 4326)`, índices GiST/GIN y tabla de tokens.
  - Despliegue con `postgis/postgis` y sin Meilisearch.
  - Nuevos: **08 arquitectura web + API** y **09 secuencia de autenticación**.
- Análisis funcional **v1.3**: RF-47 a RF-51 (API), RNF-10/11, planificación de ~22 semanas.

### Decisiones (→ ADR)
- **ADR-0006:** PostgreSQL 16 + PostGIS en lugar de MySQL.
  - Cercanía con `ST_DWithin`.
  - Rutas con `ST_MakeLine`.
  - Km con `ST_Length`.
  - Salida en GeoJSON.
- **ADR-0007:** API REST `/api/v1`, construida **junto a cada funcionalidad** (opción A).
  - Web y API comparten Actions.
  - Errores RFC 9457.
  - Documentación OpenAPI con Scramble.
- **ADR-0008:** autenticación.
  - Sesión en la web (Breeze).
  - Tokens Sanctum por dispositivo en la API.
  - Verificación de email obligatoria para escribir.
- La búsqueda usa el full-text de PostgreSQL; Meilisearch pasa al backlog.
- Relatos de casos típicos en los diagramas 03, 04 y 05 (petición del PO en la revisión).
- **Nomenclatura propia:** los términos heredados de BookCrossing pasan a ser de zBooks: `BCID` → **`ZBID`** (zBooks ID) y `OBCZ` → **`ZBZ`** (Zona zBooks). Las menciones a BookCrossing solo quedan donde se habla de la web original como inspiración.
- **Timestamps y soft deletes** definidos por tabla en el ER. Los usuarios no se borran lógicamente: se anonimizan (RGPD).
- **Estado «perdido»:** el registrador original puede marcar su libro como perdido tras 12 meses sin actividad. Desde la estantería, el poseedor puede hacerlo en cualquier momento.

### Aprendido
- Sanctum no hace falta para una web Livewire en el mismo dominio: basta la sesión. Sanctum aporta los tokens para clientes externos.

### Retro rápida
- ✅ Cambiar la base de datos antes de escribir código ha salido gratis.
- 🔧 La API añade ~3 semanas: vigilar que la lógica viva solo en Actions para no duplicar trabajo.

### Siguiente paso
Revisión y merge del PR #1 → PR con ADRs 0001–0008.

---

## [2026-10-31] #006 — Fase D: ADRs
**Iteración:** Fase D (diseño)  ·  **Duración:** ~45 min

### Objetivo de la sesión
Documentar como ADRs las decisiones de arquitectura tomadas hasta ahora.

### Hecho
- PR #1 (diagramas) aprobado y fusionado por el PO.
- `docs/adr/`: índice con reglas y estados, plantilla y **ADRs 0001–0008**.

### Decisiones
- Formato propio inspirado en MADR: estado, contexto, opciones, decisión, consecuencias, seguimiento y referencias.
- Los ADRs aceptados no se editan; un cambio de decisión crea un ADR nuevo que sustituye al anterior.

### Aprendido
- Un ADR también recoge las **opciones descartadas**: explica tanto por qué sí como por qué no.

### Siguiente paso
Revisión del PR de ADRs → backlog de historias de usuario como issues en GitHub.

---

## [2026-10-31] #007 — Fase D: backlog y forma de trabajar
**Iteración:** Fase D (diseño)  ·  **Duración:** ~45 min

### Objetivo de la sesión
Convertir el análisis en un backlog real en GitHub y fijar el flujo de trabajo.

### Hecho
- PR #2 (ADRs) aprobado y fusionado.
- **Etiquetas:**
  - Tipo: historia, épica, técnica, docs.
  - Prioridad MoSCoW.
  - 11 áreas.
  - `necesita refinamiento`.
- **12 hitos**, uno por versión: de Fase D a v1.0.0.
- **26 issues:**
  - #3: plantillas y guía de contribución.
  - #4–#9: v0.1.0, tareas técnicas.
  - #10–#19: v0.2.0, historias con criterios de aceptación.
  - #20–#28: épicas de v0.3.0 a v1.0.0, pendientes de refinar.
- Plantillas de issue (historia, técnica, bug), plantilla de PR con la DoD y `CONTRIBUTING.md`.
- **Tablero creado por el PO** en GitHub Projects:
  - Columnas Backlog, Todo, In Progress, In Review, Done.
  - Workflows activos: *Auto-add* (`is:issue is:open`), *Item closed → Done*, *Pull request merged → Done* y *Pull request linked to issue → In Review*.
  - En el tablero solo se siguen issues; los PR se quitan.

### Decisiones
- **Refinamiento progresivo:** solo se detallan las dos próximas iteraciones. Las demás son épicas que se dividen en historias justo antes de empezarlas.
- Ramas con el número de issue: `feature/18-zona-habitual`.
- Columnas del tablero en inglés: **Backlog, Todo, In Progress, In Review, Done**.

### Problemas / bloqueos
- GitHub Projects solo se gestiona con la API GraphQL, que no está disponible desde la sesión de Claude: el PO crea el tablero.
- La validación del YAML de las plantillas falló (signos `¿?` sin comillas dentro de `{ }`) y el commit se subió igualmente, sin `CONTRIBUTING.md`. Se corrigió en un segundo commit. Lección: que un fallo en un paso detenga los siguientes.

### Aprendido
- Detallar todo el backlog de golpe es desperdicio: lo lejano cambiará (ya pasó con MySQL → PostGIS).

### Retro de la Fase D
- ✅ Diseñar antes de programar ha permitido cambiar la base de datos y añadir la API sin coste.
- ✅ Los PR con revisión del PO funcionan bien (relatos de casos, nomenclatura ZBID/ZBZ).
- 🔧 Las revisiones de GitHub quedan «pendientes» hasta que se envían: enviar siempre con *Finish your review*.

### Siguiente paso
Fusionar este PR → arrancar la **iteración 0** con la issue #4 (Docker + PostGIS).

---

## [2026-10-31] #008 — Iteración 0: entorno Docker con PostGIS (#4)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~1 h 15 min

### Objetivo de la sesión
Arrancar todo el entorno de desarrollo con un solo comando.

### Hecho
- **Revisión de los libros del proyecto** y mapa de lecturas por iteración (en el proyecto de claude.ai).
- **Imagen `app`:** PHP 8.4-fpm con `pdo_pgsql`, `redis`, `intl`, `gd`, `zip`, `bcmath`, `pcntl` y `opcache`, más Composer. Usuario sin privilegios con el UID del host.
- **`docker-compose.yml`:**
  - Servicios `app`, `web` (nginx), `db` (postgis/postgis:16-3.4), `redis`, `mailpit` y `node` (perfil `front`).
  - *Healthchecks*, y la app espera a que la base de datos y Redis estén sanos.
- **Script de inicio de PostgreSQL:** extensiones `postgis` y `unaccent`, y base de datos `zbooks_testing`.
- **Esqueleto de Laravel 13** con `.env.example` configurado para PostgreSQL, Redis (caché, sesiones y colas) y Mailpit.
- **`Makefile`** con atajos (`make up`, `make shell`, `make test`, `make psql`…).

### Verificación
- `http://localhost` → 200
- `SELECT postgis_version()` → 3.4
- Mailpit en `http://localhost:8025` → 200
- Redis responde y las migraciones se ejecutan contra PostGIS.

### Decisiones (→ ADR)
- **ADR-0009:** Laravel 13 + PHP 8.4. Laravel 13 es la versión estable actual y Pest 5 exige PHP 8.4.
- Del esqueleto **no** se incluyen sus workflows de `.github` ni sus `AGENTS.md`/`CLAUDE.md` genéricos.
- PostgreSQL 16 en lugar de 17 de momento, por coincidir con la imagen documentada.

### Problemas / bloqueos
Todos son del entorno de Claude, no del proyecto; en la máquina del PO no ocurren:
- Faltaban dominios permitidos (Packagist, Docker Hub, PECL, Debian). El PO los añadió.
- Docker Hub limitaba las descargas anónimas (*429*). Se resolvió con un token de solo lectura del PO; **revocarlo al terminar**.
- El proxy del sandbox solo admite HTTPS y GitHub solo permite descargas de los repos de la sesión. Se usó una imagen base local con la CA del proxy y Composer con `--prefer-source`, sin tocar nada del repo.
- El PO paró sin querer una tarea larga. Desde entonces, las tareas largas se lanzan en segundo plano.
- `CREATE DATABASE … OWNER CURRENT_USER` no es válido en PostgreSQL: se eliminó el `OWNER`.

### Aprendido
- Montar un volumen sobre `/docker-entrypoint-initdb.d` sustituye los scripts de la imagen: hay que crear las extensiones uno mismo.
- Los scripts de inicio solo se ejecutan con el volumen de datos vacío (`docker compose down -v` para repetirlos).

### Siguiente paso
Revisión del PR → #5 (Tailwind, Livewire y layout).

---

## [2026-10-31] #009 — Iteración 0: Laravel base, Tailwind, Livewire y layout (#5)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~45 min

### Objetivo de la sesión
Tener el esqueleto web con identidad visual propia y una portada que explique zBooks.

### Hecho
- **Livewire 4** instalado; Alpine.js llega incluido con él.
- **Tailwind 4** con tokens de diseño propios en `resources/css/app.css`.
- **Fuentes alojadas en el proyecto** con `@fontsource`, sin CDN externo (mejor para el RGPD).
- **Layout base** (`resources/views/layouts/app.blade.php`):
  - Cabecera con buscador de ZBID y menú móvil.
  - Pie de página y enlace «Saltar al contenido».
- **Portada:** presentación, la etiqueta del libro como elemento protagonista y «Cómo funciona» en tres pasos.
- **Ruta `/zbid`:** de momento informa de que la búsqueda llega en la v0.4.0.
- Logotipo SVG propio y favicon.
- Capturas en `docs/capturas/v0.1.0/`.

### Decisiones
- **Identidad visual:**
  - Inspirada en los objetos reales de zBooks: la etiqueta amarilla del libro, el sello violeta de las fichas de biblioteca y la ruta verde del mapa.
  - Tipografías: Bricolage Grotesque (interfaz), Source Serif 4 (lectura) e IBM Plex Mono (solo para los códigos ZBID).
- **Botones de funciones futuras** visibles pero desactivados, indicando la versión en que llegan.
- **Zona horaria:** las fechas se guardan en **UTC** y se muestran en `Europe/Madrid` (`app.display_timezone`). Se aparta de la issue, que pedía `Europe/Madrid` como zona de la app: guardar en hora local da problemas con el cambio de hora.
- Versión de la app en `config/app.php` (`0.1.0-dev`).

### Problemas / bloqueos
- En las primeras capturas el menú móvil salía abierto con los dos iconos. Livewire 4 solo inyecta Alpine en páginas con componentes Livewire. Se añadieron `@livewireStyles`/`@livewireScripts` al layout y la regla `[x-cloak]`.

### Aprendido
- Revisar capturas antes de dar algo por terminado detecta fallos que los tests no ven.

### Siguiente paso
Revisión del PR → #6 (Pest, Pint y Larastan).

---

## [2026-10-31] #010 — Revisión de la planificación con mirada de producto
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~20 min

### Objetivo de la sesión
Repasar qué le faltaba a la planificación vista por un PM y convertir lo útil en backlog.

### Hecho
- Nota completa de la conversación en [`docs/notas/2026-10-31-revision-planificacion.md`](notas/2026-10-31-revision-planificacion.md), para retomarla más adelante.
- Issues nuevas, enlazadas en sus épicas:
  - #32: código QR en la etiqueta y la ficha (v0.3.0).
  - #33: privacidad del ciclo: autores anónimos y horas en franjas (v0.4.0).
  - #34: seeders de demostración en Barcelona (v0.5.0).
  - #35: eventos oficiales desde el panel de administración (v0.9.0).
  - #37: amigos (v0.10.0).
- ADR-0010 (Propuesto): privacidad en el ciclo del libro.

### Decisiones
- **Sembrar el mapa** con datos de demo en Barcelona, una vez existan las funciones geoespaciales.
- **Eventos como motor de captación:** moderadores y admins podrán crearlos desde Filament.
- **QR** a la vez que el ZBID, generado como SVG con `chillerlan/php-qrcode`.
- **Privacidad:**
  - La ubicación se muestra casi exacta y el libro aparece al momento.
  - La hora se guarda exacta, pero en público solo se ve la franja.
  - Quién libera y quién captura es anónimo, salvo entre amigos. El admin lo ve todo.
- **Publicar en lotes, descartado:** dejaría el libro horas invisible. El anonimato resuelve el problema de raíz.
- Aparcados: métrica principal, proveedor de mapas para producción, piezas legales, observabilidad y proceso.

### Aprendido
- En un producto de red, el problema del arranque en frío pesa más que cualquier funcionalidad.
- En privacidad conviene preguntarse qué dato permite identificar a alguien. Aquí era el autor, no la hora.

### Siguiente paso
Revisión del PR → #6 (Pest, Pint y Larastan).

---

## [2026-11-01] #011 — Iteración 0: Pest, Pint, Larastan y PHP Insights (#6)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~40 min

### Objetivo de la sesión
Tener tests, estilo y análisis estático funcionando antes de escribir funcionalidades.

### Hecho
- **Pest 5.3** sustituye a PHPUnit como forma de escribir tests (por debajo sigue usando PHPUnit 12).
- **Tests contra PostgreSQL + PostGIS** (`zbooks_testing`), no SQLite. Un test comprueba que la base es la correcta y otro calcula una distancia real en Barcelona con `ST_Distance`.
- **Tests de la portada y del buscador de ZBID:** mayúsculas, recorte a 20 caracteres y escapado del HTML.
- **Tests de arquitectura** (`tests/Arch`): sin funciones de depuración, `env()` fuera de la app, modelos que extienden de Eloquent y los *presets* `php` y `security` de Pest.
- **Pint** con el preset `laravel` y **Larastan 3.13** (PHPStan 2.3) a nivel 6.
- **PHP Insights 2.15** (a petición del PO, como en *DevOps with Laravel*): puntúa el código en calidad, complejidad, arquitectura y estilo. Primera nota: 100 en las cuatro.
- Comandos `composer test|lint|format|analyse|insights|check` y sus equivalentes en el `Makefile`.
- `CONTRIBUTING.md`: tabla de comandos y qué va en cada carpeta de tests.

### Decisiones
- **`LazilyRefreshDatabase`** en los tests de Feature: migra una vez y cada test corre dentro de una transacción que se deshace. Es rápido, y los tests que no tocan la base no pagan nada.
- **`tests/` fuera de Larastan:** PHPStan no entiende el `$this` de los closures de Pest y da falsos positivos. Los tests ya se verifican al ejecutarlos.
- **Nivel 6 de Larastan:** obliga a tipar parámetros y retornos (incluido el contenido de los arrays con PHPDoc) sin llegar a la rigidez de los niveles 8–10. Se puede subir más adelante.
- **Pint sin reglas extra:** el preset `laravel` tal cual, para no discutir de estilo.
- **PHP Insights con mínimo 90** en cada categoría, el mismo umbral que propone el libro. Se configura en `config/insights.php`, así que el local y la CI usan el mismo.
- **Entornos de base de datos:** `zbooks_testing` solo para tests automáticos; `zbooks` para desarrollo, demos y seeders.
- **Se añade preproducción (*staging*)** a la épica de producción (#28), con una copia de producción con datos anonimizados. Sustituye al «sin staging» del análisis.
- **Pint manda en el estilo:** en PHP Insights se desactivan tres reglas de llaves que chocan con Pint, y el límite de línea sube de 80 a 120 caracteres.

### Problemas / bloqueos
- En el entorno de Claude, `phpstan/phpstan` solo se distribuye como zip de GitHub, y esas descargas están bloqueadas. Se preparó el zip desde un clon git en la caché de Composer. No afecta al repositorio.
- PHP Insights necesita internet para revisar avisos de seguridad de las dependencias. En el entorno de Claude solo funciona pasándole el proxy; en tu máquina y en la CI, sin hacer nada.
- Primera versión del test de arquitectura de `env()`: incluía `routes/`, pero esos ficheros no tienen clases y Pest no los analiza. Se comprobó metiendo un `dd()` a propósito en `User` y viendo que el test fallaba.

### Aprendido
- Un test que nunca has visto fallar no demuestra nada: conviene romper el código a propósito una vez.
- Dos herramientas de estilo acaban chocando. Hay que elegir cuál manda y configurar la otra para que no compita.

### Siguiente paso
Revisión del PR → #7 (integración continua con GitHub Actions).

---

## [2026-11-01] #012 — Iteración 0: integración continua con GitHub Actions (#7)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~20 min

### Objetivo de la sesión
Que cada PR ejecute solo las mismas comprobaciones que `make check`.

### Hecho
- Workflow `.github/workflows/ci.yml`, validado con `actionlint` antes de subirlo.
- **Job «Calidad»:** Pint, Larastan y PHP Insights. Los errores salen como anotaciones en las líneas del PR (`--error-format=github`, `--format=github-action`).
- **Job «Tests»:** Pest contra PostGIS y Redis como servicios de GitHub.
- Badge de CI en el README.

### Decisiones
- **Dos jobs en paralelo:** el de calidad no necesita base de datos y avisa antes.
- **El mismo script SQL que en local** (`docker/postgres/init/`) prepara la base en la CI. Si cambia, cambia en los dos sitios a la vez.
- **Assets compilados en la CI:** las vistas usan `@vite` y sin el manifest los tests de la portada fallan. De paso se comprueba que el front compila.
- **Sin Docker en la CI por ahora:** `setup-php` es más rápido que construir nuestra imagen. Se valorará cuando haya imágenes de producción (épica #28), como propone *DevOps with Laravel*.
- **Las ejecuciones antiguas de un PR se cancelan** al subir un commit nuevo.

### Siguiente paso
Regla de `master` con los checks obligatorios (PO) → #8 (esqueleto de la API v1).

---

## [2026-11-01] #013 — Iteración 0: esqueleto de la API v1 (#8)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~40 min

### Objetivo de la sesión
Dejar fijadas las convenciones de la API antes de la primera funcionalidad (ADR-0007).

### Hecho
- **Rutas por versión:** `routes/api.php` monta `routes/api/v1.php` con el prefijo `/api/v1` y los nombres `api.v1.*`.
- **Errores en Problem Details** (RFC 9457) con `ProblemDetailsRenderer`:
  - Cubre 401, 403, 404, 405, 422, 429 y 500, siempre con `application/problem+json`.
  - Los errores de validación añaden `errors` por campo.
  - Un 429 conserva la cabecera `Retry-After`.
  - Un 500 no muestra el mensaje real fuera de local.
- **Limitador `api`:** 60 peticiones por minuto, por usuario o, si no hay sesión, por IP.
- **`GET /api/v1/health`:** comprueba la base de datos y Redis; responde 200 o 503.
- **Scramble:** documentación OpenAPI 3.1 en `/docs/api` (solo en local, de momento).
- **15 tests de contrato** (24 en total). Se comprobó que fallan con el renderer desactivado.

### Decisiones
- **`type: about:blank`** para los errores HTTP genéricos: el título es la frase estándar del código («Not Found»), como pide el RFC. Los textos en español van en `detail` y son traducibles con `__()`.
- **Tipo propio solo para la validación** (`/problems/validation-error`), porque añade el campo `errors`. Cada error de dominio futuro (p. ej. un ZBID inexistente) tendrá su propio `type`.
- **El renderer solo actúa en `/api/*`:** la web conserva sus páginas de error.
- **Sanctum todavía no se instala:** llega con la autenticación en la v0.2.0 (#13). Por eso no se usó `php artisan install:api`, que lo instala.
- **Nombres de clases en inglés** (`HealthController`, `ProblemDetailsRenderer`), como los recursos de la API. Las vistas, los tests y los comentarios siguen en español.
- **`/docs/api` solo en local:** se decidirá en la épica de producción (#28) si se publica.

### Problemas / bloqueos
- Scramble documentaba la respuesta de salud como `string` porque el código de estado es una variable. Se resolvió con un `@response` en PHPDoc.
- PHP Insights tomó «si todo funciona» por un `TODO`. Se reescribió la frase.
- Pint y PHP Insights volvieron a chocar, esta vez por las líneas en blanco del PHPDoc. Manda Pint.

### Siguiente paso
Revisión del PR → #9 (README: cómo arrancar el proyecto) y cierre de la iteración 0.

---

## [2026-11-01] #014 — Iteración 0: idiomas y API en inglés (#42)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~40 min

### Objetivo de la sesión
Decidir los idiomas antes de cerrar la v0.1.0 y dejar el contrato de la API en inglés.

### Hecho
- **ADR-0011:** código y API en inglés; web en español, inglés o catalán según cada usuario.
- Issues **#42** (API en inglés, v0.1.0) y **#43** (web multiidioma, v0.2.0).
- `APP_LOCALE=en` y textos de Problem Details en inglés.
- Descripción de `/docs/api` y PHPDoc del endpoint de salud en inglés.
- Test nuevo: la API responde en inglés aunque exista la traducción española y el cliente la pida. Se comprobó que falla con `APP_LOCALE=es`.

### Decisiones
- **Primera versión descartada:** prefijo en la URL (`/es/...`) y un middleware que forzaba el inglés en la API. El PO señaló que daba varias URL al mismo recurso y que el middleware sobraba si el idioma base es el inglés.
- **Una URL por recurso** y el idioma como preferencia: perfil → cookie → navegador → español. Lo que se busca en Google es el contenido de los libros, que no se traduce, así que el prefijo aportaba poco.
- **Español como idioma de reserva:** el público inicial está en España y el rastreador de Google indexará la web en ese idioma.
- **Sin `mcamara/laravel-localization`:** está pensado para prefijos; un middleware propio basta.
- **Catalán** por las demos en Barcelona.

### Siguiente paso
Revisión del PR → #9 (README: cómo arrancar el proyecto) y cierre de la iteración 0.

---

## [2026-11-01] #015 — Iteración 0: README para arrancar el proyecto (#9)
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~30 min

### Objetivo de la sesión
Que cualquiera pueda clonar y arrancar zBooks siguiendo solo el README.

### Hecho
- Sección «Cómo arrancarlo» en el README: requisitos, instalación, URLs, comandos habituales, tests y problemas frecuentes.
- **`make setup`:** crea el `.env`, construye la imagen, instala dependencias, genera la clave, migra y compila el front. Se puede repetir: no regenera la clave.
- **`make assets`:** compila el front sin Vite en marcha.
- Stack del README actualizado (Laravel 13, PHP 8.4, Livewire 4, Tailwind 4).

### Comprobación
- Clon limpio en otra carpeta y con otro nombre de proyecto de Compose (bases vacías): `make setup` → portada, `/api/v1/health`, `/docs/api` y buscador de ZBID en 200; 25 tests en verde.
- Repetir `make setup` deja la misma `APP_KEY`.
- `make setup UID=… GID=…` llega a los argumentos de la imagen.

### Decisiones
- **Un solo comando de instalación** en lugar de una lista de pasos: menos sitios donde equivocarse.
- **Sin PHP, Composer ni Node en el equipo:** todo corre en contenedores.

### Siguiente paso
Revisión del PR → cierre de la iteración 0: etiqueta v0.1.0, release, CHANGELOG y retrospectiva.

---

## [2026-11-01] #016 — Cierre de la iteración 0 y v0.1.0
**Iteración:** 0 (v0.1.0)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Cerrar la v0.1.0 y revisar el estado del proyecto antes de la iteración 1.

### Hecho
- **#46:** la CI pasa a `ubuntu-24.04` fijo y a acciones con Node 24, y Dependabot vigila sus versiones.
- **[Análisis del cierre](notas/2026-11-01-cierre-iteracion-0.md)** de issues, diario y estado.
- **[Análisis funcional v1.5](analisis/zBooks_Analisis_Funcional_v1.5.pdf)**, con la página «Cambios en la versión 1.5». La fuente pasa a Markdown (`analisis-funcional.md`) y `make analisis` genera el PDF.
- Backlog al día: títulos de #5 y #6, cambio de alcance en la épica #27 y issues nuevas #48 (RGPD mínimo, v0.2.0) y #49 (logs y errores a Slack, v1.0.0).
- Diario #002 cerrado.
- Versión `0.1.0` en `config/app.php`, CHANGELOG con su sección, etiqueta `v0.1.0` y release en GitHub.

### Decisiones
- **Histórico de versiones del análisis:** versión nueva al cerrar una iteración con cambios relevantes, con los cambios en su primera página. Las versiones anteriores se conservan, y entre versiones los cambios se apuntan en `cambios-pendientes.md`. La fuente de la v1.4 (ReportLab) no estaba en el repo, así que la v1.5 se rehízo en Markdown.
- **RGPD:** lo habitual del sector, adelantado a la v0.2.0, antes del registro.
- **Observabilidad por escalones:** primero logs diarios y Slack; después seguimiento de errores; por último métricas.
- **Mapas en desarrollo:** OpenStreetMap y Nominatim, como ya decía la #18. El proveedor de producción, antes de la #28.

### Retro de la iteración 0
- ✅ Ninguna issue planificada cambió de alcance: la fase D compensó.
- ✅ Los checks son los mismos en local y en la CI, y `master` los exige.
- ✅ La revisión del PO cambió decisiones de verdad (privacidad, idiomas, preproducción).
- ✅ Validar los tests rompiendo el código a propósito.
- 🔧 Las entradas del diario y los títulos de las issues se quedaron desfasados sin que nadie lo viera. Revisarlos en cada cierre.
- 🔧 La primera versión de la ADR-0011 se escribió antes de entender del todo lo que quería el PO. En decisiones de producto, preguntar antes de escribir.
- 🔧 La rama de la #8 se creó antes de fusionar la CI (#40) y hubo que rebasarla. Empezar cada rama desde el `master` ya actualizado.

### Siguiente paso
Sesión de refinamiento de la v0.2.0 (alcance, orden, paquetes y métrica principal) → iteración 1.

---

## [2026-11-01] #017 — Presentación del avance y guía del desarrollador (#51)
**Iteración:** 1 (v0.2.0), preparación  ·  **Duración:** ~45 min

### Objetivo de la sesión
Presentar el avance de la v0.1.0 y preparar al PO para desarrollar y revisar PRs.

### Hecho
- **Presentación para dirección** (artefacto de Slides): idea, método, hoja de ruta, entregas, cambios por iteración, privacidad, riesgos y dos decisiones pedidas (métrica principal y prioridades de la v0.2.0). Discurso en las notas.
- **Release v0.1.0:** la crea el PO desde GitHub con las notas del CHANGELOG, porque la sesión de Claude no tiene permiso para crear etiquetas ni releases.
- **[Guía del desarrollador](GUIA-DESARROLLADOR.md):** comandos, flujo de issue a PR, archivos de referencia y casos frecuentes.

### Decisiones
- **Notas de la release desde el CHANGELOG**, no las autogeneradas por GitHub: explican qué trae la versión, no qué PRs se fusionaron.
- **Guía aparte de `CONTRIBUTING.md`:** CONTRIBUTING fija las normas; la guía es el manual práctico y crece con cada caso que se repita.
- **Cambiar de tarea:** se recomienda un commit temporal en la rama en lugar de `stash`, porque queda a salvo en GitHub.

### Siguiente paso
Revisión del PR → sesión de refinamiento de la v0.2.0.

---

## [2026-11-01] #018 — Refinamiento de la v0.2.0
**Iteración:** 1 (v0.2.0)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Ajustar el alcance, el orden y los detalles de la v0.2.0 antes de programar.

### Hecho
- **Alcance:** #14 (dispositivos), #17 (editar perfil) y #19 (zona temporal) pasan a la v0.3.0.
- **#43 dividida:** la base (textos fuente en inglés y español por defecto) se queda; inglés, catalán y selector pasan a la #53 (v0.3.0).
- **#18 replanteada:** la zona se fija por geolocalización o con un punto en el mapa, redondeado a ~500 m. La zona por barrio o ciudad pasa a la #54 (v0.3.0).
- **Criterios concretados:** username y contraseña (#10), reenvío del email de verificación por API (#12), objetivo de #16 corregido (contradecía el ADR-0010).
- **ADR-0012** (paquetes) y **ADR-0013** (zonas); diagrama ER actualizado.
- **#15 asignada al PO**: su primera tarea de desarrollo.
- Versión `0.2.0-dev`. Cambios del análisis anotados en `cambios-pendientes.md`.

### Decisiones
- **Orden:** #48 (RGPD) → #15 (roles) → #10 (registro web) → #11 (login) → #12 y #13 (API) → #16 (perfil público) → #18 (zona) → #43 (base de idiomas).
- **Fortify en lugar de Breeze:** motor de autenticación sin pantallas; las vistas llevan el diseño de zBooks y la API usa las mismas acciones.
- **Username:** se muestra tal como lo escribe la persona (`zStrikke`), pero es único sin distinguir mayúsculas; sin nombres reservados y no editable de momento (va en la URL del perfil).
- **Contraseña:** regla estándar de Laravel; se endurecerá si hace falta.
- **Duración de los tokens:** se afinará cuando se defina la app móvil.
- **Verificación del email:** un único flujo para la web y la API; la app consulta `/api/v1/me` para saber si ya está verificado.
- **Zonas:** dos modos (radio o área), con la precisión que elija cada persona. Barcelona desde Open Data BCN y el resto desde OpenStreetMap, bajo demanda.
- **Métrica principal:** libros capturados al mes.
- **Diseño:** pantallas de registro, login y perfil antes de programarlas.

### Siguiente paso
Diseño de las pantallas de registro, login y perfil → #48 (Claude) y #15 (PO) en paralelo.

---

## [2026-11-01] #019 — Diseño de pantallas de la v0.2.0 y ayuda del tablero (#56)
**Iteración:** 1 (v0.2.0)  ·  **Duración:** ~1 h

### Objetivo de la sesión
Diseñar las pantallas de acceso y perfil antes de programarlas, y aclarar cómo encajan issues y tablero.

### Hecho
- **Lienzo de diseño** con registro, login, verificación de email y perfil público, en móvil y escritorio.
- **`docs/diseno/`:** capturas PNG y HTML estático de cada pantalla, con un README de cómo se trabaja el diseño.
- **[Ayuda: issues y tablero](AYUDA-ISSUES-Y-TABLERO.md)** (#56): piezas, etiquetas, convenciones, flujos automáticos y ejemplos.
- El username conserva sus mayúsculas al mostrarse (#10).

### Decisiones
- **Mobile-first:** el móvil se diseña primero; el escritorio reordena en columnas lo mismo.
- **Un objeto del mundo del libro por pantalla en escritorio:** tarjeta de viaje con sellos, etiqueta troquelada, matasellos y carné de socio. Explican el producto sin texto de más.
- **El diseño vive en el lienzo y se archiva en el repo** al aprobarse; la issue que construye la pantalla lo enlaza.

### Aprendido
- «#N» confundía: un número es siempre una issue o un PR; la tarjeta es la misma issue vista en el tablero.

### Siguiente paso
#48 (RGPD mínimo) → #15 (PO) en paralelo.

---

## [2026-11-01] #020 — RGPD mínimo: textos legales y consentimiento (#48)
**Iteración:** 1 (v0.2.0)  ·  **Duración:** ~45 min

### Objetivo de la sesión
Tener listos los textos legales y el consentimiento antes de guardar el primer dato personal (#10).

### Hecho
- **Aviso legal** (`/legal-notice`) y **política de privacidad** (`/privacy`), enlazados desde el pie de página.
- **`config/legal.php`:** versión vigente de la política y datos del responsable, con huecos `[nombre]`, `[email de contacto]` y `[país]` hasta que se rellenen en el `.env`.
- **Consentimiento:** columnas `privacy_accepted_at` y `privacy_version` en `users`, y `App\Legal\PrivacyPolicy` con la regla de validación, cómo se guarda la aceptación y si sigue vigente.
- 13 tests nuevos (41 en total), incluido uno que comprueba que los datos de la configuración no se interpretan como HTML. Se comprobó que el de cambio de versión falla si no se compara la versión.

### Decisiones
- **Contenido en Markdown, un fichero por idioma** (`resources/markdown/legal/es/…`), y una sola vista Blade para la presentación. Primera versión en Blade por idioma; el PO preguntó en la revisión por qué no `__()` y se comparó con una tabla. `__()` trocearía el documento en decenas de claves; Markdown separa el texto de los estilos y se reutilizará en otras páginas de texto. Si falta el idioma activo, se muestra el español.
- **`legal/es/` es el idioma, no el país:** la ley aplicable es una (España, RGPD). Un catalanoparlante leerá ese mismo texto en catalán cuando exista `legal/ca/` (#53).
- **La política tiene versión** (su fecha). Si cambia de forma relevante, se sube y se pedirá aceptarla de nuevo.
- **Rutas en inglés** (`/privacy`, `/legal-notice`), como dice el ADR-0011.
- **Edad mínima de 14 años**, la habitual en España para consentir el tratamiento de datos. Confirmada por el PO.
- La casilla del formulario la pone la #10 con `PrivacyPolicy::rules()` y `PrivacyPolicy::recordAcceptance()`.

### Siguiente paso
Revisión del PR → #10 (registro web), cuando la #15 del PO esté fusionada.


---

## [2026-11-05] #021 — Roles base (#15), make check y revisión del PO
**Iteración:** 1 (v0.2.0)  ·  **Duración:** ~30 min (revisión y ajustes)

### Objetivo de la sesión
Revisar los tres PR del PO, ya fusionados, y recoger los ajustes en la #65.

### Hecho
- **Del PO:**
  - #62 (#15): spatie/laravel-permission, roles `member`, `moderator` y `admin`, y un admin de desarrollo creado por seeder;
  - #61 (#60): Symfony actualizado por avisos de seguridad, y `APP_LOCALE=en` fijado en `phpunit.xml`;
  - #64 (#63): `make check` con un resumen ✓/✗ y pistas para arreglar cada fallo.
- **Ajustes de la revisión (#65):**
  - enum `App\Enums\Role`, usado en seeders y tests;
  - `RoleSeeder` se llama una sola vez;
  - `DEV_ADMIN_*` en `.env.example`;
  - el test se mueve a `tests/Feature/Auth/RolesTest.php`;
  - CHANGELOG y diario al día.
- **Test de producción corregido:** pasaba sin probar nada, porque en producción `db:seed` no se ejecuta sin `--force`. Ahora siembra con `--force` y comprueba que se crean los roles pero no el admin. Se verificó que falla si se quita la protección.

### Decisiones
- **Los roles se crean en todos los entornos y el admin solo fuera de producción.** Por eso `AdminUserSeeder` ya no llama a `RoleSeeder`: lo hace `DatabaseSeeder`, delante.
- **Los nombres de rol solo existen en el enum.** spatie acepta el enum directamente (`assignRole(Role::Member)`).

### Aprendido
- **Un test que no puede fallar no protege nada:** al escribirlo, hay que romper el código a propósito y ver que se pone en rojo.
- **GitHub no deja aprobar una PR propia:** se fusiona sin aprobación. En equipo, mejor avisar antes de fusionar para que otro la revise.
- **La checklist de la PR:** lo que no aplica se marca «N/A», no ✔.

### Siguiente paso
#10 (registro web): asignará `Role::Member` al registrarse.

---

## [2026-11-05] #022 — Registro en la web y verificación de email (#10)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que un visitante pueda crear su cuenta en la web y verificar su email, con las pantallas del diseño.

### Hecho
- **Fortify sin vistas** (ADR-0012): pone el POST `/register` y el enlace de verificación. Las pantallas son componentes Livewire propios: `Register` y `VerifyEmail`.
- **`CreateNewUser`**, la acción que también usará la API (#12):
  - valida username, email, contraseña y privacidad;
  - crea el usuario en una transacción, guarda la aceptación de la privacidad y le asigna `Role::Member`.
- **Username:**
  - `users.name` pasa a `users.username`, con un índice único sobre `lower(username)`;
  - regla `App\Rules\Username`, con los nombres reservados en `config/zbooks.php`;
  - avisa de que ya está cogido al salir del campo.
- **Email de verificación:** en cola, en el idioma de la web y con un enlace firmado que caduca en 60 minutos.
- **Reenvío:** uno por minuto, con cuenta atrás. El primer email cuenta desde el registro.
- **Avisos:** una banda en todas las páginas mientras falte verificar, y un mensaje de confirmación al verificar.
- **Servicio `queue`** en Docker Compose: sin él, los emails en cola nunca salían en desarrollo. Llegan a Mailpit.
- **Español en la web:** primeras traducciones (`lang/es.json` y `lang/es/validation.php`) y el middleware `SetWebLocale`. Adelanta una parte de la #43.

### Decisiones
- **Textos fuente en inglés con `__()`** en las pantallas nuevas, como dice el ADR-0011. Las vistas existentes las pasa la #43.
- **El formulario funciona sin JavaScript:** sin Livewire, se envía al POST de Fortify, que usa la misma acción.
- **Email en minúsculas** al validar y al guardar: `A@x.com` y `a@x.com` son la misma cuenta.
- **El idioma del email se fija al enviarlo:** el worker de la cola no conoce el de la petición.
- **`/u/{username}` sin distinguir mayúsculas** queda para la #16, que crea el perfil. La regla y el índice ya lo permiten.

### Aprendido
- **`Livewire::test` no pasa por el middleware `web`:** los tests que comprueban textos en español fijan el idioma ellos mismos.
- **Un email en cola no sabe el idioma de la petición:** hay que fijarlo con `->locale()` al enviarlo.

### Siguiente paso
#11 (login y logout).

---

## [2026-11-05] #023 — Login, logout y recuperar la contraseña (#11)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que un miembro pueda entrar, salir y recuperar su contraseña.

### Hecho
- **Login** con un solo campo, «Email o nombre de usuario». `AuthenticateUser` busca por email si lleva `@` y, si no, por `lower(username)`.
- **Bloqueo** tras 5 intentos fallidos en un minuto, con el límite propio de Fortify. Se muestra como aviso en el formulario, no como una página de error.
- **Logout:** invalida la sesión y renueva el token CSRF. «Entrar» y «Salir» en la cabecera, también en el menú móvil.
- **Contraseña:**
  - «He olvidado mi contraseña» envía el enlace en cola y en el idioma de la web;
  - la nueva contraseña sigue las mismas reglas que en el registro;
  - después del cambio, se vuelve al login.
- **Visitantes:** quien no tiene sesión y pide una página protegida va al login y, al entrar, vuelve a esa página.
- 18 tests nuevos (116 en total). Diagrama 09 con el acceso desde la web.

### Decisiones
- **Login, olvido y nueva contraseña son vistas Blade con formularios normales**, que envían a las rutas de Fortify. Livewire no aportaba nada en estas pantallas, y así se usa tal cual lo que Fortify ya tiene probado: límite de intentos, sesión nueva, cookie de recordar y, más adelante, el doble factor. El registro sí sigue en Livewire, porque comprueba el username al salir del campo.
- **No revelar qué emails tienen cuenta:** con un email desconocido, «He olvidado mi contraseña» responde lo mismo que con uno registrado.
- **«Mantener la sesión iniciada» viene marcado**, como en el diseño.

### Aprendido
- **`assertSessionHasErrors()` vacía la sesión:** si después se carga el formulario para ver el mensaje, ya no está. Hay que comprobar una cosa o la otra.

### Siguiente paso
#12 (registro y verificación desde la API).

---

## [2026-11-05] #024 — Pantallas de cuenta en Blade y Alpine (#69)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Un solo patrón para las pantallas de cuenta, decidido con el PO al revisar la #68.

### Hecho
- **Registro:** vista Blade que envía al `POST /register` de Fortify. Se quita el componente Livewire `Register`, que duplicaba ese camino.
- **«Revisa tu correo»:**
  - vista Blade con un controlador pequeño (`EmailVerificationNoticeController`);
  - el reenvío usa el `POST /email/verification-notification` de Fortify;
  - la cuenta atrás corre en Alpine.
- **`App\Auth\VerificationEmailThrottle`:** el límite de un email por minuto, en un solo sitio. Lo usan el limitador de Fortify, el registro (el primer email cuenta) y el aviso, que muestra los segundos que faltan. Si alguien se adelanta, vuelve al aviso en vez de ver una página 429.
- **Tests por HTTP**, como el navegador: 115 en total. Un test comprueba que la cuenta atrás del aviso coincide con el límite real del servidor.
- **ADR-0012 revisado:** las pantallas de cuenta en Blade y Alpine; Livewire, para lo que cambia sin recargar.

### Decisiones
- **Se pierde el aviso de «username en uso» al salir del campo:** sale al enviar. Era la única ventaja de Livewire aquí y no funcionaba (`wire:model.blur` en Livewire 4 no llama al servidor).

### Aprendido
- **`Livewire::test()` no es el navegador:** `set()` ejecuta los hooks aunque en la página real no se envíe nada. Los tests por HTTP se parecen más a lo que hace el usuario.
- **Fuera del entorno `testing`, Laravel comprueba el token CSRF:** el test que simula producción tiene que quitar `PreventRequestForgery`, que en Laravel 13 sustituye a `ValidateCsrfToken`.
- **El preset `security` de Pest prohíbe `md5()`:** para nombrar una clave, que no es criptografía, se usa `hash('md5', …)`.

### Siguiente paso
#12 (registro y verificación desde la API).

---

## [2026-11-05] #025 — Roles por migración (#71)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que los roles existan en cualquier entorno sin acordarse de lanzar un seeder. Propuesta del PO.

### Hecho
- **Migración `create_base_roles`:** crea `member`, `moderator` y `admin` con `insertOrIgnore` y limpia la caché de spatie. Su `down()` los borra.
- **Se quita `RoleSeeder`:** `DatabaseSeeder` solo crea los datos de desarrollo, y los tests ya no siembran roles, porque los trae la migración.
- **Tests:**
  - los roles de la base de datos son exactamente los del enum `Role`;
  - la migración se deshace y se rehace sin duplicar.
- **Guía del desarrollador:** cuándo usar migración y cuándo seeder.

### Decisiones
- **Datos de referencia por migración y datos de prueba por seeder.** La migración sale con el `migrate` del despliegue, queda en el historial y la tienen los tests sin hacer nada.
- **Los valores van escritos en la migración, no leídos del enum:** una migración es una foto de su momento. Un rol nuevo, una migración nueva. El test de coincidencia avisa si se olvida.
- **Roles en tablas (spatie) o columna `users.role`:** de momento seguimos con spatie. Se revisa en la v0.6.0 con un caso real de permisos (moderación y Filament); si solo usamos `hasRole`, se pasa a columna con enum.

### Siguiente paso
#12 (registro y verificación desde la API).

---

## [2026-11-05] #026 — La API, a su propio hito (#74)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Priorizar funcionalidades en la web sin perder la API. Propuesta del PO.

### Hecho
- **Hito nuevo `v0.11.0 · API v1`**, con #12 (registro por API), #13 (tokens) y #14 (dispositivos).
- **Las líneas de API de #16, #17, #18, #19, #37 y #54** pasan a una issue del hito (#73). En cada historia quedan tachadas, con el enlace.
- **Plantilla de PR:** la definición de terminado pide la web; la API, en su hito.
- **ADR-0007:** revisión con el cambio de calendario.
- **Etiquetas:** las issues #65, #69 y #71 llevaban `auth` en vez de `área: auth`, y GitHub había creado esa etiqueta de más. Corregidas y borrada.

### Decisiones
- **Aplazar, no dejar esqueletos:** nada de rutas vacías ni pseudocódigo. Envejecen, aparecen en `/docs/api` como si existieran y habría que reescribirlas igual. Lo que abarata la API, la lógica en acciones compartidas, ya está hecho.

### Siguiente paso
#16 (perfil público) → #18 (zona habitual).

---

## [2026-11-05] #027 — Perfil público (#16)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que cualquiera pueda ver el perfil de un miembro, con el diseño de la v0.2.0.

### Hecho
- **`/u/{username}`** (`ProfileController`):
  - busca sin distinguir mayúsculas y redirige con 301 a la forma original, para que cada perfil tenga una sola URL;
  - el patrón de la ruta es el de la regla `Username`: lo demás da 404.
- **Columnas `avatar` y `bio`** (500 caracteres) en `users`. Se editan en la #17; mientras tanto, el avatar muestra las iniciales (`User::initials()`: zStrikke → ZS).
- **Cifras con `App\Users\ProfileStats`:** hoy todas valen 0, que es su valor real porque aún no existen los libros. Las épicas #20 y #21 sustituyen cada cero por su consulta, y está apuntado en ellas.
- **Vista responsive:** la ficha de socio arriba en móvil; en escritorio, a la izquierda del blog.
- **Ficha de socio (opción C del lienzo de diseño):** tapa de tela verde con filete dorado; «Nº de socio» (`User::memberNumber()`: el id con ceros, 42 → 000042), la bio entre comillas, el sello de alta puesto deprisa en la esquina, cortado por el filete y con la tinta gastada (filtro SVG) y el username «firmado» con la fuente Herr Von Muellerhoff, alojada con Fontsource.
- **La cabecera enlaza al perfil propio.** 12 tests nuevos (133 en total).

### Decisiones
- **El perfil es público y no exige sesión.** Muestra cifras, nunca qué libros, ni el email ni la zona (ADR-0010).
- **`avatar` y `bio` no se añaden a `$fillable` todavía:** se harán asignables con el formulario de la #17, que es quien los valida.
- **Ficha de socio, elegida entre tres opciones de carné** (biblioteca, ficha de préstamo, carné antiguo de tela). El PO pidió el título «Ficha de socio», un sello en la esquina en lugar de la línea de firma, una cabecera más baja y una fuente de firma para el username. Solo con Tailwind y un SVG; la única dependencia nueva es la fuente.

### Siguiente paso
#18 (zona de referencia habitual).

---

## [2026-11-05] #028 — Mi cuenta (#17)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que cada miembro pueda editar su perfil y su contraseña, y dejar montada la página de cuenta donde irá la zona (#18).

### Hecho
- **Refinamiento:** la #17 pasa de la v0.3.0 a la v0.2.0, porque crea la página donde va la #18. El idioma sale de la historia y llega con el selector (#53).
- **Maqueta en el lienzo** (móvil y escritorio), exportada a `docs/diseno/v0.2.0`. A petición del PO, con una vista previa de la ficha de socio en pestañas Móvil y Escritorio.
- **`/account`** (`AccountController`, `auth` + `verified`):
  - **Perfil:** `App\Actions\Users\UpdateProfile` valida y guarda la bio (sin espacios sobrantes; vacía es `null`) y el avatar.
  - **Avatar:** `App\Users\AvatarImage` lo recorta al cuadrado central, lo reduce a 256 px y lo guarda como WebP en el disco `public`, con un nombre aleatorio. Gira las fotos del móvil según el EXIF y borra el avatar anterior. «Quitar foto» lo borra y vuelven las iniciales.
  - **Contraseña:** feature `updatePasswords` de Fortify (`PUT /user/password`) con `App\Actions\Fortify\UpdateUserPassword`. Pide la actual y aplica las reglas del registro.
- **Ficha de socio como componente** (`<x-member-card>`): la usan el perfil público y la vista previa. Con `live`, la bio y el avatar salen de Alpine y cambian mientras se escribe; `size` fija el tamaño de móvil o de escritorio en cada pestaña.
- **Avisos:** «✓ Perfil guardado» y «✓ Contraseña cambiada» junto a su formulario; los errores, con su bolsa (`updateProfile`, `updatePassword`), junto a cada campo.
- **`make setup`** crea el enlace `public/storage`. 20 tests nuevos (153 en total).

### Decisiones
- **Avatar con GD y sin dependencias nuevas** (Intervention Image habría sido una más para tres operaciones). Volver a codificar la imagen descarta además los metadatos, como la ubicación del EXIF.
- **`avatar` y `bio` siguen fuera de `$fillable`:** solo los escribe `UpdateProfile` con `forceFill`, después de validar. Así se cumple lo apuntado en la #027 sin abrir la asignación masiva.
- **La vista previa pinta las dos pantallas a tamaño real y las reduce con `zoom`,** en lugar de simular el ancho con *container queries*: la ficha del perfil sigue igual.
- **Los ids del SVG del sello son únicos por ficha:** con dos fichas en la página, el filtro de desgaste de la pestaña oculta no se aplicaría.

### Siguiente paso
#18 (zona de referencia habitual), como sección Mi zona de esta página.

---

## [2026-11-05] #029 — Qué ejecutar después de un `git pull` (#78)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que un `git pull` no deje el entorno a medias. Al revisar la #77, la ficha de socio se veía sin colores: el pull de la #16 traía una fuente nueva en `package.json` y colores nuevos en `app.css`, y faltaba `make assets`.

### Hecho
- **`make post-pull`** (`scripts/post-pull.sh`): compara con `ORIG_HEAD`, que Git fija en cada pull o merge, o con el punto que se indique (`desde=`). Agrupa los ficheros que han llegado y da el comando de cada grupo. Solo informa.
- **Guía del desarrollador:** sección «Después de un `git pull`» con la tabla fichero → comando y el caso real de la ficha. El flujo de trabajo y «Arreglar errores» la enlazan.

### Decisiones
- **Informa, no ejecuta:** algunos comandos son lentos (`make build`) o borran datos (`make fresh`). Quien hace el pull decide.
- **Reglas en una lista dentro del script:** una regla nueva es una línea (qué ha cambiado ; expresión regular ; comando).

### Siguiente paso
#18 (zona de referencia habitual), como sección Mi zona de la cuenta.

---

## [2026-11-05] #030 — Una sola vista previa de la ficha (#80)
**Iteración:** 1 (v0.2.0)

### Hecho
- **«Así te ven» pasa a una sola vista previa:** la ficha a tamaño real, como sale en el perfil, sin pestañas, marcos ni `zoom`. Sigue cambiando mientras se escribe.
- **Maqueta del lienzo y `docs/diseno`** actualizadas.

### Decisiones
- **Fuera las pestañas Móvil y Escritorio.** La ficha es una tarjeta de tamaño casi fijo: entre móvil y escritorio solo cambian un poco el avatar y el nombre, así que las dos pestañas se veían iguales. Además, la columna del blog de la pestaña Escritorio, sin texto, parecía un fallo. La vista previa sirve para ver que el nombre y la bio no quedan descuadrados, y para eso basta una.
- **Si algún día la ficha cambia mucho entre pantallas,** las pestañas vuelven sin dificultad.
- El arreglo de la altura de las pestañas (3ced523) llegó a la rama después de fusionar la #77 y nunca pasó a `master`; con este cambio ya no hace falta.

---

## [2026-11-05] #031 — Mi zona (#18)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Que cada miembro pueda indicar dónde se mueve, con la precisión que elija, sin que zBooks guarde nunca su dirección.

### Hecho
- **Maqueta en el lienzo** (móvil sin zona, móvil y escritorio con zona), exportada a `docs/diseno/v0.2.0`. Sin zona, la sección empieza vacía: nadie guarda una zona sin querer.
- **PostGIS por primera vez:** `clickbar/laravel-magellan` y la tabla `user_zones`:
  - `location` es `geography(Point, 4326)` con índice espacial;
  - un índice parcial deja **una sola zona `home`** por miembro;
  - restricciones `CHECK` para `kind`, `source` y el modo radio (punto y radio de 0,5 a 25 km en pasos de 500 m, guardado en metros). `area_id`, `label` y `ends_at` llegan con la #54 y la #19.
- **`App\Geo\ApproximateLocation`:** redondea el punto a una rejilla de 250 m, en metros y no en grados (un grado de longitud mide 111 km en el ecuador y unos 84 en Barcelona). El mismo cálculo está en `resources/js/zona.js`, para que el mapa enseñe ya el punto que se guardará.
- **`App\Actions\Zones\SetHomeZone`:** valida, redondea y sustituye la zona anterior; también la quita.
- **`App\Geo\Nominatim`:** el buscador de direcciones va por nuestro servidor, con User-Agent propio, una petición por segundo entre todos, caché de 7 días y 30 búsquedas por minuto por usuario.
- **Pantalla:** Leaflet con import dinámico (solo se descarga en Mi cuenta), «Usar mi ubicación», clic en el mapa, buscador que busca mientras se escribe (pausa de medio segundo) y radio con el círculo en el mapa. Un indicador tipo radar (`<x-radar>`) avisa mientras el navegador localiza o el buscador espera; con la ubicación del navegador, un aviso justo debajo recuerda que se guarda un punto aproximado.
- **ADR-0014** (mapas, teselas y geocodificación), diagrama ER y `.env.example`. 29 tests nuevos (182 en total), entre ellos que la distancia real en PostGIS entre lo guardado y la casa es mayor que 0.

### Decisiones
- **Rejilla en vez de ruido aleatorio:** con ruido, guardar dos veces la misma casa daría puntos distintos y, promediándolos, se podría acercar uno a la casa real. La rejilla siempre da el mismo punto.
- **Teselas de OpenStreetMap solo para desarrollo y la demo** (ADR-0014): cambiar de proveedor antes de la v1.0.0 es cambiar dos variables de entorno.
- **Distancias divididas por dos** a petición del PO: redondeo de 250 m y radio de 0,5 a 25 km (2,5 por defecto). Una zona es para ver lo cercano; ver libros de todo el mundo será otra pantalla. Revisión anotada en el ADR-0013.
- **El redondeo se queda aunque nadie más vea la zona:** protege ante filtraciones, accesos internos y funciones futuras que muestren distancias (triangulación). Anotado en el ADR-0013.
- **Contornos de barrios y ciudades en el mapa, a la #54:** Nominatim los da (`polygon_geojson=1`), pero pintarlos mientras se guarda un círculo confundiría. Con el modo área, se pinta y se usa el mismo contorno.
- **Nominatim desde el servidor:** así se cumple su política de uso y el navegador del miembro no habla con terceros para buscar.

### Siguiente paso
#43 (web traducible) y cierre de la v0.2.0.

---

## [2026-11-05] #032 — `make post-pull` ejecuta lo que hace falta (#86)
**Iteración:** 1 (v0.2.0)

### Hecho
- **`make post-pull` pasa de listar a ejecutar:** recorre los grupos de ficheros que han llegado, ejecuta en orden los comandos seguros (imagen de Docker, Composer, front, migraciones, worker de la cola) y acaba con un resumen de lo hecho (✓), lo que falló (✗), lo pendiente y lo que toca hacer a mano (⚠).
- **`ver=1`** para solo listar, como antes. Guía del desarrollador actualizada.

### Decisiones
- **El PO quería que lo ejecutara**, no solo que lo dijera: la gracia es no tener que pensar tras un pull.
- **Lo que borra datos o toca ficheros personales sigue siendo a mano:** `make fresh` y el `.env`.
- **Si un comando falla, para:** los siguientes pueden depender de él (las migraciones, de las dependencias).

---

## [2026-11-05] #033 — Web traducible (#43)
**Iteración:** 1 (v0.2.0)

### Objetivo de la sesión
Terminar la base multiidioma del ADR-0011: que ningún texto de la web esté escrito a mano en español.

### Hecho
- **Últimas vistas a `__()`:** cabecera, pie, portada, búsqueda de ZBID y el `<title>`/descripción por defecto del layout. 42 textos nuevos en `lang/es.json`. La web se ve igual.
- **«Entrar» de la cabecera usa la clave `Sign in`:** `Log in` ya era «Iniciar sesión» (título de la pantalla de login).
- **`lang/es/pagination.php`** para cuando haya listados.
- **Columna `users.locale`** (`es` por defecto): la usará el selector de la #53.
- **`tests/Unit/TraduccionesTest.php`:** recorre `resources/views` y `app`, saca cada `__('…')` y falla con la lista de los que no están en `lang/es.json` (o en `lang/es/*.php` si es una clave de fichero). Un segundo test comprueba que el patrón sigue encontrando textos, para que el primero no pase sin comprobar nada. Probado quitando una clave: falla y dice en qué fichero está.

### Decisiones
- **Los textos legales se quedan en Markdown en español** (`resources/markdown/legal`): se traducen como documentos completos cuando llegue cada idioma (#53), no frase a frase.
- **El middleware sigue fijando el español:** leer `users.locale`, la cookie y `Accept-Language` es trabajo de la #53, cuando haya un segundo idioma que elegir.

### Siguiente paso
Cerrar la v0.2.0: CHANGELOG a `[0.2.0]`, etiqueta, release y retrospectiva.
## [2026-11-05] #034 — Fotos de perfil con 403: el enlace `public/storage` (#89)
**Iteración:** 1 (v0.2.0)

### Qué pasaba
El PO subía un avatar en Mi cuenta y la página se rompía. El fichero se guardaba bien en `storage/app/public/avatars`, pero `/storage/avatars/…` respondía 403: faltaba el enlace `public/storage`. Desde la #17 lo crea `make setup`, pero su entorno estaba montado antes, y `make post-pull` no lo miraba porque no depende de ningún fichero del pull.

### Hecho
- **`make post-pull` comprueba siempre el enlace** y, si falta, ejecuta `storage:link`. También cuando el pull no trae ningún fichero.
- **Guía:** el caso, en «Arreglar errores».

### Aprendido
- El enlace apunta a la ruta **del contenedor** (`/var/www/html/storage/app/public`), que en el equipo no existe: en la máquina es un enlace «roto». Por eso el script comprueba que el enlace exista (`-L`), no que su destino exista (`-e`).
- Los tests de avatar usan `Storage::fake()` y no podían verlo: el fallo estaba en el entorno, no en el código.

---

## [2026-11-05] #035 — Portada: «Cómo funciona» como ciclo (#91)
**Iteración:** 1 (v0.2.0)

### Hecho
- La ruta discontinua de «Cómo funciona» vuelve del paso 3 al 1 rodeando los pasos por debajo, con una punta de flecha que entra en el paso 1: quien encuentra el libro lo vuelve a liberar.
- Menos guiones y más separados (4 px de trazo y 12 de hueco).

### Aprendido
- Un `<svg>` es un elemento «reemplazado»: con `position: absolute`, `left` + `right` o `top` + `bottom` no lo estiran; necesita `width` y `height` explícitos.
- Con `preserveAspectRatio="none"` las coordenadas van en % del bloque, pero `vector-effect="non-scaling-stroke"` mantiene el grosor y los guiones en píxeles.

---

## [2026-11-06] #036 — El perfil deja de ser público (#93)
**Iteración:** 1 (v0.2.0)

### Hecho
- **`/u/{username}`** pide sesión y email verificado, y solo lo ve el propio miembro. La regla está en `App\Policies\UserPolicy::viewProfile`, preparada para que la #37 añada a los amigos.
- **404 para todos los demás,** igual que el de un username que no existe. La comprobación va antes de la redirección al username canónico: si no, el 301 de `/u/zstrikke` confirmaría que `zStrikke` existe.
- **Textos:** Mi cuenta deja de hablar de «perfil público». Revisión del ADR-0010.
- `PerfilPublicoTest` pasa a `PerfilTest`, con los casos de quién lo ve (4 tests nuevos, 189 en total).

### Decisiones
- **El PO cierra el perfil:** zBooks no es una red para que desconocidos se busquen; lo que se comparte son los libros. Abrirlo a amigos llega con la #37.
- **404 y no 403:** un 403 diría «existe, pero no puedes verlo».

---

## [2026-11-06] #037 — Menú de usuario en la cabecera (#95)
**Iteración:** 1 (v0.2.0)

### Hecho
- **El avatar abre un menú** (`partials/menu-usuario.blade.php`, Alpine), igual en móvil y escritorio. Se cierra con Escape o al pulsar fuera:
  - «Hola, {username}», libros liberados y capturados (`ProfileStats`, a 0 hasta la v0.3.0) y el estado de Mi zona («activa» o «sin zona», que lleva a la sección);
  - Mi perfil y Mi cuenta;
  - desactivados con su versión: Mis libros (v0.3.0), Mis capturas (v0.4.0) y Amigos (v0.10.0);
  - Cerrar sesión y Dar feedback (desactivado).
- **Campana de notificaciones** junto al avatar (`partials/notificaciones.blade.php`), a petición del PO: «Tus notificaciones» con los tipos que llegarán, desactivados con su versión: mensajes privados (sin versión aún), capturas de tus libros y libros liberados cerca (v0.5.0, épica #22), eventos (v0.9.0) y solicitudes de amistad (v0.10.0).
- **Móvil, a petición del PO (se veía muy apretado):** el avatar pasa a la izquierda de la cabecera y abre un **panel lateral** con el menú de usuario, la navegación y el buscador de ZBID; abajo, Cerrar sesión y Dar feedback. A la derecha queda solo la campana. Sin sesión, la hamburguesa abre el mismo panel con Entrar y Crear cuenta. Se cierra con Escape, la ✕ o tocando fuera, y bloquea el scroll de la página mientras está abierto.
- **Piezas compartidas** (`partials/usuario/{resumen,enlaces,salida}`) y `<x-avatar-mini>`: el desplegable de escritorio y el panel de móvil usan lo mismo.
- La cabecera deja los enlaces sueltos (username, Mi cuenta, Salir). 8 tests nuevos (197 en total).

### Decisiones
- **La zona no es un interruptor:** activar o desactivar la zona no existe como función. Se enseña si hay zona, con aspecto de interruptor, y el enlace lleva a Mi zona para cambiarla.
- **«Capturados»** y no «cazados», como en el resto de la web.

### Aprendido
- Las capturas de las últimas PR salían con el CSS de hace un día: `node_modules` de mi entorno se había quedado sin Vite y `npm run build` fallaba sin que lo viera (lo silenciaba un filtro). La ruta de «Cómo funciona» (#91) se veía bien porque usaba estilos en línea; con el CSS reconstruido sigue igual. A partir de ahora, la salida del build se mira entera.

---

## [2026-11-06] #038 — `make descargar-docs` (#97)
**Iteración:** 1 (v0.2.0)

### Hecho
- **`make descargar-docs`:** trae `master` de GitHub y empaqueta `docs/` en `zbooks-docs-AAAA-MM-DD.zip` (o en `destino=`), dentro de una carpeta `zbooks-docs/`. Al terminar dice de qué commit sale y cuántos ficheros lleva. El zip está en `.gitignore`.

### Decisiones
- **`git archive` sobre `origin/master` recién traído** en vez de bajar el zip de GitHub: es lo mismo que hay en GitHub, no depende de que el repo sea público ni de un token, y no toca tu rama ni tus cambios sin guardar.

---

## [2026-11-06] #039 — Interruptor de Mi zona (#99)
**Iteración:** 1 (v0.2.0)

### Hecho
- **El interruptor funciona:** en el menú de usuario y en Mi cuenta, apagarlo desactiva la zona sin borrarla (punto y radio se conservan) y encenderlo la reactiva. Sin zona guardada, lleva a elegirla («elígela»). Guardar una zona la vuelve a encender.
- **`user_zones.is_active`** (por defecto `true`), `SetHomeZone::setActive()` y `PATCH /account/zone/active`. Es un formulario con un botón `role="switch"`: funciona sin JavaScript y vuelve a la página en la que estabas.
- **`<x-interruptor-zona>`**, el mismo en los dos sitios. En Mi cuenta explica qué pasa cuando está apagada.
- Revisión del ADR-0013 y diagrama ER. 4 tests nuevos (201 en total).

### Decisiones
- **Apagar no es borrar:** quien se va de viaje o quiere dejar de ver libros cerca un tiempo no tiene que volver a elegir punto y radio.
- **Quien la usará:** «Libros cerca» y los avisos (v0.5.0) deben filtrar por `is_active`. Queda escrito en el ADR-0013 para entonces.
- **El menú consulta la zona en cada carga** (`homeZone()->first()`), no la relación ya cargada: si no, en la misma petición podía enseñar el estado anterior.

---

## [2026-11-28] #040 — Avisos de seguridad en las dependencias (#101)
**Iteración:** 1 (v0.2.0)

### Hecho
- **`master` en rojo sin tocar código:** al fusionar la #100, PHP Insights encontró 14 problemas de seguridad que el 6 de noviembre no existían. `composer audit`: 18 avisos en Laravel, cinco paquetes de Symfony y webauthn-lib (llega por Fortify).
- **Solo esos paquetes y sus dependencias:** Laravel 13.39 → 13.44, Symfony a 8.1.12/8.1.13, webauthn-lib 5.3.12 → 5.3.17 y algunas menores (Guzzle, Monolog…). Nada baja de versión.

### Problemas / bloqueos
- El Composer del entorno de Claude es más antiguo y su PHP lleva una extensión `redis` vieja: sin `--ignore-platform-reqs` quería bajar `symfony/cache` a la 7.4, y además reformateaba todo el lock. Se actualizó ignorando la plataforma local y se rehízo el lock sobre el original, para que el diff solo muestre los paquetes que cambian.

### Aprendido
- **La CI puede romperse sin cambiar nada:** los avisos nuevos llegan solos. Mismo caso que la #60; Dependabot vigila las acciones, pero no las dependencias de Composer.

---

## [2026-11-28] #041 — Cierre de la iteración 1 y v0.2.0 (#103)
**Iteración:** 1 (v0.2.0)  ·  **Del 1 al 28 de noviembre** (trabajo efectivo del 1 al 6)

### Objetivo de la sesión
Cerrar la v0.2.0 con su retrospectiva y fijar cómo evitar que el alcance vuelva a crecer sin control.

### Hecho
- **v0.2.0:** registro con verificación de email, login y recuperación de contraseña, roles, textos legales, ficha de socio y perfil (privado), Mi cuenta, Mi zona (primera tabla con PostGIS), web traducible, menú de usuario con campana, y `make check`, `make post-pull` y `make descargar-docs`. 27 issues y 31 PRs (contando esta) y 201 tests.
- CHANGELOG `[0.2.0]`, versión `0.2.0` y README al día.
- **Reglas de alcance** en CONTRIBUTING (§1, «Alcance de una iteración»).
- `cambios-pendientes.md` al día con lo decidido en la iteración.
- Primera aplicación de la regla nueva: la idea de vigilar los avisos de Composer va a una issue del backlog (#104), no a este cierre.

### Retro de la iteración 1
- ✅ Diseñar antes de programar funcionó: la ficha de socio se iteró en el lienzo de diseño, no rehaciendo código.
- ✅ La revisión del PO cambió decisiones de verdad: perfil privado, distancias a la mitad, apagar la zona sin borrarla.
- ✅ `make post-pull` y el test de traducciones evitan errores sin tener que acordarse de nada.
- 🔧 **El alcance creció** con ideas improvisadas: unas 10 issues no planificadas (#78, #80, #86, #89, #91, #93, #95, #97, #99), la #17 volvió de la v0.3.0 y la API se aplazó. Lo pedido era fácil de añadir y se añadía.
- 🔧 **zBooks se estaba construyendo como una red social justificada en los libros**, no al revés: tras dos versiones no existe ni un libro, y sí ficha de socio, campana con eventos y amistad, «Amigos» en el menú y diseños de gamificación. Cinco de los once hitos son capa social.
- 🔧 Decisiones que dieron la vuelta (perfil público → privado, vista previa con pestañas → una sola). Como en la iteración 0: en privacidad y producto, preguntar antes de construir.
- 🔧 Fallos de entorno que se vieron tarde: el enlace `public/storage` (#89) y un `npm run build` que falló sin avisar.
- 🔧 Conflictos en el diario y el CHANGELOG por tener varias PRs abiertas a la vez.
- 🔧 `master` se puso en rojo dos veces por avisos de seguridad nuevos, sin tocar código (#60, #101).

### Decisiones
- **El MVP en una frase:** *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.* Lo que no sirva a esa frase queda fuera hasta que funcione de principio a fin.
- **Las ideas nuevas van a una issue, nunca a la iteración en curso.** Solo entran bugs y lo que bloquee el objetivo; ajustar lo que ya está en el alcance sí vale.
- **Reservar basta:** lo caro de cambiar después es el modelo de datos y la privacidad, y eso se deja escrito en un ADR. Las funcionalidades futuras se apuntan en su issue, no se construyen antes.
- **Una sola PR abierta a la vez.**
- **Claude avisa** cuando una petición se sale de la iteración, en vez de hacerla sin más.
- **Análisis v1.6** después del refinamiento de la v0.3.0, que revisará la hoja de ruta con el MVP como marco.

### Siguiente paso
Etiqueta `v0.2.0`, release y `0.3.0-dev` → refinamiento de la v0.3.0 (libros y ZBID): MVP, hoja de ruta y orden.

---

## [2026-11-28] #042 — Refinamiento de la v0.3.0 con el MVP como marco (#106)
**Iteración:** 2 (v0.3.0)

### Objetivo de la sesión
Aplicar la frase del MVP a los hitos v0.3.0 a v0.5.0 y dividir la épica #20 en historias.

### Hecho
- **[Alcance del MVP](notas/2026-11-28-alcance-mvp.md):** qué entra y qué no en cada versión hasta la v0.5.0.
- **Épica #20 dividida:** #107 (ZBID), #108 (registrar), #109 (Mis libros y ficha), #32 (etiqueta PDF con QR), #110 (corregir datos) y #111 (ISBN, opcional).
- **Épicas #21 y #22 recortadas** al MVP, con lo que queda fuera escrito en cada una.
- **Hito «Post-MVP · sin ordenar»** con #19, #53 y #54.
- **ADR-0015** (formato del ZBID), propuesto.
- Versión `0.3.0-dev`; `cambios-pendientes.md` al día.
- Release v0.2.0: el hito está cerrado, pero la etiqueta y la release las crea el PO desde la web (el entorno de Claude no tiene permiso).

### Decisiones
- **Captura sin cuenta, en su forma más simple** (PO): texto corto, sin enlaces ni imágenes, email opcional para reclamarla. El spam y las reclamaciones se afinan más adelante.
- **El ZBID es la primera barrera contra el spam:** aleatorio, 8 caracteres en Base32 de Crockford (`XXXX-XXXX`), imposible de recorrer. Por eso pasa de detalle de implementación a ADR.
- **ISBN opcional** (PO).
- **«Libros cerca» sencillo en el MVP** (PO): lista por distancia y mapa con marcadores, en el radio de Mi zona.
- **Los hitos de la v0.6.0 en adelante no se reordenan** hasta que la frase funcione; se revisarán con lo aprendido.

### Siguiente paso
Maquetas de la v0.3.0 (registrar, Mis libros, ficha del ejemplar, etiqueta) → #107 (ZBID).

---

## [2026-11-28] #043 — Maquetas de la v0.3.0 y formato del ZBID (#107)
**Iteración:** 2 (v0.3.0)

### Hecho
- **Maquetas de la v0.3.0** en el lienzo de diseño y en `docs/diseno/v0.3.0`: registrar libro, Mis libros (con y sin libros), ficha del ejemplar (poseedor y pública) y la hoja de etiquetas A4. Estilo biblioteca: ticket troquelado, fichas de catálogo y fechas selladas.
- **`App\Books\Zbid`**: lee el código como lo escriba una persona y lo muestra como `XXXX-XXXX`. **`App\Books\ZbidGenerator`**: códigos aleatorios con `random_int`, con reintento si alguno existe y error tras cinco colisiones seguidas.
- **El buscador de ZBID** de la cabecera y la portada usa el formato nuevo: enseña el código leído o avisa de que no es un ZBID, sin repetir lo escrito. Los ejemplos de la portada, el registro y el login pasan a `7K3M-Q9TD`.
- **ADR-0015 aceptado.** 18 tests nuevos.

### Decisiones
- **Cada pantalla, en móvil y en escritorio** (PO): la primera tanda mezclaba vistas y faltaban parejas.
- **La nota de quien registra es pública** (PO), corta (280 caracteres) y sin nombre: puede animar a respetar el viaje del libro. El formulario avisa de que no se pongan datos personales. Sale también en la etiqueta.
- **La ficha del poseedor enseña la etiqueta** antes del botón de descarga, para que se vea lo que se va a imprimir.
- **Hoja A4 por libro:** etiqueta grande para dentro de la cubierta, pegatinas para la contraportada y tiras para el lomo. Fuera la ficha de préstamo y la copia repetida.
- **La pantalla de libro capturado y el grupo «De viaje» de Mis libros**, a la v0.4.0 (apuntado en la épica #21).
- **La generación va en su propia clase:** PHP Insights no admite más de 5 de complejidad por clase, y así `Zbid` queda como un valor simple.

### Siguiente paso
#108: registrar un libro (tablas `works` y `books`, con el índice único del ZBID).

---

## [2026-11-28] #044 — Registrar un libro (#108)
**Iteración:** 2 (v0.3.0)

### Hecho
- **Tablas `works`, `books` y `journal_entries`**, con borrado lógico y restricciones en la base de datos (estados, estados físicos, formato del ZBID).
- **`RegisterBook`**: crea o reutiliza la obra (por ISBN), el ejemplar en `on_shelf` con su ZBID y la entrada «registrado» del diario, todo en una transacción.
- **ISBN**: se acepta con 10 o 13 cifras, con guiones o sin ellos, y se guarda como ISBN-13; el dígito de control se comprueba.
- **Pantallas** según las maquetas: el formulario como ficha de catálogo y el ticket del ZBID por asignar; la ficha del ejemplar, de momento solo para su poseedor.
- «Registrar un libro» en el menú de usuario. Tokens de color `cartulina` y `ficha`.
- 34 tests nuevos (253 en total).

### Decisiones
- **Con ISBN, la obra se comparte y sus datos no cambian** al registrar otro ejemplar: corregirlos es la #110. Sin ISBN, cada ejemplar tiene su propia obra.
- **Si se borra una cuenta, sus libros siguen** (`registered_by` y `current_holder_id` a null): el ZBID no desaparece.
- **La ficha va en `/b/{ZBID}` con guion**, y cualquier otra forma redirige (301). El QR apuntará a `/c/{ZBID}` (#32).
- **Diario mínimo:** solo `registered`; la ubicación y el anonimato llegan con la captura (v0.4.0).

### Problemas / bloqueos
- El aviso general del layout enseñaba la clave interna `book-registered`: el layout tiene una lista de claves que no debe mostrar. Se añadió, pero la lista crece con cada pantalla; si sigue creciendo, conviene que las claves internas tengan un prefijo.

---

## [2026-11-28] #045 — Panel del proyecto (#115)
**Iteración:** 2 (v0.3.0), como tarea técnica

### Hecho
- **`make panel`** (`scripts/panel.sh` + `php artisan zbooks:panel`): ejecuta los tests y PHP Insights, apunta la actividad de git y genera `storage/app/panel/index.html`. Un solo fichero, con Mermaid dentro, que abre sin servidor ni internet.
- **Nueve pestañas:** resumen con gráficos SVG, tests, base de datos (esquema de `pg_catalog` y diagrama ER generado), datos, Actions, rutas, calidad, pantallas validadas y contenedores.
- **Tests críticos en el código:** `->group('critico')` en los 44 del informe de la v0.2.0 (64 casos con datasets), en la aleatoriedad del ZBID y en el acceso a registrar libros y a su ficha (#108).
- 14 tests nuevos del panel.

### Decisiones
- **Los tests no se lanzan desde el comando de artisan:** heredaría las variables del `.env` de desarrollo y `RefreshDatabase` podría vaciar la base de datos que no es. Los ejecuta el script en su propio proceso y el comando solo lee sus informes.
- **Commits desde el equipo del desarrollador, PRs desde la API de GitHub:** en el contenedor no hay git. Si falta alguno, la tarjeta lo dice en vez de poner un número inventado.
- **El código del panel queda fuera de PHP Insights** (`config/insights.php`): es una herramienta de desarrollo y bajaba las notas de la app (complejidad de 99 a 92). Pint y Larastan sí lo revisan.
- **Mermaid 12.3.0** como dependencia de desarrollo, incrustado en el HTML (unos 5,5 MB): a cambio, el panel funciona sin conexión.
- **Se hizo con la PR #114 abierta**, por petición del PO: una excepción a «una sola PR a la vez» (CONTRIBUTING §1).

---

## [2026-11-28] #046 — Mis libros y ficha pública del ejemplar (#109)
**Iteración:** 2 (v0.3.0)

### Hecho
- **Mis libros** (`/books`), activado en el menú: lista de fichas de catálogo con lomo, ZBID y sello de estado; vacía, con el cajón del fichero y una invitación a registrar el primero.
- **Ficha pública** en `/b/{ZBID}`: sin sesión se ve título, autor, estado («en la estantería de un usuario»), nota, diario («un usuario», fecha solo con mes y año) y «¿Lo tienes en la mano?», desactivado hasta la v0.4.0.
- **Vista del poseedor:** migas, vista previa de la etiqueta, el ZBID en los datos, el diario con «Tú» y la fecha completa. «Descargar etiqueta», «Corregir datos» y «Liberar» salen desactivados hasta la #32, la #110 y la v0.4.0.
- **Buscador:** si el libro existe, va a la ficha; si no, avisa. El buscador y la ficha comparten un límite de 30 peticiones por minuto.
- **Perfil:** los libros registrados ya cuentan de verdad.
- 18 tests nuevos (282 en total).

### Decisiones
- **Dos etiquetas de estado:** una para el poseedor («En tu estantería») y otra pública que nunca habla de nadie («En la estantería de un usuario»).
- **Fechas en público, solo mes y año** para el registro, en la línea del ADR-0010; las franjas horarias llegan con liberar y capturar (#33).
- **El límite de intentos protege el ZBID:** junto con el formato del ADR-0015, hace inviable ir probando códigos.

### Problemas / bloqueos
- Un test de «nunca enseña el nombre de usuario» fallaba sin motivo: el nombre de prueba, `zStrikke`, aparece en el enlace del pie a GitHub. Los tests de privacidad usan ahora un nombre que no sale en ningún otro sitio.

---

## [2026-11-28] #047 — Etiqueta para imprimir con su QR (#32)
**Iteración:** 2 (v0.3.0)

### Hecho
- **`/b/{ZBID}/label`**: la hoja A4 de la maqueta (etiqueta grande, pegatinas, tiras para el lomo y cómo prepararlo), con el botón «Imprimir o guardar como PDF». Solo la ve el poseedor.
- **QR de verdad** en la etiqueta, las pegatinas y la vista previa de la ficha. Comprobado con un lector: dice `…/c/HDTC06ZE`.
- **URL corta `/c/{ZBID}`** → ficha, con el mismo límite de intentos que el buscador.
- **ADR-0016.** 13 tests nuevos (293 en total). Al imprimir a PDF desde Chromium sale una sola página.

### Decisiones
- **Página para imprimir, no PDF en el servidor** (PO, ADR-0016): igual que la maqueta y sin dependencias; dompdf no habría respetado el diseño y Chrome sin pantalla pedía otro contenedor.
- **`bacon/bacon-qr-code` en lugar de `chillerlan/php-qrcode`:** ya estaba instalado por Fortify. Se declara como dependencia directa para no depender de que Fortify lo siga trayendo.
- **El QR no se comprueba leyéndolo en los tests:** haría falta un lector como dependencia solo para eso. Los tests comprueban la URL que lleva y el SVG; la lectura se comprobó a mano con OpenCV.

---

## [2026-11-28] #048 — Corregir los datos de un libro (#110)
**Iteración:** 2 (v0.3.0)

### Hecho
- **`/b/{ZBID}/edit`** y `PATCH /b/{ZBID}`, solo el poseedor: título, autor, idioma, estado y nota. «Corregir datos» se activa en la ficha y vuelve a ella con «Datos corregidos».
- **`UpdateBook`**: sin ISBN corrige título, autor, idioma, estado y nota; con ISBN, solo el estado y la nota (ADR-0017). El formulario enseña entonces los datos de la obra sin campos para editarlos.
- **Los campos del formulario, en un parcial** (`books/partials/campos`) que comparten registrar y corregir.
- 12 tests nuevos (305 en total).

### Decisiones
- **Sin maqueta nueva:** es el formulario de registrar, ya validado, con lo que hay ahora y el ticket del ZBID con «No cambia».
- **El ISBN manda** (PO, ADR-0017): con ISBN, los datos son de la obra y no se corrigen desde un ejemplar. La primera versión de la PR separaba el ejemplar en una obra propia; se descartó tras debatirlo, porque rompía el vínculo con el ISBN y dejaba escribir el mismo título de mil formas.
- **Lo que queda pendiente:** hasta la #111, los datos de una obra con ISBN son los que escribió quien la registró primero. Cambiar el ISBN de un ejemplar mal registrado va al backlog (#121).

---

## [2026-11-28] #049 — Autocompletar por ISBN con Open Library (#111)
**Iteración:** 2 (v0.3.0)

### Hecho
- **`App\Books\OpenLibrary`**: la API de libros de Open Library (`jscmd=details`) desde el servidor. Devuelve título, autor (varios, separados por comas), idioma (códigos MARC pasados a los nuestros) y portada. Guarda en caché 7 días lo que encuentra y lo que no; los fallos de red no se guardan.
- **«Buscar datos»** (`GET /books/isbn`) responde con un estado: `zbooks` (la obra ya existe y manda: los campos se rellenan y se bloquean), `found`, `not_found`, `unavailable` o `invalid`. Si cambias el ISBN, se vacía lo que rellenó la búsqueda.
- **Portada:** una obra nueva con ISBN guarda la portada de Open Library, que se ve en la ficha y en Mis libros; sin portada, la tapa de tela.
- **`Http::preventStrayRequests()`** en los tests: ninguno sale a internet por descuido.
- 27 tests nuevos (332 en total).

### Decisiones
- **Primero zBooks, luego Open Library:** si la obra ya existe, sus datos mandan (ADR-0017) y ni se pregunta fuera.
- **Lo de Open Library también manda** (PO, en la revisión): se bloquea igual que lo de zBooks, y el servidor guarda los datos de Open Library aunque se envíe otra cosa. Cambia el criterio de la issue, que decía que se podían corregir antes de guardar.
- **Mayúsculas** (PO): lo que llega todo en minúsculas o todo en mayúsculas se arregla. El título, solo la primera letra, como en español, sea cual sea el idioma; los autores, cada nombre, con «de» o «van» en minúscula. Lo que ya viene con mayúsculas y minúsculas no se toca.
- **Subir una portada propia, al backlog** (#124): en el refinamiento quedó fuera del MVP.
- **La portada se enlaza a `covers.openlibrary.org`**, sin descargarla, con `referrerpolicy="no-referrer"` para no contarle a Open Library desde qué ficha se pide. Descargarlas a nuestro almacenamiento queda para cuando haga falta.
- **Sin el botón cuando no hay JavaScript:** el formulario se ve y funciona igual, solo sin autocompletar.

---

## [2026-11-28] #050 — Cierre de la iteración 2 y v0.3.0 (#127)
**Iteración:** 2 (v0.3.0)  ·  **Un día de trabajo** (28 de noviembre)

### Hecho
- **v0.3.0:**
  - ZBID con formato propio (ADR-0015);
  - registrar libros, con datos por ISBN desde zBooks u Open Library, donde el ISBN manda (ADR-0017);
  - Mis libros;
  - ficha pública que no dice quién tiene el libro;
  - etiqueta para imprimir con QR (ADR-0016);
  - corregir datos;
  - panel del proyecto (`make panel`).
- 332 tests; 82 casos marcados como críticos (seguridad, privacidad y datos).
- CHANGELOG `[0.3.0]`, versión `0.3.0`, README y `cambios-pendientes.md` al día.
- **[Aprendizajes](APRENDIZAJES.md)** (#125): preguntas para la retro y lecciones. Ahora también **preguntas para empezar un refinamiento**.

### Retro de la iteración 2
Con las preguntas de [Aprendizajes](APRENDIZAJES.md#preguntas-para-una-retro). PO y Claude.

1. **¿Funcionaron las acciones de la retro anterior?** Sí.
   - **PO:** se centró en no añadir lo que complica; lo que quedaba cojo sí entró. El panel fue un capricho para probar.
   - **Claude:** la frase del MVP filtró de verdad, y las ideas fueron a issues (#104, #121, #124). La regla de «una PR a la vez» se rompió una vez (#114 y #116, con conflictos).
2. **¿Qué decisiones cambiamos después de construirlas?**
   - **PO:** la búsqueda por ISBN. Era básica y se dejó para el final, por mirar a los usuarios más que a los libros.
   - **Claude:** el modelo de datos al corregir (obra separada → «el ISBN manda»). Lo de obra y ejemplar estaba diseñado, pero nadie preguntó qué pasaba al corregir. Y la #111 seguía diciendo «corregir antes de guardar» cuando el ADR-0017 decía lo contrario.
3. **¿Qué fallos llegaron al PO?**
   - **PO:** nada grave. Solo que se podían editar los datos tras buscar por ISBN, normal en algo improvisado.
   - **Claude:** `make panel` petaba. Lo di por bueno con una prueba hecha antes de mi último cambio, y los tests no lo generaban con todos los informes.
4. **¿El ritmo es sostenible?**
   - **PO:** no. A veces confía mucho en lo que hace Claude sin revisarlo a fondo.
   - **Claude:** unas diez PRs en un día. Además, tres veces subí un commit a una PR ya fusionada (#116 → #117, #120 → #122).
5. **¿Estamos más cerca de la frase?**
   - **PO:** sí. Falta capturar y cerrar el ciclo registrar → liberar → capturar → ver el diario.
6. **¿Sobra o falta alguna herramienta?**
   - **PO:** no.

### Decisiones (acciones para la v0.4.0)
- **Revisar con calma lo que importa:** cada PR lleva una sección **«Dónde mirar con calma»** con las 1-3 cosas de más riesgo (privacidad, datos, decisiones). Así la confianza tiene dónde apoyarse, sin revisar todo con el mismo detalle. Si el ritmo no deja revisar, se baja.
- **Claude no sube nada a una PR ya «lista para revisar»:** comprueba antes que sigue abierta; si no, abre otra desde master.
- **Preguntas al empezar cada refinamiento** ([Aprendizajes](APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento)), entre ellas qué es de la obra y qué del ejemplar, y qué es básico y lo estamos dando por hecho.

### Pendiente
- **Análisis funcional v1.6:** se aplazó al refinamiento de la v0.3.0 y sigue sin hacerse. `cambios-pendientes.md` está al día; se publica en el refinamiento de la v0.4.0.

### Siguiente paso
Etiqueta `v0.3.0` y release (PO) → cerrar el hito y `0.4.0-dev` → refinamiento de la v0.4.0 (liberar y capturar), empezando por sus preguntas.

---

## [2026-11-28] #051 — Refinamiento de la v0.4.0: liberar y capturar (#135)
**Iteración:** 3 (v0.4.0)  ·  **Refinamiento**

Primero con las [preguntas para empezar un refinamiento](APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Respuestas en las [notas del refinamiento](notas/2026-11-28-refinamiento-v0.4.0.md).

### Hecho
- Historias de la épica #21:
  - #129 liberar;
  - #130 capturar con cuenta;
  - #131 capturar sin cuenta;
  - #132 reclamar una captura (should);
  - #133 aviso por email;
  - y #33 (privacidad) recortada a lo de esta versión.
- Backlog: comentarios libres en el diario (#134).
- Versión `0.4.0-dev` y `cambios-pendientes.md` al día.

### Decisiones del PO
- **El aviso por email entra en la v0.4.0:** quien libera tiene que enterarse de que lo han encontrado, o el ciclo no se cierra para él.
- **Dónde se encontró, a elegir:** la ciudad, con autocompletado para que nadie la escriba distinta, o un punto concreto, con un aviso de que es para bibliotecas, parques…, nunca domicilios.
- **El email del invitado no se guarda:** se le manda el enlace para reclamar y queda solo un token cifrado.
- **Comentarios libres, fuera del MVP.**
- **El estado dice quién tiene el libro; el diario guarda qué pasó y dónde** (al revisar la PR). El PO vio que mezclábamos el tiempo con el sitio. Se puede capturar en cualquier estado menos uno propio; al capturar se elige «me lo quedo» o «ya lo he dejado en otro sitio»; liberar pide un punto obligatorio. El histórico, con capturas repetidas, es el diario. Diagrama 03 rehecho; #130, #131 y #133 al día.

### Lo que salió de las preguntas
- «¿Qué es básico?» sacó dos cosas que no estaban: el aviso al liberador y ver en Mis libros los libros que están de viaje.
- «¿De quién es cada dato?» dejó claro que el ciclo es del ejemplar: la obra no se toca (ADR-0017).
- Lo que no sacaron las preguntas: qué pasa cuando el libro se mueve sin pasar por la web. Lo vio el PO al revisar. Pregunta para la próxima: **¿qué pasa en el mundo real que la web no se entera?**

### Pendiente
- **Análisis funcional v1.6** (#136): en su propia PR, para que esta sea corta de revisar.

### Siguiente paso
Maquetas de la v0.4.0 en móvil y escritorio → primera tanda: #129 → #33 → #130.

---

## [2026-11-28] #052 — Maquetas de la v0.4.0 (#129–#133)
**Iteración:** 3 (v0.4.0)  ·  **Diseño**

### Hecho
- 19 maquetas en el lienzo, cada pantalla en móvil y escritorio, más el email: liberar, capturar con y sin cuenta, libro capturado, captura sin cuenta hecha, reclamar, ficha de un libro liberado, ficha con solo la ciudad y Mis libros con «De viaje». Copias y capturas en [`docs/diseno/v0.4.0`](diseno/README.md#v040).

### Decisiones del PO
- **«No decirlo»** como opción de dónde se encontró.
- **Cada ubicación es «la última registrada»**, con asterisco y nota: el libro se mueve sin avisar.
- **Solo la ciudad:** un círculo sobre ella, sin chincheta, para que no parezca un sitio concreto.
- **«En manos de un lector»** para el estado capturado: dice menos que «un invitado».
- **Darse de baja de los avisos** entra ya (#133).

### Siguiente paso
Primera tanda: #129 liberar → #33 privacidad → #130 capturar con cuenta.

---

## [2026-11-28] #053 — Liberar un libro (#129)
**Iteración:** 3 (v0.4.0)  ·  **Primera tanda (1 de 3)**

### Hecho
- **Liberar** desde la ficha del poseedor: punto exacto en el mapa (chincheta que se arrastra, «Usar mi ubicación» y el buscador de Mi zona), nombre del sitio y pista opcional, sin enlaces. El aviso de solo sitios públicos va antes del nombre.
- **ADR-0018:** la ubicación vive en cada entrada del diario. Se cae la tabla `releases` del diagrama 06: sus tipos extra (controlada, ZBZ) están fuera del MVP.
- **Ficha:** «Dónde está*» con mapa, sitio, pista y la nota de última ubicación registrada. Si el libro está en la estantería de alguien, no se enseña.
- **Mis libros:** grupo «De viaje». **Perfil:** cuenta los liberados.
- 348 tests; 88 críticos.

### Pendiente en esta tanda
- Las fechas públicas siguen en mes y año: las franjas («esta semana»…) llegan con la #33, la siguiente.

### Siguiente paso
#33 privacidad del ciclo → #130 capturar con cuenta.

---

## [2026-11-28] #054 — Privacidad del ciclo (#33)
**Iteración:** 3 (v0.4.0)  ·  **Primera tanda (2 de 3)**

### Hecho
- **Franjas:** `App\Privacy\PublicMoment` enseña la fecha y la franja (madrugada, mañana, tarde, noche) en hora de España; pasados 30 días, solo la fecha. Lo usan el diario y «Dónde está».
- **Autor:** `JournalEntryPolicy::viewAuthor`. Hoy solo el autor se ve a sí mismo; los amigos (#37) entrarán ahí.
- **Test de barrido:** recorre la ficha (sin sesión, otro usuario, quien escribió) y Mis libros, y falla si aparece una hora exacta o un nombre o email ajeno.
- Revisión del ADR-0010 con cómo se ha implementado.
- 365 tests; 95 críticos.

### Diferencia con las maquetas
- Las maquetas decían «esta semana», «ayer» o «ahora». El ADR-0010 dice fecha y franja, y es lo que se ha hecho: «hace un rato» daría la hora casi exacta.

### Siguiente paso
#130 capturar con cuenta: cierra la primera tanda.

---

## [2026-11-28] #055 — Capturar un libro con cuenta (#130)
**Iteración:** 3 (v0.4.0)  ·  **Primera tanda (3 de 3)**

### Hecho
- **Capturar** desde «Lo he encontrado» en la ficha, en cualquier estado menos si ya lo tengo (diagrama 03). Mismo bloqueo de fila que al liberar.
- **Dónde lo encontré:** ciudad o pueblo con autocompletado (`/places/cities`, Nominatim solo con poblaciones, público para la #131), un punto con el aviso de sitios públicos, o no decirlo.
- **«¿Qué haces con él?»:** me lo quedo (a mi estantería) o ya lo he dejado (entradas «capturado» y «liberado», con su punto).
- **Libro capturado:** matasellos con la ciudad, su viaje hasta ahora y qué hacer.
- El mapa para marcar un punto y el aviso de sitios públicos son ahora piezas compartidas con liberar.
- Mis libros: si alguien captura un libro que tenía otro usuario, a este le sigue en «De viaje». El perfil cuenta los capturados.
- Diagrama 04 al día. 386 tests; 102 críticos.

### Siguiente paso
Fin de la primera tanda: revisión del PO. Después, la segunda: #131 capturar sin cuenta → #133 aviso por email → #132 reclamar.

---

## [2026-11-28] #056 — Capturar sin cuenta (#131)
**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (1 de 3)**

### Hecho
- **Sin cuenta:** el formulario y la confirmación son públicos. La entrada sale como «un invitado» (`by_guest`, para no confundirla con una cuenta borrada). Si se lo queda, `caught` sin poseedor.
- **Antispam** (`GuestCaptureGuard`): campo trampa, 3 s mínimo, 3 capturas de invitados por libro y hora, más el límite por IP.
- **Buscador público** de sitios para marcar un punto sin sesión.
- Arreglo: en móvil, las filas del diario se pisaban (fecha, qué pasó y quién).
- 399 tests; 110 críticos.

### Cambio de alcance
- El email opcional para reclamar la captura pasa de la #131 a la #132, junto con el enlace que lo usa. Así ninguna PR deja un enlace que todavía no lleva a nada.

### Siguiente paso
#133 aviso por email → #132 reclamar una captura.

---

## [2026-11-28] #057 — Aviso por email al capturar (#133)
**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (2 de 3)**

### Hecho
- **`BookCaught`**, en cola y después del `COMMIT`: a quien lo registró, a quien lo liberó por última vez y a quien lo tenía (`CatchRecipients`). Nunca a quien lo captura ni dos veces a la misma persona. También con las capturas sin cuenta.
- **Qué dice:** dónde (la ciudad o el sitio), el comentario y, si lo ha vuelto a dejar, dónde. Nunca quién. En el idioma de cada cuenta (`preferredLocale`).
- **Dejar de recibirlos:** enlace firmado de 90 días que pide confirmar con un botón, para que un programa que abra el enlace no los apague. Se encienden en Mi cuenta (`users.notify_catches`).
- Lo que escribe la gente va al email como texto: su Markdown no se convierte en enlaces.
- 410 tests; 116 críticos.

### Siguiente paso
#132 reclamar una captura (con el email opcional que viene de la #131).

---

## [2026-11-28] #058 — Capturar: un solo «dónde» (#145)
**Iteración:** 3 (v0.4.0)  ·  **Mejora tras revisar el PO**

### Hecho
- El PO vio que dos preguntas de «dónde» seguidas confundían: al encontrarlo es opcional y al dejarlo, obligatorio. Ahora va primero «¿Qué haces con él?» y debajo un solo «dónde» que cambia: *me lo quedo* → dónde lo encontraste (opcional); *ya lo he dejado* → dónde lo has dejado (punto obligatorio, con «marca el sitio exacto o lo más aproximado que puedas»), y dónde lo encontraste en un desplegable.
- Solo cambia la vista: las reglas y los datos son los mismos.

### Pendiente
- Las maquetas de captura del lienzo siguen con el orden antiguo.
- **Ajuste (#148):** con «ya lo he dejado» ya no se pregunta dónde lo encontró. Tenía sentido para el viaje, pero complicaba el formulario. Al backlog (#147); el servidor ya lo acepta, falta la pantalla.

---

## [2026-11-28] #059 — Reclamar una captura (#132)
**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (3 de 3)**

### Hecho
- **Email opcional** al capturar sin cuenta (viene de la #131): se envía el enlace en el momento y no se guarda; solo queda el hash del token (`claim_token_hash`) y la caducidad, 30 días.
- **`/claims/{token}`:** sin sesión, «Crear una cuenta» o «Ya tengo cuenta», y vuelve aquí (también después de verificar el email). Con sesión, «Quedarme la captura». Un solo uso.
- **`ClaimCapture`:** la captura y el libro pasan al miembro.
- **Decisión del PO al revisar:** el invitado tiene su oportunidad de hacerse cuenta mientras tenga el libro. Si alguien lo mueve después, o si él mismo dice que ya lo ha dejado, la pierde: el enlace no sirve (o no se pide el email) y la captura se queda como «un invitado». Así sobran el caso «la captura es tuya, pero el libro no» y adivinar qué liberación iba con qué captura.
- **Correo en producción:** zBooks no guarda el email del invitado, pero el proveedor de envío guarda un registro técnico unos días. Pendiente para el despliegue (v0.6.0): retención mínima y contarlo en la política de privacidad. Cómo probar los emails en local, en la guía del desarrollador (Mailpit).
- 423 tests.

### Siguiente paso
Todas las historias de la v0.4.0 hechas. Queda cerrar la iteración: probar el ciclo entero, maquetas de captura al día y retro.

---

## [2026-11-28] #060 — El ciclo entero en un test y maquetas al día (#151)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- **`CicloCompletoTest`** (crítico): la frase del MVP de punta a punta. Lucía registra y libera → un invitado lo captura con su email y lo reclama al hacerse cuenta → lo vuelve a liberar → Marcos lo captura y lo deja en otro sitio. Comprueba estados, el diario en orden, a quién llegan los avisos, que en público no hay nombres ni horas y los perfiles.
- **Maquetas al día** en el lienzo y en `docs/diseno/v0.4.0`: captura con un solo «dónde», el email del invitado solo con «Me lo quedo», reclamar sin el caso de «la captura sin el libro» y fechas con franja.
- 424 tests; 125 críticos.

### Siguiente paso
Prueba manual del PO con el guion de la PR → retro de la iteración 3 → cierre de la v0.4.0.
- **De paso (PO):** fuera «Cómo funciona» de la cabecera; sigue en la portada y en el pie.
- **Mapa de la ciudad (#153):** al elegir la ciudad al capturar, un mapa pequeño con su círculo. El radio (3 km) vive ahora en `App\Books\CityArea`, compartido con la ficha.
- **Email en el registro (#155):** el enlace para reclamar lleva el email cifrado; «Crear una cuenta» lo pasa al registro, que lo descifra para rellenar el campo y avisa de que no se guarda. Nunca en claro en una URL, ni en la base de datos ni en la sesión.
- **Restos de versiones pasadas (#137):** la portada ya deja registrar el primer libro; fuera «Mis capturas» del menú (lo capturado está en Mis libros) y el «próximamente en la 0.4.0» de registrar.

---

## [2026-11-28] #061 — Análisis funcional v1.6 (#136)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- Los 20 cambios pendientes pasan al documento, con su página «Cambios en la versión 1.6» y referencias (ADRs 0012–0018, issues y notas).
- Lo más gordo: la frase del MVP y el hito Post-MVP en el alcance; RF-11 a RF-14 y CU-02/CU-03 con el ciclo tal como quedó (capturar sin cuenta, reclamar mientras tienes el libro); modelo de datos sin `releases`; stack con Fortify, Blade y Alpine; API como iteración propia (v0.11.0).
- PDF v1.6 generado; `cambios-pendientes.md` vacío.

### Siguiente paso
Prueba manual del PO → retro de la iteración 3 → release 0.4.0.

---

## [2026-11-29] #062 — CLAUDE.md y cómo trabajar con Claude (#159)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- Resumen de la sesión larga del 28/11 y propuesta de mejoras en la colaboración, aprobadas por el PO.
- `CLAUDE.md`: las reglas de trabajo que hasta ahora solo vivían en el chat (una PR abierta, orden de revisión, no esperar al CI, nunca subir a una PR fusionada, maquetas antes de programar).
- Guía del desarrollador, «Trabajar con Claude»: un chat por iteración, el contexto vive en el repo.
- ADR-0011 revisada (decisión del PO): todo el código en inglés salvo comentarios y descripciones de tests; Form Requests para validar formularios. El refactor de lo existente, en una issue aparte.

### Siguiente paso
Prueba manual del PO → retro de la iteración 3 → release 0.4.0. Crear la issue del refactor (inglés y Form Requests) para el principio de la v0.5.0.

---

## [2026-11-29] #063 — CLAUDE.md v2 y tests por área (#161)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- El PO propone su versión del `CLAUDE.md`; repaso de puntos fuertes y débiles y se aplica con los ajustes: comandos reales, commits con tipo en inglés y descripción en español, la regla de `master` explícita y comprobaciones concretas.
- **Tests (decisión del PO):** se sigue escribiendo el test primero, pero antes del push solo estilo, análisis, tests de lo tocado y grupo `critico`. La suite completa la pasa la CI; si falla algo ajeno, se arregla en la misma PR. Cambios transversales: `make check` en local.
- Hook de pre-push versionado (`.githooks/pre-push`, `make lint analyse`); `make setup` lo activa y `make hooks` en copias ya instaladas.
- `master` no tiene protección de rama: aviso al PO.

### Siguiente paso
Activar la protección de `master` (PO) → prueba manual → retro de la iteración 3 → release 0.4.0.

---

## [2026-11-29] #064 — Prueba manual: el mapa de la ciudad salía vacío (#164)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- En la prueba manual, el PO elige «Madrid» al capturar y el recuadro del mapa sale vacío, sin errores en la consola.
- Reproducido aislando `ciudadBuscador` con Alpine y Leaflet en Playwright: `pintar()` no encontraba `$refs.mapa` porque `elegir()` se llama desde un botón dentro de `x-for`, y salía sin avisar.
- Arreglo: el componente guarda su raíz en `init()` y busca ahí el contenedor del mapa.

### Aprendido
- Un `return` silencioso escondió el fallo: ni error en consola ni test. Los tests de Pest no ejecutan JavaScript; para los mapas, la comprobación es en el navegador.

### Siguiente paso
Seguir con la prueba manual del PO → retro → release 0.4.0.

---

## [2026-11-29] #065 — Cierre de la v0.4.0 y retro de la iteración 3 (#166)
**Iteración:** 3 (v0.4.0)  ·  **Cierre**

### Hecho
- Prueba manual del PO con el guion de la #152: todo bien salvo el mapa de la ciudad vacío (#164, arreglado).
- CHANGELOG `[0.4.0] - 2026-11-29`, versión `0.4.0`, README y lecciones nuevas en Aprendizajes.
- Issue #167 (prueba de los mapas en el navegador) y #163 (código en inglés y Form Requests) en la v0.5.0.

### Retro de la iteración 3
Con las preguntas de [Aprendizajes](APRENDIZAJES.md#preguntas-para-una-retro). Propuesta de Claude; el PO está de acuerdo y añade lo suyo.

1. **¿Funcionaron las acciones de la retro anterior?** En parte.
   - «Dónde mirar con calma» va en todas las PRs.
   - No subir a una PR fusionada falló dos veces más (#146, #152). Ahora es una comprobación antes de cada push, en `CLAUDE.md`.
   - Las preguntas del refinamiento funcionaron; salió la 10 («¿qué pasa en el mundo real sin que la web se entere?»).
2. **¿Qué decisiones cambiamos después de construirlas?**
   - El estado del libro, que mezclaba tiempo y sitio, pasó a «quién lo tiene».
   - Reclamar la captura solo mientras el invitado tiene el libro.
   - Fuera «dónde lo encontraste» al dejarlo en otro sitio (#147).
   - Las tres las vio el PO al revisar. Se habrían visto antes recorriendo las maquetas con un caso real.
3. **¿Qué fallos llegaron al PO?** Texto de Blade colado en la captura y el mapa de la ciudad vacío (#164). Ningún test los cazaba: uno de vista, otro de JavaScript.
4. **¿El ritmo es sostenible?** Muchas PRs en un día, y dos veces dos abiertas a la vez. Pero las revisiones encontraron cosas de fondo.
   - **PO:** quiere hablar más por las PRs y dar más autonomía en las iteraciones, sin revisar PRs eternas ni que Claude trabaje en cosas que luego cambien.
5. **¿Estamos más cerca de la frase?** Sí: el ciclo entero funciona. Faltan el mapa del viaje y «Libros cerca» (v0.5.0).
6. **¿Sobra o falta alguna herramienta?** Falta probar el JavaScript. Sobraba la suite entera en local antes de cada push (resuelto en #161).

### Decisiones (acciones para la v0.5.0)
- **Autonomía después del refinamiento:** las maquetas se recorren con un caso real (quién, qué tiene, qué hace después) y, aprobadas, Claude avanza historia a historia sin esperar instrucciones. Si una historia obliga a cambiar una decisión, para y pregunta. Así no se trabaja en cosas que luego cambian.
- **PRs pequeñas y la conversación en la PR:** una historia por PR y una sola abierta, también cuando el PO pide dos cosas seguidas. El PO comenta en las líneas y Claude responde en el hilo. Si una PR crece, se parte.
- **Prueba de los mapas en el navegador** (#167).

### Siguiente paso
Etiqueta `v0.4.0` y release (PO) → cerrar la épica #21 y el hito, `0.5.0-dev` → refinamiento de la v0.5.0 en un chat nuevo.

---

## [2026-11-29] #066 — Refinamiento de la v0.5.0 (#169)
**Iteración:** 4 (v0.5.0)  ·  **Inicio**

### Hecho
- Cerrados la épica #21 y el hito v0.4.0. Versión `0.5.0-dev`.
- Nota del refinamiento con las diez preguntas: [`2026-11-29-refinamiento-v0.5.0.md`](notas/2026-11-29-refinamiento-v0.5.0.md).
- Historias nuevas: #170 (recorrido y km), #171 (mapa del viaje), #172 («Libros cerca») y #173 (lista «sin especificar por tu zona»). Épica #22 al día, sin el email (ya salió en #133).
- **Decisiones del PO:**
  - El viaje público llega hasta el último sitio donde se dejó el libro.
  - Sin Mi zona, «Libros cerca» invita a activarla.
  - Las paradas de solo ciudad van aparte en «Libros cerca» (lista «sin especificar», radio más un margen) y en el viaje, con círculo y km aproximados (≈).
  - El refactor #163 va al principio, partido por áreas.

### Siguiente paso
El PO revisa la nota y las historias → maquetas del viaje y «Libros cerca» (móvil y escritorio) → recorrerlas con un caso real → con ellas aprobadas, Claude avanza por tandas: #163 por áreas y #167, luego #170 y #171, y al final #172, #173 y #34.

---

## [2026-11-29] #067 — Maquetas de la v0.5.0 (#175)
**Iteración:** 4 (v0.5.0)  ·  **Maquetas**

### Hecho
- Diez maquetas (móvil y escritorio) en el lienzo y en `docs/diseno/v0.5.0`: ficha con pestañas, pestaña «Viaje», sus otros estados (una parada, lo tiene un lector, sin viaje) y «Libros cerca» con sus estados (zona apagada, sin zona, sin libros).
- Recorridas con un caso real: Marta libera en la Ciutadella, un lector sin cuenta lo encuentra en Girona, otro lo captura sin decir dónde, acaba en Perpinyà; y un miembro de Gràcia ve «Libros cerca».
- **Decisiones del PO al validarlas:**
  - La ficha conserva el mapa pequeño de «Dónde está*». El viaje va en una pestaña «Viaje», pública como el diario; el mapa grande se carga solo al abrirla.
  - Paradas y diario en orden cronológico.
  - Una captura sin decir dónde es una parada sin sitio: «?» y una curva que se difumina, sin sumar km.
- ADR-0018 revisado, #170 y #171 al día y `cambios-pendientes.md` con lo que cambia en el análisis.

### Aprendido
- Preguntar «¿quién lo ve?» al recorrer las maquetas destapó una duda de producto: la frase del MVP («yo veo su viaje») sugería que era privado, y el análisis decía «cualquiera». Mirar el documento antes de discutirlo la resolvió en un minuto.

### Siguiente paso
El PO revisa y fusiona esta PR → tanda 1: #163 (inglés y Form Requests) por áreas y #167 (prueba de los mapas), una PR por área.

---

## [2026-11-29] #068 — Refactor a inglés, 1 de 4: tokens de Tailwind (#163)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- #163 se parte en cuatro PRs pequeñas, una abierta cada vez: **1)** tokens de Tailwind y clases propias, **2)** vistas y componentes Blade y JS (Alpine), **3)** PHP (variables y claves de las vistas) y Form Requests, **4)** tests.
- Esta primera: `tinta`→`ink`, `sello`→`stamp`, `papel`→`paper`, `ruta`→`route`, `linea`→`line`, `etiqueta`→`label`, `tela`→`cloth`, `filete`→`gilt`, `cartulina`→`cardstock`, `ficha`→`catalog`; `font-firma`→`font-signature`; `.campo`→`.field` y `.etiqueta`→`.label-edge`. 40 ficheros, renombrado con un script (solo en contexto de clase) y sin cambiar nada más.
- Comprobado: el CSS compilado tiene las mismas 976 reglas que antes (deshaciendo los nombres), salvo el selector `.etiqueta`→`.label-edge`; `php -l` y `node --check` limpios.

### Aprendido
- Este entorno no tiene PHP 8.4 ni PostGIS, así que no se pudo ejecutar `make check`. Se compensó comparando el CSS compilado antes y después; la suite la pasa la CI.

### Siguiente paso
El PO fusiona → PR 2 (vistas y componentes Blade y JS).

---

## [2026-11-29] #069 — Refactor a inglés, 2 de 4: vistas, componentes y JS (#163)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- Partials y componentes con nombre en inglés (`git mv`, 15 ficheros): `header`, `footer`, `notifications`, `user-menu`, `user/{links,summary,logout}`, `books/partials/{fields,row,whereabouts,point-map,public-place-notice}`, `<x-mini-avatar>`, `<x-mini-label>`, `<x-zone-toggle>`.
- JS: `zona.js`→`zone.js`, `mapas.js`→`maps.js`; funciones Alpine `zoneMap`, `releaseMap`, `whereaboutsMap`, `cityPicker`; estado y métodos (`hasPoint`, `locating`, `results`, `useMyLocation`…) y claves de configuración (`tiles`, `attribution`, `searchUrl`, `texts`…).
- Variables locales de las vistas (`$work`, `$inputClass`, `$zone`, `$journalEntry`…), ids de ayuda (`email-help`…) y tamaños de componentes (`large`/`medium`, `mobile`/`desktop`).
- `MenuUsuarioTest` ajustado a los ids nuevos (`user-menu`, `notifications-menu`, `mobile-panel`).
- Fuera de esta PR, a propósito: lo que llega o se enlaza desde PHP o los tests (vista y ruta `zbid.buscar`, anclas `#zona`/`#avisos`/`#perfil`, ids `zbid-movil` y `como-funciona`, `panel/index`).

### Aprendido
- El renombrado automático por palabras tropezó con `type="radio"` (el id `radio` pasó a `radius`): se vio al revisar el diff y se corrigió. Con un script así, el diff se revisa siempre.

### Siguiente paso
El PO fusiona → PR 3 (PHP y Form Requests, y lo que quedó acoplado: `zbid.buscar`, anclas, panel).

---

## [2026-11-29] #070 — Refactor a inglés, 3 de 4: PHP (#163)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- **Entorno de Claude con PHP 8.4:** compilado desde `php-src` (el proxy deja clonar por git, no bajar zips), con las extensiones de la CI, PostgreSQL 16 + PostGIS + `unaccent` y Redis. Composer instala desde git y PHPStan se mete a mano en la caché. Desde ahora, los tests del área tocada y el grupo `critico` se pasan en local antes del push.
- Variables PHP en inglés en Actions, controladores, notificaciones y clases de apoyo (`OpenLibrary`, `Nominatim`, `PublicMoment`, `AvatarImage`…), también en sus PHPDoc.
- Lo que la PR 2 dejó acoplado: vista y ruta `zbid.search` con `?code=`, anclas de Mi cuenta (`#profile`, `#password-section`, `#zone`, `#notices`), ids (`zbid-mobile`, `how-it-works`…) y el panel del proyecto (variables, clases, ids y JS).
- **Arreglado:** el renombrado de la PR 2 había cambiado el id de la sección «Avisos por email» (`avisos`→`open`), y el enlace volvía a Mi cuenta sin bajar a ella. Ahora es `#notices`, con un test que comprueba ancla e id.
- El panel se generó antes y después con los mismos datos: el texto visible es idéntico salvo el nombre de la ruta.
- Separada la #180 (Form Requests) de la #163, a petición del PO. Abierta la #179 para mejorar la CI más adelante.

### Aprendido
- Un renombrado por palabras no distingue un estado de Alpine de un id con el mismo nombre (`avisos`): el ancla rota no la vio ningún test. Cuando un id se usa como ancla desde PHP, conviene un test que compruebe las dos puntas.

### Siguiente paso
El PO fusiona → PR 4 (nombres en los tests; cierra la #163) → #180 (Form Requests con tests).

---

## [2026-11-29] #071 — Refactor a inglés, 4 de 4: tests (#163)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- Variables, funciones auxiliares (`captureBook()`, `releaseBook()`, `bookOf()`, `startedSecondsAgo()`…) y constantes (`EXACT_TIME`, `ISBN_SHADOW`) de los tests en inglés. Las descripciones `it('...')`, los comentarios y los textos que se comprueban siguen en español.
- `bookOf()` usaba `$book` a la vez como parámetro y como resultado: ahora sus parámetros son `$workAttributes` y `$bookAttributes`.
- Con esto se cierra la #163: no queda código en español fuera de comentarios, descripciones de tests y textos de la interfaz. Los nombres de los ficheros de test (`CapturarLibroTest.php`…) se quedan como están, porque funcionan como descripción del área y aparecen en la documentación (`--filter=CapturarLibro`).

### Siguiente paso
El PO fusiona → #180: Form Requests con sus tests.

---

## [2026-11-29] #072 — Form Requests (#180)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- Seis Form Requests: `StoreBookRequest`, `UpdateBookRequest`, `ReleaseBookRequest` y `CaptureBookRequest` (sobre una base común, `BookRequest`), además de `UpdateProfileRequest` y `UpdateZoneRequest`, cada uno con su bolsa de errores.
- Las Actions ya no validan: reciben el array validado y se quedan con el dominio (poseedor, bloqueos, transacciones, avisos). Los controladores son más finos: `$request->book()` sustituye a buscar el libro y comprobar el poseedor a mano.
- `BookRequest` busca el libro y comprueba el poseedor **antes** de validar, así que un ZBID inexistente o un libro ajeno siguen dando 404 y no errores de validación.
- Reglas con contexto en `rulesFor()` (obra con ISBN, invitado), que se prueban sin petición. El email para reclamar entra en `CaptureBookRequest` (solo invitado que se lo queda).
- Tests nuevos, primero en rojo: reglas de cada Form Request, bolsas de errores, 404 antes de validar y dos reglas de arquitectura (sin `Validator` en las Actions, salvo Fortify). Suite: 475 tests.
- El panel lee las reglas de cada Action desde su Form Request (el PHPDoc dice «validado (XRequest)»).
- ADR-0019.

### Aprendido
- Al mover la validación delante del controlador, cambia el orden de todo lo que había en medio: el 404 por libro ajeno y el antispam de invitados. El primero había que conservarlo (va en `authorize()`). El segundo puede ir después sin perder nada.

### Siguiente paso
El PO fusiona → #167: prueba de los mapas en el navegador. Después, tanda 2 (#170, #171).

---

## [2026-11-29] #073 — Mapas en el navegador (#167)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

### Hecho
- **Pest Browser** (Playwright y Chromium) y cuatro tests en `tests/Browser/MapasTest.php`, en el grupo `navegador`:
  - liberar: el mapa arranca y la chincheta va donde se toca;
  - capturar con «Ciudad o pueblo»: el mapa pequeño pinta el círculo (el fallo de #164);
  - la ficha: chincheta si se liberó en un punto, círculo si solo se sabe la ciudad.
- Nada sale a internet: teselas en línea (una imagen transparente) y `Http::fake` para Nominatim, con `Http::preventStrayRequests()`.
- El grupo `navegador` queda fuera de la suite normal (`phpunit.xml`) y tiene su propio job en la CI, con caché de Chromium y las capturas de los fallos como artefacto.
- **El test pilló un fallo real en `master`:** desde la #178, los mapas de liberar, capturar y la ficha no arrancaban. El script de renombrado no tocó `...opciones` (excluía lo que va detrás de un punto) y `node --check` no lo ve, porque es un error de ejecución. Arreglado. Lo vi fallar con el fallo y pasar con el arreglo.
- En `composer.lock` solo entran los paquetes nuevos: se rehízo sobre el original para no actualizar nada más.

### Aprendido
- La acción de la retro funcionó a la primera: el fallo es justo del tipo de #164 (JS que no ejecuta ningún test). Un renombrado automático de JS necesita una prueba que lo ejecute, no solo `node --check`.
- En el contenedor de PHP no hay Node ni Chromium, así que hoy los tests de navegador se ejecutan en la CI o fuera de Docker.

### Siguiente paso
El PO fusiona → tanda 2: #170 (recorrido y km).

---

## [2026-11-29] #074 — Recorrido y kilómetros (#170)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 2**

### Hecho
- `TraceJourney` lee el viaje del diario sin guardar nada (ADR-0018). Devuelve un `Journey` con sus paradas (`JourneyStop`), la línea y los km.
- **Paradas:** liberaciones y capturas, en orden y numeradas (también las que no tienen sitio, como en la maqueta). Cada una lleva qué pasó, el sitio, si es punto o ciudad, la fecha en franja y el tramo desde la anterior con sitio. Nunca quién (ADR-0010).
- **PostGIS** (`JourneyGeometry`): la línea con `ST_MakeLine`, los km totales con `ST_Length` sobre `geography` y cada tramo con `ST_Distance` y `LAG()`. En línea recta y sobre el esferoide.
- **Casos:** sin liberar no hay viaje; con una parada, ni línea ni km; la captura sin sitio sale pero no suma; con una parada de solo la ciudad, los km son aproximados («≈»); con el libro en una estantería, acaba en la última parada conocida.
- Nueve tests contra PostGIS (cuatro en el grupo `critico`), primero en rojo. Comprobado con Barcelona → Girona → ? → Perpiñán: 84 + 80 km.

### Aprendido
- Con el plugin de navegador instalado, Pest deja el servidor de Playwright vivo y una tubería (`| tail`) se queda esperando. Hay que redirigir la salida a un fichero.

### Siguiente paso
El PO fusiona → #171: pestaña «Viaje» en la ficha.

---

## [2026-11-29] #075 — Pestaña «Viaje» (#171)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 2**

### Hecho
- **Dos pestañas, dos URLs:** `/b/{zbid}` (Ficha) y `/b/{zbid}/journey` (Viaje). Comparten vista (`$tab`), así que el mapa grande solo se carga al abrir el viaje. Es pública, como la ficha (CU-04), y acepta el ZBID escrito como sea.
- **Viaje:** «Su viaje*» con recorrido y paradas, el mapa y la leyenda. Debajo, «Paradas, en orden»: número, franja, qué pasó, dónde, el tramo («Salida», «≈ 84 km», «No suma») y quién (el `authorFor` del diario). Con los estados de la maqueta: sin viaje, una sola parada (chincheta y «acaba de empezar») y en manos de un lector.
- **Mapa (`journeyMap`):** paradas numeradas, línea recta entre las que tienen sitio, círculo para las de solo ciudad, aro dorado en la última y, para las sin sitio, una «?» sobre una curva punteada entre sus vecinas.
- **Ficha:** «Ver su viaje: ≈ 164 km, 4 paradas →» en «Dónde está*» y el número de capturas.
- Tests: ocho de la página (dos en `critico`, privacidad incluida) y uno de navegador que cuenta las paradas del mapa. Capturas de escritorio y móvil comparadas con la maqueta.

### Aprendido
- `fitBounds` con animación deja las líneas fuera de sitio si se dibujan antes de que acabe. Sin animación, se pintan bien a la primera.

### Siguiente paso
El PO fusiona → tanda 3: #172 (Libros cerca).

---

## [2026-11-29] #076 — Libros cerca (#172)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

### Hecho
- `FindNearbyBooks`: la última ubicación de cada libro (`DISTINCT ON`), solo de los liberados y solo si es un punto, dentro del radio con `ST_DWithin` sobre `geography`. Ordenados por `ST_Distance` al centro de la zona.
- Pantalla `/nearby` (`NearbyController`) y entrada en el menú, en escritorio y móvil:
  - lista numerada con título (enlace a la ficha), autor, sitio, franja y «≈ 0,9 km»;
  - mapa con el radio, el centro y los mismos números;
  - estados: sin zona («Elige por dónde te mueves»), apagada («Encender Mi zona», con el mismo formulario del interruptor) y sin libros («Liberar un libro», «Ampliar mi zona»).
- Tests: diez de la página (cuatro en `critico`: sesión, solo liberados, orden y privacidad) y uno de navegador. Capturas comparadas con la maqueta.
- La zona no guarda nombre, así que la etiqueta dice «Mi zona · 2,5 km» en lugar de «Mi zona: Plaça del Sol · 2,5 km».

### Aprendido
- Para la #173 («sin especificar por tu zona») hoy no hay datos: liberar y «ya lo he dejado» siempre piden un punto exacto, así que ningún libro liberado tiene solo la ciudad. Lo hablo con el PO antes de empezarla.

### Siguiente paso
El PO fusiona → decidir qué hacemos con la #173 → #34 (demo de Barcelona).

---

## [2026-11-29] #077 — Demo de Barcelona (#34)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

### Hecho
- `php artisan zbooks:demo` (`make demo`), separado de `db:seed` y rechazado en producción. Ejecuta `DemoSeeder` dentro de una transacción.
- **Personas ficticias:** `demo_ana`, `demo_marcos`, `demo_lucia` y `demo_jordi`, con emails `@demo.zbooks.test` (dominio reservado) y la contraseña `demo-zbooks`. Ana tiene la zona en la plaça del Sol (Gràcia, 2,5 km).
- **Nueve libros reales** (título y autor, sin ISBN ni portada para no inventar datos ni salir a internet) con viajes inventados por sitios reales:
  - cinco liberados por Gràcia, que llenan «Libros cerca»;
  - el de la maqueta, de la Ciutadella a Perpiñán pasando por Girona y una parada sin sitio;
  - uno en la estantería de Ana;
  - uno en manos de un lector, en Tarragona;
  - uno sin liberar.
- Fechas de hace 1 a 100 días: las recientes salen con franja y las de más de 30 días, solo con la fecha.
- **Se puede repetir:** borra la demo anterior por el dominio del email, en el orden de las claves foráneas, y la rehace. Lo demás no se toca: las obras solo se borran si nadie más las usa.
- Cinco tests (el de producción, en `critico`).
- **Fuera:** las zonas ZBZ de la issue, que no existen en el modelo del MVP.

### Siguiente paso
El PO fusiona → cierre de la v0.5.0 (CHANGELOG `0.5.0`, versión, retro y hito).

---

## [2026-11-29] #078 — Falta `ext-sockets` en Docker (#189)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

### Hecho
- El PO vio fallar `make post-pull` en `composer install`: `pestphp/pest-plugin-browser` (#184) exige `ext-sockets`, y la imagen de Docker no la tiene. Añadida a `docker/php/Dockerfile` y a `PHP_EXTENSIONS` de la CI.
- Test nuevo (`ExtensionesPhpTest`): cada `ext-*` de `composer.json` y `composer.lock` tiene que estar en la imagen y en la CI, salvo las que trae PHP de serie. Lo vi fallar sin el arreglo.

### Aprendido
- La CI y mi entorno traían la extensión sin pedirla, así que ninguno de los dos podía ver el fallo. Al añadir una dependencia, hay que mirar sus `ext-*`, y ahora lo hace el test.

### Siguiente paso
El PO fusiona y ejecuta `make post-pull`: reconstruye la imagen porque cambia `docker/`. Después, cierre de la v0.5.0.

---

## [2026-11-29] #079 — Demo más completa (#191)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

### Hecho
- A petición del PO, la demo pasa de servir para enseñar la maqueta a servir para probar a mano. Datos fijos, sin azar:
  - **50 sitios reales** (`DemoPlaces`): Gràcia, Eixample, Ciutat Vella, Sants, Sarrià, Poblenou y Horta, y para los viajes largos Girona, Sabadell, Madrid, València, Perpiñán o París.
  - **10 personas y 48 libros** (`DemoBooks`): 20 liberados dentro de la zona de Ana (unos justo dentro del radio), 11 por el resto de la ciudad, 12 viajes y 5 sin liberar.
  - **Variantes del viaje:** km cortos (3 km por el Eixample), Madrid y València (805 km), París (≈ 841 km), tres paradas sin sitio seguidas, una al principio y otra al final, solo ciudad seguidas (en manos de un lector), uno que vuelve a su banco de salida, uno en una estantería y capturas de invitados.
  - **Variantes de «Libros cerca»:** Ana (2,5 km, 23 libros), Carla (500 m, 5), Jordi (10 km, 34), Pau (Poblenou, 3), Marcos (apagada) y Lucía (sin zona).
- El estado de cada libro sale del último paso: liberado, en la estantería de quien lo capturó o, si fue un invitado, en manos de un lector. Así no se puede escribir uno incoherente.
- `zbooks:demo` termina con una guía: qué enseña cada persona.
- Tests: siete en total (la guía de «Libros cerca», las variantes del viaje, repetirlo, no tocar datos de verdad y producción).

### Siguiente paso
El PO fusiona → cierre de la v0.5.0.

---

## [2026-11-30] #080 — Plantilla «Propuesta» (#193)
**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

### Hecho
- Idea del PO: una vía más sencilla para mejoras espontáneas, como un refactor suyo o la aportación de un colega de profesión. Plantilla `4-propuesta.yml` con cuatro campos (qué y por qué, dónde, si cambia el comportamiento y cómo se comprueba), con la etiqueta `tipo: mejora` y sin hito.
- `CONTRIBUTING.md`, sección 8: primero la propuesta y el visto bueno; después una PR pequeña (fork desde fuera) que pase la CI. La propuesta es un filtro, no un atajo: se mantiene la pregunta del MVP, y un refactor puro vale si deja el código más fácil de mantener.
- Se estrena con el refactor que salió en otra sesión del PO, antes de la release v0.5.0.

### Siguiente paso
El PO fusiona → propuesta del refactor → cierre de la v0.5.0.

---

## [2026-11-30] #081 — Cierre de la v0.5.0 y retro de la iteración 4 (#196)
**Iteración:** 4 (v0.5.0)  ·  **Cierre**

### Hecho
- **El MVP funciona entero:** registrar, obtener el ZBID, liberar, capturar y ver el viaje en un mapa con sus km, más «Libros cerca» y una demo de Barcelona para probarlo.
- CHANGELOG `[0.5.0] - 2026-11-30`, versión `0.5.0`, README, lecciones nuevas en Aprendizajes (y la pregunta 11 del refinamiento) y una regla nueva en `CLAUDE.md` (JavaScript y mapas).
- La #195 (lecturas y flujos en Actions) queda revisada y como primera tarea de la v0.6.0. La #173 pasó a Post-MVP.

### Retro de la iteración 4
Propuesta de Claude; el PO está de acuerdo.

1. **¿Funcionaron las acciones de la retro anterior?** Sí, las tres.
   - **Autonomía tras el refinamiento:** doce PRs historia a historia, parando en cada una. Solo hubo que parar para una decisión (#173).
   - **La conversación en las PRs:** comentarios del PO respondidos en su hilo.
   - **Prueba de los mapas en el navegador (#167):** cazó a la primera un fallo real que ya estaba en `master`.
2. **¿Qué decisiones cambiamos después?**
   - La #173 salió del MVP porque no había datos de los que sacarla. Se habría visto preguntando «¿de dónde sale este dato hoy?» (pregunta 11 nueva).
   - La demo se amplió porque se quedaba corta para probar a mano (#191).
3. **¿Qué fallos llegaron al PO?**
   - La ruta `zbid.search` (91 tests rojos en la CI), el ancla de avisos y los mapas rotos, los tres por el script de renombrado de la #163. `vite build` y `node --check` no ejecutan el código.
   - La falta de `ext-sockets` en Docker (#189): la CI y el entorno de Claude la traían sin pedirla.
4. **¿El ritmo es sostenible?** Muchas PRs en un día otra vez, pero pequeñas, con tests en local desde que Claude tiene PHP 8.4 y con «Dónde mirar con calma» en todas.
5. **¿Estamos más cerca de la frase?** La frase ya funciona. Para que alguien lo use de verdad faltan producción (v1.0.0) y algo de administración.
6. **¿Qué sobraba o faltaba?**
   - Faltaban un entorno con PHP 8.4 para Claude (resuelto) y una vía para propuestas espontáneas (plantilla «Propuesta», #193).
   - Falta afinar la CI (#179, Post-MVP).

### Decisiones (acciones para la v0.6.0)
- **Renombrados con prueba:** un cambio automático en JS o en vistas se comprueba ejecutándolo (tests de navegador o en pantalla). Ya está en `CLAUDE.md`.
- **Pregunta 11 en el refinamiento:** «¿de dónde sale hoy cada dato que va a enseñar una pantalla?».
- **La #195 primero,** antes de cualquier funcionalidad nueva de la v0.6.0.

### Siguiente paso
Etiqueta `v0.5.0` y release (PO) → cerrar la épica #22 y el hito, `0.6.0-dev` → refinamiento de la v0.6.0 en un chat nuevo, empezando por la #195.

---

## [2026-11-30] #082 — Capas: ADR-0020, test de arquitectura y closures (#195, 1 de 4)
**Iteración:** 5 (v0.6.0)  ·  **Primera tarea**

### Hecho
- **ADR-0020:** controladores finos, Actions para los casos de uso, `app/Books` como vocabulario del dominio (las Actions lo usan, nunca al revés), sin capa `Services` y las lecturas a una Action solo si su consulta tiene lógica o la usará la API. Recoge la revisión del PO en la issue.
- **Test de arquitectura** (`tests/Arch`): `app/Books` sin `App\Actions` y controladores sin `Notification`, `Mail`, `ClaimLinks` ni `DB`. Tres excepciones nombradas (`BookController` y `ClaimController` con `ClaimLinks`, `HealthController` con `DB`) que se quitan en las PRs 3 y 4.
- **La closure de `/zbid`** pasa a `ZbidSearchController`, tal cual: mismo comportamiento y mismos tests. El route binding del ZBID es de la PR 2.
- **Tras la revisión del PO:** fuera el test de las closures de `routes/`. Basta con cuidarlo en la revisión, como «sin consultas en el controlador»: las reglas del ADR se aplican con criterio, no todo se blinda con tests.
- `CLAUDE.md` enlaza el ADR; CHANGELOG (`Unreleased`).

### Aprendido
- Empecé con una Action `SearchZbid` para la closure, antes de releer la revisión de la issue, que decide un route binding. La descarté sin llegar a subirla. Antes de programar una propuesta aprobada, releer sus comentarios.
- En esta sesión no hubo PHP 8.4 ni Docker, y `composer install` no pudo descargar las dependencias: **los tests, Pint y Larastan no se ejecutaron en local**, solo `php -l`. Lo dice la PR y queda para la CI.

### Siguiente paso
El PO revisa y fusiona → PR 2: route binding del ZBID y lecturas con lógica de `BookController` (`index`, `page`, `caught`).

---

## [2026-11-30] #083 — Las capas, directriz y no norma (#199)
**Iteración:** 5 (v0.6.0)

### Hecho
- **Revisión de la #198 con el PO:** íbamos demasiado a lo estricto. Hacer las cosas por Actions es un criterio, no una norma: se entienden excepciones por criterio propio, y no todo se blinda con tests (el de las closures de `routes/` ya salió en la #198).
- **`CLAUDE.md`:** «Estructura» como directriz (Action cuando la lógica tiene peso o la usará la API; `app/Books` es vocabulario; sin `Services`; si algo no encaja, se explica en la PR). Los tests en local pasan a recomendados: siempre `format`, `lint` y `analyse`; la CI manda.
- **ADR-0020 retirado** (estado nuevo `Retirado` en el índice) y fuera las tres reglas de arquitectura con excepciones. Se queda «`app/Books` no usa Actions», que no necesita ninguna.
- **`CONTRIBUTING.md`:** un refactor grande en varias PRs con `Part of #nº` y una lista «Seguimiento» en la issue (#195 la estrena).
- #195: PR 1 marcada; las PRs 2–4 siguen la directriz, y la 4 solo si aporta.

### Aprendido
- Una regla que necesita excepciones apuntadas desde el primer día es una directriz. Se escribe como tal y se cuida en la revisión.

### Siguiente paso
El PO fusiona → refinamiento de la v0.6.0 con `0.6.0-dev` → PR 2 de la #195.

---

## [2026-11-30] #084 — ZBID en la ruta y lecturas en Actions (#195, PR 2)
**Iteración:** 5 (v0.6.0)

### Hecho
- **Route binding de `{zbid}`** (`AppServiceProvider`): busca el ejemplar del código escrito como sea, con su obra, o 404. Sustituye a `BookController::find()` y a la búsqueda de `BookRequest::book()`.
- **Middleware `CanonicalZbid`**, solo en la ficha y su viaje: redirige (301) a la forma con guion, como hacía `page()`. El PO prefirió el middleware a redirigir desde el binding: queda más limpio.
- **Actions de lectura:** `ShowShelf` (Mis libros), `ShowBook` (ficha y viaje, con `TraceJourney`) y `FindCaughtEntry` (la confirmación de captura). `edit`, `label`, `releaseForm` y `catchForm` se quedan en el controlador: con el binding son autorizar y pintar.
- **Cambio visible:** el QR (`/c/`) de un ejemplar borrado da 404 directamente; antes redirigía a la ficha, que daba 404.
- Tests nuevos: `ZbidEnLaRutaTest` y `LecturasLibroTest`.

### Aprendido
- Montar en esta sesión un entorno con PHP 8.4 (Docker, imagen con el certificado del proxy, `redis` desde git, Composer desde git y PHPStan a mano en la caché) costó más que la PR. Los tests de esta rama **no se han ejecutado aquí**: los pasa el PO en su entorno, con Claude Code en su terminal.

### Siguiente paso
El PO pasa la suite mínima en local (los dos ficheros nuevos, las páginas de libros, `tests/Feature/Requests`, `critico` y `tests/Arch`) → se abre la PR → PR 3.

---

## [2026-11-30] #085 — Claude en la terminal: Boost, permisos, hook de inicio y navegador en local (#202)
**Iteración:** 5 (v0.6.0)

### Hecho
- **Con el PO:** la terminal es la mejor herramienta para programar, porque Claude usa el Docker del PO y el «primero el test» se cumple de verdad. La app de escritorio queda para pensar (refinamiento, maquetas, revisiones). Escrito en la guía del desarrollador (sección 5), con «una sesión por copia del repo» y el modelo según la tarea.
- **Laravel Boost** (`require --dev`) con el servidor MCP en Docker (`.mcp.json`); el plugin de Claude Code, que busca `php` en el PC, queda desactivado en el proyecto. No se ha ejecutado `boost:install`, porque reescribiría `CLAUDE.md` con sus guías.
- **`.claude/settings.json`** compartido: `make test`, `lint`, `analyse`, `check`, `navegador` y las herramientas de lectura de Boost sin preguntar; el hook de inicio y la barra de estado.
- **Hook de inicio** (`scripts/claude-session-start.sh`): rama, cambios, PR abierta, entorno y la última entrada del diario en el contexto de Claude al empezar.
- **Barra de estado** (`scripts/claude-statusline.sh`): modelo · rama · PR abierta · entorno.
- **`/code-review medium` antes de abrir cada PR**, en `CLAUDE.md`.
- **Tests de navegador en local (`make navegador`):** Node y las dependencias de Chromium en la imagen, Chromium en el volumen `playwright`. Los tests fuerzan los assets compilados (`Vite::useHotFile`): con `make front` en marcha, `public/hot` apuntaba a `localhost:5173` y los mapas no cargaban.
- Pasada la suite mínima de la PR 2 de la #195 (#201) en local: todo en verde. El hook de pre-push no era el del repo (`core.hooksPath` vacío; uno viejo lanzaba `make check`): activado con `make hooks`.

- **Tras `/code-review medium`** (la regla nueva, estrenada aquí): fuera los permisos con comodín (`make test *` dejaba colar comandos en el host a través de `c="…"`); la barra repetía el número de la PR y decía «sin PR abierta» si GitHub no respondía; la versión de Playwright de la imagen sale de `package-lock.json`; scripts con nombres en inglés y `.claude/settings.local.json` en `.gitignore`. Descartado: el plugin de Boost sí queda desactivado (`claude mcp list`).

### Aprendido
- **`make test` sin filtros fallaba en local** desde la #167: Pest Browser arranca Playwright con `node` en cada ejecución, aunque el grupo `navegador` esté excluido, y el contenedor no tenía Node. Con ficheros concretos no se notaba.
- Boost 2 trae menos herramientas que la 1 (sin `list-routes` ni `tinker`). Los nombres de los permisos se sacaron del propio servidor (`tools/list`), no de memoria.
- Abrí el commit de esta rama con la #201 todavía abierta, porque el comando no se paró al ver la PR. El hook de inicio la enseña ahora desde el principio.

### Siguiente paso
El PO revisa y fusiona → reinicia Claude Code (Boost, hook y barra) y `make build` si no lo hace `post-pull` → PR 3 de la #195.

---

## [2026-11-30] #086 — El enlace de reclamación, dentro de la captura (#195, PR 3)
**Iteración:** 5 (v0.6.0)

### Hecho
- **`CaptureBook` envía el enlace para reclamar** la captura (#132), en su transacción, si un invitado se lo queda y deja su email. La API lo tendrá sin repetirlo. El controlador sabe si se envió por el token de la entrada (`claim_token_hash`), sin repetir la regla.
- **El antispam de los invitados, en la capa HTTP:** `GuestCaptureGuard` pasa de `app/Books` a `App\Http\Antispam` (lee la petición, no es vocabulario del dominio) y lo llama `CaptureBookRequest::passedValidation()`, en el mismo momento que antes: después de validar. No va en `App\Http\Requests` porque el test de arquitectura exige que todo ahí sea un FormRequest.
- **`BookController::capture`** queda en recibir, llamar y redirigir.
- Tests nuevos en `ReclamarCapturaTest`: la Action, llamada directamente, envía el enlace al invitado que se lo queda, y a nadie más. Diagrama 04 y ADR-0019 al día.
- **Repaso de la PR 4:** los demás controladores ya siguen la directriz (reciben, llaman a una Action o a una lectura sencilla, devuelven). Solo un comentario desfasado en `ZbidSearchController`, corregido aquí. **Propuesta: no hacer la PR 4 y cerrar la #195 con esta.**

### Aprendido
- `make test c="--filter=A|B"` rompe: el `$(c)` del Makefile va sin comillas y la shell lee el `|` como una tubería (lo avisó `/code-review` en la #203). Se esquiva con `c="'--filter=A|B'"`.

### Siguiente paso
El PO revisa y fusiona → decide si la #195 se cierra sin la PR 4 → refinamiento de la v0.6.0.

---

## [2026-11-30] #087 — `$(c)` sin comillas en el Makefile y cierre de la #195 (#206)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#206:** `c="…"` se parte en argumentos con `xargs`, que entiende las comillas como la terminal pero no interpreta `|`, `;` ni `*`. Make guarda `c`, `s`, `destino`, `desde` y `ver` tal cual (`override c := $(value c)`), porque si no expande un `$(shell …)` del valor y lo ejecuta en el PC (comprobado). Una comilla sin cerrar para con error y el eco enseña los argumentos tal como llegan.
- **Probado a mano:** comillas con espacios, `--filter=A|B`, el apaño antiguo `c="'…'"`, inyecciones con `;`, `$( )`, backticks y `$(shell …)` en `c` y en `s`, comodines, `--version`, `c` vacío y el código de salida. Y **todos los destinos del Makefile** (`help`, `hooks`, `build`, `up`, `assets`, `queue-restart`, `lint`, `format`, `analyse`, `insights`, `migrate`, `post-pull ver=1`, `descargar-docs`, `demo`, `check`, `navegador`, `panel`, `psql`, `shell`, `front`, `restart` y `setup`) en verde, salvo `fresh`, que no se lanzó porque borra los datos de desarrollo, y `analisis`, que necesita Node y pandoc en el PC (no tiene que ver con esto).
- **#195 cerrada sin la PR 4** (decisión del PO): los demás controladores ya siguen la directriz. La #204 (PR 3) fusionada con la CI en verde.
- **Issues de la revisión de la #204:** #205 (el límite de capturas de invitados gasta el intento aunque la captura falle; Post-MVP) y esta #206.

### Problemas / bloqueos
- Volver a permitir `Bash(make test *)` en `.claude/settings.json` lo bloqueó el control de permisos de Claude Code: Claude no amplía sus propios permisos. Si el PO lo quiere, lo añade él; con este arreglo `c` ya no puede ejecutar nada en el PC.

### Aprendido
- El primer arreglo (`set -f` y `$$c` sin comillas) rompía las comillas dentro de `c`; lo vio `/code-review`.
- El `printf` de uutils responde a `--version` aunque no sea su primer argumento: `xargs printf` se tragaba `c="--version"`. Se usa el `printf` integrado de `sh`.

### Siguiente paso
El PO fusiona → **arranque de la v0.6.0 en un chat nuevo**: `0.6.0-dev` en `config/app.php` y refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con la pregunta 11 y maquetas antes de programar.

---

## [2026-11-30] #088 — Preparar el refinamiento de la v0.6.0 (#208)
**Iteración:** 5 (v0.6.0)  ·  **Inicio**

### Hecho
- **Última revisión antes del refinamiento:**
  - versión `0.6.0-dev`: el CHANGELOG ya tenía cambios de la v0.6.0 en `Unreleased`;
  - README al día: la #195 ya está cerrada;
  - cambios pendientes del análisis: fuera la lista «sin especificar» (#173, Post-MVP) y dentro «Libros cerca» como quedó, Form Requests y capas como directriz, tests de navegador y la demo;
  - épica #23 con las referencias al análisis v1.6.
- Hito v0.5.0 y épica #22 cerrados, release v0.5.0 publicada. Sin PRs abiertas.
- **Sigue pendiente:** `master` no tiene protección de rama (la API responde 404). Se activa en GitHub, Settings → Branches.

### Mini-retro del arranque de la v0.6.0 (#195, #202, #206)
Lo que vino después de la release, en otras sesiones del PO.

1. **¿Funcionaron las acciones de la retro de la v0.5.0?** La #195 fue primero, como se acordó, y se cerró en tres PRs (la cuarta no hacía falta). Los renombrados con prueba no se han vuelto a necesitar.
2. **¿Qué cambiamos después de construirlo?** El ADR-0020 salió demasiado estricto, con tests llenos de excepciones, y se retiró: las capas son una directriz que se cuida en la revisión (#199).
3. **¿Qué fallos llegaron al PO?** `make test` sin filtros fallaba en local desde la #167 (Pest Browser necesita Node en la imagen), y la variable `c` del `Makefile` podía ejecutar comandos en el PC (#206). El segundo lo cazó `/code-review` antes de que hiciera daño.
4. **¿El ritmo es sostenible?** Montar entornos en cada sesión de la app costaba más que las PRs. Con Claude Code en la terminal del PO, usando su Docker, se resuelve (#202).
5. **¿Qué sobra o falta?** Ahora hay `/code-review` antes de cada PR, hook de inicio y barra de estado. Falta la protección de `master`.

**Acciones:** las cuatro lecciones nuevas de Aprendizajes (directriz, releer la revisión, `/code-review` y programar en la terminal). Para el refinamiento, la pregunta 11.

### Siguiente paso
El PO fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas, la nota del refinamiento y maquetas antes de programar.

---

## [2026-11-30] #089 — Xdebug en el entorno de desarrollo (#210)
**Iteración:** 5 (v0.6.0)

### Hecho
- **Xdebug 3.5 en la imagen, apagado:** `docker/php/xdebug.ini` con `xdebug.mode = off`, `start_with_request = trigger` y el puerto 9003 en `host.docker.internal` (en Linux, `extra_hosts: host-gateway` en `app`). La variable `XDEBUG_MODE` del servicio `app` (por defecto `off`) manda sobre el ini, así que se enciende sin reconstruir la imagen.
- **`make xdebug`** recrea `app` con `XDEBUG_MODE=debug` hasta el próximo `make up`; **`make xdebug-test c="…"`** lanza Pest con Xdebug y el disparador, sin tocar el contenedor. La cola queda fuera: el disparador de una página no llega al job, y la guía explica cómo lanzar un worker a mano.
- **Guía:** sección «Depurar con Xdebug (VS Code)» con el `launch.json` (`.vscode` no va al repo), las páginas, los tests, los jobs y qué mirar si VS Code no se para (cortafuegos incluido).
- **Revisión del PO:** en vez del parámetro en cada enlace, la extensión *Xdebug Helper* o `?XDEBUG_SESSION_START=1` una vez (deja la cookie; `?XDEBUG_TRIGGER=1` no). La guía avisa de que `make up` lo apaga: le pasó al PO al probarlo. El aviso de «encendido» estuvo en la barra de estado de Claude Code, pero el PO lo prefiere en su prompt de bash (fuera del repo); `make status` (#212) también lo dirá.
- **Probado** con un listener DBGp en el puerto 9003 en lugar de VS Code: una página con `?XDEBUG_TRIGGER=1` conecta y sin él no; `make xdebug-test` conecta desde Pest; el worker a mano conecta; `make up` lo deja en `off` y el grupo `critico` tarda lo mismo (6 s).

### Aprendido
- Con `start_with_request = trigger`, un proceso de CLI largo (el worker) solo mira `XDEBUG_TRIGGER` al arrancar: el disparador de la petición que encola un job no viaja con él.

### Siguiente paso
El PO lo prueba con VS Code y fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas y maquetas antes de programar.

---

## [2026-11-30] #090 — `make status` (#212)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#211 fusionada** (Xdebug, #210).
- **`make status`** (`scripts/status.sh`): una línea por cosa con ✓ (bien), ✗ (hay que hacer algo, con el comando entre paréntesis) o · (apagado sin problema). Contenedores con estado, salud y puertos; web y Mailpit (responden); Vite; Xdebug (🐛 encendido); base de datos (conecta y migraciones pendientes, comparando `database/migrations` con la tabla `migrations`); cola (worker, jobs en espera en Redis y fallidos); rama, cambios y ↑/↓ frente a `origin` según el último fetch; hook de pre-push; assets (si `resources/` es más nuevo que el build) y Chromium. Tarda menos de un segundo y no sale a internet. Idea del PO durante la revisión de la #211; nombre en inglés a petición suya.
- **Probado a mano:** todo en verde; Xdebug encendido y apagado; migración falsa pendiente; job fallido insertado; dos jobs en espera con el worker parado; assets viejos; hook desactivado; entorno parado (`docker compose stop`) y tras `make down`; Docker que no responde; salida sin terminal (sin colores).
- **`/code-review`:** base de datos sin tabla `migrations` (decía «no conecta»; ahora «sin migrar»), fallidos desconocidos sin pista falsa, Xdebug fijado en `.env` (`make up` no lo apaga), vistas Blade en la comprobación de assets (Tailwind lee las clases de ahí), `FETCH_HEAD` en worktrees y sin fetch, y `.env` con comentarios o CRLF. Todo probado.
- **Revisión del PO (en el chat, antes de fusionar):**
  - `make xdebug-off`: apagar Xdebug ya no depende de que `make up` lo haga de paso. `make status` lo sugiere cuando está encendido.
  - **`/code-review` de esto:** `make xdebug` y `xdebug-off` reinician nginx (guarda la IP de app al arrancar: si cambiara, 502) y `xdebug-off` no arranca el entorno si está parado. En `make status`: jobs en espera «?» si Redis no responde, fallidos desconocidos sin ✗, «sin rama remota» en vez de un «·» colgando y assets viejos sin ✗ con Vite en marcha. Todo probado.
  - **Se valida en local antes de subir** (`CLAUDE.md` y guía): Claude para con un resumen y espera el visto bueno antes de la review, el push y la PR. La regla anterior era de cuando el PO trabajaba con la app de escritorio; en la terminal ve los cambios en su PC y se debate en el chat sin llenar GitHub.
- **Fuera del repo:** el 🐛 de Xdebug también sale en el prompt de bash del PO (`prompt_callback` de bash-git-prompt en su `~/.bashrc`).

### Problemas / bloqueos
- shellcheck no está en el PC y Claude Code no dejó bajar su imagen de Docker: el script no ha pasado por él.

### Siguiente paso
El PO fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas y maquetas antes de programar.

---

## [2026-11-30] #091 — `make front` cambiaba `package-lock.json` (#214)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#213 fusionada** (`make status`, `make xdebug-off` y validar en local antes de subir).
- **#214:** `package.json` no tenía `name` y el `npm install` de `make front` usaba el de la carpeta del contenedor (`/var/www/html`): `package-lock.json` pasaba de `"name": "zbooks"` a `"html"` en cada arranque. Con `"name": "zbooks"` en `package.json`, el lock lo apunta una vez en su raíz (va en este commit) y ya no cambia.
- **Probado:** `make front` dos veces seguidas (la segunda no toca el lock) y `make assets` (`npm ci`) tampoco.
- **Sin `/code-review`, por decisión del PO:** dos líneas sin lógica. La CI completa sí, porque toca `package-lock.json` (de ahí sale la versión de Playwright de la imagen).
- **#215 (Post-MVP):** CI corta para cambios menores y hotfixes, idea del PO. Los ficheros de texto (`.md`, `.txt`…) se saltarían los tests siempre, y una rama de hotfix que solo pueden subir los mantenedores, también, con la CI completa al fusionar.

### Siguiente paso
El PO fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas y maquetas antes de programar.

---

## [2026-11-30] #092 — Refinamiento de la v0.6.0 (#219)
**Iteración:** 5 (v0.6.0)

### Hecho
- **Refinamiento** de la épica #23 con las once preguntas, en el chat: [nota](notas/2026-11-30-refinamiento-v0.6.0.md).
- **Historias:** panel Filament (#220), reseñar un ejemplar (#221), media de la obra (#222), reportes y ocultado automático (#223), retirar (#224), perdido a los 12 meses (#225) e imagen en la reseña (#226). Maquetas (#227) aprobadas en el lienzo y exportadas a `docs/diseno/v0.6.0`: retirar se deshace liberándolo desde «Retirados»; sin ocultar libros desde el panel.
- **ADR-0021:** reportes con ocultado automático al llegar a un umbral configurable en el panel.
- **Post-MVP:** imágenes en el diario (#217) y borrar la cuenta (#218).
- **Decisiones del PO** que cambian el análisis: reseñas por ejemplar firmadas «un lector», solo mientras está en tu estantería; «reportar» en vez de «denunciar»; retirado y perdido entran ya.

### Aprendido
- Colgar algo de un ejemplar con nombre de usuario revela quién tuvo el libro: la privacidad del ciclo (ADR-0010) hay que repasarla en cada dato nuevo que se enseñe junto al libro.

### Siguiente paso
El PO fusiona → en la terminal, historia a historia desde el panel (#220).

---

## [2026-11-30] #093 — Panel de administración con Filament (#220)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#228 y #229 fusionadas** (refinamiento y maquetas de la v0.6.0).
- **Filament 5 en `/admin`**, no la 3 del ADR-0002: es la que funciona con Laravel 13 y Livewire 4 (actualización en el ADR). Sin login propio: se entra con la cuenta de la web y `User::canAccessPanel()` deja pasar a moderadores y admins; el resto, 403. En español con el mismo `SetWebLocale` que la web.
- **Usuarios:** lista con búsqueda y filtro por rol, y detalle en lectura; la zona solo la ve el admin (`UserPolicy::viewZone`). **Roles:** solo el admin, y nunca los suyos, para no quitarse el de admin sin querer. Ni crear ni borrar cuentas.
- **Libros:** lista con filtro por estado y detalle, solo lectura.
- **Configuración** con `spatie/laravel-settings` (decisión del PO frente a una tabla propia): `ModerationSettings::$report_threshold`, 3 por defecto desde `database/settings`, en una página solo del admin (entero de 1 a 100).
- **Autorización estricta** de Filament: si a una Policy le falta un método, falla en vez de dejar pasar.
- **`/code-review medium`:** 404 también con un id que no cabe en un bigint, un usuario no se queda sin roles, el panel pide el email verificado, «—» cuando un libro no tiene quien lo registró o lo tiene, y `composer.json` con su formato (el `require` había pasado las tildes a `\u00e1`).
- **Dependencias:** con `-W`, Livewire pasa a 4.4.10 y Symfony a 8.2. Sin `-W` quedaba Symfony a medias (unos paquetes en 8.1 y otros en 8.2).

### Aprendido
- Con PostgreSQL, una ruta de Filament con `{record}` que no es un número (`/admin/users/create` cuando no hay página de crear) da un 500: el bigint no se compara con texto. `HasNumericRecordKey` devuelve 404.
- El generador `make:filament-settings-page` del plugin falla en esta versión (Nette: nombre de clase vacío): la página se escribe a mano.

### Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, reseñar un ejemplar (#221).

---

## [2026-11-30] #094 — Reseñar un ejemplar (#221)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#231 fusionada** (panel de administración con Filament).
- **Reseñas por ejemplar:** tabla `reviews` (`UNIQUE(book_id, user_id)`, `CHECK` de 1 a 5, soft delete), `ReviewBook` (bloquea el libro y comprueba que sigue en tu estantería y que no lo has reseñado, aunque sea con una reseña borrada), `ReviewPolicy` (corregir 5 minutos y borrar cuando quiera, aunque ya no tenga el libro) y `ReviewController` en `/b/{zbid}/review`, sin id: cada persona tiene como mucho una por ejemplar.
- **Ficha:** sección «Reseñas de este ejemplar» entre «Dónde está» y el diario, según las maquetas. El formulario, solo para quien lo tiene y aún no lo ha reseñado. Firmadas «Un lector» con el mes (ADR-0010); el autor ve «Tú», «ahora mismo» o «hace 3 min» y «Editar · quedan N min». Corregir, en una página aparte con los mismos campos; borrar, con una confirmación en la propia reseña (Alpine) que avisa de que no se podrá volver a reseñar ese ejemplar. Primero fue una página aparte, pero el PO la vio excesiva para un «¿seguro?» (sin maqueta: capturas validadas en el chat).
- **Estrellas sin JavaScript:** radios en orden y CSS con `:has()` (`.star-rating`) para pintar la elegida y las de su izquierda. Test de navegador nuevo (`ResenaTest`) que las elige y publica.
- **Que la borrada siga contando como reseñada** no estaba escrito en el refinamiento: lo propuse al programarlo y el PO lo confirma, porque si no, borrar y reescribir se salta los 5 minutos de corrección.
- **Diagrama 06 (ER):** las reseñas cuelgan del ejemplar, no de la obra.
- **Fuera de esta historia:** la media de la obra (#222), la foto (#226), reportar (#223) y «borrada por un moderador» (llega con la moderación).

### Aprendido
- El layout pinta cualquier `session('status')` que no esté en su lista: un estado nuevo hay que añadirlo ahí o sale su clave (`review-published`) en una banda arriba. Solo se vio en la captura del navegador.

### Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, la media de la obra (#222).

---

## [2026-12-01] #095 — Valoración media de la obra (#222)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#233 fusionada** (reseñar un ejemplar). Antes, rescate del trabajo de reseñas: estaba sin commit, guardado en un stash y aplicado sobre `tmp/demo-ngrok` con conflictos. Se aplicó limpio en su rama.
- **Media de la obra:** `RateWork` (Action) calcula en una consulta la media, el número de reseñas y de cuántos ejemplares salen, con las de todos los ejemplares de la obra; `WorkRating` (`app/Books`) la formatea con un decimal («4,0» también) y redondea las estrellas. Las borradas no cuentan por el soft delete; las ocultas, cuando lleguen los reportes (#223).
- **Ficha:** la media va dentro de «Reseñas de este ejemplar», bajo el título, como en las maquetas. La sección sale siempre: sin reseñas, «Aún no hay reseñas de esta obra»; si la obra tiene pero este ejemplar no, «Este ejemplar aún no tiene reseñas» (esto no estaba en la maqueta).
- **`/code-review medium`:** el lector de pantalla oye la media («4,3 de 5»), no las estrellas redondeadas; respaldo si `Number::format` falla; la pestaña «Viaje» ya no carga reseñas ni calcula la media; y las reseñas de un ejemplar borrado no cuentan, con su test.
- **Issue #235** (Post-MVP): página de la obra con sus reseñas y dónde circulan sus ejemplares. Lo recogía RF-24 y se recortó en el refinamiento.

### Siguiente paso
Cuando se fusione la PR de la #222, reportar contenido (#223).

---

## [2026-12-01] #096 — Ficha pública sin ZBID (#230)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#236 fusionada** (media de la obra). El PO reordenó la iteración: #230 → #205 → #223 → #224 → #225 → #226.
- **`public_id`** en `books`: ULID con `HasUlids` (solo esa columna; la clave sigue siendo el id), rellenado para los existentes en la migración.
- **Ficha pública** (`PublicBookController`, rutas `books.public.show` y `books.public.journey` en `/books/{public_id}`): la misma vista con `$actionable = false`. Sin ticket del ZBID, sin el código en la cabecera del diario, sin acciones (tampoco corregir o borrar tu reseña) y con «¿Lo tienes en la mano?» (columna de la tapa en escritorio, al final en móvil). Sus pestañas y «Ver su viaje» se quedan en la pública. Mismo límite que el buscador.
- **«Libros cerca»** enlaza a la ficha pública. Lo del dueño (Mis libros, avisos, reclamar) sigue en la vista por ZBID.
- **`/code-review medium`:** la ficha pública tiene su propio contador de intentos (`Book::PUBLIC_PAGE_LIMITER`, mismo límite de 30/min): todas las rutas con `throttle:30,1` compartían uno, y curiosear desde «Libros cerca» gastaba los del buscador y de registrar. Los textos del poseedor ya no dicen que la nota y la ficha solo las ve «quien tenga el código».
- **ADR-0022** y diagrama 06 (ER). Tests nuevos en `FichaPublicaTest`; los de «no se filtra el ZBID», al grupo `critico`.

### Aprendido
- Un dato que es prueba de posesión hay que buscarlo en todo el HTML, no solo donde se pinta: estaba también en la cabecera del diario y en los enlaces de las pestañas, de «Ver su viaje» y de corregir o borrar la reseña.

### Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, el límite de capturas de invitados (#205).

---

## [2026-12-01] #097 — El límite de capturas de invitados ya no gasta intentos fallidos (#205)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#237 fusionada** (ficha pública sin ZBID). Issue nueva **#238** (Post-MVP): las rutas con el mismo `throttle:N,1` comparten un único contador.
- **#205:** `GuestCaptureGuard::check()` reserva el intento del libro con `RateLimiter::hit`, que suma y devuelve el total en un paso, y si se pasa del máximo lo devuelve y da 429. Si `CaptureBook` falla (bloqueo, base de datos), `BookController::capture` lo devuelve con `refund()` y vuelve a lanzar el error.
- **`/code-review medium`:** la primera versión comprobaba antes y sumaba después de guardar. Con capturas a la vez (un bot que cambia de IP) todas leían el mismo total y se pasaban del máximo, y un fallo de la caché después de guardar daba un 500 con la captura hecha. El PO prefirió ser cauto: reservar y devolver.
- **Issue #239** (v0.11.0): si la API permite capturar sin cuenta, el límite por libro pasa a `CaptureBook` para compartirlo.
- Tests nuevos: tres capturas que fallan (con `CaptureBook` simulado) y la cuarta, ya bien, se guarda; y la reserva al comprobar (tres `check()` sin terminar y el cuarto, 429).

### Siguiente paso
El PO revisa en local → `/code-review medium`, PR y, cuando se fusione, reportar contenido (#223).

---

## [2026-12-01] #098 — Reportar contenido, la web (#223, PR 1 de 2)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#240 fusionada** (límite de capturas de invitados). Issue nueva **#239** (v0.11.0): el límite por libro, compartido con la API si permite capturar sin cuenta.
- **Decisiones del PO** (en la issue): se reporta también desde la ficha pública (aclaración en el ADR-0022); dos PRs (web y panel); descartar cierra reportes y restaurar vuelve a enseñar lo oculto; aviso al autor por email.
- **Modelo:** tabla `reports` (polimórfica: `review`, `journal_entry` y `book` para su nota, con `Relation::morphMap`), `UNIQUE` por persona y contenido, `withdrawn_at` y `resolved_at` (este, para el panel). Cada contenido guarda `hidden_at`, `hidden_by_id` y `restored_at` (`note_…` en `books`), con el contrato `Reportable` y el trait `HasReports`.
- **`ReportContent`** bloquea el contenido, guarda el reporte (repetir cambia el motivo y lo reactiva) y, si llega al umbral de `ModerationSettings` y no fue restaurado, lo oculta y avisa al autor (`ContentHidden`, por email, en cola y tras el commit). **`WithdrawReport`** pone `withdrawn_at`: deja de contar, pero lo oculto sigue oculto.
- **Rutas** `/reports/{review|entry|note}/{id}` (la nota, por `public_id`), con su propio limitador (20/min). `AppServiceProvider::boot()` pasa sus limitadores a `rateLimiters()` para no pasar de 20 líneas.
- **Ficha:** «Reportar» abre el formulario con el motivo en línea (Alpine), como en la maqueta; si ya lo reportaste, «Lo has reportado · Retirar». Lo oculto deja su aviso sin el texto; la pista de «Dónde está» también se oculta. El diario enseña el comentario de las liberaciones (maqueta v0.6.0). `RateWork` no cuenta las reseñas ocultas.
- **`/code-review medium`:** la nota la puede reescribir quien tiene el libro, así que su autor ya no es `registered_by` sino `note_author_id` (lo ponen `RegisterBook` y `UpdateBook` al cambiar el texto); una nota oculta no se imprime en la etiqueta; `reportedBook()` encuentra el libro aunque se borre antes de enviar el aviso; una reseña o un comentario solo por id numérico (un ULID convertido a número sería otro); y quien hace llegar al umbral también ve «Gracias…».
- Tests: `ReportContentTest` (23) y `ReportTest` en el navegador.
- **Nombres de los tests en inglés** (ADR-0011, revisión de la #159), que se me habían pasado en esta tanda: `ReviewBookTest` y `ReviewTest` (#221), `WorkRatingTest` (#222) y `PublicBookPageTest` (#230, con su constante `STATION`), en un commit aparte.

### Aprendido
- El código de los tests también va en inglés, nombres de fichero incluidos; solo `it('...')` y los comentarios en español. Los tests antiguos en español no son la pauta: se traducirán en un refactor aparte.

### Siguiente paso
Cuando se fusione la PR 1, la PR 2 de la #223: el panel (lista por contenido, ocultar, restaurar y descartar).

---

## [2026-12-01] #099 — Reportes en el panel (#223, PR 2 de 2)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#241 fusionada** (reportar, la web).
- **`ReportResource`** (Filament): una fila por contenido, que es su reporte más reciente (`whereIn max(id)` por contenido), con los pendientes en una subconsulta. Así la clave de la fila es un reporte de verdad y las acciones trabajan sobre su contenido. Filtro «con reportes pendientes» y contador en el menú.
- **Detalle:** el contenido, su autor, el libro (enlace a su ficha del panel) y todos sus reportes con quién, motivo, fecha y estado.
- **Actions** `HideContent`, `RestoreContent` y `DismissReports`, que comprueban `canModerate()` también fuera del panel (para la API). Ocultar a mano cierra los reportes y avisa al autor (`ContentHidden` con `byModerator`); restaurar usa `unhide()` (no `restore()`, que es el de `SoftDeletes`) y pone `restored_at`; descartar solo cierra los reportes.
- **`ReportPolicy`:** ver, solo moderadores; crear, editar y borrar, nunca.
- **`/code-review medium`:**
  - Volver a reportar tras un descarte no contaba (`resolved_at` se quedaba puesto).
  - Lo oculto por reportes solo se podía restaurar: ahora «Mantener oculto» lo confirma, pasa a «por un moderador» y cierra sus reportes, sin un segundo email.
  - Los reportes de un contenido borrado se quedaban pendientes para siempre: ahora se pueden descartar.
  - La fila se identifica por su último reporte: si llegaba uno nuevo, la ficha abierta daba 404. Ahora se abre y se actúa con cualquier reporte del contenido.
  - Ocultar y restaurar bloquean y recargan el contenido, como `ReportContent`.
  - Sin enlace a la ficha de un libro borrado.
  - `configure()` partidos para no pasar de 20 líneas.
- Tests: `ReportsPanelTest` (14).

### Aprendido
- `Livewire::test` no pasa por el middleware del idioma: los textos salen en inglés. Para comprobar un texto traducido del panel, una petición HTTP.
- En PostgreSQL, `count(distinct a, b)` no existe: se cuenta con una subconsulta.

### Siguiente paso
El PO revisa en local → `/code-review medium`, PR 2 (`Closes #223`) y, cuando se fusione, retirar un libro deteriorado (#224).

---

## [2026-12-01] #100 — El estándar de estilo, escrito (#243)
**Iteración:** 5 (v0.6.0)

### Hecho
- El PO preguntó si el proyecto sigue PSR-12. Se aplica con Pint (preset `laravel`) y PSR-4 en el autoload, pero no estaba escrito.
- `CLAUDE.md` y `CONTRIBUTING.md` lo dicen: Pint con el preset `laravel` manda; coincide con PSR-12 en lo esencial sin ser PSR-12 estricto.
- Sin cambios en `pint.json`, la CI ni el código.

### Aprendido
- El preset `laravel` de Pint no incluye el conjunto `@PSR12`: es una lista propia de reglas. Se comprobó en su código fuente, no se dio por supuesto.

### Siguiente paso
Retirar un libro deteriorado (#224), una vez fusionada esta PR.

---

## [2026-12-02] #101 — La demo empieza de cero cada vez (#245)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#242 y #244 fusionadas:** la #223 (reportar) queda cerrada y el estándar de estilo, escrito.
- **Rama `tmp/demo-ngrok`** rehecha sobre el `master` actual, con sus dos commits temporales (proxy y email verificado), sin upstream para no subirla por error.
- **#245:** al rehacer la demo, `make demo` fallaba con una reseña en uno de sus libros (clave foránea). Primer arreglo: borrar también reseñas y reportes en `DemoSeeder::clear()`; la code review encontró otro caso del mismo tipo (una obra compartida con un libro ya borrado).
- **Decisión del PO:** la demo solo se usa para enseñarlo antes de tener datos de verdad, así que no hay nada que proteger. `make demo` llama a `zbooks:demo --fresh`, que comprueba que no es producción y solo entonces hace `migrate:fresh --seed`; `clear()` desaparece. El comando solo, si ya hay una demo, avisa y pide `make demo`.

### Aprendido
- `migrate:fresh` dentro del comando rompía los tests: abre otra conexión, se sale de la transacción de `RefreshDatabase` y los datos pasan de un test al siguiente. Por eso los tests no usan `--fresh`; solo comprueban que en producción no borra nada.
- Antes de afinar un caso límite, preguntar para qué se usa: aquí la respuesta quitaba el problema entero.

### Siguiente paso
El PO fusiona la PR de la #245 → retirar un libro deteriorado (#224).

---

## [2026-12-02] #102 — Retirar un libro de zBooks (#224)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#245 fusionada.** `master` al día y `make post-pull`.
- **Retirar (#224):** quien lo registró, con el libro en su estantería, lo retira desde la ficha («Retirar de zBooks») y lo confirma en `/b/{zbid}/retire`. Action `RetireBook`, `RetireBookRequest` y `BookPolicy::retire`. El diario termina con la marca «Retirado» (tipo `archived`, migración nueva), sin autor visible.
- **Decisión técnica:** el libro retirado **sigue con su poseedor** (quien lo registró). Así volver a liberarlo es el «Liberar» de siempre, sin tocar `ReleaseBook`, y la captura funciona igual. A cambio, «en tu estantería» ya no es solo «ser el poseedor»: `Book::isOnShelfOf()` excluye los retirados (Mis libros, reseñar).
- Mis libros: sección «Retirados». La ficha, tras una captura, dice «Ha vuelto a aparecer: el viaje sigue.». Diagrama 03 al día.
- **Decisión del PO, al probarlo:** retirar no es por deteriorado. Si un libro se estropea, se pierde o alguien se lo queda, nadie lo dice; la gracia es que quien recupera uno suyo pueda sacarlo de circulación por capricho. Textos genéricos («Retirar de zBooks», «Fuera de circulación: fin del viaje.») y la marca final, como la del perdido. Quien lo retiró solo lo vuelve a liberar; los demás, también los invitados, lo capturan. Se aparta de la maqueta en esos textos.
- Probado en Chrome con la extensión: retirar, Mis libros y volver a liberar. Salió un aviso crudo (`book-retired`) en la cabecera: el layout lista los códigos de aviso que no enseña.

### Aprendido
- Un test de las reseñas usaba un estado imposible (`caught` con poseedor). Por eso la regla es «poseedor y no retirado» en lugar de exigir `on_shelf`: lo que se quiere excluir es el retirado.

### Siguiente paso
Visto bueno del PO → `/code-review medium`, PR de la #224 → perdido a los 12 meses (#225).

---

## [2026-12-02] #103 — Perdido a los 12 meses (#225)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#224 fusionada** (PR #247). `master` al día y `make post-pull`.
- **Perdido (#225):** la Action `MarkLostBooks` y el comando `zbooks:mark-lost`, cada noche en `routes/console.php`. Un libro liberado o en manos de un invitado sin entradas en el diario en 12 meses pasa a `lost` con la marca final «Perdido» («Un año sin noticias.»), sin autor. Uno a uno, con el libro bloqueado, para que no pise una captura. Repetirla no hace nada nuevo. Migración para el tipo `lost` del diario.
- **Decisión del PO (comentario en la issue):** también se pierde un libro en manos de un invitado (`caught`), porque nadie puede liberarlo desde la web. Nota del refinamiento y diagrama 03 al día.
- La marca final es un parcial (`books.partials.final-mark`) para «Retirado» y «Perdido»; la captura tras cualquiera de las dos dice «Ha vuelto a aparecer». El «Perdido» lleva solo la fecha, como en la maqueta: la tarea corre de noche y la franja no diría nada (`PublicMoment::withoutPeriod()`).
- **Servicio `scheduler` nuevo en Docker** (`schedule:work`): la nota del refinamiento decía que ya existía, pero no estaba. Guía del desarrollador al día.
- Probado en Chrome: ficha de un libro de la demo con el diario envejecido 13 meses.

### Aprendido
- `make test c="--parallel"` no funciona en local (las bases de datos de los tests en paralelo): la suite va en serie.

### Siguiente paso
Visto bueno del PO → `/code-review medium`, PR de la #225 → imagen en la reseña (#226).

---

## [2026-12-02] #104 — Imagen en la reseña (#226)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#225 fusionada** (PR #248). `master` al día y `make post-pull` (el scheduler arranca con `make up`).
- **Foto en la reseña (#226):** opcional y solo al publicarla, con el aviso de la maqueta. `ReviewPhoto` (en `app/Books`) la reduce a 1200 px el lado largo, sin ampliarla, y la guarda en WebP. Lo común con el avatar (leerla derecha según el EXIF, codificar en WebP sin metadatos) pasa a `App\Images\UploadedImage`.
- **Disco privado y ruta propia** (`/reviews/{id}/photo`): la foto se ve solo mientras la reseña se ve. Borrada u oculta, 404, salvo a quien modera, que la ve en el detalle del reporte. Con el disco público, el enlace seguiría funcionando después de ocultarla.
- `ReviewBook` procesa la foto antes de la transacción y la borra si la reseña no se crea (p. ej., ya la había reseñado). Borrar la reseña definitivamente borra la foto (`forceDeleted`); el soft delete la conserva para moderar.
- **Previsualización** (la pidió el PO al probarla): al elegir la foto se ve la miniatura en el propio navegador (Alpine + `URL.createObjectURL`, sin subirla) con «Quitar foto». Dos tests de navegador nuevos, uno que publica con foto de punta a punta.
- **Dónde va la foto** (el PO lo planteó al probarla): ¿en la captura en vez de en la reseña? Se queda en la reseña, como en el refinamiento: la reseña es la opinión del ejemplar, y la foto enseña cómo está. La del sitio, en el diario, es la #217 (Post-MVP), con más riesgo de privacidad. Para reforzarlo, el campo invita a enseñar el ejemplar («Enséñanos tu ejemplar») y el campo de fichero del navegador («No file chosen») pasa a ser un botón con una cámara. Se aparta de la maqueta solo en eso.
- **`/code-review medium`:** una foto que pasa la validación pero GD no puede leer (cabecera buena, datos rotos; un WebP animado) daba un 500: ahora es un error del campo (`UnreadableImage`). Con el libro borrado, la foto ya no se sirve. Caché del navegador de 5 minutos en vez de una hora, y «Quitar foto» también aparece si lo elegido no es una imagen.
- Fuera de esta PR: cambiar o quitar la foto al corregir la reseña → #249, la siguiente.
- Probado en Chrome con `demo_ana`: foto de 3000×2000 → miniatura de 120×90 como en la maqueta y foto entera en 1200×800.

### Aprendido
- Pest no ejecuta el closure de un dataset si el parámetro del test está tipado como `Closure`: se pasa tal cual.
- Clases nuevas de Tailwind en una vista → `make assets` (sin Vite en marcha no aparecen).

### Siguiente paso
Fusionar la #226 → imágenes en el diario (#217, la siguiente por decisión del PO; está en Post-MVP: hito, refinamiento corto y maqueta antes de programarla) → cambiar o quitar la foto al corregir la reseña (#249).

---

## [2026-12-02] #105 — Fotos en el diario (#217)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#226 fusionada** (PR #250). `master` al día y `make post-pull`.
- **Refinamiento corto con el PO** (comentario en la issue): pasa de Post-MVP a la v0.6.0. Foto al liberar y al capturar, una por entrada, solo miembros verificados. La de una liberación también sale en «Dónde está». Sin el punto exacto, avisa de que la foto puede enseñar el sitio.
- **Maquetas aprobadas** en el lienzo (filas «#217 · Fotos en el diario»): liberar, capturar (me lo quedo con solo la ciudad; ya lo he dejado), la ficha con fotos y, a petición del PO, la **foto ampliada**: la miniatura la abre en un `<dialog>` con un título que la abre en una pestaña nueva.
- **Código:** lo común sale de la reseña. `HasPhoto` (modelos), `PhotoUpload` y `Photo` (`app/Images`), `AcceptsPhoto` (Form Requests), `PhotoController` (reseñas y entradas) y el parcial `photo-field`. El componente `<x-photo>` (miniatura y foto ampliada) también lo usan las reseñas.
- Al capturar, la foto va con la entrada que dice dónde está ahora el libro: con «Ya lo he dejado», la liberación. Un invitado o un miembro sin verificar no ve el campo y, si la manda, se ignora.
- Una entrada con solo foto también se puede reportar (`ReportRequest`).
- **`/code-review medium`:** una entrada con solo foto, oculta o reportada, habla de la foto y no de un comentario (también el aviso al autor); el aviso de privacidad ya no parpadea al volver de un error; el diario usa `div` donde ahora caben la foto y su diálogo; `CaptureBook` vuelve a funciones de 20 líneas. Las URLs por id se quedan así por decisión del PO.
- Maquetas exportadas a `docs/diseno/v0.6.0` (HTML estático y PNG con el Chromium de `make navegador`).
- Probado en Chrome con `demo_ana`: liberado VE60-NAKQ con foto, «Dónde está» con la miniatura y la foto ampliada.

### Siguiente paso
Visto bueno del PO → `/code-review medium`, PR de la #217 → cambiar o quitar la foto al corregir la reseña (#249).

---

## [2026-12-02] #106 — Cambiar o quitar la foto al corregir la reseña (#249)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#217 fusionada** (PR #251). `master` al día y `make post-pull`.
- **Maquetas aprobadas** en el lienzo (fila «#249»): móvil con la foto actual (cambiar o quitar) y escritorio con la foto quitada, que se puede deshacer. Exportadas a `docs/diseno/v0.6.0`.
- **Código:** la Action nueva `CorrectReview` sustituye al `update` directo del controlador. Guarda la foto nueva antes, actualiza la reseña y solo entonces borra la anterior del disco; si algo falla, se borra la nueva. `UpdateReviewRequest` usa `AcceptsPhoto` y acepta `remove_photo`.
- El parcial `photo-field` acepta `$current`, la foto que ya tiene. Quitarla manda `remove_photo` al guardar, con el aviso y «Deshacer»; el estado sale del servidor para que no parpadee.
- **`/code-review medium`:** la dirección de la foto de una reseña cambia con la foto (`Review::photoUrl()`, `?v=`), para que el navegador no enseñe la anterior de su caché; `CorrectReview` bloquea la fila para que dos correcciones a la vez no dejen una foto suelta en el disco.
- Tests: `CorrectReviewPhotoTest` (10) y un test de navegador para quitar, deshacer y guardar. Sobra el de «corregir no toca la foto».

### Siguiente paso
Visto bueno del PO → `/code-review medium` y PR de la #249. Con ella se cierra el hito v0.6.0.

---

## [2026-12-03] #107 — Nota: perspectivas de usuario y de negocio (#253)
**Iteración:** 5 (v0.6.0)

### Hecho
- **#249 fusionada** (PR #252): el hito v0.6.0 queda sin historias pendientes.
- **Ejercicio con el PO:** qué ve bien, mal y qué añadiría cada tipo de usuario, y el punto de vista de administración, fundador y comerciales. Guardado como nota en `docs/notas/2026-12-03-perspectivas-usuarios.md`.
- Antes de escribirla, comprobado en el código: el QR de la etiqueta ya existe, pero lleva a la ficha (`/c/{ZBID}`) y no a capturar; las fotos ya se guardan sin EXIF; «Libros cerca» pide cuenta.
- **Tres propuestas** en *Post-MVP · sin ordenar*, enlazadas desde la nota: del QR a capturar en un toque (#254), «Libros cerca» sin cuenta (#255) y compartir el viaje en una tarjeta (#256).

### Siguiente paso
Visto bueno del PO → PR de la #253. Después, cerrar la v0.6.0 (release y retro) y refinar la v0.7.0, con la nota como referencia.

---

## [2026-12-03] #108 — Cierre de la v0.6.0 y retro de la iteración 5 (#258)
**Iteración:** 5 (v0.6.0)  ·  **Cierre**

### Hecho
- **#257 fusionada** (nota de perspectivas, #253). El hito v0.6.0 se queda solo con la épica #23.
- **La v0.6.0 funciona entera:** panel Filament con usuarios, libros, roles y configuración; reseñas por ejemplar con foto y la media de la obra; reportes con ocultado automático y moderación en el panel; ficha pública sin ZBID; retirar un libro y perdido a los 12 meses; fotos en el diario.
- CHANGELOG `[0.6.0] - 2026-12-03`, versión `0.6.0`, README y lecciones nuevas en Aprendizajes (con la pregunta 11 del refinamiento ampliada).
- **Diario:** las entradas de la #224 a la #253 iban numeradas con la issue y ahora son la #102 a la #107, con sus separadores.
- **Issues nuevas:** #259 (el layout enseña en crudo las claves de aviso que no conoce, v0.7.0) y #260 (propuesta: Confluence del proyecto generado desde el repo, Post-MVP).

### Retro de la iteración 5
Borrador de Claude a partir del diario, repasado pregunta a pregunta con el PO.

1. **¿Funcionaron las acciones de la retro anterior?**
   - **La #195 primero:** sí. Se cerró en tres PRs y las Actions nuevas (`ReviewBook`, `ReportContent`, `RetireBook`, `CorrectReview`…) salieron sin discutir dónde iban.
   - **Pregunta 11 en el refinamiento:** a medias. Sirvió para los datos, pero la nota daba por hecho que existía el contenedor `scheduler` y no estaba (#225). La #253, en cambio, lo comprobó todo en el código antes de escribirse.
   - **Renombrados con prueba:** no hizo falta.
2. **¿Qué decisiones cambiamos después?**
   - **Retirar no es por deterioro (#224):** nadie avisa de que un libro se ha estropeado, así que retirar es sacar uno tuyo de circulación porque quieres. Lo habría destapado la pregunta 10 aplicada a la historia.
   - **Perdido también en manos de un invitado (#225):** habría salido repasando todos los estados del diagrama 03, no solo «liberado».
   - **La demo con `migrate:fresh` (#245):** preguntar para qué se usa quitó el problema entero.
   - **Fotos en el diario (#217) y cambiar la foto de la reseña (#249)** pasaron de Post-MVP a la iteración, con su refinamiento corto y sus maquetas.
   - **Menores:** borrar la reseña con confirmación en línea, reportar también desde la ficha pública, `note_author_id` y Filament 5 en lugar de la 3.
3. **¿Qué fallos llegaron al PO?**
   - Claves de aviso en crudo en la cabecera, dos veces (#221, #224): el layout pinta las que no están en su lista → #259.
   - El `scheduler` no existía aunque la nota lo daba por hecho (#225).
   - Trabajo de reseñas sin commit en un stash de `tmp/demo-ngrok` (#095).
   - Nombres de tests en español en cuatro ficheros (#098, ADR-0011).
   - La numeración del diario, rota después de la #101.
   - `/code-review` cazó antes de llegar al PO el contador de `throttle` compartido (#230), carreras en el límite de invitados (#205), fotos ilegibles con 500 (#226) y la caché de la foto antigua (#249): no hubo PR en la que no encontrara algo real.
4. **¿El ritmo es sostenible?** 17 PRs desde el refinamiento (27 en toda la iteración, del 30 de noviembre al 3 de diciembre), varias fusionadas de madrugada, y casi la mitad fuera del plan inicial. Las PRs son pequeñas, se prueban en el PC del PO antes de subirlas y **el PO ha revisado los diffs**. El ritmo se mantiene.
5. **¿Estamos más cerca de la frase?** Sí, aunque de forma indirecta. La moderación es requisito para abrirlo a gente real, y retirar y perdido dan al ciclo un final honesto. Faltan producción (v1.0.0) y quitar fricción en la captura. Por perfil ([nota de perspectivas](notas/2026-12-03-perspectivas-usuarios.md)):

   | Perfil | Lo que le falta para usarlo de verdad |
   |---|---|
   | Jubilado/a poco digital | Del QR a capturar en un toque (#254), botones y textos grandes |
   | Adolescente | Retos e insignias (v0.7.0), compartir el viaje (#256) |
   | Entusiasta lector/a | Lista de deseos, búsqueda por título, estadísticas personales |
   | Curioso/a que se lo encuentra | «¿Y ahora qué?» tras capturar, «Libros cerca» sin cuenta (#255) |
   | Escéptico/a de la privacidad | Aviso de la foto en todas las subidas, página de privacidad en lenguaje llano |
   | Detractor/a | Puntos oficiales cubiertos (ZBZ), impacto visible |
   | Discapacidad visual | El viaje como lista de texto, descripción de las fotos |
   | Familia o docente | Grupos o colecciones con su mapa, modo escolar |
   | Moderador · fundador · comercial | Moderación de fotos, empezar por un barrio, puntos patrocinados |

6. **¿Qué sobra o falta?**
   - **Funciona:** `/code-review medium`, programar en la terminal del PO con Docker, `make status`, Xdebug, los tests de navegador y el refinamiento corto en la issue (#217).
   - **Falta:** los tests en paralelo en local, shellcheck, afinar la CI (#179, #215) y comprobar en el código las piezas que da por hechas el refinamiento.

### Decisiones (acciones para la v0.7.0)
- **Corregido:** `master` ya estaba protegida con un ruleset (borrado, force-push, PR y CI obligatorias). La comprobación de `CLAUDE.md` solo ve la protección clásica y por eso respondía 404; se cambia en la #262.
- **Claude:** la pregunta 11 del refinamiento cubre datos y piezas del sistema, comprobados en el código (ya en Aprendizajes).
- **Claude:** la #259 como primera tarea de la v0.7.0.

### Siguiente paso
Etiqueta `v0.6.0` y release (PO) → cerrar la épica #23 y el hito y pasar a `0.7.0-dev` → refinamiento de la v0.7.0 (gamificación, épica #24) con las preguntas, el análisis funcional y la nota de perspectivas.

---

## [2026-12-03] #109 — Refinamiento de la v0.7.0: gamificación (#263)
**Iteración:** 6 (v0.7.0)  ·  **Refinamiento**

### Hecho
- **Cierre de la v0.6.0 terminado:** #261 fusionada, release `v0.6.0` publicada, y la épica #23 y el hito, cerrados.
- **Refinamiento** con las once preguntas, una a una con el PO: [nota](notas/2026-12-03-refinamiento-v0.7.0.md). Principio: la gamificación enseña **lo que han provocado tus libros** en otras personas; los puntos y el nivel acompañan.
- **Historias:** #259 → #265 (3 libros al día) → #266 (eventos de dominio) → #267 (puntos) → #268 (niveles) → #269 (insignias y aviso) → #270 (repercusiones) → #82 (perfil apaisado) → #271 (likes) → #272 (demo). Épica #24 reescrita.
- **Perfil:** el PO elige la opción C del lienzo con cambios (bio, «zBooks» en el reverso, giro con botón, «Lo que han provocado tus libros», nivel y vitrina de insignias).
- **Maquetas (#264)** aprobadas y exportadas a `docs/diseno/v0.7.0`: perfil (anverso y reverso), ficha con repercusión, aviso de nivel y likes, y registrar con el tope. Van en esta misma PR a petición del PO: es la preparación de la iteración.
- **ADR-0023** (eventos de dominio y listeners en cola), **ADR-0004** y **ADR-0010** revisados, diagrama 05 al día y `cambios-pendientes.md` al día con la v0.6.0 y la v0.7.0. Versión `0.7.0-dev`.
- **Fuera:** rankings, configuración en el panel y detección de trampas → #273 (ideas para una iteración del panel). Del QR a capturar (#254) → futura iteración de mejoras. Comentarios en #218, #37 y #25.
- **#262:** la comprobación de `master` en `CLAUDE.md` pasa a `rules/branches/master` (el porqué, en la #108). Hoy devuelve `deletion`, `non_fast_forward`, `pull_request` y `required_status_checks`.
- **`CLAUDE.md` adelgazado** a petición del PO: fuera lo repetido en `CONTRIBUTING.md` §1 y §5, lo que ya exigen el ruleset y el hook de pre-push, y dos reglas que decían lo mismo sobre PRs fusionadas.

### Decisiones
- Sin límites diarios de puntos; en su lugar, nadie registra más de 3 libros al día.
- Liberar y capturar puntúan una vez por ejemplar y persona; una reseña borrada u ocultada resta.
- Un invitado no da puntos ni cuenta como lector hasta que reclama su captura.
- Las insignias y el nivel, una vez conseguidos, no se pierden.
- Aviso de insignia al recargar; Reverb, con los canales de la v0.8.0.
- Likes hechos a mano, sin paquete y sin puntos.

### Siguiente paso
#259 (avisos en crudo), la primera historia.

---

## [2026-12-03] #110 — Avisos en crudo en el layout (#259)
**Iteración:** 6 (v0.7.0)  ·  **Bug**

### Hecho
- **La banda de avisos** pinta solo frases ya traducidas (lo que mandan Fortify y `VerifyEmailResponse`); un código en kebab-case (`book-retired`, `password-updated`…) nunca sale, aunque no esté en ninguna lista. Fuera la lista fija de 16 códigos que había que mantener a mano.
- **Test nuevo** (`StatusBannerTest`): una frase sí se ve; un código inventado, uno de una palabra, uno de Fortify y uno de zBooks, no.

### Decisiones
- Olvidar recoger un código en su página ahora deja el aviso sin enseñar en lugar de enseñarlo en crudo; eso lo cazan los tests de cada pantalla, que ya comprueban el texto del aviso.

### Siguiente paso
#265: registrar como mucho 3 libros al día.

---

## [2026-12-03] #111 — Avisos con el componente `<x-notice>` (#276)
**Iteración:** 6 (v0.7.0)  ·  **Técnica**

### Hecho
- **#275 fusionada** (#259, avisos en crudo).
- **`<x-notice at="…">`** (`App\View\Components\Notice`): el controlador manda la frase y su sitio con `->with(Notice::at('book', __('…')))`, y la vista pone el componente donde va. Sitios: `book` (ficha), `reviews`, el ancla de cada contenido reportado, y en Mi cuenta `profile`, `password`, `zone`, `zone-toggle` y `notices`.
- **Fuera** las 17 constantes de estado, los `$justX` y los `$flash` de los bloques `@php`, y la clave `report` de los reportes.
- **Nunca se pierde:** el componente apunta en la petición que el aviso ya tiene sitio; si ninguno lo ha pintado, la banda del layout lo enseña (`Notice::banner()`, que también filtra las frases de Fortify de la #259, y enseña las dos si coinciden). Apagar la zona desde el menú de usuario ya se confirma.
- **Contraseña:** respuesta propia de Fortify (`PasswordUpdateResponse`) con el mismo aviso.
- **Arreglos de paso:** «Zona quitada» salía dos veces; la zona ya no hace `scrollIntoView` por el aviso (la redirección lleva `#zone`).
- **Tests:** `NoticeTest` (el componente, la banda de reserva y cada aviso de Mi cuenta, una sola vez), uno de navegador que comprueba que «Zona quitada» se ve, y `seenOnce()` en `tests/Pest.php`. Los de liberar, retirar y reclamar miran el aviso entero, y los que comprobaban que no salía el código en crudo ahora comprueban que no sale la banda (`data-banner`).

### Decisiones
- La lógica de la banda va en el componente, no en un `@php` del layout.
- `followingRedirects()` solo vale para la siguiente petición: en un test con dos, hay que pedirlo en la segunda.

### Siguiente paso
#265: registrar como mucho 3 libros al día, ya con `<x-notice>`.

---

## [2026-12-03] #112 — Registrar como mucho 3 libros al día (#265)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#277 fusionada** (#276, avisos con `<x-notice>`).
- **El tope en `RegisterBook`:** cuenta los libros con `registered_by` del miembro desde la medianoche de Madrid (`app.display_timezone`, pasada a UTC para comparar) y, en el cuarto, lanza un error de validación `daily_limit`: vuelve al formulario con lo escrito. Bloquea la fila del miembro dentro de la transacción, como el límite de invitados (#205), para que dos envíos a la vez no se cuelen.
- **El formulario** (maquetas de la v0.7.0): con alguno registrado hoy, «Hoy puedes registrar 2 libros más.»; con el tope alcanzado, el recuadro granate ya al abrirlo («Ya llevas 3 hoy. Vuelve mañana.») y, tras enviar el cuarto, «…lo que has escrito se queda aquí.». Dice cuántos llevas de verdad, aunque se baje el tope.
- **Un libro borrado sigue contando** (`withTrashed()`, como las estadísticas del perfil): borrarlo no devuelve el hueco.
- **`config/zbooks.php`:** `books.daily_limit` = 3. Vale para todos los roles.
- **Tests:** `DailyRegistrationLimitTest` (el cuarto, la medianoche de Madrid y no la de UTC, solo los tuyos, admin y moderadores, la configuración y cuántos quedan). Capturas en Chromium comparadas con las maquetas.

### Decisiones
- Con ninguno registrado hoy no se dice nada: «Hoy puedes registrar 3 libros más» sobra en el primero.

### Siguiente paso
#266: eventos de dominio en las Actions (ADR-0023).

---

## [2026-12-04] #113 — Eventos de dominio en las Actions (#266)
**Iteración:** 6 (v0.7.0)  ·  **Técnica**

### Hecho
- **#278 fusionada** (#265, tope de 3 libros al día).
- **Seis eventos en `app/Events`**, con `SerializesModels` y `ShouldDispatchAfterCommit`: se lanzan dentro de la transacción pero solo salen si termina bien. Una regla de `tests/Arch` obliga a que todos lo implementen.
- **Quién lanza cada uno:** `RegisterBook` → `BookRegistered`; `ReleaseBook` → `BookReleased`; `CaptureBook` → `BookCaught` y, si lo deja en otro sitio, también `BookReleased`; `ClaimCapture` → `CaptureClaimed` (solo si de verdad la reclama); `ReviewBook` → `ReviewPublished`; `DeleteReview` (nueva, sale del controlador) y la moderación → `ReviewRemoved`.
- **`ReviewRemoved`** al ocultar una reseña: con `HideContent` solo si no estaba ya oculta y con `ReportContent` al pasar el umbral. Una oculta que luego se borra lo lanza otra vez; los listeners serán idempotentes (ADR-0004).
- **Invitados:** `BookCaught` sale igual, con `by_guest`; quien escuche decide no puntuar hasta `CaptureClaimed`.
- **De paso:** `ReviewBook::create`, `ReleaseBook::record`, `CaptureBook::record` y `HideContent::hide` bajan de 20 líneas.
- **`DeleteReview`** recarga y bloquea la reseña: dos envíos a la vez no la borran ni lanzan el evento dos veces.
- **Tests:** `DomainEventsTest`, con `Event::fake()` para cada Action y los casos en que no debe salir nada, y `DomainEventsAfterCommitTest`, sin fake: un evento lanzado en una transacción que se deshace no llega al listener (falla si se quita `ShouldDispatchAfterCommit`).

### Decisiones
- El aviso por email de la captura (`App\Notifications\BookCaught`) se queda en `CaptureBook` por ahora: pasarlo a un listener no aporta nada en esta historia.
- Restaurar una reseña oculta no lanza nada. Si debe devolver los 2 puntos, se decide en la #267.

### Siguiente paso
#267: ganar puntos cuando mis libros circulan (`point_transactions` y el listener en cola).

---

## [2026-12-04] #114 — Ganar puntos cuando mis libros circulan (#267)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#279 fusionada** (#266, eventos de dominio).
- **Libro de cuentas** (`point_transactions`): usuario, acción (`PointAction`), puntos, sujeto (ejemplar, entrada del diario o reseña) e `idempotency_key` única; solo `created_at`. El modelo lanza una excepción si se intenta editar o borrar una fila. Total en `users.points_total`.
- **`RecordPoints`** (Action): `insertOrIgnore` con la clave y, si entra, suma el total en la misma transacción. Un reintento o una segunda captura del mismo ejemplar no apuntan nada.
- **`AwardPoints`** (listener en cola, descubierto solo): un método por evento. +2 a quien captura y +5 a quien lo registró, una vez por ejemplar y lector; ni el invitado (hasta que reclama) ni quien lo registró cuentan como lector.
- **Reseñas:** `reconcileReview()` relee la reseña y bloquea al autor, y apunta la diferencia entre lo que suma y lo que debe sumar según cómo está (lo que dio al publicarse si se ve; si no, 0). Lo usan publicar, quitar y restaurar (evento nuevo `ReviewRestored`, desde `RestoreContent`): da igual el orden de la cola, los reintentos o un cambio en la configuración. Cada vuelta, su clave (`review_removed:{review}:{n}`).
- **Cuentas borradas:** si quien registró el libro ya no existe, quien lo captura suma igual sus +2, y un evento sin autor no falla. Los +2 y los +5 de una captura van en una sola transacción.
- **Tests:** `PointsTest` recorre el ciclo con las Actions y comprueba en cada caso que el total coincide con la suma; también la cola fuera de orden, los reintentos, un cambio en la configuración y las cuentas borradas.
- **Probado con la cola real:** con `make queue-restart`, registrar desde tinker deja el total en 0 y, unos segundos después, el worker de `queue` apunta el +1. Quedó un libro de prueba («Prueba cola #267») en la base de datos local.
- ADR-0004 (revisión del 2026-12-04) y diagrama 05 al día.
- **`make post-pull`** reinicia el worker también si cambian `config/` o `lang/` (a petición del PO): el worker los lee al arrancar y, si no, seguiría con los puntos viejos.

### Decisiones
- **Restaurar una reseña devuelve los 2 puntos** (PO, con la recomendación de Claude): ocultarla fue un error.
- **Capturar y dejarlo en otro sitio** suma capturar y liberar (PO).
- **Capturar un libro que registraste tú** no da puntos (Claude, coherente con «no cuenta como lector»).
- Sin comando para recalcular `points_total` todavía (seguimiento de ADR-0004): el test comprueba en cada caso que el total coincide con la suma.

### Siguiente paso
#268: subir de nivel.

---

## [2026-12-04] #115 — Subir de nivel (#268)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#280 fusionada** (#267, puntos).
- **`Level`** (enum) con los umbrales en `config/zbooks.php` y `Level::for($puntos)`. **`users.level`** guarda el más alto alcanzado (por defecto `reader`).
- **`RaiseLevel`** (Action): la llama `RecordPoints` en su transacción, justo después de mover el total. Solo sube; si salta varios niveles, avisa del más alto.
- **Avisos en la web:** tabla `notifications` de Laravel y la notificación `LevelReached` (solo `database`). El componente `<x-achievement-banner>` del layout recoge los avisos pendientes, los borra y enseña el nivel más alto: «Ahora eres Liberador. Ver tu ficha» (enlace al perfil), con la ✕ para cerrarlo (maquetas de la v0.7.0).
- **La migración** pone a quien ya tenía puntos (#267) en su nivel, sin aviso.
- **El orden de los niveles** lo da el enum, no la configuración; un test comprueba que los umbrales suben en ese orden.
- **El aviso** espera a que el email esté verificado (sin verificar no se abre la ficha) y se borra de una vez: dos pestañas a la vez no lo enseñan dos veces.
- **Tests:** `LevelsTest` (umbrales, subir, no bajar, no repetir el aviso, saltar niveles, configuración, la migración y el aviso en la web una sola vez, solo a su dueño y verificado). Capturas en Chromium comparadas con las maquetas.
- **#281** (Post-MVP): preguntar el género en el registro para los niveles e insignias en femenino o masculino (decisión del PO).
- Diagrama 05 al día: el nivel ya no lo evalúa el listener de insignias.

### Decisiones
- El nivel se sube con los puntos y no en un listener aparte: depende solo del total y así no hay un evento más ni un trabajo más en la cola.
- El aviso se borra al enseñarlo, sin ruta para marcarlo como visto: la ✕ solo lo esconde (refinamiento: «se borra al verlo»).

### Siguiente paso
#269: conseguir insignias y enterarme.

---

## [2026-12-04] #116 — Conseguir insignias y enterarme (#269)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#282 fusionada** (#268, niveles).
- **`Badge`** (enum, 11 insignias) con los umbrales en `config/zbooks.php` y **`user_badges`** (una por persona y tipo, con `earned_at` y sin el libro, ADR-0010).
- **`BadgeCriteria`** mira si alguien cumple una insignia con lo que ya hay: el diario (capturas, liberaciones, «Perdido» justo antes, comentarios), los km de los libros que registró (`JourneyGeometry::kmOfBooksRegisteredBy()`, nuevo, en una sola consulta), las reseñas que se ven y su zona habitual (`ST_DWithin`).
- **`AwardBadges`** da las que ya cumple, con `insertOrIgnore`: un reintento no la duplica ni repite el aviso. **`CheckBadges`** (listener en cola) decide qué mirar con cada evento: las de quien lo hizo y, si el libro se ha movido, las de quien lo registró.
- **Aviso:** `BadgeEarned` (solo `database`) en la misma banda que el nivel: «Has conseguido la insignia Primer vuelo.» o «…las insignias Primer vuelo y Trotamundos.», en el orden de las insignias.
- **Tests:** `BadgesTest`, una por insignia con umbrales bajos por configuración, más que no se pierden, los invitados y el aviso. `AvisoCapturaTest` cuenta ya solo los emails de la captura.
- Diagrama 05 al día: `CheckBadges` escucha los eventos de dominio, no un `PointsAwarded`.

### Decisiones
- **Capturar un libro que registraste tú no cuenta** para Primera captura, Cazador, Rescatador ni Relevo (como en los puntos).
- **Cronista:** «comentarios en diarios» son las entradas que escribes con texto (comentario al capturar o pista al liberar), sin las ocultas.
- **Crítico** cuenta las reseñas que se ven (y se vuelve a mirar al restaurar una); **Vecino**, libros distintos liberados dentro de tu zona habitual, si está encendida.
- **Relevo** cuenta también capturar y dejarlo en otro sitio en el mismo paso: es pasar el libro, como en los puntos (#267).
- **La vitrina del perfil va en la #82**, que construye el perfil.

### Siguiente paso
#270: ver lo que han provocado mis libros.

---

## [2026-12-04] #117 — Ver lo que han provocado mis libros (#270)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#283 fusionada** (#269, insignias).
- **`MeasureImpact`** (Action) y **`Impact`** (valor en `app/Books`): lectores (personas distintas con cuenta que capturaron alguno de tus libros, sin ti; un invitado, si reclamó), km (la suma de los viajes, con `JourneyGeometry::kmOfBooksRegisteredBy()`, que ya lleva las paradas de solo la ciudad a su centro) y en circulación (tus libros que no están en tu estantería, ni perdidos ni retirados). Sin datos nuevos.
- **Perfil:** «Lo que han provocado tus libros» con las tres tarjetas de la maqueta, encima del blog. La #82 la recolocará con la ficha apaisada.
- **Ficha del libro** (pública y por ZBID): «Ha llegado a N lectores · ≈ X km» bajo el autor, sin decir quién. `ShowBook` pasa `readers` (`Book::readersCount()`) y los km salen del viaje que ya calculaba. Sin lectores ni viaje, no sale nada.
- **Detalles:** los km del perfil llevan «≈» si alguna parada es de solo la ciudad, como en la ficha; un libro borrado no cuenta en ninguna de las tres cifras; con 0 km (liberado y capturado en el mismo banco) la ficha no enseña los km; y un amigo (#37) leerá «Lo que han provocado sus libros».
- **Tests:** `ImpactTest` (lectores sin ti, invitados al reclamar, varios libros, km y su «≈», libros borrados, en circulación, el perfil con las cifras exactas, el texto para un amigo y la ficha pública y privada, también con 0 km). Capturas en Chromium comparadas con las maquetas.

### Siguiente paso
#82: perfil con la ficha de socio apaisada.

---

## [2026-12-04] #118 — Perfil con la ficha de socio apaisada (#82)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#284 fusionada** (#270, repercusiones).
- **Ficha apaisada** (`profile/partials/card*`): anverso con foto, nombre, nivel y número de nivel, bio (cortada a 2 o 3 líneas), número de socio y firma; reverso con el registro de insignias (mes, nombre y sello). Gira con Alpine y CSS 3D (`[transform-style:preserve-3d]`, `[backface-visibility:hidden]`), sin animación con `motion-reduce`, y `aria-hidden` en la cara que no se ve. En el reverso, a partir de 6 insignias, dos columnas; en móvil caben 4, las últimas, y «y N más en la vitrina».
- **«Tu nivel»** con `App\Users\LevelProgress` (puntos hacia el siguiente, de 0 a 100) y la escalera con el nivel actual marcado. `Level::number()` y `Level::next()`, nuevos. Los puntos y la barra, solo para su dueño.
- **La vitrina:** solo las conseguidas, con su sello (`Badge::icon()`, un dibujo por insignia) y el mes. Sin ninguna, cómo llega la primera.
- **Maquetación:** una rejilla con el orden de la maqueta en móvil (ficha, lo que han provocado, nivel, vitrina, nota) y en escritorio (ficha y nivel; lo que han provocado y la nota; vitrina), con `contents` para la fila del medio.
- **Las cifras** de registrados, liberados y capturados se quedan bajo la ficha (el PO las quiere aunque la maqueta no las tenía). El **sello de alta** también se queda, en el anverso (componente `x-member-stamp`, compartido con la ficha de Mi cuenta). **Fuera del perfil**: el hueco del blog (vuelve con la v0.8.0).
- **Tests:** `ProfileCardTest` (anverso, reverso con el mes y sin el día, sin insignias, el giro accesible, el nivel y la escalera, el nivel más alto, la barra entre 0 y 100, lo que ve otra persona y la vitrina) y uno de navegador que da la vuelta a la ficha. `PerfilTest`, al día. Capturas en Chromium, anverso y reverso, en móvil y escritorio.

- **Accesibilidad y bordes:** el `<h1>` de la página va fuera de la ficha (oculto a la vista), para que no desaparezca al girarla; el nombre se corta a una línea en móvil; en el reverso móvil caben 3 insignias y «y N más en la vitrina»; a quien no es el dueño le sale la nota de privacidad de siempre.
- **Tests:** las ayudas que comparten varios ficheros (`newBook`, `releaseAt`, `catchIt`, `inLisbon`, `profileSeenByOther`) pasan a `tests/Pest.php`, para que cada fichero funcione también solo.
- **Issues nuevas:** #285 (la vista previa de Mi cuenta, con la ficha apaisada) y #286 (rutas con palabras completas en inglés: `/user/{username}`; `/b/` por decidir; `/c/` se queda por los QR impresos).

### Decisiones
- «Tus reseñas han ayudado a N personas» llega con los likes (#271).
- La barra de «Tu nivel» va de 0 al umbral del siguiente («62 / 120 puntos»), como en la maqueta, no desde el umbral del nivel actual.
- La vista previa de la ficha en Mi cuenta pasará a la apaisada (#285).

### Siguiente paso
#271: «Me ha servido» y 👍.

---

## [2026-12-04] #119 — «Me ha servido» y 👍 (#271)
**Iteración:** 6 (v0.7.0)  ·  **Historia**

### Hecho
- **#287 fusionada** (#82, perfil apaisado). La demo (#272) pasa a ser la última de la iteración, después de la #285 y la #286 (decisión del PO); en la #286 solo cambia `/u/` a `/user/`.
- **Tabla `likes`** polimórfica (reseña o comentario del diario, con el morph map) y un índice único por persona y contenido. Contrato `Likeable` y `Concerns\HasLikes`: `Review` y `JournalEntry` dicen si se pueden marcar (se ven y, la entrada, tiene comentario).
- **`ToggleLike`** (Action): marca o quita; solo miembros verificados, nunca lo propio ni lo que no se ve. Lanza `LikeToggled` tras el commit (nadie lo escucha aún; servirá a Reverb en la v0.8.0). Sin puntos.
- **`LikeButton`**, el primer componente Livewire del proyecto: «Me ha servido · N» o «Te ha servido · N» en las reseñas y 👍 con el número en los comentarios, con `aria-pressed`. Su autor ve «Le ha servido a N personas»; sin sesión, solo el número. `ShowBook` trae ya contados los likes y si los ha marcado quien mira: no hay una consulta por botón.
- **Ficha:** el botón junto a «Reportar» y, bajo el diario, «Solo se ve cuántas personas lo han marcado, nunca quiénes.».
- **Perfil:** «Tus reseñas han ayudado a N personas» (`Impact::helped`, personas distintas, sin las reseñas ocultas o borradas), en el orden de la maqueta en móvil y en escritorio.
- **Tests:** `LikesTest` (marcar y quitar, la pestaña vieja, uno por persona, el evento solo si cambia, sin puntos, comentarios, quién no puede, lo oculto, el botón Livewire y su límite, la ficha para cada quien y el perfil, también visto por otro) y uno de navegador que marca y quita sin recargar. Capturas en Chromium comparadas con las maquetas.

### Decisiones
- **Likes hechos a mano**, sin paquete (refinamiento): una tabla y una Action bastan, y se aprende cómo funciona.
- **Primer componente Livewire:** el botón cambia sin recargar; el resto sigue siendo Blade con Alpine.
- **El botón pide un estado, no «cambiar»** (`ToggleLike::set`): con dos pestañas abiertas, un clic hace lo que enseña el botón. Como mucho 30 pulsaciones por minuto y persona.
- **Los likes de lo oculto o borrado se conservan**, pero no se ven ni cuentan: si se restaura, vuelven.
- **«Tus reseñas han ayudado a N personas», solo para su dueño:** a otra persona le serviría para averiguar quién escribió una reseña firmada «Un lector» (ADR-0010).

### Siguiente paso
#285: la vista previa de Mi cuenta, con la ficha apaisada.

---

## [2026-12-04] #120 — La vista previa de Mi cuenta, con la ficha apaisada (#285)
**Iteración:** 6 (v0.7.0)  ·  **Mejora**

### Hecho
- **#288 fusionada** (#271, «Me ha servido» y 👍).
- **`x-member-card` es ahora el anverso apaisado** (antes, la ficha vertical de la #16), con `live` para la vista previa: la bio y la foto salen de las variables Alpine del formulario. Lo usan el perfil (dentro de la ficha que gira) y Mi cuenta; `profile/partials/card-front` desaparece.
- **Consultas de contenedor** (`@container` y `@xl:`, 36rem, de Tailwind 4) en el anverso y el reverso: la ficha mide su hueco y no la pantalla. Desde 576 px de ficha, la grande (el perfil de escritorio, 600 px); por debajo, la de móvil, también en Mi cuenta (400 px), así que la vista previa corta la bio a 2 líneas como en el móvil.
- **`User::avatarUrl()`**, nuevo, en la ficha, en Mi cuenta y en el avatar de la cabecera. De paso, la foto elegida en Mi cuenta libera la anterior de la memoria (`URL.revokeObjectURL`).
- **De paso:** el borde dorado de la foto salía recortado por el `overflow-hidden` del bloque central (#82); ahora tiene aire.
- **Tests:** dos en `MiCuentaTest` (la vista previa es la ficha apaisada y cambia en vivo) y uno de navegador que escribe en la bio y la ve en la ficha. Capturas en Chromium de Mi cuenta y del perfil.

### Siguiente paso
#286: `/u/{username}` pasa a `/user/{username}`.

## [2026-12-04] #121 — La demo con puntos, niveles e insignias (#272)
**Iteración:** 6 (v0.7.0)  ·  **Técnica**

### Hecho
- **#289 fusionada** (#285, la vista previa de Mi cuenta con la ficha apaisada).
- **La demo vive su historia en orden:** primero crea los libros; luego cada paso del diario de todos ellos, ordenado por fecha, con el reloj en ese momento (`Carbon::setTestNow`) y su evento de dominio (`BookRegistered`, `BookReleased`, `BookCaught`). Los puntos y las insignias salen de los mismos listeners que en la web, y `earned_at` es el día real: el «Registro de insignias» enseña meses distintos.
- **En síncrono:** `zbooks:demo` pone la cola en `sync` y quita la transacción que envolvía el seeder. Con ella, los eventos (`ShouldDispatchAfterCommit`) esperaban al final y salían todos con la hora de ahora; cada paso va en su propia transacción.
- **Resultado:** 110 movimientos de puntos; nueve personas en Lector habitual y demo_ana en Lector; Primer vuelo, Primera captura y Relevo repartidas. Al entrar, cada una ve el aviso de su nivel y sus insignias.
- **Tests:** cuatro en `DemoTest`, con la cola en `null` para que fallen si los eventos no salen en síncrono: total = suma del libro de cuentas y nivel acorde, «Primer vuelo» con la fecha de la primera liberación, cada insignia cumple sus reglas y un invitado no da puntos.

### Siguiente paso
#286: `/u/{username}` pasa a `/user/{username}`.

---

## [2026-12-04] #122 — Cierre de la v0.7.0 y retro de la iteración 6 (#301)
**Iteración:** 6 (v0.7.0)  ·  **Cierre**

### Hecho
- **#290 fusionada** (#272, la demo con puntos, niveles e insignias).
- **#286 cerrada sin hacer:** se programó `/user/{username}` con un 301 desde `/u/`, pero al verlo junto el PO prefiere la coherencia con `/b/` y `/c/`. Ninguna ruta cambia.
- **Para qué sirve `/c/`:** es la URL impresa en el QR y no puede cambiar nunca; la ficha (`/b/`) sí. Quien entra por ella casi seguro tiene el libro en la mano → #300 (la ficha le invita a capturarlo, backlog).
- **La v0.7.0 funciona entera:** puntos en un libro de cuentas inmutable, seis niveles, once insignias, perfil con la ficha de socio apaisada que gira, «Lo que han provocado tus libros», «Me ha servido» y 👍, el tope de 3 libros al día, eventos de dominio con listeners en cola y una demo que vive su historia.
- CHANGELOG `[0.7.0] - 2026-12-04`, versión `0.7.0`, README, lecciones nuevas en Aprendizajes y, en `CONTRIBUTING.md` §5, los comentarios etiquetados en las líneas clave de cada PR.
- **Consolidación v0.7.x planificada** (hito nuevo): #281 (género en el registro, obligatorio), #291 (editar un libro: los datos solo quien lo registró, sin ISBN y en 5 minutos; «Reportar un error» después), #292 (el interruptor de Mi zona sin texto), #293 (descargar la ficha de socio en A4 a doble cara, maqueta aprobada), #294 (sello «Registrado por ti» en Mis libros), #295 (punto del mapa ↔ fila en «Libros cerca») y #297 (quitar las versiones caducadas).
- **Backlog:** la campana de verdad (#298). La portada (#296) va a la v0.8.0, que pasa a llamarse «Blog y páginas públicas», con la épica #299. El panel (#273) espera a un refinamiento propio.

### Retro de la iteración 6
Borrador de Claude a partir del diario, repasado con el PO.

1. **¿Funcionaron las acciones de la retro anterior?**
   - **La #259 primero:** sí. Fue la primera PR y de ella salió además la #276 (`<x-notice>`), fuera del plan.
   - **Pregunta 11 con las piezas del sistema:** sí para lo planificado. El refinamiento comprobó que la cola y su worker existían y que Reverb no (el aviso sale al recargar). No previó que la transacción de la demo retrasara los eventos (#272).
2. **¿Qué decisiones cambiamos después?**
   - **#286:** decidida, programada y descartada. Dejaba unas rutas largas y otras cortas, y eso solo se vio con el resultado delante.
   - **#291:** editar un libro pasa a ser solo de quien lo registró, sin ISBN y en 5 minutos; sustituirá al ADR-0017.
   - **#285:** la vista previa de Mi cuenta con la ficha apaisada entró a mitad.
3. **¿Qué fallos llegaron al PO?**
   - El género en el registro (#281) se daba por incluido y estaba aparcado en otro hito.
   - El panel de avisos anunciaba versiones ya pasadas (#297).
   - «Mi zona activa» (#292) y la ficha sin botón de descarga (#293).
   - Detalles de UX que salieron al recorrer la web con la iteración terminada → el hito de consolidación v0.7.x.
4. **¿El ritmo es sostenible?** 13 PRs en unas 14 horas (del 3 de diciembre a las 23:07 al 4 a las 12:59), con fusiones hasta las 3:30. **El PO fusionaba confiando en las pruebas en local**, sin revisar los diffs. El resumen previo y el orden de revisión le sirven; falta que revisar cueste poco.
5. **¿Estamos más cerca de la frase?** Sí: ahora hay motivos para liberar y capturar, y el impacto se ve. «Lo que han provocado tus libros» responde al perfil detractor y las insignias, al adolescente. Faltan del QR a capturar (#254, #300) y producción.
6. **¿Qué sobra o falta?**
   - **Funciona:** los eventos de dominio (puntos, niveles, insignias y la demo, de los mismos listeners y sin tocar las Actions) y `/code-review`, que en la #286 cazó el 405 y el query perdido.
   - **Falta:** recorrer la web entera antes de cerrar, no solo cada historia.

### Decisiones (acciones para la v0.8.0)
- **PO y Claude:** después de cada release, un hito de consolidación `v0.X.x` para pulir la UX antes de la siguiente iteración. Se estrena con la v0.7.x.
- **Claude:** antes de cada cierre, un recorrido por la web completa con la demo (textos, huecos, versiones caducadas); lo que salga, a la consolidación.
- **Claude:** al abrir cada PR, comentarios en las líneas clave del diff con su etiqueta (🔴 Must see, 🟠 Should see, 🔵 Why this way, 🟢 Good for learning) y capturas si cambia una pantalla (`CONTRIBUTING.md` §5). Se quedan en GitHub para consultarlos más adelante.

### Siguiente paso
Etiqueta `v0.7.0` y release (PO) → cerrar la épica #24 y el hito → consolidación v0.7.x, empezando por las maquetas de #294 y #295.

---

## [2026-12-04] #123 — Sin versiones caducadas en la cabecera y la campana (#297)
**Iteración:** v0.7.x (consolidación)  ·  **Corrección**

### Hecho
- **Release `v0.7.0` publicada** (#302 fusionada). La épica #24 y el hito, cerrados. Versión `0.7.1-dev`.
- **Versiones caducadas fuera:** «Capturas de tus libros», «Libros liberados cerca» y «Zonas» anunciaban la v0.5.0; ahora dicen «próximamente», igual que «Mensajes privados» (antes «pronto»). Eventos (v0.9.0) y amigos (v0.10.0) se quedan. El pie de la campana cuenta que de momento avisamos por email, si los avisos están activados.
- **Para que no vuelva a pasar:** las versiones anunciadas, en `config/zbooks.php` (`coming_soon`); un test lee la última publicada del CHANGELOG y falla si alguna es igual o anterior (comprobado poniendo eventos en la 0.7.0).
- **Comentarios etiquetados:** decisión del PO tras la retro. «Why this way» y «Good for learning», en el código; «Must see» y «Should see», en el diff de la PR (`CONTRIBUTING.md` §5).

### Siguiente paso
Maquetas de #294 y #295 (PO, en la app). Mientras, #292 (el interruptor de Mi zona sin texto).

---

## [2026-12-05] #124 — Maquetas de #294 y #295
**Iteración:** v0.7.x (consolidación)  ·  **Diseño**

### Hecho
- **Maquetas en el lienzo** (fila «v0.7.x · Consolidación»), móvil y escritorio, y exportadas a `docs/diseno/v0.7.x` con su sección en el README de diseño.
- **#294, al revés de lo planteado:** los libros registrados por ti salen siempre y los capturados solo mientras los tienes, así que «De viaje» y «Retirados» solo pueden tener registrados. Se marca la excepción: sello «Capturado por ti» (mano con un libro), solo en «En tu estantería». En móvil, solo el icono con texto para el lector de pantalla y una leyenda. Hay que retitular la issue.
- **#295:** los puntos del mapa son botones en el orden de la lista («3. La sombra del viento, a 450 m»). Pulsar uno lo agranda con anillo dorado y resalta su fila (fondo, filo dorado y «Marcado en el mapa»), con la lista desplazada hasta ella; el ratón o el foco sobre una fila resalta su punto, y la selección se mantiene. En móvil, un globo con título, distancia y «Ver en la lista». Distancias reales de Gràcia y fechas en franja.
- **Cabecera:** las maquetas de la v0.5.0 tenían el logo antiguo y sin campana; desde la v0.7.x, el logo actual y la campana. El lienzo queda como evolutivo: las pantallas viejas no se tocan.

### Siguiente paso
Aprobar las maquetas y retitular #294 → #292 (el interruptor de Mi zona sin texto), #294 y #295. Pendiente de maqueta: #291 (editar un libro).


## [2026-12-05] #125 — El interruptor de Mi zona, sin texto (#292)
**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

### Hecho
- **Solo el switch:** fuera «activa» y «apagada» en el menú del perfil, el panel de móvil y Mi cuenta, y sus claves de `lang/es.json`. La accesibilidad no cambia: `role="switch"`, `aria-checked` y el nombre «Mi zona» por `aria-labelledby`. Sin zona sigue «elígela».
- **Test más fino:** el anterior buscaba «activa» en toda la página y lo habría encontrado igual en «activados» (pie de la campana). Ahora mira el texto dentro del botón.

### Siguiente paso
#294 (sello «Capturado por ti» en Mis libros) y después #295 (punto del mapa ↔ fila en Libros cerca).

---

## [2026-12-05] #126 — Sello «Capturado por ti» en Mis libros (#294)
**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

### Hecho
- **Se marca la excepción:** los libros que capturaste sin haberlos registrado llevan el sello «Capturado por ti» junto al título (`Book::isCaughtBy`, componente `x-caught-stamp`). Solo pueden estar en «En tu estantería»; los registrados van sin sello.
- **Debajo, dónde lo capturaste:** autor · «en <lugar>» y, en escritorio, la fecha. Sale de la última entrada del diario (ya cargada con `latestEntry` en `ShowShelf`).
- **No solo con color:** en escritorio el sello lleva el texto; en móvil, solo para el lector de pantalla (`sr-only lg:not-sr-only`) y con una leyenda arriba de la lista.
- **Privacidad:** test de que la ficha pública no dice quién lo registró ni quién lo capturó.

### Siguiente paso
#295 (punto del mapa ↔ fila en Libros cerca).

---

## [2026-12-05] #127 — Comentarios etiquetados y revisión del código
**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

### Hecho
- **30 comentarios «Why this way» y «Good for learning»** en 20 ficheros: decisiones (bloquear la fila del usuario para el tope diario, la foto fuera de la transacción, la Policy frente a la comprobación bajo bloqueo, cuadrar los puntos de una reseña por estado, el nivel guardado, el ZBID aleatorio, la hora pública en franja, la rejilla de la zona en metros, el token de reclamar con hash) y técnicas (`lockForUpdate`, `insertOrIgnore` con clave de idempotencia, `increment` atómico, `ShouldDispatchAfterCommit`, `SerializesModels` y `deleteWhenMissingModels`, `handle…()` con el descubrimiento de eventos, `DISTINCT ON`, `LAG`, `ST_MakeLine` con geography, `chunkById`, `#[Locked]` de Livewire, `Crypt` con MAC).
- **Sin issue:** es didáctico y no cambia lo que hace la app (acordado con el PO).
- **Revisión de `app/` (modelos, consultas, controladores y el resto), sin tocar el código:** lo encontrado queda en issues.
  - v0.7.x: índices que faltan en las claves foráneas (#308), Open Library fuera de la transacción al registrar (#309), modo estricto fuera de producción (#310), controladores con `#[CurrentUser]`, `Route::pattern` y límites con nombre (#311), diagramas de clases por flujo (#312) y el bug de Nominatim, que guarda un error en caché 7 días y da 500 con un timeout (#316).
  - Backlog: partir `BookController` (#313, Propuesta), la última ubicación en `books` para que Libros cerca use el índice GiST (#314) y colas con prioridades, reintentos y backoff (#315).
  - Menor, sin issue: el límite del botón de likes comprueba y suma en dos pasos.
- **Revisión de las migraciones:**
  - Bien: `CHECK` en estados, tipos y ZBID; el índice único parcial de la zona habitual; `lower(username)` único; añadir `public_id` en tres pasos (columna nula, relleno por lotes, `NOT NULL` y único); los `down()` que deshacen también los datos.
  - Hay migraciones con fecha futura (`2026_12_06` a `2026_12_09`): una nueva con la fecha de hoy iría delante. La regla, en la guía del desarrollador.
  - `add_level_to_users_table` usa `App\Enums\Level`, en contra de la propia guía. No se toca (ya está en `master`); queda como ejemplo en la guía.
  - #308 corregida: `user_zones.user_id` ya tiene índice (el parcial de la zona habitual); se añade que borrar una cuenta (#218) recorrerá las tablas sin índice en sus claves hacia `users`.
  - Menor, sin issue: `reports.reason`, `point_transactions.action`, `user_badges.badge` y `users.level` no tienen `CHECK`, a diferencia de los demás enums de texto.
- **Revisión de las vistas Blade:**
  - Bien: los `{!! !!}` son SVG propios o traducciones con lo variable pasado por `e()`; las vistas públicas no dicen quién registró ni quién tiene un libro (ADR-0010); la nota oculta no sale en la etiqueta; imágenes con `alt`, botones de icono con texto para el lector de pantalla.
  - #317: Mi zona se consulta dos veces en cada página con sesión (el resumen de usuario se incluye en el menú y en el panel de móvil), la ficha llama a `Report::keysReportedBy()` desde la vista y `AchievementBanner` borra los avisos al pintar la página (un GET con efectos).
  - #234 (cursor de manita): comentario con una regla de CSS base, porque Tailwind v4 ya no pone `cursor: pointer` en los botones y solo 7 de 57 lo llevan.
  - Menor, sin issue: hay unos 70 SVG en línea y algunos se repiten (el candado, 6 veces); un componente de iconos los dejaría en un sitio.
- **Revisión de la configuración de Docker:**
  - Bien: usuario sin privilegios con el UID y el GID del host; versiones fijas; healthchecks en `db` y `redis`, y la app espera a que estén sanos; la base de tests y las extensiones se crean al iniciar el volumen, igual que en la CI; nginx solo ejecuta `index.php` y niega los ficheros ocultos; el límite de subida coincide en nginx y PHP (12 MB); Xdebug apagado salvo con `XDEBUG_MODE`.
  - #318: los puertos se publican en todas las interfaces (en una red compartida se llega a PostgreSQL con `secret` y a Mailpit), Mailpit va con `latest` y el `php.ini` dice `Europe/Madrid` mientras la app trabaja en UTC.
  - #319 (épica #28): solo hay imagen de desarrollo; la de producción, multi-etapa con app, worker y scheduler, como en *DevOps with Laravel*.
  - #315 corregida: el worker ya reintenta con `--tries=3 --backoff=10`; lo que falta es afinarlo por listener y separar las colas.

### Siguiente paso
Fusionar esta PR. Después, #295, #316, #309 y #308 en la terminal; los diagramas (#312), desde el chat.

---

## [2026-12-05] #128 — Diagramas de clases por flujo (#312)
**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

### Hecho
- **`docs/diagramas/10-clases-por-flujo.md`:** siete `classDiagram` de Mermaid, uno por flujo (cuenta y perfil; registrar y Mis libros; liberar, capturar y reclamar; ver un libro y Libros cerca; reseñas y likes; moderación; gamificación), con controladores, Form Requests, Policies, Actions, clases del dominio, eventos, listeners y notificaciones.
- **Las 33 Actions**, cada una en el flujo en que se usa aunque no sea la que lanza la petición (`RateWork` y `TraceJourney` desde `ShowBook`, `RaiseLevel` desde `RecordPoints`, `BadgeCriteria` desde `AwardBadges`), y una tabla final con quién llama a cada una.
- Comprobados con `mermaid-cli`: los siete se dibujan sin errores.
- **#320:** los detalles de código de la revisión que no tenían issue (límite de likes en un paso, `CHECK` en los enums que faltan, `$fillable` explícito y un componente de iconos), en la v0.7.x.
- **Diagrama de clases en las PRs (decisión del PO):** sección «Clases que intervienen» en la plantilla, con un `classDiagram` de solo las clases de la PR cuando añade o cambia clases; si cambia un flujo, también `10-clases-por-flujo.md`. En las issues no: como mucho, de borrador en el refinamiento de una historia grande. En `CONTRIBUTING.md` §5 y `CLAUDE.md`.
- **Documentación del proyecto:** se habla de Obsidian frente a Confluence; propuesta de Claude, abrir `docs/` como bóveda de Obsidian (pendiente de decidir).

### Siguiente paso
#295, #316, #309 y #308 en la terminal.

---

## [2026-12-05] #129 — Libros cerca: punto del mapa ↔ fila (#295)
**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

### Hecho
- **Los puntos son botones:** en el orden de la lista y con nombre («3. Título, a 0,5 km»). Leaflet les da `tabindex` y `role="button"`, pero un `div` no responde a Intro como un `<button>`: el test de navegador lo cazó y se escuchan Intro y espacio a mano. El mapa pasa de `role="img"` a `role="group"`, porque una imagen esconde los botones que lleva dentro.
- **En los dos sentidos:** el estado de Alpine (`selected`, `lit`) sube al contenedor de mapa y lista. Pulsar un punto marca su fila. En escritorio, la lista (con scroll propio) va hasta la fila; en móvil se abre un globo con «Ver en la lista», que baja hasta la fila y le pone el foco. El ratón o el foco en una fila resaltan su punto.
- **El globo se monta con `textContent`:** el título lo escribe quien registró el libro.
- **La review:** un toque en una fila manda un `mouseenter` emulado sin `mouseleave`, y el punto se quedaba resaltado. Las filas escuchan `pointerenter`/`pointerleave` y descartan los toques. Además, un globo abierto en móvil se cierra si, tras ensanchar la ventana, se marca otro punto con el teclado (con el ratón ya lo cerraba Leaflet).
- **`make navegador`:** seis tests nuevos (pulsar, pasar por la fila, teclado, globo en móvil, toque y globo al ensanchar), 25 en verde.

### Siguiente paso
Cuando se fusione #295: #316, #309 y #308 en la terminal, y la maqueta de #291 (editar un libro).
