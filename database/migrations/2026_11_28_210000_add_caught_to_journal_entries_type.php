<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Capturar (#130): nuevo tipo de entrada del diario. Su sitio es opcional (un
| punto o solo la ciudad), así que no lleva más restricciones que las de la #129.
*/
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released', 'caught'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released'))");
    }
};
