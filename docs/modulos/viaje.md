---
tipo: modulo
modulo: viaje
---

# Viaje: liberar, capturar y reclamar

## Qué resuelve

El corazón del MVP: que un libro **llegue a su siguiente lector**. Su poseedor lo libera en un sitio público, alguien lo encuentra y lo captura (con o sin cuenta) y quien lo registró ve su viaje. Termina donde empieza la ficha: lo que se enseña del viaje lo monta [`ShowBook`](../../app/Actions/Books/ShowBook.php) (módulo Libros, pendiente).

El estado del ejemplar dice **quién lo tiene**; el diario guarda **qué pasó y dónde** ([diagrama 03](../diagramas/03-estados-ejemplar.md), [ADR-0018](../adr/0018-la-ubicacion-vive-en-el-diario.md)).

## Recorrido por el código

| Caso de uso | Ruta | Controlador | Form Request | Action |
|---|---|---|---|---|
| Liberar | `books.release` · `books.release.store` | [`BookController::releaseForm` · `release`](../../app/Http/Controllers/BookController.php) | [`ReleaseBookRequest`](../../app/Http/Requests/Books/ReleaseBookRequest.php) | [`ReleaseBook`](../../app/Actions/Books/ReleaseBook.php) |
| Capturar (público) | `books.catch` · `books.catch.store` | [`BookController::catchForm` · `capture`](../../app/Http/Controllers/BookController.php) | [`CaptureBookRequest`](../../app/Http/Requests/Books/CaptureBookRequest.php) | [`CaptureBook`](../../app/Actions/Books/CaptureBook.php) |
| Confirmación de la captura | `books.caught` | [`BookController::caught`](../../app/Http/Controllers/BookController.php) | — | [`FindCaughtEntry`](../../app/Actions/Books/FindCaughtEntry.php) |
| Reclamar una captura de invitado | `claims.show` · `claims.claim` | [`ClaimController`](../../app/Http/Controllers/ClaimController.php) | — | [`ClaimCapture`](../../app/Actions/Books/ClaimCapture.php) |
| Trazar el viaje | `books.journey` (y la pública) | [`BookController::journey`](../../app/Http/Controllers/BookController.php), [`PublicBookController::journey`](../../app/Http/Controllers/PublicBookController.php) | — | [`ShowBook`](../../app/Actions/Books/ShowBook.php) → [`TraceJourney`](../../app/Actions/Books/TraceJourney.php) |
| Dar por perdido | comando `zbooks:mark-lost` (diario) | [`MarkLostBooks` (comando)](../../app/Console/Commands/MarkLostBooks.php) | — | [`MarkLostBooks`](../../app/Actions/Books/MarkLostBooks.php) |
| Apagar los avisos de captura | `notifications.catches.off` (firmada) | [`CatchNoticeController`](../../app/Http/Controllers/CatchNoticeController.php) | — | — |
| Buscar un sitio | `places.cities` · `places.search` | [`PlaceController`](../../app/Http/Controllers/PlaceController.php) | — | — ([`Geocoder`](../../app/Geo/Geocoder.php), hoy [`Nominatim`](../../app/Geo/Nominatim.php)) |

Piezas de apoyo:

- [`GuestCaptureGuard`](../../app/Http/Antispam/GuestCaptureGuard.php): antispam de los invitados (campo trampa, tiempo mínimo cifrado, máximo por libro y hora). `check()` reserva el intento y el controlador lo devuelve con `refund()` si la captura falla.
- [`CatchRecipients`](../../app/Books/CatchRecipients.php): a quién avisar de una captura.
- [`ClaimLinks`](../../app/Books/ClaimLinks.php): crea y busca los enlaces para reclamar.
- [`PhotoUpload`](../../app/Images/PhotoUpload.php): la foto opcional del sitio.
- [`Journey`](../../app/Books/Journey.php), [`JourneyStop`](../../app/Books/JourneyStop.php), [`JourneyGeometry`](../../app/Books/JourneyGeometry.php): paradas, línea y km del viaje con PostGIS.

