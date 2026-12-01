<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

/**
 * Reportes en el panel (#223): los ven moderadores y admins, y quién reporta solo
 * ellos. No se crean, editan ni borran desde el panel: se ocultan, restauran o
 * descartan sus contenidos (Actions de App\Actions\Moderation).
 */
class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canModerate();
    }

    public function view(User $user, Report $report): bool
    {
        return $user->canModerate();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Report $report): bool
    {
        return false;
    }

    public function delete(User $user, Report $report): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
