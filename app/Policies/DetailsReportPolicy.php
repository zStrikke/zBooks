<?php

namespace App\Policies;

use App\Models\DetailsReport;
use App\Models\User;

/**
 * Errores en los datos de un libro en el panel (#291, H2): los ven moderadores y admins,
 * y quién reporta solo ellos. No se crean, editan ni borran: se marcan como revisados.
 */
class DetailsReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canModerate();
    }

    public function view(User $user, DetailsReport $report): bool
    {
        return $user->canModerate();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, DetailsReport $report): bool
    {
        return false;
    }

    public function delete(User $user, DetailsReport $report): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
