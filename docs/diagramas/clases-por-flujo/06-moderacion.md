---
tipo: diagrama
---

# 6. Moderación

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

Un miembro verificado reporta una reseña, un comentario del diario o la nota de un libro; al llegar al umbral de la configuración, el contenido se oculta solo ([ADR-0021](../../adr/0021-reportes-y-ocultado-automatico.md)). En el panel (Filament), un moderador lo oculta, lo restaura o descarta los reportes. Ocultar o restaurar una reseña cuadra sus puntos (flujo 7).

Un error en los datos de un libro (título, autor o idioma, #291) se reporta aparte, con un texto: no oculta nada y el moderador lo marca como revisado.

```mermaid
classDiagram
    direction LR

    class ReportController {
        <<Controller>>
        +store()
        +destroy()
    }
    class StoreReportRequest {
        <<FormRequest>>
    }
    class ReportRequest {
        <<FormRequest>>
        content() Reportable
    }
    class ReportContent {
        <<Action>>
        +report(user, content, reason) Report
    }
    class WithdrawReport {
        <<Action>>
        +withdraw(user, content)
    }
    class ModerationSettings {
        <<Settings>>
        report_threshold
    }

    class ModerationActions {
        <<Filament>>
        ocultar, restaurar y descartar
    }
    class ReportPolicy {
        <<Policy>>
    }
    class HideContent {
        <<Action>>
        +hide(moderator, content)
    }
    class RestoreContent {
        <<Action>>
        +restore(moderator, content)
    }
    class DismissReports {
        <<Action>>
        +dismiss(moderator, content)
    }

    class Reportable {
        <<interface>>
        Review, JournalEntry, Book (su nota)
    }
    class HasReports {
        <<trait>>
        +hide(moderator)
        +unhide()
        +resolveReports()
    }
    class ContentHidden {
        <<Notification>>
        en cola
    }
    class ReviewRemoved {
        <<Event>>
    }
    class ReviewRestored {
        <<Event>>
    }

    ReportController ..> StoreReportRequest : valida
    ReportController ..> ReportRequest : valida
    ReportController --> ReportContent : store
    ReportController --> WithdrawReport : destroy
    ReportContent --> ModerationSettings : umbral
    ReportContent ..> ContentHidden : notifica al ocultar
    ReportContent ..> ReviewRemoved : lanza si es una reseña

    ModerationActions ..> ReportPolicy : autoriza
    ModerationActions --> HideContent
    ModerationActions --> RestoreContent
    ModerationActions --> DismissReports
    HideContent ..> ContentHidden : notifica
    HideContent ..> ReviewRemoved : lanza si es una reseña
    RestoreContent ..> ReviewRestored : lanza si es una reseña

    ReportContent --> Reportable
    HideContent --> Reportable
    RestoreContent --> Reportable
    DismissReports --> Reportable
    WithdrawReport --> Reportable

    class DetailsReportController {
        <<Controller>>
        +store()
    }
    class StoreDetailsReportRequest {
        <<FormRequest>>
        public_id, nunca el ZBID
    }
    class ReportBookDetails {
        <<Action>>
        +report(user, book, body) DetailsReport
    }
    class DetailsReport {
        <<Model>>
        uno por persona y ejemplar
    }
    class DetailsReportsTable {
        <<Panel>>
        marcar como revisado
    }
    DetailsReportController ..> StoreDetailsReportRequest : valida
    DetailsReportController --> ReportBookDetails
    ReportBookDetails --> DetailsReport
    DetailsReportsTable ..> DetailsReportPolicy : autoriza
    DetailsReportsTable --> DetailsReport
    Reportable <|.. HasReports : lo implementan con
```
