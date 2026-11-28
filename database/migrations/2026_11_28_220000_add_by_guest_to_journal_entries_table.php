<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Capturar sin cuenta (#131): la entrada la escribe un invitado. No basta con
| `user_id` vacío, porque también queda vacío si se borra una cuenta (y entonces
| sigue siendo «un usuario», no «un invitado»).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->boolean('by_guest')->default(false)->after('user_id');
        });

        DB::statement('ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_guest CHECK (NOT by_guest OR user_id IS NULL)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_guest');

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn('by_guest');
        });
    }
};
