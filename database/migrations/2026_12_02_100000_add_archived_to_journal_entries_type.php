<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Retirar un libro (#224): la marca final «Retirado» del diario. No lleva sitio:
| quien lo retira lo tiene en su estantería.
*/
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released', 'caught', 'archived'))");
    }

    public function down(): void
    {
        // Sin su marca, un libro retirado vuelve a la estantería de su poseedor
        DB::statement("UPDATE books SET status = 'on_shelf' WHERE status = 'archived'");
        DB::statement("DELETE FROM journal_entries WHERE type = 'archived'");
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released', 'caught'))");
    }
};
