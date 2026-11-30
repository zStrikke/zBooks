<?php

namespace App\Enums;

/**
 * Roles base de la aplicación (#15). Sus valores son los nombres en la tabla
 * `roles` de spatie/laravel-permission, que acepta el enum directamente:
 * `$user->assignRole(Role::Member)`, `$user->hasRole(Role::Admin)`.
 */
enum Role: string
{
    case Member = 'member';
    case Moderator = 'moderator';
    case Admin = 'admin';

    /** Nombre en el panel (#220) */
    public function label(): string
    {
        return match ($this) {
            self::Member => __('Member'),
            self::Moderator => __('Moderator'),
            self::Admin => __('Administrator'),
        };
    }

    /**
     * Para los selectores del panel: valor => nombre.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role) => [$role->value => $role->label()])->all();
    }
}
