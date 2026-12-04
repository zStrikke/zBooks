<?php

use App\Enums\Level;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nivel (#268): el más alto alcanzado, que no se pierde aunque bajen los puntos.
 * Por eso se guarda, en lugar de deducirlo de points_total.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('level', 30)->default('reader');
        });

        // Quien ya tenía puntos (#267) empieza en su nivel, sin aviso
        foreach (Level::cases() as $level) {
            DB::table('users')->where('points_total', '>=', $level->threshold())->update(['level' => $level->value]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
