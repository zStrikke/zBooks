<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices en las claves foráneas que más se consultan (#308): el tope diario, las
 * insignias en cada evento de la cola, la nota media de una obra y la insignia Crítico.
 *
 * Good for learning: PostgreSQL crea un índice para la clave primaria y para cada
 * UNIQUE, pero no para las claves foráneas, y `foreignId()->constrained()` de Laravel
 * tampoco. Sin índice, filtrar por la FK (o borrar la fila a la que apunta) recorre la
 * tabla entera. Un índice compuesto (a, b) sirve para filtrar por a, o por a y b, pero no
 * por b sola: por eso va primero la columna que se compara con «=» (registered_by,
 * user_id) y después la del rango o la que afina (created_at, type). Por la misma razón,
 * el índice único reviews (book_id, user_id) no sirve para buscar por user_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->index(['registered_by', 'created_at']);
            $table->index('work_id');
        });
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index(['user_id', 'type']);
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'type']);
        });
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['work_id']);
            $table->dropIndex(['registered_by', 'created_at']);
        });
    }
};
