---
tipo: adr
numero: 19
estado: aceptado
fecha: 2026-11-29
---

# ADR-0019: La forma de los datos se valida en Form Requests; las reglas de dominio, en las Actions

- **Estado:** Aceptado
- **Fecha:** 2026-11-29
- **Decisores:** PO, Claude

## Contexto

Hasta la v0.4.0, cada Action validaba su entrada con `Validator::make` y su propio `rules()`. Así, la web y la futura API (ADR-0007, v0.11.0) compartían la validación sin hacer nada más. Pero la Action mezclaba dos cosas distintas: si los datos tienen forma (un número de latitud, un texto sin enlaces) y si la operación se puede hacer (si el libro sigue siendo suyo, los bloqueos o la transacción).

El PO prefiere Form Requests, que es lo idiomático en Laravel (#180).

## Opciones consideradas

1. **Seguir validando en las Actions:** una sola pieza, pero mezcla forma y dominio, y la Action recibe datos sin validar.
2. **Form Requests para la forma y Actions para el dominio:** el controlador recibe datos ya validados y la Action solo comprueba lo que depende del estado.
3. **Objetos de datos (DTO)** entre la petición y la Action: más tipado, pero más piezas de las que pide el proyecto ahora.

## Decisión

Elegimos la **opción 2**:

- **Un Form Request por formulario propio** (`app/Http/Requests`): registrar, corregir, liberar y capturar un libro, el perfil y Mi zona.
- **Las Actions reciben el array validado** (su forma, en el PHPDoc) y se quedan con las reglas de dominio: quién tiene el libro, `lockForUpdate`, transacciones y avisos.
- **Los formularios sobre un ejemplar** buscan el libro y comprueban el poseedor antes de validar (`BookRequest`). Un ZBID que no existe, o un libro ajeno, da 404 y no errores de validación.
- **Las reglas que dependen del contexto** (si la obra tiene ISBN, si quien captura es un invitado) están en un `rulesFor()` estático que se prueba sin petición.
- **Se quedan fuera:** las Actions de Fortify, que siguen con `Validator` porque así las llama Fortify, y el antispam de los invitados (`GuestCaptureGuard`), que va después de validar (desde la #195, en `CaptureBookRequest::passedValidation()`).
- Un test de arquitectura impide volver a usar `Validator` en `App\Actions` fuera de Fortify.

## Consecuencias

- **Positivas:** controladores y Actions más claros; la validación se prueba sola; la API podrá usar los mismos Form Requests, porque responden en JSON si se pide JSON.
- **Negativas:** quien llame a una Action sin pasar por HTTP (un comando, un job) tiene que validar antes. Hoy no hay ningún caso.
- **El antispam de invitados va ahora después de validar:** un envío con datos mal formados ya no cuenta para el límite por libro y hora.