## Diagrama de clases

```mermaid
classDiagram
    direction LR

    class BookController {
        <<Controller>>
        +releaseForm()
        +release()
        +catchForm()
        +capture()
        +caught()
    }
    class ReleaseBookRequest {
        <<FormRequest>>
        holderOnly()
    }
    class CaptureBookRequest {
        <<FormRequest>>
        passedValidation()
    }
    class GuestCaptureGuard {
        <<Antispam>>
        +check(request, book)
        +refund(book)
    }

    class ReleaseBook {
        <<Action>>
        +release(user, book, data) JournalEntry
    }
    class CaptureBook {
        <<Action>>
        +capture(user, book, data) JournalEntry
    }
    class FindCaughtEntry {
        <<Action>>
        +find(book, user, entryId) JournalEntry
    }
    class PhotoUpload {
        <<Images>>
        +store(file, folder) string
        +discard(path)
    }
    class CatchRecipients {
        <<Books>>
        +for(book, caught, previousHolderId) Collection
    }
    class ClaimLinks {
        <<Books>>
        +send(caught, email)
        +find(token) JournalEntry
    }
    class BookReleased {
        <<Event>>
    }
    class BookCaught {
        <<Event>>
    }
    class BookCaughtNotice {
        <<Notification>>
        BookCaught, en cola
    }
    class ClaimYourCatch {
        <<Notification>>
        en cola
    }

    class ClaimController {
        <<Controller>>
        +show(token)
        +claim(token)
    }
    class ClaimCapture {
        <<Action>>
        +stillHeld(caught) bool
        +claim(user, caught) bool
    }
    class CaptureClaimed {
        <<Event>>
    }

    class MarkLostBooksCommand {
        <<Command>>
        zbooks:mark-lost, cada día
    }
    class MarkLostBooks {
        <<Action>>
        +markLost() int
    }

    BookController ..> ReleaseBookRequest : valida y autoriza
    BookController ..> CaptureBookRequest : valida
    CaptureBookRequest --> GuestCaptureGuard : invitados
    BookController --> GuestCaptureGuard : refund si falla
    BookController --> ReleaseBook : release
    BookController --> CaptureBook : capture
    BookController --> FindCaughtEntry : caught (confirmación)

    ReleaseBook --> PhotoUpload
    ReleaseBook ..> BookReleased : lanza
    CaptureBook --> PhotoUpload
    CaptureBook --> CatchRecipients
    CaptureBook ..> BookCaughtNotice : notifica
    CaptureBook --> ClaimLinks : invitado que deja su email
    ClaimLinks ..> ClaimYourCatch : notifica
    CaptureBook ..> BookCaught : lanza
    CaptureBook ..> BookReleased : lanza si ya lo ha dejado

    ClaimController --> ClaimLinks : find(token)
    ClaimController --> ClaimCapture
    ClaimCapture ..> CaptureClaimed : lanza

    MarkLostBooksCommand --> MarkLostBooks
```

`BookCaughtNotice` es la notificación `App\Notifications\BookCaught`. En el diagrama lleva otro nombre para no confundirla con el evento `App\Events\BookCaught`. La secuencia completa de una captura está en el [diagrama 04](../diagramas/04-secuencia-captura.md).

## Datos

**`books`**: el módulo cambia `status` ([`BookStatus`](../../app/Enums/BookStatus.php)) y `current_holder_id`.

| Transición | `status` | `current_holder_id` | Entrada en el diario |
|---|---|---|---|
| Liberar | `released` | `null` | `released` con punto |
| Capturar y quedárselo (miembro) | `on_shelf` | quien captura | `caught` |
| Capturar y quedárselo (invitado) | `caught` | `null` | `caught`, `by_guest` |
| Capturar y dejarlo ya en otro sitio | `released` | `null` | `caught` + `released` |
| Reclamar | `on_shelf` | quien reclama | la `caught` pasa a su nombre |
| 12 meses sin noticias (`released` o `caught`) | `lost` | — | `lost`, sin autor |

