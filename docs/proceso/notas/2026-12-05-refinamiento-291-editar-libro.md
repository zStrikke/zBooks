---
tipo: nota
fecha: 2026-12-05
---

# Refinamiento de #291: editar un libro

Refinamiento del 2026-12-05 de la mejora #291, con las [preguntas para empezar un refinamiento](../APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Maquetas aprobadas: [diseño v0.7.x](../../diseno/README.md#v07x).

**Principio:** los datos de un libro tienen una única fuente de verdad. Con ISBN, la API de la que salieron. Sin ISBN, quien lo registró, y solo nada más registrarlo, para corregir una errata. El estado es del ejemplar y lo cuenta quien lo tiene.

## Las preguntas

**1. Tramo y demo.** No añade pasos al ciclo: hace que lo que ve el siguiente lector sea fiable.
> Demo: registro *Platero y yo* sin ISBN y escribo mal el autor. En los 5 minutos lo corrijo; pasado ese tiempo ya no puedo. Quien lo captura cambia el estado a «Usado». Otro lector ve una errata en la ficha y la reporta; un moderador ve el reporte en el panel.

**2. ¿Qué es básico y lo damos por hecho?**
- «Corregir datos» existe (#110, `UpdateBook`), con el ISBN mandando (ADR-0017).
- La ventana de 5 minutos existe en las reseñas (`Review::EDIT_MINUTES`, «quedan N min»): se reutiliza el patrón.
- Los reportes existen (#223, ADR-0021): reseñas, entradas del diario y la nota del libro.

**3. Qué entra y qué no.**

| Dentro | Fuera |
|---|---|
| Quién corrige qué y cuándo (H1) | Corregir los datos desde el panel → #273 |
| Las dos pantallas: «Corregir datos» y «Cambiar el estado» (H1) | Cambiar el ISBN de un ejemplar (backlog, ADR-0017) |
| Reportar un error en los datos (H2) | |

**4. De quién es cada dato.**

| Dato | Quién lo cambia | Cuándo |
|---|---|---|
| Título, autor e idioma, **sin ISBN** | Quien lo registró | En los 5 minutos siguientes a registrarlo |
| Título, autor e idioma, **con ISBN** | Nadie | Mandan los datos de la API |
| Nota (con o sin ISBN: es del ejemplar) | Quien lo registró | En los 5 minutos siguientes a registrarlo |
| Estado (`condition`) | Quien lo tiene (`current_holder_id`) | Siempre |

- **Captura de un invitado:** el libro se queda sin poseedor (`current_holder_id` nulo), así que nadie cambia el estado hasta que alguien con cuenta lo tenga.
- **Pasados los 5 minutos**, una errata se reporta y la corrige un moderador (cuando el panel lo permita, #273).

**5. Público y privado.** Nada nuevo en público. El reporte es anónimo, como los demás (ADR-0021), y la ficha no dice quién registró el libro (ADR-0010).

## Historias

**H1 · Quién corrige qué y cuándo.** ADR-0024, que sustituye a ADR-0017 en lo que toca a editar.
- `BookPolicy`: corregir los datos, quien lo registró y en los 5 minutos (sin ISBN, título, autor, idioma y nota; con ISBN, solo la nota); cambiar el estado, el poseedor.
- `UpdateBook` y `UpdateBookRequest`: solo aceptan lo que cada uno puede cambiar; el servidor ignora el resto aunque llegue.
- Pantallas: «Corregir datos» (con «Te quedan N minutos»; con ISBN, la nota y el estado editables y el resto sin campos) y «Cambiar el estado» (los datos sin campos y el enlace para reportar). En la ficha, el botón dice cuál de las dos toca.
- Tests (de la issue): quien lo registró corrige título, autor, idioma y nota en los 5 minutos, y no después; con ISBN, nadie cambia título, autor ni idioma, y quien lo registró solo la nota en esos 5 minutos; otro poseedor nunca corrige los datos; el poseedor siempre cambia el estado; un invitado no.

**H2 · Reportar un error en los datos.**
- Un tipo nuevo de reporte, «datos del libro», con el motivo fijo «datos erróneos» (título, autor o idioma; la nota ya se reporta aparte, #223) y un texto obligatorio (máximo 500 caracteres).
- En la ficha (pública y por ZBID), «Reportar un error» en «Datos del libro», para cualquiera con sesión y email verificado.
- **No oculta nada** al llegar al umbral: es un aviso para el moderador, que lo ve en el panel.
- Tests: se crea el reporte con el texto; sin texto, error; no oculta la ficha; un mismo usuario no repite el reporte.

## Abierto

- **Reportar con ISBN:** ¿también en los libros con ISBN? Los datos de Open Library pueden estar mal, y hoy no hay forma de avisar.
- **Técnico (H2):** un reporte es único por contenido y persona (`reports`, índice único). Quien ya reportó la nota de un libro no podría reportar sus datos. Se decide al programar, por ejemplo con una columna que diga qué parte se reporta.
