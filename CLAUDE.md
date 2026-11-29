# zBooks — instrucciones para Claude

Clon de BookCrossing con Laravel, personal y de aprendizaje, hecho por iteraciones como un proyecto real. El autor es el **PO**; Claude es desarrollador y arquitecto. Responde en español, breve y conciso.

## Antes de empezar

1. Lee el final de [`docs/DIARIO.md`](docs/DIARIO.md): la última entrada dice dónde lo dejamos y el siguiente paso.
2. Normas completas: [`CONTRIBUTING.md`](CONTRIBUTING.md). Día a día y comandos: [`docs/GUIA-DESARROLLADOR.md`](docs/GUIA-DESARROLLADOR.md).
3. Alcance: [nota del MVP](docs/notas/2026-11-28-alcance-mvp.md) y [análisis funcional](docs/analisis/analisis-funcional.md). Pregunta filtro: *¿esto ayuda a que un libro llegue a su siguiente lector?*

## Flujo con el PO

- **Una issue por trabajo** (con su plantilla, hito y etiqueta `tipo: …`). Rama `tipo/<nº>-descripcion` desde `master` actualizado. Commits convencionales.
- **Una sola PR abierta a la vez.** El PO fusiona desde GitHub.
- **Cada PR lleva:** la plantilla, la sección «Dónde mirar con calma» y, nada más abrirla, un comentario «## Orden recomendado de revisión» (también en las PRs de seguimiento).
- **CHANGELOG** (`Unreleased`), **diario** y **ADR** si se toma una decisión, en la misma PR.
- **No esperes al CI:** avisa al PO al hacer push; él dice si pasó.
- **Nunca subas commits a una PR ya fusionada.** Comprueba su estado antes de cada push; si está fusionada, issue y PR nuevas. A una PR abierta solo se sube cuando el PO lo pide.
- **Nunca** commits directos a `master` ni force-push sobre `master`.
- **Maquetas antes de programar** cada pantalla nueva, en móvil y escritorio, en el lienzo de diseño ([`docs/diseno/`](docs/diseno/README.md)).
- Una idea nueva durante una revisión va a una issue, no a la PR abierta.
- Si una decisión cuesta deshacer y es ambigua, pregunta antes; si no, empieza y pregunta con los primeros resultados.

## Código

- **Todo en inglés:** clases, métodos, variables, rutas, vistas y componentes Blade, funciones JS, claves de configuración y textos fuente (`__('...')`, traducidos en `lang/es.json`). **En español solo los comentarios y las descripciones de los tests** (`it('...')`). ADR-0011.
- **Validación:** una Form Request por formulario para la forma de los datos; la Action se queda con las reglas de dominio (quién tiene el libro, bloqueos, transacciones). Las Actions de Fortify siguen con `Validator`.
- Lógica en Actions (`app/Actions`), controladores finos, autorización en Policies. La API llegará en la v0.11.0 y reutilizará las Actions.
- Antes del push: `make format && make check` (Pint, Larastan nivel 6, PHP Insights ≥ 90, Pest contra PostgreSQL + PostGIS). Funciones de 20 líneas como máximo; sin `empty()`.
- Privacidad del ciclo (ADR-0010): en público nunca quién registró, liberó o capturó, ni la hora exacta.

## Al terminar una sesión

Entrada en el diario con «Hecho» y «Siguiente paso», para que el próximo chat sepa por dónde seguir.
