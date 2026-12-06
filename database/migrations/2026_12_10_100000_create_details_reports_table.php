<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes de un error en los datos de un libro (#291, H2): título, autor o idioma.
 * Aparte de `reports` (ADR-0021): no ocultan nada, no tienen motivo a elegir y llevan
 * un texto obligatorio. Uno por persona y ejemplar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('details_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            // Si se borra la cuenta de quien reportó, el reporte se queda para el moderador
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('body', 500);
            // Revisado por un moderador
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['book_id', 'user_id']);
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('details_reports');
    }
};
