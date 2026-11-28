<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Dónde estuvo un libro (#129, ADR-0018): la ubicación es de cada entrada del
| diario, no del libro. Liberar exige un punto exacto y el nombre del sitio;
| capturar (#130) podrá guardar un punto o solo la ciudad.
|
| Sustituye a la tabla `releases` del diagrama 06: la liberación controlada y en
| zonas, que la justificaban, quedan fuera del MVP.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            // Nombre del sitio («Banco junto a la Cascada») o de la ciudad
            $table->string('place_name', 120)->nullable()->after('body');
            $table->geography('location', 'point', 4326)->nullable()->after('place_name');
            // point: el sitio exacto · city: el centro aproximado de la ciudad
            $table->string('location_kind', 8)->nullable()->after('location');

            $table->spatialIndex('location');
        });

        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released'))");
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_location_kind CHECK (location_kind IN ('point', 'city'))");
        // Ubicación entera o nada: punto, tipo y nombre van juntos
        DB::statement('ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_place CHECK (
            (location IS NULL AND location_kind IS NULL AND place_name IS NULL)
            OR (location IS NOT NULL AND location_kind IS NOT NULL AND place_name IS NOT NULL)
        )');
        // Liberar sin decir dónde no sirve: es lo que necesita el siguiente lector
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_released_point CHECK (
            type <> 'released' OR location_kind = 'point'
        )");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_released_point');
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_place');
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_location_kind');
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered'))");

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropSpatialIndex(['location']);
            $table->dropColumn(['place_name', 'location', 'location_kind']);
        });
    }
};
