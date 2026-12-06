# 10 · Clases por flujo

Qué clases intervienen en cada flujo principal y cómo se llaman. Entre todos los diagramas salen **las 34 Actions** de `app/Actions`, cada una en el flujo en el que se usa, la lance o no la petición (la tabla del final dice dónde está cada una). Cada flujo es una nota de [`clases-por-flujo/`](clases-por-flujo/).

Las capas son las del [ADR-0020](../adr/0020-capas-controladores-actions-y-dominio.md): el controlador (o un componente Livewire, una acción del panel o un comando) recibe; el Form Request valida la forma de los datos y, en los formularios de un libro, autoriza; la Policy decide quién puede; la Action hace el caso de uso con sus reglas, bloqueos y transacción; `app/Books`, `app/Geo` y `app/Users` son vocabulario del dominio; los eventos salen tras el commit y sus efectos van en listeners en cola ([ADR-0023](../adr/0023-eventos-de-dominio-y-listeners-en-cola.md)).

**Cómo leerlos**

| Notación | Significa |
|---|---|
| `<<Action>>`, `<<Controller>>`… | Qué papel tiene la clase |
| `A --> B : texto` | A usa o llama a B |
| `A ..> B : lanza` | A lanza el evento B (tras el commit) |
| `A ..> B : notifica` | A envía la notificación B |
| `A ..> B : valida` / `autoriza` | B es el Form Request o la Policy de A |

Solo salen los métodos que importan para el flujo. Los modelos (`Book`, `JournalEntry`, `Review`, `User`…) se dibujan solo cuando aclaran algo; sus relaciones están en el [modelo de dominio](02-dominio.md) y en el [entidad-relación](06-er.md).

## Flujos

| # | Flujo |
|---|---|
| 1 | [Cuenta, Mi zona y perfil](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) |
| 2 | [Registrar un libro y Mis libros](clases-por-flujo/02-registrar-un-libro-y-mis-libros.md) |
| 3 | [Liberar, capturar y reclamar](../modulos/viaje.md#diagrama-de-clases) |
| 4 | [Ver un libro y Libros cerca](clases-por-flujo/04-ver-un-libro-y-libros-cerca.md) |
| 5 | [Reseñas y «Me ha servido»](clases-por-flujo/05-resenas-y-me-ha-servido.md) |
| 6 | [Moderación](clases-por-flujo/06-moderacion.md) |
| 7 | [Gamificación: puntos, niveles e insignias](clases-por-flujo/07-gamificacion-puntos-niveles-e-insignias.md) |

## Dónde está cada Action

| Action | Flujo | Quién la llama |
|---|---|---|
| `Books\CaptureBook` | [3](../modulos/viaje.md#diagrama-de-clases) | `BookController::capture` |
| `Books\ClaimCapture` | [3](../modulos/viaje.md#diagrama-de-clases) | `ClaimController` |
| `Books\CorrectReview` | [5](clases-por-flujo/05-resenas-y-me-ha-servido.md) | `ReviewController::update` |
| `Books\DeleteReview` | [5](clases-por-flujo/05-resenas-y-me-ha-servido.md) | `ReviewController::destroy` |
| `Books\FindCaughtEntry` | [3](../modulos/viaje.md#diagrama-de-clases) | `BookController::caught` |
| `Books\FindNearbyBooks` | [4](clases-por-flujo/04-ver-un-libro-y-libros-cerca.md) | `NearbyController` |
| `Books\MarkLostBooks` | [3](../modulos/viaje.md#diagrama-de-clases) | Comando `zbooks:mark-lost` (cada día) |
| `Books\MeasureImpact` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | `ProfileController::show` |
| `Books\RateWork` | [4](clases-por-flujo/04-ver-un-libro-y-libros-cerca.md) | `ShowBook` |
| `Books\RegisterBook` | [2](clases-por-flujo/02-registrar-un-libro-y-mis-libros.md) | `BookController::create` y `store` |
| `Books\ReleaseBook` | [3](../modulos/viaje.md#diagrama-de-clases) | `BookController::release` |
| `Books\RetireBook` | [2](clases-por-flujo/02-registrar-un-libro-y-mis-libros.md) | `BookController::retire` |
| `Books\ReviewBook` | [5](clases-por-flujo/05-resenas-y-me-ha-servido.md) | `ReviewController::store` |
| `Books\ShowBook` | [4](clases-por-flujo/04-ver-un-libro-y-libros-cerca.md) | `BookController::show` y `journey`, `PublicBookController` |
| `Books\ShowShelf` | [2](clases-por-flujo/02-registrar-un-libro-y-mis-libros.md) | `BookController::index` |
| `Books\TraceJourney` | [4](clases-por-flujo/04-ver-un-libro-y-libros-cerca.md) | `ShowBook` |
| `Books\UpdateBook` | [2](clases-por-flujo/02-registrar-un-libro-y-mis-libros.md) | `BookController::update` |
| `Fortify\AuthenticateUser` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | Fortify (login) |
| `Fortify\CreateNewUser` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | Fortify (registro) |
| `Fortify\ResetUserPassword` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | Fortify (olvidé la contraseña) |
| `Fortify\UpdateUserPassword` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | Fortify (Mi cuenta, cambiar la contraseña) |
| `Gamification\AwardBadges` | [7](clases-por-flujo/07-gamificacion-puntos-niveles-e-insignias.md) | Listener `CheckBadges` |
| `Gamification\BadgeCriteria` | [7](clases-por-flujo/07-gamificacion-puntos-niveles-e-insignias.md) | `AwardBadges` |
| `Gamification\RaiseLevel` | [7](clases-por-flujo/07-gamificacion-puntos-niveles-e-insignias.md) | `RecordPoints` |
| `Gamification\RecordPoints` | [7](clases-por-flujo/07-gamificacion-puntos-niveles-e-insignias.md) | Listener `AwardPoints` |
| `Likes\ToggleLike` | [5](clases-por-flujo/05-resenas-y-me-ha-servido.md) | Componente Livewire `LikeButton` |
| `Moderation\DismissReports` | [6](clases-por-flujo/06-moderacion.md) | Panel: `ModerationActions` |
| `Moderation\HideContent` | [6](clases-por-flujo/06-moderacion.md) | Panel: `ModerationActions` |
| `Moderation\ReportBookDetails` | [6](clases-por-flujo/06-moderacion.md) | `DetailsReportController::store` |
| `Moderation\ReportContent` | [6](clases-por-flujo/06-moderacion.md) | `ReportController::store` |
| `Moderation\RestoreContent` | [6](clases-por-flujo/06-moderacion.md) | Panel: `ModerationActions` |
| `Moderation\WithdrawReport` | [6](clases-por-flujo/06-moderacion.md) | `ReportController::destroy` |
| `Users\UpdateProfile` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | `AccountController::updateProfile` y `destroyAvatar` |
| `Zones\SetHomeZone` | [1](clases-por-flujo/01-cuenta-mi-zona-y-perfil.md) | `ZoneController::update`, `toggle` y `destroy` |

Si se añade una Action, se coloca en su flujo y en esta tabla en el mismo PR. Cada PR que añade o cambia clases lleva además, en su descripción, un diagrama pequeño con solo esas clases (`CONTRIBUTING.md` §5). El panel de desarrollo (`make panel`) también lista las Actions y quién las usa, sacado del código.
