<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Configuración de la moderación (#220), editable por el admin en el panel.
 */
class ModerationSettings extends Settings
{
    /** Reportes que ocultan un contenido automáticamente (ADR-0021) */
    public int $report_threshold;

    public static function group(): string
    {
        return 'moderation';
    }
}
