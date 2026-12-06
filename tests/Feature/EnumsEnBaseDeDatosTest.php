<?php

use App\Enums\Badge;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\Gender;
use App\Enums\JournalEntryType;
use App\Enums\Level;
use App\Enums\LocationKind;
use App\Enums\PointAction;
use App\Enums\ReportReason;
use App\Enums\ZoneKind;
use App\Enums\ZoneSource;
use Illuminate\Support\Facades\DB;

/*
| Cada enum que se guarda como texto tiene un CHECK con sus valores (#320). Las migraciones
| los escriben a mano (una migración no lee clases de la app, que pueden cambiar), así que
| este test falla si se añade un caso al enum sin su migración.
|
| Fuera, a propósito: user_zones.mode. Su CHECK es compuesto (modo, radio y punto) y hoy solo
| admite 'radius', aunque ZoneMode ya tenga 'area': las zonas por área aún no existen.
*/

/** Los valores que admite un CHECK `columna IN (…)`, leídos de PostgreSQL */
function checkValues(string $constraint): array
{
    $definition = (string) DB::scalar('select pg_get_constraintdef(oid) from pg_constraint where conname = ?', [$constraint]);
    preg_match_all("/'([^']+)'::/", $definition, $matches);

    return $matches[1];
}

it('el CHECK de cada enum de texto admite exactamente los valores del enum', function (string $constraint, string $enum) {
    expect(checkValues($constraint))->toEqualCanonicalizing(array_column($enum::cases(), 'value'));
})->with([
    'books.status' => ['books_status', BookStatus::class],
    'books.condition' => ['books_condition', BookCondition::class],
    'journal_entries.type' => ['journal_entries_type', JournalEntryType::class],
    'journal_entries.location_kind' => ['journal_entries_location_kind', LocationKind::class],
    'user_zones.kind' => ['user_zones_kind', ZoneKind::class],
    'user_zones.source' => ['user_zones_source', ZoneSource::class],
    'reports.reason' => ['reports_reason', ReportReason::class],
    'point_transactions.action' => ['point_transactions_action', PointAction::class],
    'user_badges.badge' => ['user_badges_badge', Badge::class],
    'users.level' => ['users_level', Level::class],
    'users.gender' => ['users_gender', Gender::class],
]);
