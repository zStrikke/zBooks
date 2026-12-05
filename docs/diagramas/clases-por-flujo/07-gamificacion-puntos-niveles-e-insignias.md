---
tipo: diagrama
---

# 7. Gamificación: puntos, niveles e insignias

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

Ninguna Action del ciclo sabe de puntos: lanzan sus eventos y dos listeners en cola hacen el resto ([secuencia 05](../05-secuencia-puntos.md)). `AwardPoints` apunta los puntos en el libro de cuentas con una clave de idempotencia y, si suben, `RaiseLevel` sube el nivel; `CheckBadges` mira qué insignias se cumplen ya. Los avisos de nivel e insignia se guardan en `notifications` y los enseña `AchievementBanner` en la siguiente página.

```mermaid
classDiagram
    direction LR

    class BookRegistered {
        <<Event>>
        RegisterBook
    }
    class BookReleased {
        <<Event>>
        ReleaseBook, CaptureBook
    }
    class BookCaught {
        <<Event>>
        CaptureBook
    }
    class CaptureClaimed {
        <<Event>>
        ClaimCapture
    }
    class ReviewPublished {
        <<Event>>
        ReviewBook
    }
    class ReviewRemoved {
        <<Event>>
        DeleteReview, ReportContent, HideContent
    }
    class ReviewRestored {
        <<Event>>
        RestoreContent
    }

    class AwardPoints {
        <<Listener>>
        ShouldQueue
    }
    class CheckBadges {
        <<Listener>>
        ShouldQueue
    }
    class RecordPoints {
        <<Action>>
        +record(userId, action, subject, key, points) bool
        +reconcileReview(review)
    }
    class RaiseLevel {
        <<Action>>
        +raise(userId)
    }
    class AwardBadges {
        <<Action>>
        +check(userId, badges)
    }
    class BadgeCriteria {
        <<Action>>
        +fresh() BadgeCriteria
        +meets(user, badge) bool
    }
    class JourneyGeometry {
        <<Books>>
        +kmOfBooksRegisteredBy(userId) array
    }
    class PointAction {
        <<Enum>>
        +points() int
    }
    class Level {
        <<Enum>>
        +for(points) Level
    }
    class Badge {
        <<Enum>>
        +threshold() int
    }
    class PointTransaction {
        <<Model>>
        idempotency_key única
    }
    class UserBadge {
        <<Model>>
        una por persona y tipo
    }
    class LevelReached {
        <<Notification>>
        database
    }
    class BadgeEarned {
        <<Notification>>
        database
    }
    class AchievementBanner {
        <<ViewComponent>>
        el aviso arriba de la página
    }

    BookRegistered ..> AwardPoints
    BookReleased ..> AwardPoints
    BookCaught ..> AwardPoints
    CaptureClaimed ..> AwardPoints
    ReviewPublished ..> AwardPoints
    ReviewRemoved ..> AwardPoints
    ReviewRestored ..> AwardPoints

    BookReleased ..> CheckBadges
    BookCaught ..> CheckBadges
    CaptureClaimed ..> CheckBadges
    ReviewPublished ..> CheckBadges
    ReviewRestored ..> CheckBadges

    AwardPoints --> RecordPoints
    RecordPoints --> PointAction : cuánto vale
    RecordPoints --> PointTransaction : insertOrIgnore
    RecordPoints --> RaiseLevel : en la misma transacción
    RaiseLevel --> Level
    RaiseLevel ..> LevelReached : notifica

    CheckBadges --> AwardBadges
    AwardBadges --> BadgeCriteria
    BadgeCriteria --> Badge : umbrales
    BadgeCriteria --> JourneyGeometry : km (Trotamundos, Maratón)
    AwardBadges --> UserBadge : insertOrIgnore
    AwardBadges ..> BadgeEarned : notifica

    AchievementBanner --> LevelReached : los recoge
    AchievementBanner --> BadgeEarned : los recoge
```
