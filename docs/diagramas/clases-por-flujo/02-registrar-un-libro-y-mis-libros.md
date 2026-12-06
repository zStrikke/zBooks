---
tipo: diagrama
---

# 2. Registrar un libro y Mis libros

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

Registrar crea la obra (o la reutiliza si el ISBN ya existe, [ADR-0017](../../adr/0017-obra-y-ejemplar-el-isbn-manda.md)), el ejemplar con su ZBID y la primera entrada del diario, como mucho 3 al día. Mis libros reparte los ejemplares en «En tu estantería», «De viaje» y «Retirados». Los datos los corrige quien lo registró, en los 5 minutos siguientes (con ISBN, solo la nota), y el estado lo cambia el poseedor ([ADR-0024](../../adr/0024-editar-un-libro-una-fuente-de-verdad.md)). Retirar es del poseedor que lo registró.

```mermaid
classDiagram
    direction LR

    class BookController {
        <<Controller>>
        +index()
        +create()
        +store()
        +edit()
        +update()
        +retireForm()
        +retire()
        +label()
    }
    class StoreBookRequest {
        <<FormRequest>>
    }
    class UpdateBookRequest {
        <<FormRequest>>
        after() avisa si pasaron los 5 minutos
    }
    class RetireBookRequest {
        <<FormRequest>>
    }
    class BookPolicy {
        <<Policy>>
        +manage(user, book) bool
        +correct(user, book) bool
        +edit(user, book) bool
        +retire(user, book) bool
    }

    class RegisterBook {
        <<Action>>
        +register(user, data) Book
        +registeredToday(user) int
        +remainingToday(user) int
    }
    class ZbidGenerator {
        <<Books>>
        +generate(isTaken) Zbid
    }
    class Zbid {
        <<Books>>
        8 caracteres, Base32 de Crockford
    }
    class Isbn {
        <<Books>>
        +normalize(isbn) string
    }
    class BookLookup {
        <<interface>>
        +lookup(isbn13) array
    }
    class FallbackBookLookup {
        <<Books>>
        uno y, si no lo tiene, otro
    }
    class OpenLibrary {
        <<Books>>
    }
    class GoogleBooks {
        <<Books>>
    }
    class BookRegistered {
        <<Event>>
    }

    class UpdateBook {
        <<Action>>
        +update(editor, book, data)
        +editableFields(editor, book) list
    }
    class Book {
        <<Model>>
        +isCorrectableBy(user) bool
    }
    class HasEditWindow {
        <<trait>>
        +isWithinEditWindow() bool
        +minutesLeftToEdit() int
    }
    class ShowShelf {
        <<Action>>
        +for(user) array
    }
    class RetireBook {
        <<Action>>
        +retire(user, book) JournalEntry
    }

    BookController ..> StoreBookRequest : valida
    BookController ..> UpdateBookRequest : valida y autoriza
    BookController ..> RetireBookRequest : valida y autoriza
    BookController ..> BookPolicy : autoriza los GET
    UpdateBookRequest ..> BookPolicy : edit
    UpdateBookRequest ..> UpdateBook : editableFields
    BookPolicy ..> Book : isCorrectableBy
    UpdateBook ..> Book : isCorrectableBy
    Book ..|> HasEditWindow
    RetireBookRequest ..> BookPolicy : retire
    BookController --> RegisterBook : create y store
    BookController --> UpdateBook : update
    BookController --> ShowShelf : index (Mis libros)
    BookController --> RetireBook : retire

    RegisterBook --> ZbidGenerator
    ZbidGenerator --> Zbid
    RegisterBook --> Isbn
    RegisterBook --> BookLookup : obra nueva con ISBN, antes de la transacción
    FallbackBookLookup ..|> BookLookup
    OpenLibrary ..|> BookLookup
    GoogleBooks ..|> BookLookup
    FallbackBookLookup --> OpenLibrary : primero
    FallbackBookLookup --> GoogleBooks : de respaldo (ADR-0025)
    RegisterBook ..> BookRegistered : lanza
```
