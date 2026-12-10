# Cómo trabajamos en zBooks

Equipo: **zStrikke** (product owner y desarrollador) y **Claude** (desarrollador y arquitecto).

> Para el día a día (comandos, flujo resumido y qué hacer en cada situación), ver la [guía del desarrollador](docs/guias/GUIA-DESARROLLADOR.md).

## 1. Del backlog al código

```mermaid
flowchart LR
    A[Épica] -->|refinamiento| B[Historias / tareas]
    B --> C[Todo]
    C --> D[In Progress<br/>rama + commits]
    D --> E[In Review<br/>pull request + CI]
    E -->|aprobado y fusionado| F[Done]
```

- **Épicas:** agrupan el trabajo de una iteración futura. Llevan la etiqueta `necesita refinamiento`.
- **Refinamiento:** antes de empezar una iteración, PO y Claude dividen su épica en historias con criterios de aceptación.
- **Historias y tareas:** se crean con las plantillas de issue y cada una pertenece a un hito (versión).
- **Propuestas:** una mejora o un refactor espontáneo entra por la plantilla «Propuesta» ([sección 8](#8-propuestas-y-aportaciones-de-fuera)).

### Alcance de una iteración

Acordado en la retro de la v0.2.0, en la que el alcance creció con ideas improvisadas (diario #041).

- **El MVP en una frase:** *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.* Hasta que eso funcione de principio a fin, lo que no sirva a esa frase queda fuera.
- **La pregunta filtro:** ¿esto ayuda a que un libro llegue a su siguiente lector? Si solo hace la web más social, va al backlog.
- **Las ideas nuevas van a una issue, nunca a la iteración en curso.** Durante una iteración solo entran bugs y lo que bloquee su objetivo. Ajustar algo que ya está en el alcance (un texto, un detalle de diseño) sí vale.
- **Reservar basta:** lo que vendrá se apunta en su issue y, si condiciona el modelo de datos o la privacidad, en un ADR. No se construye antes de tiempo.
- **Una sola PR abierta a la vez.** Evita frentes en paralelo y conflictos en el diario y el CHANGELOG.
- Claude avisa cuando una petición se sale de la iteración y propone crear la issue en lugar de hacerla.

## 2. Tablero (GitHub Projects)

Columnas: **Backlog → Todo → In Progress → In Review → Done**.

| Columna | Qué hay |
|---|---|
| Backlog | Todo lo que no es de la iteración actual |
| Todo | Issues de la iteración actual, listas para empezar |
| In Progress | Alguien está trabajando en ella (tiene rama) |
| In Review | Tiene un PR abierto |
| Done | PR fusionado e issue cerrada |

## 3. Ramas

- `master` siempre funciona y está protegida: solo se cambia mediante pull request con la CI en verde.
- Una rama por issue, con su número:

| Tipo | Formato | Ejemplo |
|---|---|---|
| Funcionalidad | `feature/<nº>-<descripcion>` | `feature/18-zona-habitual` |
| Corrección | `fix/<nº>-<descripcion>` | `fix/42-zbid-duplicado` |
| Documentación | `docs/<nº>-<descripcion>` | `docs/3-plantillas-contribucion` |
| Tarea técnica | `chore/<nº>-<descripcion>` | `chore/7-ci-github-actions` |

## 4. Commits convencionales

Formato: `tipo(ámbito opcional): descripción en minúscula`

| Tipo | Uso |
|---|---|
| `feat` | Nueva funcionalidad |
| `fix` | Corrección de un error |
| `docs` | Documentación |
| `test` | Tests |
| `refactor` | Cambio interno sin cambiar el comportamiento |
| `chore` | Configuración, dependencias, CI |

Ejemplos: `feat(auth): verificación de email en el registro` · `fix(geo): radio en metros en ST_DWithin`

## 5. Pull requests

**Antes de cada push**: `make format`, `make lint` y `make analyse`. **Recomendado:** los tests de lo tocado y el grupo `critico` (`make test c="--group=critico"`), y `make check` completo en local con cambios transversales (migraciones, modelos compartidos, middleware, refactors amplios). La CI pasa todo (`make check`) en cada push y tiene que estar en verde para fusionar:

| Comando | Qué hace | Herramienta |
|---|---|---|
| `make lint` | Comprueba el estilo sin cambiar nada | Pint (preset `laravel`: coincide con PSR-12 en lo esencial, sin ser PSR-12 estricto; autoload PSR-4) |
| `make format` | Corrige el estilo | Pint |
| `make analyse` | Análisis estático: tipos, métodos inexistentes, errores de Eloquent | Larastan, nivel 6 |
| `make insights` | Puntúa el código de 0 a 100 en calidad, complejidad, arquitectura y estilo; falla por debajo de 90 | PHP Insights |
| `make test` | Tests contra PostgreSQL + PostGIS (`zbooks_testing`), nunca SQLite | Pest |
| `make check` | Todos los anteriores salvo `format`, en ese orden | |

Los tests viven en `tests/Feature` (peticiones HTTP y base de datos), `tests/Unit` (clases sueltas, sin framework) y `tests/Arch` (reglas sobre el código: nada de `dd()`, `env()` solo en `config/`…).

- Título con formato de commit convencional.
- Cuerpo con la plantilla: qué cambia, `Closes #nº`, cómo probarlo y la checklist de la DoD.
- **Un refactor grande puede ir en varias PRs pequeñas** de la misma issue: cada una lleva `Part of #nº` (la última, `Closes #nº`) y la issue, una lista «Seguimiento» con las PRs, que se marcan al fusionarse.
- **Comentarios etiquetados (retro de la v0.7.0):** lo que vale la pena mirar, marcado según cuánto dura:

  | Etiqueta | Dónde | Para qué |
  |---|---|---|
  | 🔴 **Must see** | En el diff de la PR | Privacidad, permisos, dinero o datos que se pierden: si está mal, hace daño |
  | 🟠 **Should see** | En el diff de la PR | Una regla de dominio o un caso límite que conviene confirmar |
  | **Why this way** | En un comentario del código (`Why this way: …`) | Una decisión con alternativas descartadas, y por qué |
  | **Good for learning** | En un comentario del código (`Good for learning: …`) | Algo de Laravel, PostGIS o del patrón que vale la pena conocer |

  Los del código se quedan para siempre y se encuentran con `grep -rn "Why this way\|Good for learning"`; los de la PR solo tienen sentido mientras se revisa. Cada comentario de la PR dice qué pasaría si estuviera mal. Las PRs que cambian una pantalla llevan capturas, en móvil y escritorio. Las que añaden o cambian clases o sus relaciones llevan en la descripción un `classDiagram` de Mermaid con solo esas clases (las nuevas o cambiadas, marcadas `<<nueva>>` o `<<cambia>>`), y si cambian un flujo actualizan también su diagrama: en la nota del módulo ([`docs/modulos/`](docs/modulos/_plantilla.md)) o, si su módulo aún no tiene nota, en [`docs/diagramas/clases-por-flujo/`](docs/diagramas/10-clases-por-flujo.md). No va en las issues: el diseño se decide al programar; como mucho, de borrador en la nota del refinamiento de una historia grande.
- El PO revisa y comenta en las líneas concretas. Claude responde en el mismo hilo y sube los cambios a la misma rama.
- Se fusiona cuando el PO aprueba y la CI está en verde.

## 6. Versiones y CHANGELOG

- [SemVer](https://semver.org/lang/es/): cada iteración cerrada es una versión menor (`v0.1.0`, `v0.2.0`…).
- Al cerrar una iteración: se actualiza `CHANGELOG.md`, se crea la etiqueta `vX.Y.Z` y una *release* en GitHub.
- Antes del cierre, un recorrido por la web completa con la demo (textos, huecos, versiones caducadas). Lo que salga va a un hito de consolidación, que va después de la release y antes de la siguiente iteración (retro de la v0.7.0).
- Antes del cierre, también la documentación viva revisada contra el código: primero lo mecánico (clases, ficheros, comandos, rutas y enlaces que existen) y después la lectura de diagramas, ADRs y `capas.md` (retro de la v0.8.0, #358).
- **La versión dice lo que trae:** una consolidación solo con arreglos es una versión de parche (`vX.Y.1`); si trae funciones nuevas, es una iteración y lleva versión menor, y el resto del plan se corre una versión. La consolidación de la v0.7.0 fue la `v0.8.0` (PO, 2026-12-06).

## 7. Documentación viva

| Qué | Dónde | Cuándo |
|---|---|---|
| Documentación técnica: glosario, arquitectura y módulos | [`docs/glosario.md`](docs/glosario.md), [`docs/arquitectura/`](docs/arquitectura/capas.md), [`docs/modulos/`](docs/modulos/_plantilla.md) | En la PR que cambia el código del módulo o el vocabulario del dominio; enlaza el código, no lo copia |
| Guía del desarrollador | [`docs/guias/GUIA-DESARROLLADOR.md`](docs/guias/GUIA-DESARROLLADOR.md) | Al cambiar comandos o procesos, o al resolver un caso nuevo que pueda repetirse |
| Diario de desarrollo | [`docs/proceso/diario/`](docs/proceso/diario/README.md) | Una nota por sesión |
| Decisiones de arquitectura | [`docs/adr/`](docs/adr/) | Al tomar una decisión importante |
| Diagramas | [`docs/diagramas/`](docs/diagramas/) | En el mismo PR que cambia el diseño |
| Maquetas de pantallas | [`docs/diseno/`](docs/diseno/) | Antes de programar una pantalla nueva; se enlazan desde su issue |
| Retrospectiva | En el diario | Al cerrar cada iteración |
| Aprendizajes y preguntas para la retro | [`docs/proceso/APRENDIZAJES.md`](docs/proceso/APRENDIZAJES.md) | Se repasa al empezar cada retro; las acciones que funcionan pasan a lecciones |

## 8. Propuestas y aportaciones de fuera

Para una mejora o un refactor que surge sin planificar, sea del PO o de alguien de fuera, sin pasar por las plantillas de historia o técnica.

1. **Abre una issue con la plantilla «💡 Propuesta»:** qué y por qué, dónde, si cambia el comportamiento y cómo se comprueba. Sale con la etiqueta `tipo: mejora` y sin hito.
2. **Espera el visto bueno.** El PO (con Claude) la revisa con la misma pregunta filtro del MVP: ¿ayuda a que un libro llegue a su siguiente lector? Un refactor puro vale si deja el código más fácil de mantener sin cambiar lo que hace. Si encaja, le pone hito o la convierte en historia o técnica; si no, la deja en el backlog o la cierra explicando por qué.
3. **Haz una PR pequeña.** Desde fuera, con un fork, y desde dentro, con una rama `tipo/<nº>-descripcion`. Lleva `Closes #nº`, la plantilla de PR y, si es un refactor, ningún test cambiado salvo nombres. La CI tiene que pasar entera.
4. **Las normas de siempre:** código en inglés y comentarios en español (ADR-0011), una idea por PR y nada de cambios de alcance en la misma PR.

