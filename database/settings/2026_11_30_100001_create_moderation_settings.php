<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Umbral de reportes para ocultar contenido (ADR-0021): 3 por defecto (#220).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('moderation.report_threshold', 3);
    }

    public function down(): void
    {
        $this->migrator->delete('moderation.report_threshold');
    }
};
