<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Puntos (#267, ADR-0004): libro de cuentas inmutable. Cada fila es un movimiento
 * con su clave de idempotencia (un reintento de la cola no duplica nada); el total,
 * cacheado en users.points_total. Solo created_at: las filas no se editan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            // Se van con la cuenta (#218)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 40);
            $table->integer('points');
            // Lo que lo provocó: el ejemplar, la entrada del diario o la reseña (morph map)
            $table->morphs('subject');
            $table->string('idempotency_key')->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->integer('points_total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('points_total');
        });
        Schema::dropIfExists('point_transactions');
    }
};
