---
tipo: diagrama
---

# 5. Reseñas y «Me ha servido»

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

Una reseña por persona y ejemplar, mientras lo tienes en tu estantería, con una foto opcional; se corrige durante 5 minutos y se borra cuando quieras, dejando el aviso. «Me ha servido» (reseñas) y 👍 (comentarios del diario) es un componente Livewire. La media de la obra la calcula `RateWork` (flujo 4).

```mermaid
classDiagram
    direction LR

    class ReviewController {
        <<Controller>>
        +store()
        +edit()
        +update()
        +destroy()
    }
    class StoreReviewRequest {
        <<FormRequest>>
        holderOnly()
    }
    class UpdateReviewRequest {
        <<FormRequest>>
    }
    class ReviewPolicy {
        <<Policy>>
        +update(user, review) bool
        +delete(user, review) bool
    }
    class ReviewBook {
        <<Action>>
        +review(user, book, data) Review
        +alreadyReviewed(user, book) bool
    }
    class CorrectReview {
        <<Action>>
        +correct(review, data) Review
    }
    class DeleteReview {
        <<Action>>
        +delete(review)
    }
    class PhotoUpload {
        <<Images>>
    }
    class ReviewPublished {
        <<Event>>
    }
    class ReviewRemoved {
        <<Event>>
    }

    ReviewController ..> StoreReviewRequest : valida y autoriza
    ReviewController ..> UpdateReviewRequest : valida y autoriza
    ReviewController ..> ReviewPolicy : autoriza edit y destroy
    UpdateReviewRequest ..> ReviewPolicy : update
    ReviewController --> ReviewBook : store
    ReviewController --> CorrectReview : update
    ReviewController --> DeleteReview : destroy
    ReviewBook --> PhotoUpload
    CorrectReview --> PhotoUpload : cambiar o quitar la foto
    ReviewBook ..> ReviewPublished : lanza
    DeleteReview ..> ReviewRemoved : lanza

    class LikeButton {
        <<Livewire>>
        +toggle(toggler)
    }
    class ToggleLike {
        <<Action>>
        +set(user, content, like) bool
        +toggle(user, content) bool
    }
    class LikeToggled {
        <<Event>>
        para el aviso en directo (v0.8.0)
    }
    LikeButton --> ToggleLike
    ToggleLike ..> LikeToggled : lanza
```
