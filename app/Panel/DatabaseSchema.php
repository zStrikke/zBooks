<?php

namespace App\Panel;

use Illuminate\Support\Facades\DB;

/**
 * Esquema real de PostgreSQL para el panel (#115): tablas, columnas, índices,
 * restricciones y filas. Se lee de pg_catalog, así que refleja la base de datos
 * tal como está, no lo que dicen las migraciones.
 */
class DatabaseSchema
{
    /** Tablas de Laravel, de paquetes o de PostGIS: se listan aparte y no entran en el diagrama */
    public const FRAMEWORK = [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'password_reset_tokens', 'sessions',
        'model_has_permissions', 'model_has_roles', 'permissions', 'role_has_permissions', 'roles', 'personal_access_tokens',
    ];

    /**
     * @return list<array{name: string, app: bool, rows: int, columns: list<array{name: string, type: string, nullable: bool, default: string|null}>, constraints: list<array{name: string, kind: string, definition: string, references: string|null}>, indexes: list<array{name: string, definition: string}>}>
     */
    public static function tables(): array
    {
        $columns = collect(DB::select("
            select c.relname as table, a.attname as name, format_type(a.atttypid, a.atttypmod) as type,
                   not a.attnotnull as nullable, pg_get_expr(d.adbin, d.adrelid) as default
            from pg_attribute a
            join pg_class c on c.oid = a.attrelid and c.relkind = 'r'
            join pg_namespace n on n.oid = c.relnamespace and n.nspname = 'public'
            left join pg_attrdef d on d.adrelid = a.attrelid and d.adnum = a.attnum
            where a.attnum > 0 and not a.attisdropped and c.relname <> 'spatial_ref_sys'
            order by c.relname, a.attnum
        "))->groupBy('table');

        $constraints = collect(DB::select("
            select conrelid::regclass::text as table, conname as name, contype as kind,
                   pg_get_constraintdef(oid) as definition, nullif(confrelid::regclass::text, '-') as references
            from pg_constraint where connamespace = 'public'::regnamespace and conrelid <> 0
            order by conname
        "))->groupBy('table');

        $indexes = collect(DB::select("select tablename as table, indexname as name, indexdef as definition from pg_indexes where schemaname = 'public' order by indexname"))->groupBy('table');

        return $columns->map(fn ($cols, string $table) => [
            'name' => $table,
            'app' => ! in_array($table, self::FRAMEWORK, true),
            'rows' => (int) DB::table($table)->count(),
            'columns' => $cols->map(fn ($c) => ['name' => $c->name, 'type' => $c->type, 'nullable' => (bool) $c->nullable, 'default' => $c->default])->values()->all(),
            'constraints' => collect($constraints->get($table, []))->map(fn ($c) => ['name' => $c->name, 'kind' => self::kind($c->kind), 'definition' => $c->definition, 'references' => $c->references])->values()->all(),
            'indexes' => collect($indexes->get($table, []))->map(fn ($i) => ['name' => $i->name, 'definition' => $i->definition])->values()->all(),
        ])->values()->all();
    }

    /**
     * Diagrama ER en Mermaid con las tablas de zBooks y sus claves foráneas.
     *
     * @param  list<array{name: string, app: bool, columns: list<array{name: string, type: string}>, constraints: list<array{kind: string, definition: string, references: string|null}>}>  $tables
     */
    public static function mermaid(array $tables): string
    {
        $app = array_filter($tables, fn (array $t): bool => $t['app']);
        $lines = ['erDiagram'];

        foreach ($app as $table) {
            foreach ($table['constraints'] as $c) {
                if ($c['kind'] === 'FK' && $c['references'] !== null) {
                    $lines[] = sprintf('    %s ||--o{ %s : "%s"', $c['references'], $table['name'], self::fkColumn($c['definition']));
                }
            }
        }

        foreach ($app as $table) {
            $lines[] = "    {$table['name']} {";
            foreach ($table['columns'] as $col) {
                $lines[] = sprintf('        %s %s', self::shortType($col['type']), $col['name']);
            }
            $lines[] = '    }';
        }

        return implode("\n", $lines);
    }

    public static function shortType(string $type): string
    {
        $base = strtok($type, '(') ?: $type;
        $base = strtr($base, ['character varying' => 'varchar', 'character' => 'char', 'timestamp without time zone' => 'timestamp', 'double precision' => 'double']);

        return (string) preg_replace('/[^A-Za-z0-9_]/', '_', trim($base));
    }

    private static function kind(string $kind): string
    {
        return ['p' => 'PK', 'f' => 'FK', 'u' => 'UNIQUE', 'c' => 'CHECK', 'x' => 'EXCLUDE'][$kind] ?? $kind;
    }

    private static function fkColumn(string $definition): string
    {
        return preg_match('/FOREIGN KEY \(([^)]+)\)/', $definition, $m) === 1 ? $m[1] : 'fk';
    }
}
