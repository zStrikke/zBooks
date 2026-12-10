---
tipo: adr
numero: 17
estado: sustituido
fecha: 2026-11-28
---

# ADR-0017: Obra y ejemplar: el ISBN manda sobre los datos de la obra

- **Estado:** Sustituido por [ADR-0024](0024-editar-un-libro-una-fuente-de-verdad.md) en lo que toca a editar (quién corrige los datos de un libro y cuándo). Lo demás sigue vigente: el ISBN manda sobre los datos de la obra.
- **Fecha:** 2026-11-28
- **Decisores:** PO, Claude

## Contexto

En zBooks hay dos niveles (diagrama 06):

- **Obra** (`works`): el libro como título. Guarda título, autor, idioma, ISBN y portada; hay una sola fila por ISBN.
- **Ejemplar** (`books`): la copia física. Guarda su ZBID, quién lo registró, quién lo tiene, su estado físico, su nota y su diario.

Si dos miembros registran el mismo ISBN, comparten la obra y cada uno tiene su ejemplar. Al hacer «Corregir datos» (#110) surgió la pregunta: ¿qué pasa si alguien corrige el título de una obra compartida?

## Opciones consideradas

1. **Separar:** el ejemplar pasa a una obra propia, sin ISBN. No toca lo de otros, pero rompe el vínculo con el ISBN, duplica obras y el error solo se arregla para uno.
2. **Corregir para todos:** arregla el error una vez, pero cualquiera puede cambiar el título de los libros de otros.
3. **El ISBN manda:** con ISBN, título, autor e idioma son de la obra y no se corrigen desde un ejemplar; sin ISBN, cada ejemplar tiene su propia obra y se corrige todo.

## Decisión

Elegimos la **opción 3** (PO). Con ISBN, «Corregir datos» solo cambia lo que es del ejemplar, el estado y la nota, y enseña los datos de la obra sin campos para editarlos.

Motivos del PO: el ISBN es la fuente de la verdad, y dejar libertad en el título acabaría con la misma obra escrita sin acentos, en otro idioma o de mil formas.

## Consecuencias

**Positivas**
- El ISBN une siempre a los ejemplares del mismo libro, cosa que importará para las reseñas, la búsqueda y las listas de deseos (post-MVP).
- Nadie puede cambiar lo que ven los demás.

**Negativas / riesgos**
- **Hasta la #111, los datos de una obra con ISBN son los que escribió quien la registró primero**, y se quedan así. Con la #111 vendrán de Open Library y lo normal será que estén bien.
- Un error en una obra con ISBN no se puede arreglar desde la web hasta que haya moderación (v0.6.0).
- Si alguien escribe mal el ISBN, su ejemplar queda unido a otra obra. Para eso hará falta poder cambiar el ISBN de un ejemplar (backlog).

## Revisiones

- **2026-11-28 (#111):** lo que llega de Open Library al registrar una obra nueva con ISBN también manda: se bloquea en el formulario, y el servidor guarda los datos de Open Library aunque se envíe otra cosa. Solo si Open Library no tiene el ISBN, o no responde, valen los datos escritos.
- **2026-12-05 (#291):** quién edita lo decide ahora [ADR-0024](0024-editar-un-libro-una-fuente-de-verdad.md). Sin ISBN, los datos de la obra y la nota ya no los corrige el poseedor: solo quien lo registró, en los 5 minutos siguientes. El estado sigue siendo del poseedor.

## Referencias

- Issue #110 · #111 · diagrama 06 · `App\Actions\Books\UpdateBook`
