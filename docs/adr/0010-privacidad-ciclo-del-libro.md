---
tipo: adr
numero: 10
estado: aceptado
fecha: 2026-10-31
---

# ADR-0010: Privacidad en el ciclo del libro: anonimato por defecto y horas en franjas

- **Estado:** Aceptado
- **Fecha:** 2026-10-31
- **Decisores:** PO, Claude

## Contexto

Cada liberación y captura tiene ubicación, hora y autor. La ubicación tiene que ser bastante exacta, porque sirve para encontrar el libro. Pero si se publican juntos el autor, el lugar y la hora, cualquiera puede reconstruir las rutinas de una persona.

Necesitamos todos los datos internamente: ordenar el diario, calcular el recorrido, moderar y aplicar la regla de los 12 meses de los libros perdidos.

## Opciones consideradas

1. **Retrasar la publicación** (en lotes al cerrar cada franja o con un retraso aleatorio). Protege la hora, pero el libro queda invisible horas y quien lo libera no lo ve aparecer en el mapa.
2. **Publicar al momento y mostrar la hora solo en franjas.** Quien mire en ese instante deduce la hora, pero no sirve de nada si no sabe quién liberó el libro.
3. **Hacer anónimo al autor de cada liberación y captura.** Rompe el vínculo entre la persona y el lugar, que es el riesgo real.

## Decisión

Combinamos la **2** y la **3**.

**Anonimato por defecto**
- La ficha del libro, el diario y el mapa no muestran quién registró, liberó o capturó el libro. Muestran «un usuario» o «un invitado».
- **Excepción, los amigos:** cada entrada del diario muestra el nombre de su autor a sus amigos (amistad aceptada por las dos partes).
  - El propietario ve qué amigo tiene o tuvo su libro.
  - Quien captura un libro ve si es de un amigo.
  - Así se pueden prestar libros entre amigos y ver el historial.
- La amistad revela también el historial anterior. Al deshacerla, se vuelve a ocultar.
- El perfil público y los rankings muestran cifras («23 libros liberados»), nunca qué libros.

**Horas en franjas**
- `released_at` y `caught_at` se guardan exactos, en UTC.
- El libro aparece en el mapa **al momento**.
- En la parte pública (web y API) solo se muestran la **fecha y la franja**:
  - madrugada (0–7 h), mañana (7–14 h), tarde (14–21 h) y noche (21–24 h), los cortes que se usan al hablar en España;
  - en `app.display_timezone`;
  - pasados 30 días, solo la fecha.
- La API nunca devuelve la marca de tiempo: expone `released_on` y `released_period`.

**Panel de administración:** moderadores y admins ven todo (autor y hora exacta).

**Implementación:** la regla vive en un solo sitio, no repartida por las vistas. Un value object para las franjas, y una Policy o servicio que decide si quien mira puede ver al autor. Lo usan tanto Blade como los API Resources.

## Consecuencias

**Positivas**
- Se protegen las rutinas sin perder datos ni la inmediatez: quien libera ve su libro en el mapa al momento.
- Los amigos añaden valor (préstamos, historial compartido) sin exponer a nadie más.

**Negativas / riesgos**
- Cualquier campo nuevo puede romper el anonimato: notificaciones, feeds, `updated_at` o IDs de usuario en la API, enlaces del perfil. Hay que revisarlo en cada PR, y un test lo vigila.
- Quien consulta la API en el momento de una liberación deduce la hora. Se acepta, porque sin autor no permite identificar a nadie. El throttle de la API limita el abuso.
- Hasta que existan los amigos (v0.10.0), todo es anónimo para todos.

**Seguimiento**
- Bloquear a un usuario, más adelante: un bloqueado no podrá enviar solicitudes de amistad.
- Valorar difuminar la ubicación en zonas sensibles, por ejemplo cerca de casa.

## Revisión 2026-11-06

**El perfil deja de ser público** (#93). `/u/{username}` pide sesión y email verificado, y solo lo ve el propio miembro. Con la #37 lo verán también sus amigos (amistad aceptada). Cualquier otro recibe un 404 igual que el de un username que no existe, así que tampoco sirve para averiguar quién está en zBooks. La regla vive en `App\Policies\UserPolicy::viewProfile`.

El perfil sigue enseñando solo cifras: cerrarlo es una capa más, no sustituye a la regla de no mostrar qué libros ni dónde.

## Revisión 2026-11-28

**Implementado en la #33.** La regla vive en dos piezas:

- `App\Privacy\PublicMoment`: fecha y franja en `app.display_timezone`, y solo la fecha pasados 30 días. La web enseña «28 nov. 2026 · tarde»; la API (v0.11.0) usará `on()` y `period()`.
- `App\Policies\JournalEntryPolicy::viewAuthor`: hoy solo el autor se ve a sí mismo («Tú»); los demás ven «Un usuario». Los amigos (#37) y el panel de administración (v0.6.0) se añadirán ahí.

La hora exacta es la de la entrada del diario (`journal_entries.created_at`, UTC): no hacen falta `released_at` ni `caught_at` (ADR-0018). «Un invitado» llega con la captura sin cuenta (#131). Un test recorre la ficha y Mis libros y falla si aparece una hora o un autor ajeno.

## Revisión 2026-12-03 (refinamiento de la v0.7.0, #263)

**Gamificación.** Las insignias no dicen qué libro las dio ni el día exacto, solo el mes: *Rescatador* el mismo día que una captura «de un usuario» en el diario delataría quién la hizo. Los puntos solo los ve su dueño; los amigos (#37) verán nivel, insignias y repercusiones. La ficha del libro enseña su repercusión («Ha llegado a 3 lectores · 412 km»), que ya se deducía del diario. Los likes solo enseñan el número, nunca quién.

## Referencias

- Issues #33 y #37 · Épicas #21 y #27 · Historia #16 (perfil) · #93 (perfil solo para el miembro y sus amigos)
- [Revisión de la planificación](../proceso/notas/2026-10-31-revision-planificacion.md), punto 4
