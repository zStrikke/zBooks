---
tipo: referencia
---

# Glosario: el dominio en español ↔ el código en inglés

El producto habla en español y el código en inglés (ADR-0011). Esta tabla es el puente: para cada palabra del dominio, cómo se llama en el código y dónde vive. Si una palabra nueva entra en el código, entra aquí en la misma PR.

## El libro

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Obra** | `Work` | La edición que comparten los ejemplares: título, autor, ISBN. El ISBN manda sobre sus datos ([ADR-0017](adr/0017-obra-y-ejemplar-el-isbn-manda.md)). |
| **Ejemplar** (libro) | `Book` | El libro físico concreto que viaja. En la UI, «libro». |
| **ZBID** | `Book::$zbid`, `App\Books\Zbid`, `ZbidGenerator` | Código del ejemplar que va en la etiqueta. Se guarda sin guion y se muestra con `code()->formatted()` ([ADR-0015](adr/0015-formato-del-zbid.md)). Quien lo tiene en la mano puede capturar, así que no se enseña en público. |
| **Identificador público** | `Book::$public_id` (ULID) | La ficha pública sin ZBID: Libros cerca, reportes ([ADR-0022](adr/0022-identificador-publico-y-codigo-de-posesion.md)). |
| **Etiqueta** | `books.label`, `App\Books\LabelQr` | Página para imprimir con el ZBID y el QR ([ADR-0016](adr/0016-etiqueta-como-pagina-para-imprimir.md)). |
| **Nota del libro** | `Book::$note`, `note_author_id` | Texto público y corto que escribe quien lo registra. Se puede reportar. |
| **Estado** del ejemplar | `BookStatus` | Dice quién lo tiene, no dónde está ([diagrama 03](diagramas/03-estados-ejemplar.md)). |
| En una estantería · En tu estantería | `BookStatus::OnShelf` | Lo tiene un miembro (`current_holder_id`). |
| Liberado · De viaje | `BookStatus::Released` | Nadie lo tiene: está en un sitio público. |
| En manos de un lector · Capturado por un invitado | `BookStatus::Caught` | Se lo quedó un invitado: sin poseedor hasta que reclame. |
| Perdido | `BookStatus::Lost` | Sin noticias en 12 meses (`MarkLostBooks`). |
| Retirado | `BookStatus::Archived` | Lo retiró quien lo registró (`RetireBook`), que sigue siendo su poseedor: puede volver a liberarlo. |
| **Estado físico** | `BookCondition` | Nuevo, bueno, usado, gastado. |
| **Poseedor** | `Book::$current_holder_id` | Quien lo tiene ahora. `null` si está liberado, en manos de un invitado o perdido. |
| **Quien lo registró** | `Book::$registered_by` | Nunca se enseña en público ([ADR-0010](adr/0010-privacidad-ciclo-del-libro.md)). |
| **Mis libros** | `ShowShelf`, `books.index` | Los libros de un miembro: en su estantería, de viaje, etc. |

## El ciclo y el diario

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Diario** del ejemplar | `JournalEntry` (`journal_entries`) | Cada cambio de estado deja una entrada. La ubicación vive aquí, no en el libro ([ADR-0018](adr/0018-la-ubicacion-vive-en-el-diario.md)). |
| Tipo de entrada | `JournalEntryType` | `Registered`, `Released`, `Caught`, y las marcas finales `Archived` y `Lost`, sin autor. |
| **Registrar** | `RegisterBook`, evento `BookRegistered` | Crea el ejemplar (y la obra si no existe) y su primera entrada. |
| **Liberar** | `ReleaseBook`, evento `BookReleased` | → [módulo Viaje](modulos/viaje.md). |
| **Capturar** | `CaptureBook`, evento `BookCaught`; rutas `books.catch*` | En las rutas y la UI es *catch*; en las clases, *capture*. |
| «Me lo quedo» · «Ya lo he dejado» | `outcome`: `keep` · `left` | Las dos salidas de una captura. |
| **Invitado** | `JournalEntry::$by_guest`, `user_id = null` | Quien captura sin cuenta. En público, «un invitado». |
| **Reclamar** una captura | `ClaimCapture`, `ClaimLinks`, evento `CaptureClaimed` | El invitado se hace cuenta y la captura pasa a ser suya. |
| **Aviso de captura** | `App\Notifications\BookCaught`, `User::$notify_catches` | Email a quien lo registró, liberó o tenía (`CatchRecipients`). |
| **Retirar** | `RetireBook` | Solo quien lo registró, y solo si lo tiene. |
| **Dar por perdido** | `MarkLostBooks`, comando `zbooks:mark-lost` | Tarea diaria del `scheduler`. |
| **Sitio** · **pista** | `place_name` · `body` de la entrada `Released` | Nombre del lugar y texto para encontrarlo. |
| Punto exacto · solo la ciudad | `LocationKind::Point` · `LocationKind::City` | Qué se sabe del sitio de una entrada. La ciudad se dibuja como un círculo (`CityArea`). |

