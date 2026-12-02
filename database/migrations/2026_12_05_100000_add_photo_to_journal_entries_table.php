<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto en el diario (#217): opcional, una por entrada, al liberar o al capturar.
 * La ruta en el disco privado; se sirve solo mientras la entrada se ve.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};
