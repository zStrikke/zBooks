---
tipo: modulo
modulo: nombre
---

# Nombre del módulo

<!-- Una nota por área, con la misma forma que el código. Enlaza ficheros y clases,
     no copies código: se queda viejo. Lo que genera `make panel` (rutas, Actions,
     esquema) se enlaza, no se repite. Se actualiza en la PR que cambia el código. -->

## Qué resuelve

Dos líneas: el problema del dominio y dónde termina este módulo.

## Recorrido por el código

| Caso de uso | Ruta | Controlador | Form Request | Action |
|---|---|---|---|---|
| … | `nombre.ruta` | `Controller::metodo` (enlace al fichero) | `…Request` (enlace) | `…` (enlace) |

Piezas de apoyo (`app/Books`, `app/Geo`, antispam, etc.) y su papel.

## Diagrama de clases

```mermaid
classDiagram
    direction LR
```

## Datos

Tablas y columnas que toca, restricciones de la base de datos que protegen el dominio y estados por los que pasa.

## Asíncrono

| Qué | Tipo | Quién lo lanza | Qué hace |
|---|---|---|---|
| … | Evento · Listener · Notificación · Comando | … | … |

## Reglas e invariantes

Lo que nunca debe romperse y dónde se comprueba (Policy, Form Request, Action, restricción de la base de datos, test).

## Tests que lo protegen

| Test | Qué cubre |
|---|---|
| `…Test` (enlace al fichero) | … |

## Decisiones

ADRs que le afectan, con una línea de por qué importan aquí.

## Puntos delicados

Deuda, trampas, carreras, lo que conviene mirar con calma al tocarlo.