## El viaje y el mapa

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Viaje** · **Recorrido** | `Journey`, `TraceJourney`, `JourneyGeometry` | Las paradas, la línea y los km (PostGIS). |
| **Parada** | `JourneyStop` | Qué pasó, dónde y cuándo; nunca quién. |
| **Dónde está** | `Book::whereabouts()`, que usa `ShowBook` | La última entrada del diario con sitio. |
| **Libros cerca** | `FindNearbyBooks`, `NearbyBook`, `NearbyController` | Liberados en el radio de tu zona. |
| **Zona** · **Mi zona** | `UserZone`, `SetHomeZone`; `ZoneKind`, `ZoneMode`, `ZoneSource` | Habitual o temporal; un punto con radio o un barrio o ciudad ([ADR-0013](adr/0013-zonas-de-usuario.md)). |
| Geocodificación | `App\Geo\Geocoder` (hoy `Nominatim`, [ADR-0025](adr/0025-contratos-de-los-adaptadores-externos.md)), `ApproximateLocation` | Buscadores de sitios ([ADR-0014](adr/0014-mapas-teselas-y-geocodificacion.md)). |

## Personas y cuentas

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Miembro** | `User` con `Role::Member` | Con cuenta. **Verificado**: con el email confirmado; las rutas de miembro llevan el middleware `verified`. Sin cuenta solo se captura y se comenta en el diario. |
| **Moderador** · **Administrador** | `Role::Moderator` · `Role::Admin` | Entran al panel (Filament). |
| **Perfil** · **ficha de socio** | `ProfileController`, `UpdateProfile`, `App\Users\*` | La tarjeta apaisada con bio, nivel e insignias. |

## Reseñas y moderación

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Reseña** | `Review`, `ReviewBook`, `CorrectReview`, `DeleteReview` | De la obra, pero se escribe desde un ejemplar que has tenido. Firmada «un lector». |
| **Media de la obra** | `RateWork`, `WorkRating` | Media de las reseñas de todos sus ejemplares. |
| **«Me ha servido»** | `Like`, `ToggleLike`, `LikeButton` (Livewire) | Likes en reseñas y comentarios; solo se ve el número. |
| **Reportar** | `Report`, `ReportContent`, `WithdrawReport`; `ReportReason` | Una reseña, un comentario del diario o la nota del libro. |
| **Reportar un error en los datos** | `DetailsReport`, `ReportBookDetails` | El título, el autor o el idioma, con un texto. No oculta nada: lo revisa un moderador (#291). |
| **Ocultado automático** | `HideContent`; `ModerationSettings` | Al llegar a X reportes; X se configura en el panel ([ADR-0021](adr/0021-reportes-y-ocultado-automatico.md)). |
| **Restaurar** · **descartar reportes** | `RestoreContent` · `DismissReports` | Lo hace un moderador. |

## Gamificación

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Puntos** | `PointTransaction`, `RecordPoints`; `PointAction` | Movimientos inmutables ([ADR-0004](adr/0004-puntos-como-transacciones-inmutables.md)); lo que vale cada acción, en `config/zbooks.php`. |
| **Nivel** | `Level`, `RaiseLevel`, `App\Users\LevelProgress` | Lector, Lector habitual, Liberador, Cazador de libros, Bibliotecario, Bibliotecario global; en femenino según el género (#281). |
| **Insignia** | `Badge`, `UserBadge`, `AwardBadges`, `BadgeCriteria` | Primer vuelo, Primera captura, Cazador, Trotamundos, Maratón, Crítico, Relevo, Rescatador, Padrino, Vecino; las que tienen género, en femenino según el de cada persona (Madrina, Vecina…). |
| **Género** | `Gender`, `users.gender` | Se elige al registrarse y no se cambia (#281). Solo escribe los niveles e insignias; «Prefiero no decirlo» usa el masculino. No se enseña. |
| **Impacto** | `Impact`, `MeasureImpact` | A cuántos lectores han llegado tus libros y cuántos km han hecho. Solo números. |

## Privacidad

| Dominio | Código | Dónde y notas |
|---|---|---|
| **Momento público** · **franja** | `PublicMoment`, `DayPeriod` | Fecha y franja del día, nunca la hora; pasados 30 días, solo la fecha ([ADR-0010](adr/0010-privacidad-ciclo-del-libro.md)). |
