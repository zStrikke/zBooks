<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Libros (#108, diagrama 06). Obra = el libro como título; ejemplar = la copia
| física, con su ZBID (ADR-0015). Nada se borra de verdad (soft delete): un ZBID
| nunca vuelve a quedar libre y el diario de un libro se conserva.
|
| Para más adelante: `works.search_vector` llega con la búsqueda (post-MVP) y
| la ubicación y el anonimato de las entradas del diario, con la captura (v0.4.0).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('works', function (Blueprint $table) {
            $table->id();
            // ISBN-13 sin guiones (App\Books\Isbn); los ISBN-10 se convierten
            $table->char('isbn', 13)->nullable()->unique();
            $table->string('title');
            $table->string('author');
            $table->string('language', 8)->nullable();
            $table->string('cover_url')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            // Sin guion: el guion es solo para mostrarlo (App\Books\Zbid)
            $table->char('zbid', 8)->unique();
            $table->foreignId('work_id')->constrained()->restrictOnDelete();
            // Si se borra la cuenta, el libro sigue su viaje: su ZBID no desaparece
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('current_holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16);
            $table->string('condition', 16)->nullable();
            // Pública y corta: la ve quien lo encuentre, sin nombre (#108)
            $table->string('note', 280)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('current_holder_id');
        });

        DB::statement("ALTER TABLE books ADD CONSTRAINT books_status CHECK (status IN ('on_shelf', 'released', 'caught', 'lost', 'archived'))");
        DB::statement("ALTER TABLE books ADD CONSTRAINT books_condition CHECK (condition IN ('new', 'good', 'used', 'worn'))");
        DB::statement("ALTER TABLE books ADD CONSTRAINT books_zbid CHECK (zbid ~ '^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{8}$')");

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16);
            $table->text('body')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['book_id', 'created_at']);
        });

        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('books');
        Schema::dropIfExists('works');
    }
};
