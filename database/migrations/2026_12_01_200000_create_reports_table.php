<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes y ocultado (#223, ADR-0021). Se reporta una reseña, un comentario del
 * diario o la nota de un libro: un reporte por persona y contenido, que se puede
 * retirar y se conserva aunque se borre el contenido. Cada contenido guarda si
 * está oculto (por reportes, o por un moderador si hay `hidden_by_id`) y si un
 * moderador lo restauró, que ya no se oculta solo. La nota de un libro la puede
 * reescribir quien lo tiene: `note_author_id` dice quién la escribió.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reportable_type', 20);
            $table->unsignedBigInteger('reportable_id');
            // Si se borra la cuenta de quien reportó, su reporte se queda para moderar
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20);
            $table->timestamp('withdrawn_at')->nullable();
            // Descartado o cerrado por un moderador (panel, PR 2 de la #223)
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['reportable_type', 'reportable_id', 'user_id']);
            $table->index(['reportable_type', 'reportable_id', 'withdrawn_at', 'resolved_at']);
        });

        foreach (['reviews' => '', 'journal_entries' => '', 'books' => 'note_'] as $name => $prefix) {
            Schema::table($name, function (Blueprint $table) use ($prefix) {
                $table->timestamp("{$prefix}hidden_at")->nullable();
                $table->foreignId("{$prefix}hidden_by_id")->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp("{$prefix}restored_at")->nullable();
            });
        }

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('note_author_id')->nullable()->constrained('users')->nullOnDelete();
        });
        // Hasta ahora, la nota que había la escribió quien registró el libro, o quien lo tiene si la corrigió
        DB::table('books')->whereNotNull('note')->update(['note_author_id' => DB::raw('registered_by')]);
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('note_author_id');
        });

        foreach (['reviews' => '', 'journal_entries' => '', 'books' => 'note_'] as $name => $prefix) {
            Schema::table($name, function (Blueprint $table) use ($prefix) {
                $table->dropConstrainedForeignId("{$prefix}hidden_by_id");
                $table->dropColumn(["{$prefix}hidden_at", "{$prefix}restored_at"]);
            });
        }

        Schema::dropIfExists('reports');
    }
};
