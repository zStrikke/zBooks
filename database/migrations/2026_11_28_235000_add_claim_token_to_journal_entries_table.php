<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Reclamar una captura hecha sin cuenta (#132). El email del invitado no se
| guarda (decisión del PO): solo el hash del token del enlace que se le envía.
| Un solo uso: al reclamarla, se borra.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->char('claim_token_hash', 64)->nullable()->unique()->after('by_guest');
            $table->timestamp('claim_expires_at')->nullable()->after('claim_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn(['claim_token_hash', 'claim_expires_at']);
        });
    }
};
