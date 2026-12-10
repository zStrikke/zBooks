## Qué cambia

<!-- Resumen breve. -->

Closes #

## Clases que intervienen

<!-- Si la PR añade o cambia clases o sus relaciones: un classDiagram pequeño con solo las
     de esta PR, marcando <<nueva>> o <<cambia>>. Si no, «No aplica».
     Si cambia un flujo, actualiza también su diagrama en la nota del módulo (docs/modulos/)
     o, si aún no tiene, en docs/diagramas/clases-por-flujo/. -->

```mermaid
classDiagram
    direction LR
```

## Cómo probarlo

1. 

## Checklist (Definición de terminado)

- [ ] Cumple los criterios de aceptación de la issue en la web (la API va en el hito v0.12.0, ADR-0007)
- [ ] Tests de feature (Pest) del flujo principal y de los errores
- [ ] Si toca la API: endpoints documentados en `/docs/api` con tests de contrato
- [ ] Pint, Larastan y CI en verde
- [ ] Funciona en móvil y escritorio; textos traducibles
- [ ] Nota del módulo (`docs/modulos/`) y glosario al día si cambia el código de un módulo o una palabra del dominio
- [ ] Diagramas, ADR, CHANGELOG y diario actualizados si aplica
