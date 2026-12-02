# zBooks — instrucciones para Claude

Clon de BookCrossing con Laravel, personal y de aprendizaje, hecho por iteraciones como un proyecto real. El autor es el **PO**; Claude es desarrollador y arquitecto. Responde en español, breve y conciso.

## Stack y comandos

- PHP 8.4, Laravel 13, PostgreSQL 16 + PostGIS, Redis y Mailpit, todo con Docker Compose y el `Makefile`.
- Levantar el proyecto: `make up` (la primera vez, `make setup`). Tras un pull: `make post-pull`.
- Tests de un fichero o nombre: `make test c="--filter=CapturarLibro"`. Grupo crítico: `make test c="--group=critico"`.
- Más comandos y el día a día: [`docs/GUIA-DESARROLLADOR.md`](docs/GUIA-DESARROLLADOR.md) (`make help`).

## Antes de empezar

1. Lee el final de [`docs/DIARIO.md`](docs/DIARIO.md): la última entrada dice dónde lo dejamos y el siguiente paso. En Claude Code ya llega al empezar, junto con la rama y la PR abierta (hook `scripts/claude-session-start.sh`).
2. Normas completas: [`CONTRIBUTING.md`](CONTRIBUTING.md).
3. Alcance: [nota del MVP](docs/notas/2026-11-28-alcance-mvp.md) y [análisis funcional](docs/analisis/analisis-funcional.md). Pregunta filtro: *¿esto ayuda a que un libro llegue a su siguiente lector?*

## Idioma

- **Código en inglés:** clases, métodos, variables, rutas, vistas y componentes Blade, funciones JS, claves de configuración y textos fuente (`__('...')`, traducidos en `lang/es.json`).
- **En español:** comentarios, descripciones de los tests (`it('...')`), diario, issues y PRs. ADR-0011.
- **Commits:** convencionales, con el tipo y el ámbito en inglés y la descripción en español: `feat(books): capturar sin cuenta`.

## Flujo con el PO

- **Una issue por trabajo** (plantilla, hito y etiqueta `tipo: …`). Rama `tipo/<nº>-descripcion` desde `master` actualizado.
- **Nunca** commits directos a `master` ni force-push sobre `master`.
- **Una sola PR abierta a la vez.** El PO fusiona desde GitHub.
- **Antes de abrir cada PR, `/code-review medium`** sobre el diff: lo confirmado se corrige antes de abrirla y lo descartado no se menciona.
- **Cada PR lleva:** la plantilla, la sección «Dónde mirar con calma» y, nada más abrirla, un comentario «## Orden recomendado de revisión» (también en las PRs de seguimiento).
- **En la misma PR:** CHANGELOG (`Unreleased`), entrada de diario y ADR si hay decisión.
- **No esperes al CI:** avisa al PO al hacer push; él dice si pasó.
- **Antes de cada push, comprueba el estado de la PR.** Si está fusionada, nunca subas commits: issue y PR nuevas. A una PR abierta solo se sube cuando el PO lo pide.
- **Maquetas antes de programar** cada pantalla nueva, en móvil y escritorio, en el lienzo de diseño ([`docs/diseno/`](docs/diseno/README.md)).
- Una idea nueva durante una revisión va a una issue, no a la PR abierta.
- Si una decisión cuesta deshacer y es ambigua, pregunta antes; si no, empieza y pregunta con los primeros resultados.
- **Se valida en local antes de subir:** Claude programa y prueba en el PC del PO, que ve los cambios ahí y los debate en el chat. Al terminar, para con un resumen (qué cambia, cómo se ha probado, dudas) y espera su visto bueno; solo entonces `/code-review medium`, commit, push y PR. Lo que corrija la review también se resume antes de subirlo.
- **Autonomía por iteración:** con el refinamiento y las maquetas aprobados (recorridas con un caso real), avanza historia a historia sin esperar instrucciones, con ese punto de control antes de subir cada una: una PR pequeña por historia y para en cada una hasta que el PO la fusione. Si una historia obliga a cambiar una decisión del refinamiento, para y pregunta.
- **La conversación de una PR, en la PR:** lee los comentarios del PO con `gh` y responde en el mismo hilo. Si una PR crece demasiado, pártela.

## Tests

- **Primero el test:** escríbelo, míralo fallar y programa, ejecutando solo ese (`--filter`).
- **Antes del push:** `make format`, `make lint` y `make analyse`.
- **Recomendado, no obligatorio:** los tests del área tocada y el grupo `critico`; en cambios transversales (migraciones, modelos compartidos, middleware, refactors amplios), `make check` completo.
- **La CI es la que manda:** pasa la suite completa y PHP Insights, y tiene que estar en verde para fusionar. Si falla algo de otra parte, se corrige en la misma PR mientras siga abierta.
- Un test nuevo que proteja el ciclo del libro de principio a fin va al grupo `critico`.
- **JavaScript y mapas:** si se toca, `make navegador` (Chromium) antes del push. Un renombrado o cambio automático se comprueba ejecutando el código, nunca solo compilándolo.

## Código

- **Validación:** una Form Request por formulario para la forma de los datos; la Action se queda con las reglas de dominio (quién tiene el libro, bloqueos, transacciones). Las Actions de Fortify siguen con `Validator`.
- **Estructura (directriz, con criterio):**
  - Controladores finos: reciben, autorizan con Policies, llaman y devuelven la vista o la redirección.
  - La lógica va a una Action (`app/Actions`, un caso de uso con un verbo) cuando tiene peso: transacciones, avisos, reglas de dominio, consultas con filtros o PostGIS, o lo que usará la API (v0.11.0). Una lectura sencilla o una comprobación de una línea pueden quedarse en el controlador.
  - `app/Books` (y `app/Geo`, `app/Users`) es vocabulario del dominio: value objects, cálculos puros y adaptadores externos. Lo usan las Actions, nunca al revés (esto sí lo comprueba `tests/Arch`).
  - Sin capa `Services` y sin lógica en `routes/`.
  - Si algo no encaja, se decide con criterio y se explica en la PR; no hace falta apuntar excepciones.
- **Estilo:** Pint con el preset `laravel` (`pint.json`) manda; es un estilo propio que coincide con PSR-12 en lo esencial, sin serlo al pie de la letra. Autoload PSR-4. No hay otro verificador de PSR.
- **Calidad:** Pint, Larastan nivel 6, PHP Insights ≥ 90, Pest contra PostgreSQL + PostGIS (nunca SQLite). Funciones de 20 líneas como máximo; sin `empty()`.
- **Privacidad del ciclo (ADR-0010):** en público nunca quién registró, liberó o capturó, ni la hora exacta.

## Al terminar una sesión

Entrada en el diario con «Hecho» y «Siguiente paso». Si la PR abierta ya está fusionada, la entrada va en la PR siguiente (o en una PR de cierre si el PO la pide); nunca en commits sobre una PR fusionada.

## Se aplica por herramienta, no por memoria

| Qué | Cómo se comprueba | Si falta |
|---|---|---|
| Protección de `master` (sin commits directos ni force-push) | `gh api repos/zStrikke/zBooks/branches/master/protection` responde 200 | Avisa al PO: se activa en GitHub, Settings → Branches |
| Hook de pre-push (`make lint analyse`; con el entorno parado avisa y deja subir) | `git config core.hooksPath` devuelve `.githooks` | `make hooks` |

Las reglas siguen valiendo aunque falte la herramienta.
