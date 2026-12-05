---
tipo: diagrama
---

# 4. Ver un libro y Libros cerca

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

La ficha es pública y tiene dos entradas: por ZBID (la del QR, con el código y las acciones) y por su identificador público (la de Libros cerca, sin ZBID ni acciones, [ADR-0022](../../adr/0022-identificador-publico-y-codigo-de-posesion.md)). Las dos usan `ShowBook`, que reúne el diario, dónde está, el viaje, los lectores, las reseñas y la media de la obra. Libros cerca busca los liberados en el radio de tu zona con PostGIS.

```mermaid
classDiagram
    direction LR

    class BookController {
        <<Controller>>
        +show(book)
        +journey(book)
        +short(book)
    }
    class PublicBookController {
        <<Controller>>
        +show(book)
        +journey(book)
    }
    class CanonicalZbid {
        <<Middleware>>
        301 a la forma con guion
    }
    class ShowBook {
        <<Action>>
        +show(book, withReviews, viewer) array
    }
    class TraceJourney {
        <<Action>>
        +trace(book) Journey
    }
    class RateWork {
        <<Action>>
        +rate(work) WorkRating
    }
    class JourneyGeometry {
        <<Books>>
        +segmentsKm(book) array
        +line(book) array
    }
    class Journey {
        <<Books>>
        paradas, línea y km
    }
    class WorkRating {
        <<Books>>
        media, reseñas y ejemplares
    }
    class PublicMoment {
        <<Privacy>>
        fecha y franja, nunca la hora
    }

    BookController ..> CanonicalZbid : ficha y viaje
    BookController --> ShowBook
    PublicBookController --> ShowBook
    ShowBook --> TraceJourney : el viaje
    ShowBook --> RateWork : la media de la obra
    TraceJourney --> JourneyGeometry : PostGIS
    TraceJourney --> Journey
    RateWork --> WorkRating
    Journey --> PublicMoment

    class NearbyController {
        <<Controller>>
        +__invoke()
    }
    class FindNearbyBooks {
        <<Action>>
        +near(zone) array
    }
    class UserZone {
        <<Model>>
    }
    class NearbyBook {
        <<Books>>
        libro, sitio, momento y km
    }
    NearbyController --> UserZone : homeZone, si está encendida
    NearbyController --> FindNearbyBooks
    FindNearbyBooks --> NearbyBook
    NearbyBook --> PublicMoment
```
