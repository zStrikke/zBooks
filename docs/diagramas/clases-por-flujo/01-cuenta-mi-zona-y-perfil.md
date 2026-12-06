---
tipo: diagrama
---

# 1. Cuenta, Mi zona y perfil

← Índice, notación y dónde está cada Action: [Clases por flujo](../10-clases-por-flujo.md)

El registro, la entrada y las contraseñas son rutas de Fortify, que llama a nuestras Actions de `app/Actions/Fortify` (`FortifyServiceProvider`); las pantallas son Blade ([ADR-0012](../../adr/0012-paquetes-autenticacion-permisos-geo.md)). Mi cuenta guarda el perfil y la zona, siempre redondeada a ~250 m. El perfil reúne lo que han provocado tus libros, tu nivel y tus cifras.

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
    class Geocoder {
        <<interface>>
        +search(query, locale, settlements) array
    }
    class Nominatim {
        <<Geo>>
    }
    class UserZone {
        <<Model>>
    }
    ZoneController ..> UpdateZoneRequest : valida
    ZoneController --> SetHomeZone
    ZoneController --> Geocoder : buscar direcciones
    Nominatim ..|> Geocoder : por defecto (ADR-0025)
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
