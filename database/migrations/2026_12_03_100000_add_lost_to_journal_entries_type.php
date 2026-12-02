<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Perdido a los 12 meses (#225): la marca final «Perdido» del diario. La deja la
| tarea programada, sin autor y sin sitio.
*/
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released', 'caught', 'archived', 'lost'))");
    }

    public function down(): void
    {
        // Sin su marca, un libro perdido vuelve a como estaba: en manos de un invitado si
        // lo último fue una captura (sin poseedor, solo puede ser de un invitado) o liberado
        DB::statement("DELETE FROM journal_entries WHERE type = 'lost'");
        DB::statement("UPDATE books SET status = CASE WHEN (SELECT type FROM journal_entries WHERE book_id = books.id ORDER BY id DESC LIMIT 1) = 'caught' THEN 'caught' ELSE 'released' END WHERE status = 'lost'");
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_type');
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_type CHECK (type IN ('registered', 'released', 'caught', 'archived'))");
    }
};
