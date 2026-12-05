---
tipo: adr
numero: 24
estado: aceptado
fecha: 2026-12-05
---

# ADR-0024: Editar un libro: cada dato tiene una única fuente de verdad

- **Estado:** Aceptado
- **Fecha:** 2026-12-05
- **Decisores:** PO, Claude

## Contexto

Con [ADR-0017](0017-obra-y-ejemplar-el-isbn-manda.md), el poseedor de un libro sin ISBN podía corregir su título, autor e idioma en cualquier momento, y también la nota de quien lo registró. Un libro pasa de mano en mano: cualquiera que lo capturase podía reescribir lo que verá el siguiente lector. En el refinamiento de #291 el PO decidió que cada dato tenga una única fuente de verdad.

## Opciones consideradas

1. **Seguir con ADR-0017:** el poseedor lo corrige todo, sin límite de tiempo.
2. **Nadie corrige nada:** solo un moderador. Una errata recién registrada se quedaría hasta que alguien la reportase.
3. **Una fuente de verdad por dato**, con unos minutos para corregir una errata nada más registrarlo, como en las reseñas.

## Decisión

Elegimos la **opción 3** (PO).

| Dato | Quién lo cambia | Cuándo |
|---|---|---|
| Título, autor e idioma, sin ISBN | Quien lo registró | En los 5 minutos siguientes a registrarlo |
| Título, autor e idioma, con ISBN | Nadie | Mandan los datos de la API (ADR-0017) |
| Nota (del ejemplar, con o sin ISBN) | Quien lo registró | En los 5 minutos siguientes a registrarlo |
| Estado (`condition`) | Quien lo tiene | Siempre |

- La regla vive en `UpdateBook::editableFields()`: la Form Request solo valida esos campos y la Action descarta el resto aunque llegue.
- Los 5 minutos son `Book::EDIT_MINUTES`, con el mismo trait que las reseñas (`HasEditWindow`).
- Hay dos pantallas: «Corregir datos», con los minutos que quedan, y «Cambiar el estado», con los datos sin campos. Si los 5 minutos pasan con el formulario abierto, se avisa en vez de guardar a medias.
- Un libro capturado por un invitado se queda sin poseedor: nadie cambia su estado hasta que alguien con cuenta lo tenga.

## Consecuencias

**Positivas**
- Lo que lee el siguiente lector lo escribió quien registró el libro, y nadie más lo puede cambiar.
- Una sola regla, en un sitio, para la Form Request, la Action y las pantallas.

**Negativas / riesgos**
- Pasados los 5 minutos, una errata ya no se corrige desde la web: se reportará (#291, H2) y la corregirá un moderador cuando el panel lo permita (#273).
- Las notas que reescribió otro poseedor antes de este ADR siguen siendo suyas (`note_author_id`).

## Referencias

- Sustituye a ADR-0017 en lo que toca a editar; el ISBN sigue mandando.
- Issue #291 · [refinamiento](../proceso/notas/2026-12-05-refinamiento-291-editar-libro.md) · [diseño v0.7.x](../diseno/README.md#v07x)
- `App\Actions\Books\UpdateBook` · `App\Policies\BookPolicy` · `App\Models\Concerns\HasEditWindow`
