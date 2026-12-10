# Architecture Decision Records (ADR)

Un ADR documenta **una** decisión de arquitectura importante: el contexto, la decisión y sus consecuencias. Sirve para saber, meses después, *por qué* se hizo algo así.

## Reglas

- Un fichero por decisión: `NNNN-titulo-en-kebab-case.md`.
- Se escriben en el mismo PR que introduce la decisión.
- **No se editan una vez aceptados.** Si una decisión cambia, se crea un ADR nuevo que la *sustituye* y el antiguo pasa a estado `Sustituido por ADR-NNNN`.
- Plantilla: [`0000-plantilla.md`](0000-plantilla.md). El frontmatter (`numero`, `estado` en minúscula y `fecha`) repite la cabecera para filtrarlos en Obsidian; si cambia el estado, se cambia en los dos sitios.

## Estados

`Propuesto` → `Aceptado` → (`Obsoleto` | `Sustituido por ADR-NNNN` | `Retirado`)

`Retirado`: la decisión deja de ser un ADR y pasa a ser una directriz (por ejemplo, en `CLAUDE.md`) que se aplica con criterio.

## Índice

| ADR | Título | Estado | Fecha |
|---|---|---|---|
| [0001](0001-stack-laravel-livewire-docker.md) | Stack: Laravel + Livewire + Docker | Aceptado | 2026-10-30 |
| [0002](0002-filament-panel-administracion.md) | Panel de administración con Filament | Aceptado | 2026-10-30 |
| [0003](0003-diagramas-como-codigo-mermaid.md) | Diagramas como código con Mermaid | Aceptado | 2026-10-30 |
| [0004](0004-puntos-como-transacciones-inmutables.md) | Puntos como transacciones inmutables | Aceptado | 2026-10-30 |
| [0005](0005-mensajes-directos-como-canales.md) | Mensajes directos como canales privados | Aceptado | 2026-10-30 |
| [0006](0006-postgresql-postgis.md) | PostgreSQL + PostGIS en lugar de MySQL | Aceptado | 2026-10-30 |
| [0007](0007-api-rest-versionada.md) | API REST versionada junto a cada funcionalidad | Aceptado | 2026-10-30 |
| [0008](0008-autenticacion-sesion-y-sanctum.md) | Autenticación: sesión web + tokens Sanctum | Aceptado | 2026-10-30 |
| [0009](0009-laravel-13-php-84.md) | Laravel 13 y PHP 8.4 | Aceptado | 2026-10-31 |
| [0010](0010-privacidad-ciclo-del-libro.md) | Privacidad en el ciclo del libro: anonimato y franjas | Aceptado | 2026-10-31 |
| [0011](0011-idiomas-web-y-api.md) | Idiomas: código y API en inglés, web en el idioma del usuario | Aceptado | 2026-11-01 |
| [0012](0012-paquetes-autenticacion-permisos-geo.md) | Paquetes de la v0.2.0: Fortify, laravel-permission y laravel-magellan | Aceptado | 2026-11-01 |
| [0013](0013-zonas-de-usuario.md) | Zonas de usuario: radio o área, con la precisión que elija cada persona | Aceptado | 2026-11-01 |
| [0014](0014-mapas-teselas-y-geocodificacion.md) | Mapas: Leaflet, teselas de OpenStreetMap y Nominatim desde el servidor | Aceptado | 2026-11-05 |
| [0015](0015-formato-del-zbid.md) | Formato del ZBID: 8 caracteres aleatorios en Base32 de Crockford | Aceptado | 2026-11-28 |
| [0016](0016-etiqueta-como-pagina-para-imprimir.md) | La etiqueta es una página para imprimir; el PDF lo hace el navegador | Aceptado | 2026-11-28 |
| [0017](0017-obra-y-ejemplar-el-isbn-manda.md) | Obra y ejemplar: el ISBN manda sobre los datos de la obra | Sustituido por [ADR-0024](0024-editar-un-libro-una-fuente-de-verdad.md) en lo que toca a editar | 2026-11-28 |
| [0018](0018-la-ubicacion-vive-en-el-diario.md) | La ubicación vive en el diario, no en el libro ni en una tabla de liberaciones | Aceptado | 2026-11-28 |
| [0019](0019-validacion-en-form-requests.md) | La forma de los datos se valida en Form Requests; las reglas de dominio, en las Actions | Aceptado | 2026-11-29 |
| [0020](0020-capas-controladores-actions-y-dominio.md) | Capas: controladores finos, Actions para los casos de uso y `app/Books` para el vocabulario del dominio | Retirado (directriz en `CLAUDE.md`) | 2026-11-30 |
| [0021](0021-reportes-y-ocultado-automatico.md) | Reportes con ocultado automático al llegar a un umbral | Aceptado | 2026-11-30 |
| [0022](0022-identificador-publico-y-codigo-de-posesion.md) | Identificador público del ejemplar, separado del ZBID | Aceptado | 2026-12-01 |
| [0023](0023-eventos-de-dominio-y-listeners-en-cola.md) | Efectos secundarios con eventos de dominio y listeners en cola | Aceptado | 2026-12-03 |
| [0024](0024-editar-un-libro-una-fuente-de-verdad.md) | Editar un libro: cada dato tiene una única fuente de verdad | Aceptado | 2026-12-05 |
| [0025](0025-contratos-de-los-adaptadores-externos.md) | Contratos para los adaptadores externos, enlazados en un service provider | Aceptado | 2026-12-06 |