**`journal_entries`**: `type`, `user_id`, `by_guest`, `body` (comentario o pista), `photo`, `place_name`, `location` (`geography(point, 4326)` con índice espacial), `location_kind`, `claim_token_hash` y `claim_expires_at`.

Restricciones `CHECK` de PostgreSQL que protegen el dominio aunque falle el código ([migraciones](../../database/migrations)):

- `journal_entries_type`: solo los tipos de `JournalEntryType`.
- `journal_entries_place`: sitio, punto y tipo de ubicación van juntos o no va ninguno.
- `journal_entries_released_point`: una liberación siempre lleva el punto exacto. Es lo que necesita el siguiente lector.
- `journal_entries_guest`: una entrada de invitado no tiene usuario.

## Asíncrono

| Qué | Tipo | Quién lo lanza | Qué hace |
|---|---|---|---|
| `BookReleased` | Evento (tras el commit) | `ReleaseBook`, `CaptureBook` si lo ha dejado | `AwardPoints`: puntos una vez por ejemplar y persona. `CheckBadges`. |
| `BookCaught` | Evento (tras el commit) | `CaptureBook` | Puntos a quien captura y a quien lo registró (si no son la misma persona y no es un invitado). Insignias. |
| `CaptureClaimed` | Evento (tras el commit) | `ClaimCapture` | Los puntos e insignias que el invitado no recibió al capturar. |
| `App\Notifications\BookCaught` | Notificación en cola, `afterCommit` | `CaptureBook` | Email a quien lo registró, lo liberó por última vez y lo tenía, si no han apagado los avisos (`notify_catches`). |
| `ClaimYourCatch` | Notificación en cola, `afterCommit` | `ClaimLinks::send` | Email al invitado con el enlace para reclamar. |
| `zbooks:mark-lost` | Comando, cada día | Contenedor `scheduler` ([`routes/console.php`](../../routes/console.php)) | `MarkLostBooks`, con `withoutOverlapping()->onOneServer()`. |

Los listeners están en [`app/Listeners`](../../app/Listeners); los puntos y las insignias son del módulo Gamificación (pendiente).

## Reglas e invariantes

| Regla | Dónde se comprueba |
|---|---|
| Solo el poseedor libera; a los demás, 404 | `ReleaseBookRequest::holderOnly()` + `BookPolicy::manage`, y otra vez bajo bloqueo en `ReleaseBook::lockHeldBy` |
| Se puede capturar en cualquier estado, menos si ya lo tienes: el libro físico se mueve aunque nadie lo marque | `CaptureBook::ensureNotHolder` |
| Dos liberaciones o capturas a la vez no se pisan | `lockForUpdate()` sobre el libro dentro de la transacción, en las tres Actions y en `MarkLostBooks` |
| Nunca se inventan entradas: si lo tenía otro, para él queda «de viaje» | `CaptureBook` solo escribe `caught` (y `released` si lo ha dejado) |
| Un libro no tiene poseedor que no exista: un invitado no lo pone en su estantería | `CaptureBook::keptBy` deja `caught` sin poseedor |
| El email del invitado no se guarda: solo el hash del token. El enlace caduca a los 30 días y sirve una vez | `ClaimLinks` (`DAYS`, `hash()`); el email viaja cifrado en el enlace |
| Se reclama solo mientras el libro siga en manos del invitado | `ClaimCapture::stillHeld`, también bajo bloqueo |
| En la estantería de un usuario un libro nunca se pierde | `MarkLostBooks::UNHELD` (`released`, `caught`) |
| Los avisos y los eventos solo salen si la transacción termina bien | `ShouldDispatchAfterCommit` en los eventos, `afterCommit()` en las notificaciones |
| En público, nunca quién ni la hora exacta | `JourneyStop` sin autor, [`PublicMoment`](../../app/Privacy/PublicMoment.php) ([ADR-0010](../adr/0010-privacidad-ciclo-del-libro.md)) |
| Las fotos solo de miembros verificados | `CaptureBook::capture` (`hasVerifiedEmail()`); las rutas de liberar llevan `verified` |

