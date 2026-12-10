---
tipo: arquitectura
---

# Capas: por dónde pasa una petición

Cómo se reparte el código de `app/` y por qué. Es una **directriz con criterio**, no una norma: la versión corta está en [`CLAUDE.md`](../../CLAUDE.md#código) y la historia, en el [ADR-0020](../adr/0020-capas-controladores-actions-y-dominio.md) (retirado al pasar a directriz). Lo único que comprueba una herramienta está en [Qué vigilan los tests](#qué-vigilan-los-tests).

## El recorrido

```mermaid
flowchart LR
    R[routes/web.php] --> M[Middleware]
    M --> C[Controller]
    C --> FR[Form Request<br/>forma de los datos<br/>+ authorize]
    FR -.-> P[Policy]
    C --> A[Action<br/>caso de uso]
    A --> D[app/Books · Geo · Users · Privacy · Images<br/>vocabulario del dominio]
    A --> MO[Models<br/>Eloquent]
    A -- tras el commit --> E[Events]
    E --> L[Listeners<br/>en cola]
    A --> N[Notifications<br/>en cola]
    C --> V[Vista Blade]
```

Ejemplo real, liberar un libro: [`routes/web.php`](../../routes/web.php) (`books.release.store`) → [`BookController::release`](../../app/Http/Controllers/BookController.php) → [`ReleaseBookRequest`](../../app/Http/Requests/Books/ReleaseBookRequest.php) → [`ReleaseBook`](../../app/Actions/Books/ReleaseBook.php) → `JournalEntry` + `Book` → evento `BookReleased` → [`AwardPoints`](../../app/Listeners/AwardPoints.php) y [`CheckBadges`](../../app/Listeners/CheckBadges.php) en la cola.

## Cada capa

### Rutas y middleware

- Las rutas solo enlazan URL, controlador, nombre y límites (`throttle`). **Sin lógica en `routes/`**.
- El ZBID de la URL se resuelve a un `Book` con `Route::bind('zbid', …)` en [`AppServiceProvider`](../../app/Providers/AppServiceProvider.php); [`CanonicalZbid`](../../app/Http/Middleware/CanonicalZbid.php) redirige (301) a la forma con guion.

### Controladores — [`app/Http/Controllers`](../../app/Http/Controllers)

Finos: reciben, autorizan, llaman y devuelven la vista o la redirección. Una lectura sencilla o una comprobación de una línea puede quedarse aquí. El usuario de la sesión llega con `#[CurrentUser] User $user`, y los límites de peticiones tienen nombre (`App\Http\RateLimits`), cada uno con su contador (#311).

### Form Requests — [`app/Http/Requests`](../../app/Http/Requests)

- **Una por formulario.** Validan la **forma** de los datos (tipos, longitudes, `NoLinks`, foto) con las constantes de la Action (`ReleaseBook::PLACE_MAX`), para que el límite viva en un solo sitio ([ADR-0019](../adr/0019-validacion-en-form-requests.md)).
- `authorize()` delega en la Policy. En los formularios de un libro, [`BookRequest::holderOnly()`](../../app/Http/Requests/Books/BookRequest.php) responde **404, no 403**: no se revela que el libro existe y tiene otro dueño.
- Lo compartido va en `Concerns/` (p. ej. `AcceptsPhoto`).
- Tienen tests propios: [`tests/Feature/Requests`](../../tests/Feature/Requests).

### Policies — [`app/Policies`](../../app/Policies)

Deciden **quién puede intentarlo** y qué botones ve cada uno. No sustituyen a la comprobación de la Action (ver abajo).

### Actions — [`app/Actions`](../../app/Actions)

- **Un caso de uso con un verbo** (`ReleaseBook`, `CaptureBook`, `ShowBook`), agrupadas por área: `Books`, `Moderation`, `Gamification`, `Likes`, `Users`, `Zones` y `Fortify` (las de Laravel Fortify, que siguen con `Validator`).
- Van aquí las **reglas de dominio**: quién tiene el libro, bloqueos, transacciones, avisos, consultas con filtros o PostGIS, y lo que reutilizará la API (v0.12.0).
- **La Policy autoriza fuera; la Action confirma dentro, bajo bloqueo.** Entre la Policy y la transacción alguien pudo capturar el libro, así que la Action vuelve a leerlo con `lockForUpdate()` y lo comprueba ([`ReleaseBook::lockHeldBy`](../../app/Actions/Books/ReleaseBook.php)).
- **Ficheros fuera de la transacción.** Una foto se guarda antes y se borra a mano si algo falla: el disco no entra en el rollback ([`CaptureBook::capture`](../../app/Actions/Books/CaptureBook.php)).
- El nombre del método no es uniforme (`release()`, `capture()`, `find()`): se elige el que se lea mejor.

### Vocabulario del dominio — `app/Books`, `app/Geo`, `app/Users`, `app/Privacy`, `app/Images`

Value objects, cálculos puros y adaptadores externos: [`Zbid`](../../app/Books/Zbid.php), [`Journey`](../../app/Books/Journey.php), [`PublicMoment`](../../app/Privacy/PublicMoment.php), [`OpenLibrary`](../../app/Books/OpenLibrary.php), [`Nominatim`](../../app/Geo/Nominatim.php)… Los adaptadores externos tienen su contrato al lado ([`Geocoder`](../../app/Geo/Geocoder.php), [`BookLookup`](../../app/Books/BookLookup.php)), y `AdapterServiceProvider` elige el proveedor según la configuración ([ADR-0025](../adr/0025-contratos-de-los-adaptadores-externos.md)). **Las Actions los usan; ellos nunca llaman a una Action.**

### Modelos — [`app/Models`](../../app/Models)

Eloquent: relaciones, casts, scopes y poco más. Lo compartido entre modelos va en `Concerns/` (`HasLikes`, `HasReports`, `HasPhoto`) con su contrato en `Contracts/` (`Likeable`, `Reportable`). Los valores cerrados son enums en [`app/Enums`](../../app/Enums).

### Eventos y listeners — [`app/Events`](../../app/Events), [`app/Listeners`](../../app/Listeners)

Los efectos secundarios (puntos, insignias) no van en la Action: la Action lanza un **evento de dominio** y los listeners trabajan **en la cola** ([ADR-0023](../adr/0023-eventos-de-dominio-y-listeners-en-cola.md)).

- Todos los eventos implementan `ShouldDispatchAfterCommit`: si la transacción se deshace, no salen.
- Viajan serializados (solo los ids): si al ejecutarse el modelo ya no existe, se descarta. «Una vez por ejemplar» se garantiza con una clave de idempotencia ([`AwardPoints`](../../app/Listeners/AwardPoints.php)).

### Notificaciones — [`app/Notifications`](../../app/Notifications)

Emails en cola (`ShouldQueue`) con `afterCommit()`: se envían desde la Action, pero solo salen si la transacción termina bien. Los avisos en la web (`BadgeEarned`, `LevelReached`) van por el canal `database`, sin cola: los crean `AwardBadges` y `RaiseLevel`, que ya corren en la cola porque los llaman sus listeners.

## Lo que queda fuera del recorrido

| Pieza | Dónde | Para qué |
|---|---|---|
| Antispam de invitados | [`app/Http/Antispam`](../../app/Http/Antispam) | Campo trampa, tiempo mínimo y máximo por libro. Es de la web: la API tendrá el suyo. |
| View composers | [`app/View/Composers`](../../app/View/Composers) | Datos que una vista comparte en todas las páginas, como las cifras del menú y Mi zona en la cabecera (`HeaderComposer`). Las vistas solo pintan: no consultan la base de datos (#317, lo comprueba `VistasSinConsultasTest`). |
| Livewire | [`app/Livewire`](../../app/Livewire) | Solo donde aporta interactividad (`LikeButton`). Las pantallas de cuenta son Blade + Fortify. |
| Panel | [`app/Filament`](../../app/Filament) | Administración y moderación ([ADR-0002](../adr/0002-filament-panel-administracion.md)). La moderación llama a las mismas Actions (`ModerationActions`). |
| Ajustes | [`app/Settings`](../../app/Settings) | Valores que cambia un admin sin desplegar (spatie/laravel-settings). |
| Comandos | [`app/Console/Commands`](../../app/Console/Commands), [`routes/console.php`](../../routes/console.php) | Tareas programadas: las ejecuta el contenedor `scheduler`. |
| API | [`app/Http/Controllers/Api`](../../app/Http/Controllers/Api) | Versionada; crecerá en v0.12.0 sobre las mismas Actions ([ADR-0007](../adr/0007-api-rest-versionada.md)). |

**No hay capa `Services`.** Si algo no es un caso de uso ni vocabulario del dominio, se decide con criterio y se explica en la PR.

## Qué vigilan los tests

En [`tests/Arch/ArquitecturaTest.php`](../../tests/Arch/ArquitecturaTest.php), grupo `critico`:

- `app/Books` no usa `App\Actions`.
- Solo `AdapterServiceProvider` conoce a `Nominatim`, `OpenLibrary` y `GoogleBooks`: los demás piden el contrato (`Geocoder`, `BookLookup`; #328, ADR-0025).
- Los modelos extienden de Eloquent.
- Las Actions no usan `Validator` (salvo las de Fortify).
- Los Form Requests extienden de `FormRequest`.
- Los eventos implementan `ShouldDispatchAfterCommit`.
- Nada de `dd()`, `dump()`, `ray()`, `var_dump()` ni `die()`; `env()` solo en `config/` (no en `app/` ni `database/`).
- Los presets `php` y `security` de Pest (funciones peligrosas o desaconsejadas).

El resto (controladores finos, sin lógica en las rutas) es directriz: se revisa en la PR.
