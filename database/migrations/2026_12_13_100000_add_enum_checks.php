<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Un CHECK para cada enum de texto que no lo tenía (#320), como books.status o
 * journal_entries.type: la base de datos rechaza un valor que el código no conoce.
 *
 * Why this way: los valores van escritos aquí, no leídos del enum. Una migración describe
 * la base de datos en una fecha, y el enum puede cambiar después; si se añade un caso,
 * hace falta una migración nueva (EnumsEnBaseDeDatosTest lo recuerda).
 */
return new class extends Migration
{
    private const CHECKS = [
        'reports_reason' => ['reports', 'reason', ['offensive', 'spam', 'personal_data', 'other']],
        'point_transactions_action' => ['point_transactions', 'action', ['book_registered', 'book_released', 'book_caught', 'own_book_caught', 'review_published', 'review_removed', 'review_restored']],
        'user_badges_badge' => ['user_badges', 'badge', ['first_flight', 'first_catch', 'hunter', 'globetrotter', 'marathon', 'critic', 'relay', 'rescuer', 'godparent', 'neighbour', 'chronicler']],
        'users_level' => ['users', 'level', ['reader', 'regular_reader', 'liberator', 'book_hunter', 'librarian', 'global_librarian']],
    ];

    public function up(): void
    {
        foreach (self::CHECKS as $name => [$table, $column, $values]) {
            $list = implode(', ', array_map(fn (string $value) => "'{$value}'", $values));
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$column} IN ({$list}))");
        }
    }

    public function down(): void
    {
        foreach (self::CHECKS as $name => [$table]) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$name}");
        }
    }
};