## Tests que lo protegen

Todos los de esta tabla, salvo los marcados, están en el grupo `critico`.

| Test | Qué cubre |
|---|---|
| [`CicloCompletoTest`](../../tests/Feature/CicloCompletoTest.php) | Registrar, liberar, capturar sin cuenta, reclamar, liberar y capturar dejándolo: el ciclo de principio a fin |
| [`LiberarLibroTest`](../../tests/Feature/LiberarLibroTest.php) | Liberar: poseedor, punto, pista, estados |
| [`CapturarLibroTest`](../../tests/Feature/CapturarLibroTest.php) | Capturar con cuenta: quedárselo o dejarlo, dónde lo encontró |
| [`CapturarSinCuentaTest`](../../tests/Feature/CapturarSinCuentaTest.php) | Capturar como invitado y el antispam |
| [`ReclamarCapturaTest`](../../tests/Feature/ReclamarCapturaTest.php) | El enlace: no guarda el email, hash, una sola vez, caducidad |
| [`AvisoCapturaTest`](../../tests/Feature/AvisoCapturaTest.php) | A quién llega el aviso y cómo se apaga |
| [`LostBookTest`](../../tests/Feature/LostBookTest.php) | Perdido a los 12 meses y vuelta al capturar |
| [`PrivacidadCicloTest`](../../tests/Feature/PrivacidadCicloTest.php) | Nada de quién ni de la hora en público |
| [`ViajeFichaTest`](../../tests/Feature/ViajeFichaTest.php) | El viaje en la ficha |
| [`BookRequestsTest`](../../tests/Feature/Requests/BookRequestsTest.php) *(no crítico)* | Las Form Requests del libro |
| [`DomainEventsAfterCommitTest`](../../tests/Feature/DomainEventsAfterCommitTest.php) *(no crítico)* | Los eventos no salen si la transacción falla |
| [`JournalPhotoTest`](../../tests/Feature/JournalPhotoTest.php) *(no crítico)* | La foto del sitio |
| [`Browser/MapasTest`](../../tests/Browser/MapasTest.php) *(navegador)* | Los mapas de liberar y capturar |

## Decisiones

- [ADR-0010](../adr/0010-privacidad-ciclo-del-libro.md): en público nunca quién registró, liberó o capturó, ni la hora exacta.
- [ADR-0015](../adr/0015-formato-del-zbid.md): el ZBID no se puede adivinar; es la primera barrera del antispam.
- [ADR-0018](../adr/0018-la-ubicacion-vive-en-el-diario.md): la ubicación vive en el diario, no en el libro.
- [ADR-0022](../adr/0022-identificador-publico-y-codigo-de-posesion.md): el ZBID da acceso a capturar; la ficha pública usa otro identificador.
- [ADR-0023](../adr/0023-eventos-de-dominio-y-listeners-en-cola.md): puntos e insignias por eventos, en la cola.

## Puntos delicados

- **Bloquear y releer.** El `$book` que llega a la Action se cargó antes de la transacción. Toda comprobación se hace sobre la fila bloqueada con `lockForUpdate()`. En `MarkLostBooks` se bloquea primero y se vuelve a consultar después: si el bloqueo esperó a una captura, PostgreSQL solo revisaría la fila del libro, no el diario.
- **Fotos y transacciones.** La foto se guarda antes de la transacción y se borra a mano si falla. Si se mueve dentro, deja huérfanos igual y alarga el bloqueo.
- **El antispam reserva y devuelve.** Si se añade un camino de error nuevo en `capture()`, tiene que pasar por el `refund()` del controlador o el libro pierde intentos.
- **Nombres.** Rutas y UI dicen *catch*; las clases, *capture*. El evento y la notificación se llaman los dos `BookCaught`: importa el namespace.
- **La API** (v0.12.0) usará las mismas Actions, pero el antispam de invitados es solo de la web: tendrá el suyo.
