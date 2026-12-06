<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El ISBN es único entre las obras sin borrar (#340). Con un índice único normal, una
 * obra borrada (SoftDeletes) seguía ocupando su ISBN, y registrar ese ISBN daba un 500.
 *
 * Good for learning: un índice parcial (`WHERE …`) solo indexa las filas que cumplen la
 * condición. Aquí, la unicidad solo vale para las obras vivas: una borrada se queda con su
 * ISBN para el historial, y uno nuevo crea una obra limpia, con los datos de la API.
 * Schema de Laravel no los escribe, así que va en SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('works', fn ($table) => $table->dropUnique(['isbn']));
        DB::statement('CREATE UNIQUE INDEX works_isbn_unique ON works (isbn) WHERE deleted_at IS NULL');
    }

    /**
     * Solo se puede deshacer si ningún ISBN se repite entre obras borradas y vivas: si no,
     * el índice único normal no se podría crear. Se comprueba antes de tocar nada, para no
     * dejar la tabla sin ningún índice en el ISBN.
     */
    public function down(): void
    {
        $repeated = DB::table('works')->whereNotNull('isbn')->groupBy('isbn')->havingRaw('count(*) > 1')->pluck('isbn');
        if ($repeated->isNotEmpty()) {
            throw new RuntimeException('No se puede deshacer: estos ISBN están en una obra borrada y en otra viva: '.$repeated->implode(', '));
        }

        DB::statement('DROP INDEX works_isbn_unique');
        Schema::table('works', fn ($table) => $table->unique('isbn'));
    }
};
