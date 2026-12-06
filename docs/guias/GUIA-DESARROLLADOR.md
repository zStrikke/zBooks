# Guía del desarrollador

Lo práctico para trabajar en zBooks cada día. Las normas completas están en [`CONTRIBUTING.md`](../../CONTRIBUTING.md); para instalar el proyecto, en el [README](../../README.md#cómo-arrancarlo).

**Índice:** [Comandos](#1-comandos) · [Flujo de trabajo](#2-flujo-de-trabajo) · [Qué archivo consultar](#3-qué-archivo-consultar) · [Casos frecuentes](#4-casos-frecuentes) · [Trabajar con Claude](#5-trabajar-con-claude)

## 1. Comandos

Se ejecutan desde la raíz del proyecto y corren dentro de Docker: no hace falta PHP en tu equipo. `make help` los lista todos.

### Día a día

| Comando | Para qué |
|---|---|
| `make up` / `make down` | Arrancar o parar el entorno |
| `make status` | Cómo está todo, en un segundo más o menos: contenedores, web, Mailpit, Vite, Xdebug, migraciones pendientes, cola, rama frente a `origin`, hook de pre-push, assets y Chromium. ✓ bien, ✗ hay que hacer algo (lo dice entre paréntesis), · apagado sin problema. No cambia nada ni sale a internet |
| `make descargar-docs` | Baja la carpeta `docs/` de `master` en GitHub a `zbooks-docs-AAAA-MM-DD.zip` (`destino=<ruta.zip>` para elegir dónde) |
| `make post-pull` | Después de un `git pull`: ejecuta lo que haga falta para que el entorno siga funcionando y te dice qué hizo ([ver abajo](#después-de-un-git-pull)) |
| `make front` | Vite en modo desarrollo: los cambios de CSS y JS se ven al momento |
| `make shell` | Terminal dentro del contenedor de la app |
| `make artisan c="route:list"` | Cualquier comando de Artisan |
| `make composer c="require foo/bar"` | Cualquier comando de Composer |
| `make migrate` / `make fresh` | Migraciones / recrear la base con datos de prueba |
| `make demo` | Demo de Barcelona: diez personas ficticias, casi cincuenta libros y todas las variantes del viaje y de «Libros cerca», con los puntos, niveles e insignias que les tocan por su historia. Al acabar lista qué enseña cada persona (contraseña `demo-zbooks`). Borra **todos** los datos y empieza de cero (`migrate:fresh --seed`): solo para enseñarlo antes de tener datos de verdad. Nunca en producción |
| `make logs s=app` | Logs de un servicio |
| `make queue-restart` | Reinicia el worker de la cola (servicio `queue`) para que use el código nuevo. Los emails llegan a Mailpit: http://localhost:8025 |
| `make psql` | Consola de PostgreSQL |
| `make xdebug` / `make xdebug-off` / `make xdebug-test c="…"` | Depurar paso a paso con VS Code: las páginas o unos tests ([ver abajo](#depurar-con-xdebug-vs-code)) |

### Calidad: antes de cada push

| Comando | Qué hace |
|---|---|
| `make format` | **Corrige** el estilo con Pint. Primero este |
| `make lint` | Comprueba el estilo sin tocar nada |
| `make analyse` | Análisis estático con Larastan: tipos, métodos inexistentes, errores de Eloquent |
| `make insights` | Puntúa el código; falla por debajo de 90 en cualquier categoría |
| `make test` | Todos los tests, contra PostGIS (base `zbooks_testing`) |
| `make test c="--filter=health"` | Solo los tests cuyo nombre contiene «health» |
| `make test c="--filter=A\|B"` | Los tests de A o de B: `--filter` es una expresión regular y el `\|` va tal cual a Pest (#206) |
| `make test c='--filter="sin sesión"'` | Comillas simples o dobles dentro de `c` para un argumento con espacios (sin escapes dentro) |
| `make navegador` | Los tests de navegador (mapas en Chromium); la primera vez descarga Chromium |
| **`make check`** | **Todo lo anterior, en el orden de la CI.** Si pasa aquí, pasa en GitHub. Muestra una línea por paso (✓/✗), la salida solo de los que fallan y qué hacer para arreglarlos |

La rutina antes de cada `git push`:

```bash
make format && make lint analyse
make test c="--filter=<lo que has tocado>"
make test c="--group=critico"
```

La suite completa y PHP Insights los pasa la CI en cada push; si falla algo de otra parte, se corrige en la misma PR. **`make check` completo en local** solo con cambios transversales (migraciones, modelos compartidos, middleware, refactors amplios) o cuando la CI falla y quieres reproducirlo.

**`make panel`** genera el panel del proyecto en `storage/app/panel/index.html` (fuera de git). Ejecuta los tests y PHP Insights y junta en un solo HTML, que abre con doble clic y sin internet:
- **Resumen:** versión, tests, Actions, PRs y commits, notas de Insights y tablas;
- **Tests**, agrupados por fichero, con duración y los críticos en rojo;
- **Base de datos:** el esquema real, con un diagrama ER generado para compararlo con el diagrama 06;
- **Datos:** filas por tabla;
- **Actions:** qué hacen, sus reglas y quién las usa;
- **Rutas**, con su middleware;
- **Calidad**, con los avisos de Insights agrupados;
- **Pantallas validadas** de `docs/diseno`;
- **Contenedores** de Docker Compose.

Tarda lo que los tests más Insights (un par de minutos). Las PRs las cuenta con la API de GitHub: sin conexión, la tarjeta lo dice.

> **Para no olvidarlo:** el repo trae un *hook* de Git en `.githooks/pre-push` que ejecuta `make lint analyse` antes de cada push y lo cancela si falla. Con el entorno parado no bloquea: avisa y deja subir, y lo comprobará la CI. `make setup` lo activa; en una copia ya instalada, `make hooks` (una vez). Para saltártelo una vez (por ejemplo, para subir un trabajo a medias): `git push --no-verify`.

## 2. Flujo de trabajo

```
1. ISSUE
   Tablero: la issue pasa de Todo a In Progress y te la asignas.
   ¿No existe? Créala con su plantilla (historia, técnica o bug).
        │
2. RAMA, desde master actualizado
   git switch master && git pull && make post-pull
   git switch -c feature/10-registro-web        (feature | fix | docs | chore)
        │
3. CÓDIGO + TESTS
   Commits pequeños y convencionales:
   git commit -m "feat(auth): verificación de email en el registro"
        │
4. ANTES DEL PUSH
   make format && make lint analyse
   tests de lo tocado + grupo critico (la suite entera, en la CI)
   CHANGELOG (Unreleased), diario, ADR o diagramas si aplica
        │
5. PUSH + PR
   git push -u origin feature/10-registro-web
   PR con la plantilla: qué cambia, «Closes #10», cómo probarlo, checklist
   Tablero: In Review
        │
6. REVISIÓN
   CI en verde (calidad + tests).
   Comentarios en las líneas → cambios en la misma rama → push.
   Al revisar, enviar siempre con «Finish your review».
        │
7. FUSIÓN
   Con aprobación y CI en verde. «Closes #10» cierra la issue (Done).
   git switch master && git pull && git branch -d feature/10-registro-web
```

**Nombres:**
- Rama: `tipo/<nº issue>-<descripción-corta>`, por ejemplo `fix/42-zbid-duplicado`.
- Commit: `tipo(ámbito): descripción en minúscula`. Tipos: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`.
- PR: el título con el mismo formato que un commit, y el número de la issue al final: `feat(auth): registro en la web (#10)`.

## 3. Qué archivo consultar

| Momento | Archivo |
|---|---|
| Dudas sobre el proceso | [`CONTRIBUTING.md`](../../CONTRIBUTING.md) |
| Instalar o arrancar el proyecto | [`README.md`](../../README.md) |
| Ver todos los atajos | `Makefile` (`make help`) |
| Crear una issue | `.github/ISSUE_TEMPLATE/` (se elige al crearla en GitHub) |
| Abrir un PR | `.github/pull_request_template.md`: la checklist de terminado |
| Saber qué comprueba la CI | `.github/workflows/ci.yml` |
| Apuntar tu cambio | [`CHANGELOG.md`](../../CHANGELOG.md), sección `Unreleased` |
| Contar la sesión | [`docs/proceso/diario/`](../proceso/diario/README.md), una nota por sesión con la plantilla del README |
| Tomar una decisión importante | [`docs/adr/`](../adr/): índice y `0000-plantilla.md` |
| Cambia el alcance, un requisito o el plan | [`docs/analisis/cambios-pendientes.md`](../analisis/cambios-pendientes.md) |
| Cambia el diseño (tablas, clases, flujos) | [`docs/diagramas/`](../diagramas/), en el mismo PR |
| Una herramienta se queja | `pint.json`, `phpstan.neon`, `config/insights.php` |

## 4. Casos frecuentes

### Empezar y organizarse

**¿Dónde busco la tarea que toca hacer ahora?**
En el **tablero de GitHub Projects**, columna **Todo**: son las issues del hito actual, listas para empezar. Coge la que acordemos (o la primera, si el orden ya está decidido), asígnatela y muévela a **In Progress**. Lo que está en **Backlog** es de iteraciones futuras: no se empieza sin refinarlo antes. Desde la terminal también puedes verlas: `gh issue list --milestone "v0.2.0 · Usuarios y auth"`.

**¿Puedo evitar crear la rama a mano?**
Sí, de tres formas. Todas enlazan la rama con la issue:
- **VS Code:** la extensión oficial **GitHub Pull Requests** tiene una vista de issues. Clic derecho en una issue → *Start Working on Issue* crea la rama y te cambia a ella. Para que use nuestro formato, en los ajustes de VS Code:
  ```json
  "githubIssues.issueBranchTitle": "feature/${issueNumber}-${sanitizedIssueTitle}"
  ```
  Cambia `feature` por `fix`, `docs` o `chore` cuando toque, o renombra la rama después (ver más abajo). La misma extensión crea y revisa PRs sin salir del editor.
- **GitHub CLI:** `gh issue develop 10 --name feature/10-registro-web --checkout`.
- **Web:** en la issue, panel derecho → *Development* → *Create a branch*.

**La tarea crece o descubro otro problema mientras trabajo.**
No lo metas en el mismo PR: crea una issue nueva (con su plantilla) y sigue con lo tuyo. Un PR pequeño se revisa en minutos; uno grande, en días.

**Tengo que tomar una decisión técnica (paquete, patrón, estructura).**
Si afecta a más de una issue o es difícil de deshacer, escribe un ADR con `docs/adr/0000-plantilla.md` y enlázalo en el PR. Si dudas, coméntalo en la issue antes de programar.

### Después de un `git pull`

Un pull puede traer cosas que el código no aplica solo: una dependencia nueva, una migración, una fuente o colores nuevos en el CSS. Si no ejecutas su comando, la página puede romperse o verse sin estilos aunque el código esté bien.

**`make post-pull`** mira qué ficheros han llegado desde el último pull o merge, **ejecuta en orden los comandos que hacen falta** y acaba con un resumen:

```
Resumen
  ✓ make composer c=install
  ✓ make assets
  ✓ make migrate
  ✓ make queue-restart
  ⚠ a mano · Variables de entorno: compara tu .env con .env.example y añade las variables nuevas
```

- **Comprueba siempre el enlace `public/storage`** (aunque el pull no lo toque) y lo crea si falta: sin él, las fotos de perfil dan 403.
- **Nunca ejecuta lo que borra datos o toca tus ficheros:** `make fresh` (seeders) y el `.env` salen como aviso ⚠ para que decidas tú.
- **Si un comando falla,** se para, enseña sus últimas líneas y deja los siguientes como pendientes. Arréglalo y vuelve a lanzarlo: repetir lo que ya se hizo no hace daño.
- `make post-pull ver=1` solo lista, sin ejecutar nada.
- `make post-pull desde=v0.1.0` compara con otro punto (cualquier commit, rama o etiqueta).

| Si cambia… | Ejecuta | Por qué |
|---|---|---|
| `docker/`, `docker-compose.yml` | `make build && make restart` | La imagen o los servicios son otros |
| `composer.json` / `composer.lock` | `make composer c=install` | Paquetes de PHP nuevos o actualizados |
| `package.json` / `package-lock.json` | `make assets` (y reinicia `make front` si lo usas) | Paquetes del front nuevos, como una fuente |
| `resources/css/`, `resources/js/`, `vite.config.js` | `make assets`, o `make front` mientras desarrollas | El CSS y el JS compilados (`public/build`) son los de antes |
| `database/migrations/` | `make migrate` | Tablas o columnas nuevas |
| `database/seeders/`, `database/factories/` | `make fresh`, solo si quieres los datos de prueba nuevos | Borra los datos de desarrollo |
| `.env.example` | Copia a tu `.env` las variables nuevas | Tu `.env` no está en Git |
| `app/`, `config/` o `lang/` | `make queue-restart` | El worker de la cola carga el código, la configuración y las traducciones al arrancar |

`make post-pull` los ejecuta en el orden de la tabla. Si tras eso algo falla, sigue con [Arreglar errores](#arreglar-errores).

Ejemplo: tras el pull que trajo la ficha de socio (#16), la página se veía sin colores hasta ejecutar `make assets`, porque `package.json` traía la fuente de la firma y `app.css` los colores nuevos.

### Cambiar de tarea

**Ha surgido algo prioritario. ¿Hago stash o subo mis cambios a la rama?**
Depende de cuánto tiempo vayas a estar fuera:
- **Un rato (minutos u horas):** `git stash push -m "registro a medias"`, cambias de rama, y al volver `git stash pop`. Ojo: el stash solo existe en tu equipo y es fácil olvidarlo (`git stash list` lo muestra).
- **Más tiempo, o si quieres tenerlo a salvo:** un commit temporal en tu rama y push.
  ```bash
  git add -A && git commit -m "wip: registro a medias" --no-verify
  git push --no-verify
  ```
  Al volver, sigue trabajando encima. Antes de abrir el PR puedes deshacer ese commit sin perder los cambios con `git reset --soft HEAD~1` y volver a hacer commits limpios (si ya lo habías subido, el siguiente push necesita `--force-with-lease`).

Recomendación: **el commit temporal**. Queda en GitHub y no se pierde aunque se rompa tu equipo.

**`master` ha avanzado mientras trabajaba en mi rama.**
Trae los cambios y pon tu rama encima:
```bash
git fetch origin
git rebase origin/master
# si hay conflictos: resuélvelos, git add <fichero>, git rebase --continue
make check
git push --force-with-lease
```
`--force-with-lease` reescribe tu rama en GitHub, pero se niega si alguien más ha subido algo que tú no tienes. Nunca uses `--force` a secas, y nunca sobre `master`.

### Arreglar errores

**He hecho cambios y el proyecto ya no funciona.**
Ve de lo más barato a lo más drástico:
1. **¿Qué he tocado?** `git status` y `git diff`.
2. **Probar sin mis cambios:** `git stash`, comprueba si funciona y `git stash pop` para recuperarlos. Si sin ellos funciona, el problema está en tu código.
3. **Descartar los cambios de un fichero:** `git restore <fichero>`. De todos: `git restore .` (irreversible para lo que no está en un commit).
4. **Cachés de Laravel:** `make artisan c="optimize:clear"`.
5. **Dependencias o front desactualizados** (tras un `git pull`): `make post-pull` lo pone al día; ver [Después de un `git pull`](#después-de-un-git-pull).
6. **Las fotos subidas no se ven (403 en `/storage/…`):** falta el enlace `public/storage`. `make post-pull` lo crea, o a mano: `make artisan c=storage:link`.
7. **Base de datos:** `make migrate`; si sigue mal, `make fresh` (borra los datos de desarrollo).
8. **Imagen de Docker** (tras cambios en `docker/`): `make build && make restart`.
9. **Desde cero:** `docker compose down -v` (borra las bases de datos) y `make setup`.

**Una página da `LazyLoadingViolationException`, `MissingAttributeException` o `MassAssignmentException`.**
Es el modo estricto de Eloquent (#310), activo fuera de producción:
- **Carga perezosa:** una relación leída en un bucle sin cargarla antes. Añade `with('relacion')` a la consulta, o `loadMissing('relacion')` si ya tienes la colección. En el worker de la cola no lanza: se apunta en el log («Carga perezosa de […]»), así que míralo con `make logs` si un email no llega.
- **Atributo que falta:** se lee una columna que no se seleccionó (`select(...)`) o que no existe. En los tests, suele ser una columna nueva de `users`: si tiene valor por defecto, ponlo también en `User::$attributes`; si puede ser null, en la factory. `actingAs()` trata al usuario como uno leído de la base de datos.
- **Asignación en masa:** un campo que el modelo no permite asignar con `create()` o `fill()`.

**Red de seguridad:** `git reflog` muestra todo lo que ha apuntado tu rama, incluso commits «perdidos» tras un reset. `git reset --hard <hash>` vuelve a cualquiera de esos puntos.

**He hecho commits en `master` (o en la rama equivocada).**
`master` está protegida, así que el push fallará: no hay daño en GitHub. Para moverlos a una rama de trabajo, **si aún no los has subido**:
```bash
# Estás en master con los commits de más
git switch -c feature/10-registro-web     # la rama nueva se lleva los commits
git switch master
git reset --hard origin/master            # master vuelve a estar como en GitHub
git switch feature/10-registro-web
```
Si los hiciste en **otra rama de trabajo**, cópialos a la buena y quítalos de la equivocada:
```bash
git log --oneline                          # apunta los hashes
git switch rama-buena && git cherry-pick <hash1> <hash2>
git switch rama-equivocada && git reset --hard HEAD~2   # 2 = número de commits a quitar
```

**Quiero cambiar el último commit.**
- Solo el mensaje o añadir algo que olvidé: `git add <fichero>` y `git commit --amend`.
- Deshacerlo pero conservar los cambios: `git reset --soft HEAD~1`.

Si ya lo habías subido, el siguiente push necesita `--force-with-lease`.

**Me equivoqué en el nombre de la rama.**
`git branch -m nombre-nuevo`. Si ya estaba en GitHub: `git push origin -u nombre-nuevo` y `git push origin --delete nombre-viejo` (si tiene un PR abierto, mejor dejar el nombre como está).

### Calidad y CI

**Pint, Larastan o PHP Insights se quejan.**
- **Pint:** `make format` lo arregla solo.
- **Larastan:** casi siempre falta un tipo (`: string`, `@return array<int, Book>`) o se llama a algo que no existe. El mensaje dice el fichero y la línea.
- **PHP Insights:** `make insights` dice qué regla falla. Si choca con Pint, manda Pint (las reglas que chocan ya están quitadas en `config/insights.php`).

No añadas excepciones ni bajes niveles para que pase: coméntalo en el PR. La única exclusión es el código del panel (`app/Panel`), una herramienta de desarrollo: Pint y Larastan sí lo revisan.

**Marcar un test como crítico.**
Los tests que protegen seguridad, privacidad o datos llevan `->group('critico')` detrás del `it(...)`. El panel los cuenta y los pinta en rojo, y `make test c="--group=critico"` ejecuta solo esos. Si escribes uno de ese tipo, márcalo en el mismo PR.

**Tests de navegador (mapas).**
Pest no ejecuta JavaScript. Los tests de `tests/Browser` (#167) abren las páginas en Chromium con Pest Browser y Playwright, y comprueban que los mapas de Leaflet arrancan. Van en el grupo `navegador`, que la suite normal excluye: `make test` no los lanza. En la CI tienen su propio job, «Navegador»; si fallan, la captura de la página queda como artefacto del job. Nada sale a internet: las teselas son una imagen en línea y Nominatim se simula con `Http::fake`. **En local, `make navegador`**: la imagen trae Node y las dependencias de Chromium, y la primera vez descarga Chromium en el volumen `playwright` (#202). Usan los assets compilados aunque Vite esté en marcha, así que, si has tocado JS o CSS, antes `make assets`.

**En local pasa y en la CI falla.**
- Mira el paso que falla en la pestaña *Checks* del PR: los errores salen también anotados en las líneas del código.
- Causas típicas: un fichero sin añadir al commit (`git status`), una migración o un `.env` que solo existe en tu equipo, o un test que depende del orden o de la hora.
- `make check` debe pasar con un `make fresh` reciente.

**Me piden cambios en la revisión.**
Haz los cambios en la misma rama, commit y push: el PR se actualiza solo. Contesta en cada hilo («Hecho en abc123» o por qué no) y marca la conversación como resuelta.

### Probar los emails

**¿Dónde llegan los emails en local?**
A **Mailpit**: http://localhost:8025. Es una bandeja de entrada falsa: recoge todos los emails que manda zBooks en local, a cualquier dirección, y no envía nada de verdad. Además del mensaje enseña sus cabeceras y el código (HTML y texto), que es más o menos lo que ve un proveedor de correo real.

- Los emails van en cola: con `make up` el servicio `queue` ya los envía. Si cambias el código de una notificación, `make queue-restart`.
- **Verificar el email o cambiar la contraseña:** crea una cuenta o pide «He olvidado mi contraseña».
- **Han capturado tu libro** (#133): libera un libro con una cuenta y captúralo con otra, o sin sesión.
- **Reclamar una captura** (#132): sin sesión, captura un libro con «Me lo quedo para leerlo» y pon un email cualquiera (`yo@prueba.test`). El enlace del mensaje lleva a quedarse la captura.

**¿Y las tareas programadas?**
Las ejecuta el servicio `scheduler` (`schedule:work`), que arranca con `make up`. Están en `routes/console.php` y se listan con `make artisan c="schedule:list"`. Cada una arranca un proceso nuevo, así que no hay que reiniciar nada al cambiar código.

- **Perdido a los 12 meses** (#225): cada noche. Para probarlo sin esperar, cambia la fecha de las entradas del diario de un libro liberado (`make psql`) y lánzala a mano: `make artisan c="zbooks:mark-lost"`.

**¿Y en producción?** Los emails los entrega un proveedor (por decidir en el despliegue, v0.6.0), que guarda un registro técnico de cada envío (a quién, asunto, si llegó) durante unos días. zBooks no guarda el email de los invitados, pero ese registro existe: hay que configurar la retención mínima y contarlo en la política de privacidad.

### Depurar con Xdebug (VS Code)

La imagen trae Xdebug **apagado**: encendido, los tests y PHP Insights van más lentos. Se enciende con la variable `XDEBUG_MODE` sin reconstruir nada, y solo se para cuando se lo pides con el disparador `XDEBUG_TRIGGER` (#210).

**Preparar VS Code (una vez).** Instala la extensión *PHP Debug* (`xdebug.php-debug`) y crea `.vscode/launch.json` (la carpeta `.vscode` no va al repo):

```json
{
  "version": "0.2.0",
  "configurations": [
    {
      "name": "Xdebug (Docker)",
      "type": "php",
      "request": "launch",
      "port": 9003,
      "pathMappings": { "/var/www/html": "${workspaceFolder}" }
    }
  ]
}
```

Pon un punto de ruptura y arranca «Xdebug (Docker)» (F5): VS Code queda escuchando en el puerto 9003.

**Una página.** `make xdebug` enciende Xdebug en la app. Luego, una de dos:
- **La extensión *Xdebug Helper*** del navegador, en «Debug»: manda la cookie `XDEBUG_SESSION` en todas las peticiones (también formularios y POST) hasta que la apagas. La más cómoda.
- **Sin extensión:** abre una vez http://localhost/?XDEBUG_SESSION_START=1, que deja la misma cookie; `?XDEBUG_SESSION_STOP=1` la quita.

VS Code se para en el punto de ruptura; sin la cookie, las páginas van como siempre.

**¿Está encendido?** `make status` lo dice (🐛 encendido). **`make xdebug-off` lo apaga.** Ojo: `make up` y `make restart` también, así que tras ellos, otra vez `make xdebug`.

**Un test.** `make xdebug-test c="--filter=portada"`: no hace falta `make xdebug`, enciende Xdebug solo para esos tests.

**Un job de la cola** (un email, por ejemplo). El disparador de la página no llega al job: el worker es otro proceso. Para el worker de siempre y lanza uno a mano con Xdebug, que procesa un job y termina:

```bash
docker compose stop queue
# haz en la web lo que encola el job y, con VS Code escuchando:
docker compose exec -e XDEBUG_MODE=debug -e XDEBUG_TRIGGER=1 app php artisan queue:work --once
make up   # vuelve el worker de siempre
```

**VS Code no se para.**
- ¿Está escuchando? La barra de abajo se pone naranja.
- `make shell` y `echo $XDEBUG_MODE`: tiene que decir `debug` (con `make xdebug-test`, ya lo pone él).
- ¿Llega a conectar? Xdebug calla los avisos; para verlos, `docker compose exec -e XDEBUG_MODE=debug -e XDEBUG_TRIGGER=1 -e XDEBUG_CONFIG="log_level=7" app php -r 'echo 1;'`. «Could not connect to debugging client» quiere decir que no llega al PC.
- Un cortafuegos en el PC (`ufw`) puede cortar esa conexión al puerto 9003. Mira la red de Docker con `docker network inspect zbooks_default -f '{{(index .IPAM.Config 0).Subnet}}'` y ábrela: `sudo ufw allow from <esa red> to any port 9003`.

### Base de datos y dependencias

**Necesito cambiar una tabla.**
Crea una migración nueva: `make artisan c="make:migration add_locale_to_users_table"`. **Nunca edites una migración que ya está en `master`**: otros ya la han ejecutado. Actualiza el diagrama ER (`docs/diagramas/06-er.md`) en el mismo PR.

- **La fecha del nombre decide el orden.** `make:migration` le pone la de hoy, pero hay migraciones con fecha futura (hasta `2026_12_09_…`). Antes de crear una, mira la última (`ls database/migrations | tail -1`) y, si es posterior a hoy, renombra la nueva para que vaya detrás. Si va delante, en una base nueva se ejecutará antes que tablas de las que puede depender y, en una base que ya existe, después: los entornos acaban con historias distintas.
- **Escribe en ella lo que necesite, sin usar las clases de la app** (modelos, enums, Actions): si mañana cambian o desaparecen, una migración vieja tiene que seguir funcionando igual. Hay una excepción ya fusionada: `add_level_to_users_table` usa `App\Enums\Level`. No se toca, porque ya está en `master`.
- **Un enum de texto, con su `CHECK`** (`ALTER TABLE … ADD CONSTRAINT … CHECK (col IN (…))`), como `books.status` o `journal_entries.type`. Un valor nuevo es una migración que quita el `CHECK` y lo vuelve a crear.

**Necesito datos en la base de datos: ¿migración o seeder?**

| Tipo de dato | Ejemplo | Dónde |
|---|---|---|
| **De referencia:** la aplicación no funciona sin ellos, en ningún entorno | Roles, catálogo inicial de `areas` | **Migración**, con `DB::table()->insertOrIgnore()` y los valores escritos en ella (no con modelos ni enums, que pueden cambiar). Un valor nuevo es una migración nueva |
| **De desarrollo o de prueba** | El admin de desarrollo, usuarios y libros falsos | **Seeder** (`make fresh`). Nunca en producción |

Si un enum de PHP refleja datos de referencia (como `App\Enums\Role`), un test comprueba que la base de datos y el enum coinciden.

**Necesito un paquete nuevo.**
`make composer c="require vendor/paquete"` (o `require --dev` si es solo para desarrollo). Sube `composer.json` y `composer.lock` juntos. Si es una pieza importante (autenticación, permisos, mapas), va con un ADR.

### Documentación

**¿Dónde apunto lo que he hecho?**
- **CHANGELOG:** una línea en `Unreleased` por cada cambio visible.
- **Diario:** una entrada por sesión de trabajo, una nota en `docs/proceso/diario/` con la plantilla de su README.
- **Análisis funcional:** si cambia el alcance, un requisito o el plan, una línea en `docs/analisis/cambios-pendientes.md`.

## 5. Trabajar con Claude

Claude lee [`CLAUDE.md`](../../CLAUDE.md) al empezar cada chat: ahí están las reglas de trabajo. Si una regla cambia, se cambia ahí.

**Dónde abrir Claude**

| Herramienta | Para qué | Por qué |
|---|---|---|
| **Claude Code en la terminal** (en el PC del PO) | Programar: historias, refactors, correcciones de una PR | Usa el entorno Docker: escribe el test, lo ve fallar con `make test`, programa y lo ve pasar. También `make`, `git` y `gh` (PRs, comentarios) |
| **Claude Code en VS Code** | Lo mismo, cuando el PO quiere revisar cambio a cambio | Es el mismo Claude Code: ve el fichero abierto y la selección, y enseña los cambios como diff en el editor |
| **App de escritorio o web** (claude.ai) | Pensar: refinamiento, alcance, retros, issues, maquetas, revisar una PR con calma | No necesita el entorno. Si la sesión corre en la nube, no tiene el Docker del PO: los tests no se pueden ejecutar (pasó en la #198 y en la PR 2 de la #195) |

Si en la app de escritorio sale código, se queda en una propuesta o una issue, y se programa en la terminal con sus tests.

**Una sola sesión por copia del repo.** Dos sesiones a la vez (terminal y VS Code, por ejemplo) que cambian de rama o editan ficheros se estropean el trabajo. Si hacen falta dos en paralelo, cada una en su `git worktree`, pero el entorno Docker es uno y monta la copia principal: desde un worktree, `make test` y Boost ven el código de la copia principal. Un worktree sirve para leer, escribir docs o preparar una rama, no para probarla.

**El modelo, según la tarea** (`/model`): Opus para el refinamiento, la arquitectura y las revisiones difíciles; Sonnet basta para historias ya refinadas y tareas mecánicas.

**Claude Code en la terminal, preparado para el proyecto** (#202)
- **Laravel Boost** (dependencia de desarrollo): servidor MCP con el que Claude consulta el esquema de la base de datos, los logs, el último error y la documentación de Laravel de las versiones instaladas. Se lanza dentro de Docker (`.mcp.json`), así que **necesita `make up`**; `/mcp` dice si está conectado. El plugin «laravel-boost» de Claude Code queda desactivado en este proyecto porque busca `php` en el PC, y PHP vive en Docker.
- **Permisos compartidos** (`.claude/settings.json`): sin preguntar, `make test`, `make lint`, `make analyse`, `make check` y las herramientas de lectura de Boost. Lo que escribe o sube (`git push`, `gh pr create`, migraciones) sigue preguntando. Los permisos personales van en `.claude/settings.local.json`, que no se sube.
- **Al empezar cada sesión**, un hook (`scripts/claude-session-start.sh`) le pasa a Claude la rama, los cambios sin commitear, la PR abierta, si el entorno está parado y la última nota de `docs/proceso/diario/`. Basta con «sigue».
- **Barra de estado** (`scripts/claude-statusline.sh`): modelo · rama · PR abierta · entorno, siempre a la vista.
- **Antes de abrir cada PR, `/code-review medium`** sobre el diff: Claude corrige lo confirmado antes de abrirla.
- **Comandos del PO en la sesión:** `! make up` ejecuta el comando en la terminal de Claude, y Claude ve el resultado.
- Tras fusionar esta configuración, **reinicia Claude Code** para que cargue Boost, el hook y la barra; `/mcp` y `/hooks` dicen qué hay activo.

**Cuándo abrir un chat nuevo**

| Situación | Chat |
|---|---|
| Una iteración (refinamiento, historias, cierre y release) | Uno nuevo por iteración |
| Algo grande o distinto (un refactor, el despliegue, una duda para aprender) | Uno aparte |
| Una corrección en una PR, una duda rápida | El mismo |
| Claude repite preguntas u olvida decisiones | Señal de que toca uno nuevo |

Un chat muy largo se resume para seguir, y en el resumen se pierden detalles.

**Cómo se mantiene el contexto:** vive en el repo, no en el chat. `CLAUDE.md` (reglas), el diario (dónde lo dejamos), ADRs, notas y el análisis. Cada sesión termina con el «Siguiente paso» del diario; el chat nuevo empieza con «lee el diario y sigue».

**Buenas prácticas**

- **Antes de subir, en el chat; después, en la PR.** Claude para con un resumen antes de cada push: lo de antes se debate en el chat, con los cambios a la vista en el PC. Con la PR abierta, mejor comentar en sus líneas: Claude los lee desde GitHub y quedan junto al código.
- **Revisar la PR entera y mandar todo junto:** un commit de correcciones en lugar de varios.
- **Decir «actualizado» tras hacer pull**, para no perseguir fallos que solo están en la copia local.
- **Lo nuevo, a una issue**, no a la PR abierta: las PRs se quedan cortas.
- **Autonomía con puntos de control:** «haz la iteración entera»: Claude para antes de subir cada historia y en cada PR hasta que se fusiona.
- **Aprender aparte:** para entender a fondo una clase, mejor un chat de dudas que mezclarlo con una entrega.
