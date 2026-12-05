# 10 · Clases por flujo

Qué clases intervienen en cada flujo principal y cómo se llaman. Entre todos los diagramas salen **las 33 Actions** de `app/Actions`, cada una en el flujo en el que se usa, la lance o no la petición (la tabla del final dice dónde está cada una).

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

---

## 1. Cuenta, Mi zona y perfil

El registro, la entrada y las contraseñas son rutas de Fortify, que llama a nuestras Actions de `app/Actions/Fortify` (`FortifyServiceProvider`); las pantallas son Blade ([ADR-0012](../adr/0012-paquetes-autenticacion-permisos-geo.md)). Mi cuenta guarda el perfil y la zona, siempre redondeada a ~250 m. El perfil reúne lo que han provocado tus libros, tu nivel y tus cifras.

```mermaid
classDiagram
    direction LR

    class Fortify {
        <<Paquete>>
        rutas POST de registro, login y contraseñas
    }
    class CreateNewUser {
        <<Action>>
        +create(input) User
        +rules() array
    }
    class AuthenticateUser {
        <<Action>>
        +__invoke(request) User
    }
    class ResetUserPassword {
        <<Action>>
        +reset(user, input)
    }
    class UpdateUserPassword {
        <<Action>>
        +update(user, input)
    }
    class Username {
        <<Rule>>
    }
    class PrivacyPolicy {
        <<Legal>>
        +rules() array
        +recordAcceptance(user)
    }
    class VerifyEmail {
        <<Notification>>
        en cola
    }
    class ResetPassword {
        <<Notification>>
        en cola
    }

    Fortify --> CreateNewUser : registro
    Fortify --> AuthenticateUser : login
    Fortify --> ResetUserPassword : olvidé la contraseña
    Fortify --> UpdateUserPassword : cambiar la contraseña
    CreateNewUser --> Username : valida
    CreateNewUser --> PrivacyPolicy : acepta la política
    Fortify ..> VerifyEmail : notifica
    Fortify ..> ResetPassword : notifica

    class AccountController {
        <<Controller>>
        +show()
        +updateProfile()
        +destroyAvatar()
    }
    class UpdateProfileRequest {
        <<FormRequest>>
    }
    class UpdateProfile {
        <<Action>>
        +update(user, data)
        +removeAvatar(user)
    }
    class AvatarImage {
        <<Users>>
        cuadrada, WebP, sin EXIF
    }
    AccountController ..> UpdateProfileRequest : valida
    AccountController --> UpdateProfile
    UpdateProfile --> AvatarImage

    class ZoneController {
        <<Controller>>
        +update()
        +toggle()
        +destroy()
        +search()
    }
    class UpdateZoneRequest {
        <<FormRequest>>
    }
    class SetHomeZone {
        <<Action>>
        +set(user, data) UserZone
        +setActive(user, active) bool
        +remove(user)
    }
    class ApproximateLocation {
        <<Geo>>
        +round(lat, lon) array
    }
    class Nominatim {
        <<Geo>>
        +search(query, locale) array
    }
    class UserZone {
        <<Model>>
    }
    ZoneController ..> UpdateZoneRequest : valida
    ZoneController --> SetHomeZone
    ZoneController --> Nominatim : buscar direcciones
    SetHomeZone --> ApproximateLocation : rejilla de ~250 m
    SetHomeZone --> UserZone

    class ProfileController {
        <<Controller>>
        +show(username)
    }
    class UserPolicy {
        <<Policy>>
        +viewProfile(viewer, member) bool
    }
    class MeasureImpact {
        <<Action>>
        +forUser(user) Impact
    }
    class ProfileStats {
        <<Users>>
        registrados, liberados, capturados
    }
    class LevelProgress {
        <<Users>>
        puntos hacia el siguiente nivel
    }
    class JourneyGeometry {
        <<Books>>
        +kmOfBooksRegisteredBy(userId) array
    }
    ProfileController ..> UserPolicy : autoriza
    ProfileController --> MeasureImpact : lo que han provocado tus libros
    ProfileController --> ProfileStats
    ProfileController --> LevelProgress
    MeasureImpact --> JourneyGeometry : km
```

---

## 2. Registrar un libro y Mis libros

Registrar crea la obra (o la reutiliza si el ISBN ya existe, [ADR-0017](../adr/0017-obra-y-ejemplar-el-isbn-manda.md)), el ejemplar con su ZBID y la primera entrada del diario, como mucho 3 al día. Mis libros reparte los ejemplares en «En tu estantería», «De viaje» y «Retirados». Corregir y retirar son del poseedor; retirar, además, solo de quien lo registró.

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

---

## 3. Liberar, capturar y reclamar

