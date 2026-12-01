<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Identificador público del ejemplar (#230, ADR-0022): la ficha que se enlaza desde
 * «Libros cerca» va por él y no enseña el ZBID, que es la prueba de tener el libro
 * en la mano (ADR-0015). Un ULID sin relación con el ZBID; los existentes se rellenan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->ulid('public_id')->nullable()->after('zbid');
        });

        DB::table('books')->whereNull('public_id')->orderBy('id')->lazyById()->each(
            fn (object $book) => DB::table('books')->where('id', $book->id)->update(['public_id' => strtolower((string) Str::ulid())])
        );

        Schema::table('books', function (Blueprint $table) {
            $table->ulid('public_id')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('public_id');
        });
    }
};
