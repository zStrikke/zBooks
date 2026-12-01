<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reseñas de un ejemplar (#221): valoración de 1 a 5 y un texto. Una por persona
 * y ejemplar, también si la borró: borrar es un soft delete que se conserva para
 * moderar (refinamiento v0.6.0).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            // Si se borra la cuenta, la reseña se queda (firmada «un lector»)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->smallInteger('rating');
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['book_id', 'user_id']);
        });

        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating CHECK (rating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