El ciclo del libro ([diagrama 03](03-estados-ejemplar.md) y [secuencia 04](04-secuencia-captura.md)). Liberar deja el punto exacto; capturar se puede con o sin cuenta y avisa a quien lo registró, liberó o tenía; un invitado que se lo queda puede reclamar la captura con el enlace del email. Si nadie sabe nada de un libro en 12 meses, la tarea de cada noche lo da por perdido.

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

---

## 4. Ver un libro y Libros cerca

La ficha es pública y tiene dos entradas: por ZBID (la del QR, con el código y las acciones) y por su identificador público (la de Libros cerca, sin ZBID ni acciones, [ADR-0022](../adr/0022-identificador-publico-y-codigo-de-posesion.md)). Las dos usan `ShowBook`, que reúne el diario, dónde está, el viaje, los lectores, las reseñas y la media de la obra. Libros cerca busca los liberados en el radio de tu zona con PostGIS.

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

---

## 5. Reseñas y «Me ha servido»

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

---

## 6. Moderación

Un miembro verificado reporta una reseña, un comentario del diario o la nota de un libro; al llegar al umbral de la configuración, el contenido se oculta solo ([ADR-0021](../adr/0021-reportes-y-ocultado-automatico.md)). En el panel (Filament), un moderador lo oculta, lo restaura o descarta los reportes. Ocultar o restaurar una reseña cuadra sus puntos (flujo 7).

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
    Reportable <|.. HasReports : lo implementan con
```

---

## 7. Gamificación: puntos, niveles e insignias

Ninguna Action del ciclo sabe de puntos: lanzan sus eventos y dos listeners en cola hacen el resto ([secuencia 05](05-secuencia-puntos.md)). `AwardPoints` apunta los puntos en el libro de cuentas con una clave de idempotencia y, si suben, `RaiseLevel` sube el nivel; `CheckBadges` mira qué insignias se cumplen ya. Los avisos de nivel e insignia se guardan en `notifications` y los enseña `AchievementBanner` en la siguiente página.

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

---

## Dónde está cada Action

| Action | Flujo | Quién la llama |
|---|---|---|
| `Books\CaptureBook` | 3 | `BookController::capture` |
| `Books\ClaimCapture` | 3 | `ClaimController` |
| `Books\CorrectReview` | 5 | `ReviewController::update` |
| `Books\DeleteReview` | 5 | `ReviewController::destroy` |
| `Books\FindCaughtEntry` | 3 | `BookController::caught` |
| `Books\FindNearbyBooks` | 4 | `NearbyController` |
| `Books\MarkLostBooks` | 3 | Comando `zbooks:mark-lost` (cada día) |
| `Books\MeasureImpact` | 1 | `ProfileController::show` |
| `Books\RateWork` | 4 | `ShowBook` |
| `Books\RegisterBook` | 2 | `BookController::create` y `store` |
| `Books\ReleaseBook` | 3 | `BookController::release` |
| `Books\RetireBook` | 2 | `BookController::retire` |
| `Books\ReviewBook` | 5 | `ReviewController::store` |
| `Books\ShowBook` | 4 | `BookController::show` y `journey`, `PublicBookController` |
| `Books\ShowShelf` | 2 | `BookController::index` |
| `Books\TraceJourney` | 4 | `ShowBook` |
| `Books\UpdateBook` | 2 | `BookController::update` |
| `Fortify\AuthenticateUser` | 1 | Fortify (login) |
| `Fortify\CreateNewUser` | 1 | Fortify (registro) |
| `Fortify\ResetUserPassword` | 1 | Fortify (olvidé la contraseña) |
| `Fortify\UpdateUserPassword` | 1 | Fortify (Mi cuenta, cambiar la contraseña) |
| `Gamification\AwardBadges` | 7 | Listener `CheckBadges` |
| `Gamification\BadgeCriteria` | 7 | `AwardBadges` |
| `Gamification\RaiseLevel` | 7 | `RecordPoints` |
| `Gamification\RecordPoints` | 7 | Listener `AwardPoints` |
| `Likes\ToggleLike` | 5 | Componente Livewire `LikeButton` |
| `Moderation\DismissReports` | 6 | Panel: `ModerationActions` |
| `Moderation\HideContent` | 6 | Panel: `ModerationActions` |
| `Moderation\ReportContent` | 6 | `ReportController::store` |
| `Moderation\RestoreContent` | 6 | Panel: `ModerationActions` |
| `Moderation\WithdrawReport` | 6 | `ReportController::destroy` |
| `Users\UpdateProfile` | 1 | `AccountController::updateProfile` y `destroyAvatar` |
| `Zones\SetHomeZone` | 1 | `ZoneController::update`, `toggle` y `destroy` |

Si se añade una Action, se coloca en su flujo y en esta tabla en el mismo PR. Cada PR que añade o cambia clases lleva además, en su descripción, un diagrama pequeño con solo esas clases (`CONTRIBUTING.md` §5). El panel de desarrollo (`make panel`) también lista las Actions y quién las usa, sacado del código.
