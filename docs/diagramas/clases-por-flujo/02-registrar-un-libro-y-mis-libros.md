---
tipo: diagrama
---

# 2. Registrar un libro y Mis libros

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

Registrar crea la obra (o la reutiliza si el ISBN ya existe, [ADR-0017](../../adr/0017-obra-y-ejemplar-el-isbn-manda.md)), el ejemplar con su ZBID y la primera entrada del diario, como mucho 3 al día. Mis libros reparte los ejemplares en «En tu estantería», «De viaje» y «Retirados». Corregir y retirar son del poseedor; retirar, además, solo de quien lo registró.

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
        holderOnly()
    }
    class RetireBookRequest {
        <<FormRequest>>
    }
    class BookPolicy {
        <<Policy>>
        +manage(user, book) bool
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
    class OpenLibrary {
        <<Books>>
        +lookup(isbn13) array
    }
    class BookRegistered {
        <<Event>>
    }

    class UpdateBook {
        <<Action>>
        +update(editor, book, data)
        +canEditWork(book) bool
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
    UpdateBookRequest ..> BookPolicy : manage
    RetireBookRequest ..> BookPolicy : retire
    BookController --> RegisterBook : create y store
    BookController --> UpdateBook : update
    BookController --> ShowShelf : index (Mis libros)
    BookController --> RetireBook : retire

    RegisterBook --> ZbidGenerator
    ZbidGenerator --> Zbid
    RegisterBook --> Isbn
    RegisterBook --> OpenLibrary : obra nueva con ISBN
    RegisterBook ..> BookRegistered : lanza
```
