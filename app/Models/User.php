<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\JournalEntryType;
use App\Enums\Level;
use App\Enums\Role;
use App\Enums\ZoneKind;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $points_total total de puntos, cacheado del libro de cuentas (#267)
 * @property Level $level el nivel más alto alcanzado (#268)
 * @property Gender $gender para escribir sus niveles e insignias (#281); no se enseña ni se cambia
 */
#[Fillable(['username', 'email', 'password', 'gender'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference, HasName, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Los mismos valores por defecto que la base de datos, también antes de recargar */
    protected $attributes = ['points_total' => 0, 'level' => 'reader', 'locale' => 'es', 'notify_catches' => true];

    /** Modera zBooks: moderador o admin (#220) */
    public function canModerate(): bool
    {
        return $this->hasAnyRole([Role::Moderator, Role::Admin]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin);
    }

    /** El panel (/admin) es solo para quien modera, con el email verificado; al resto, 403 (#220) */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->canModerate() && $this->hasVerifiedEmail();
    }

    /** En el panel, el nombre de usuario (no hay columna `name`) */
    public function getFilamentName(): string
    {
        return $this->username;
    }

    /**
     * Email de verificación propio: en cola y con los textos de zBooks (#10).
     * Se fija el idioma de la petición: el worker de la cola no lo conoce.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new VerifyEmail)->locale(app()->getLocale()));
    }

    /**
     * Email para restablecer la contraseña (#11), en cola y en el idioma de la petición.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify((new ResetPassword($token))->locale(app()->getLocale()));
    }

    /**
     * Iniciales para el avatar por defecto (#16): la primera letra y la siguiente
     * mayúscula (zStrikke → ZS) o, si no hay, las dos primeras (lector_1984 → LE).
     */
    public function initials(): string
    {
        $rest = mb_substr($this->username, 1);
        $second = preg_match('/[A-Z]/', $rest, $m) === 1 ? $m[0] : mb_substr($rest, 0, 1);

        return mb_strtoupper(mb_substr($this->username, 0, 1).$second);
    }

    /** La URL de su foto, o null si no tiene (entonces se enseñan las iniciales) */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? Storage::url($this->avatar) : null;
    }

    /**
     * Zona habitual (#18). Privada: solo la ve su dueño.
     *
     * @return HasOne<UserZone, $this>
     */
    public function homeZone(): HasOne
    {
        return $this->hasOne(UserZone::class)->where('kind', ZoneKind::Home);
    }

    /**
     * Sus insignias (#269), para siempre
     *
     * @return HasMany<UserBadge, $this>
     */
    public function badges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /**
     * Libros que tiene ahora en su estantería (#109): Mis libros.
     *
     * @return HasMany<Book, $this>
     */
    public function heldBooks(): HasMany
    {
        return $this->hasMany(Book::class, 'current_holder_id');
    }

    /**
     * «De viaje» en Mis libros (#129): los que registré, liberé o tuve y ya no
     * tengo. Si alguien captura uno que estaba en mi estantería, aquí sigue (#130).
     *
     * @return Builder<Book>
     */
    public function travellingBooks(): Builder
    {
        return Book::query()
            ->where(fn (Builder $q) => $q
                ->whereNull('current_holder_id')
                ->orWhere('current_holder_id', '!=', $this->id))
            ->where(fn (Builder $q) => $q->where('registered_by', $this->id)->orWhereHas(
                'journalEntries',
                fn (Builder $e) => $e->where('user_id', $this->id)
                    ->whereIn('type', [JournalEntryType::Released, JournalEntryType::Caught]),
            ));
    }

    /** Los avisos en cola (#133) van en el idioma de su cuenta */
    public function preferredLocale(): string
    {
        return (string) ($this->locale ?? config('app.locale'));
    }

    /**
     * Número de socio para la ficha del perfil: el id con ceros delante (42 → 000042).
     */
    public function memberNumber(): string
    {
        return str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'notify_catches' => 'boolean',
            'points_total' => 'integer',
            'level' => Level::class,
            'gender' => Gender::class,
            'password' => 'hashed',
        ];
    }
}
