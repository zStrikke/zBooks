---
tipo: adr
numero: 20
estado: retirado
fecha: 2026-11-30
---

# ADR-0020: Capas: controladores finos, Actions para los casos de uso y `app/Books` para el vocabulario del dominio

- **Estado:** Retirado (2026-11-30): pasa a directriz en [`CLAUDE.md`](../../CLAUDE.md#código), sin excepciones apuntadas (#199)
- **Fecha:** 2026-11-30
- **Decisores:** PO, Claude

## Contexto

El ADR-0007 dice que la web y la API llamarán a las mismas Actions, y el ADR-0019 reparte la validación entre Form Requests y Actions. Pero en la práctica (#195):

- Las escrituras pasan por Actions y las lecturas, no siempre.
- `BookController` lleva dentro parte del flujo (el enlace de reclamación al capturar, la búsqueda de la entrada confirmada).
- Una ruta (`/zbid`) era una closure con lógica en `routes/web.php`.
- `app/Books` y `app/Actions/Books` se parecen y nadie ha escrito qué va en cada una.

La API llega en la v0.11.0: lo que hoy vive en un controlador se duplicaría. Arreglarlo con el MVP cerrado y al empezar la v0.6.0 cuesta poco.

## Opciones consideradas

1. **Dejarlo como está** y refactorizar al llegar la API: más código encima y dos puertas con lógica repetida.
2. **Una capa `Services`** además de las Actions: otra categoría que mantener sin aportar nada que una Action y un colaborador no den ya.
3. **Controladores finos y Actions para los casos de uso, con la frontera con `app/Books` escrita:** sin piezas nuevas, solo reglas claras.

## Decisión

Elegimos la **opción 3**:

- **Controlador = capa HTTP:** recibe la petición (ya validada por su Form Request), autoriza con Policies, llama a una Action y devuelve la vista o la redirección. No manda avisos ni correos y no abre transacciones.
- **Action (`app/Actions`) = un caso de uso con un verbo** (registrar, capturar, liberar, libros cerca). Orquesta, abre transacciones y avisa. La llaman la web, la API y Filament.
- **Las lecturas** pasan a una Action solo cuando su consulta tiene lógica (filtros, PostGIS, privacidad) o la va a usar la API. Buscar el libro y pintar la vista no necesita una Action de una línea.
- **`app/Books` (y `app/Geo`, `app/Users`) = vocabulario del dominio:** value objects (`Zbid`, `Isbn`), cálculos puros y adaptadores externos (`OpenLibrary`, `Nominatim`). Las Actions usan este código; **nunca al revés**.
- **No hay capa `Services`.** Los colaboradores siguen donde están.
- **Lo que lee la petición HTTP** (el antispam de invitados, con su campo trampa y su marca de tiempo) se queda en la capa HTTP: la API tendrá su propio antispam.
- **La búsqueda de un ejemplar por ZBID**, hoy repetida, se resuelve con un route binding propio (no con una Action).
- **Los nombres de método de las Actions no se unifican** (`register`, `capture`, `near`…): no aporta nada.

Se hace cumplir con `tests/Arch`:

- `app/Books` no usa `App\Actions`.
- Los controladores no usan `Notification`, `Mail`, `ClaimLinks` ni `DB`. Mientras la #195 no termine, tres excepciones nombradas en el test (`BookController` y `ClaimController` con `ClaimLinks`, `HealthController` con `DB`), que se quitan en su PR.

Se cuidan en la revisión, sin test: «sin consultas en el controlador», que no se puede detectar de forma fiable, y «sin closures con lógica en `routes/`», que basta con tenerlo en mente. Las reglas de este ADR se aplican con criterio: no todo se blinda con tests ni todo tiene que ser una Action.

## Consecuencias

- **Positivas:** la API reutiliza las Actions sin duplicar nada; cada capa tiene una frase que la define; las reglas comprobables no dependen de la memoria.
- **Negativas:** algunas lecturas serán Actions pequeñas y otras no: el criterio («¿tiene lógica o la usará la API?») pide juicio en cada caso.
- **Se hace en cuatro PRs** (#195): este ADR, el test de arquitectura y la closure de `/zbid`; el route binding del ZBID y las lecturas con lógica; el enlace de reclamación dentro de `CaptureBook`; y lo que quede en los demás controladores.
