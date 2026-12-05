---
tipo: diagrama
---

# 3. Liberar, capturar y reclamar

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

El ciclo del libro ([diagrama 03](../03-estados-ejemplar.md) y [secuencia 04](../04-secuencia-captura.md)). Liberar deja el punto exacto; capturar se puede con o sin cuenta y avisa a quien lo registró, liberó o tenía; un invitado que se lo queda puede reclamar la captura con el enlace del email. Si nadie sabe nada de un libro en 12 meses, la tarea de cada noche lo da por perdido.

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

`BookCaughtNotice` es la notificación `App\Notifications\BookCaught`; en el diagrama lleva otro nombre para no confundirla con el evento `App\Events\BookCaught`.
