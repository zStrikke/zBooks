<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Insignias conseguidas (#269): una por persona y tipo, para siempre. Sin el libro
 * que la dio (ADR-0010); de la fecha, en público solo se enseña el mes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            // Se van con la cuenta (#218)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('badge', 30);
            $table->timestamp('earned_at');

            $table->unique(['user_id', 'badge']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
    }
};
