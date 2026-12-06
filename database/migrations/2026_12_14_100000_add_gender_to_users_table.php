<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El género de cada persona (#281), para escribir sus niveles e insignias en femenino o
 * en masculino. Se elige al registrarse y no se cambia.
 *
 * Why this way: las cuentas que ya hay quedan en 'unspecified' (el masculino de siempre) y
 * después la columna se queda sin valor por defecto. Así, un alta que se salte el registro
 * falla, en vez de quedarse en masculino sin que nadie lo haya elegido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('gender', 20)->nullable();
        });
        DB::table('users')->update(['gender' => 'unspecified']);
        DB::statement('ALTER TABLE users ALTER COLUMN gender SET NOT NULL');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_gender CHECK (gender IN ('female', 'male', 'unspecified'))");
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};
