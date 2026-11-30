<?php

namespace App\Policies;

use App\Models\User;

/**
 * Quién puede ver qué de un miembro (#93, ADR-0010) y qué se hace con él en el
 * panel (#220).
 */
class UserPolicy
{
    /**
     * El perfil (/u/{username}) no es público: solo lo ve el propio miembro.
     * Con la #37 lo verán también sus amigos (amistad aceptada).
     */
    public function viewProfile(User $viewer, User $member): bool
    {
        return $viewer->is($member);
    }

    /** Panel: la lista de usuarios la ven moderadores y admins */
    public function viewAny(User $viewer): bool
    {
        return $viewer->canModerate();
    }

    /** Panel: el detalle de un usuario, en lectura */
    public function view(User $viewer, User $member): bool
    {
        return $viewer->canModerate();
    }

    /** Panel: la zona de un usuario es privada; solo la ve el admin */
    public function viewZone(User $viewer, User $member): bool
    {
        return $viewer->isAdmin();
    }

    /**
     * Panel: solo el admin asigna roles, y nunca los suyos (no puede quitarse
     * el de admin por error y quedarse fuera).
     */
    public function update(User $viewer, User $member): bool
    {
        return $viewer->isAdmin() && ! $viewer->is($member);
    }

    /** Las cuentas se crean registrándose, nunca desde el panel */
    public function create(User $viewer): bool
    {
        return false;
    }

    /** Ni se borran desde el panel (borrar la cuenta: #218) */
    public function delete(User $viewer, User $member): bool
    {
        return false;
    }

    public function deleteAny(User $viewer): bool
    {
        return false;
    }
}
