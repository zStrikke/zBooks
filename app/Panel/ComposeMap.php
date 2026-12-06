<?php

namespace App\Panel;

/**
 * Contenedores del entorno para el panel (#115), leídos de docker-compose.yml.
 * Basta un lector sencillo: el fichero lo escribimos nosotros y sigue siempre
 * la misma forma (servicios con image, ports, depends_on y command).
 */
class ComposeMap
{
    /** Para qué sirve cada servicio, en palabras */
    public const ROLES = [
        'web' => 'nginx: recibe las peticiones del navegador',
        'app' => 'PHP-FPM: ejecuta Laravel',
        'queue' => 'Worker de la cola: emails y tareas en segundo plano',
        'db' => 'PostgreSQL + PostGIS: los datos',
        'redis' => 'Redis: caché, sesiones y cola',
        'mailpit' => 'Mailpit: atrapa los emails en desarrollo',
        'node' => 'Vite: compila el front en desarrollo (perfil front)',
    ];

    /**
     * @return list<array{name: string, image: string, ports: list<string>, depends: list<string>, role: string}>
     */
    public static function services(string $yaml): array
    {
        $services = [];
        $current = null;
        $key = null;

        $body = preg_match('/^services:\s*\R(.*?)(?=^\S|\z)/ms', $yaml, $m) === 1 ? $m[1] : '';

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            if (preg_match('/^  ([a-z0-9_-]+):\s*$/', $line, $m) === 1) {
                $current = $m[1];
                $services[$current] = ['name' => $current, 'image' => '', 'ports' => [], 'depends' => [], 'role' => self::ROLES[$current] ?? ''];
            } elseif ($current !== null) {
                [$services[$current], $key] = self::read($services[$current], $line, $key);
            }
        }

        return array_values($services);
    }

    /**
     * Flujo en Mermaid: el navegador entra por web y por los puertos publicados.
     *
     * @param  list<array{name: string, ports: list<string>, depends: list<string>, role: string}>  $services
     */
    public static function mermaid(array $services): string
    {
        $lines = ['flowchart LR', '    navegador(["Navegador"])'];

        foreach ($services as $s) {
            $lines[] = sprintf('    %s["%s<br/><small>%s</small>"]', $s['name'], $s['name'], htmlspecialchars(explode(':', $s['role'])[0]));
            foreach ($s['depends'] as $d) {
                $lines[] = "    {$s['name']} --> {$d}";
            }
            foreach ($s['ports'] as $p) {
                $lines[] = sprintf('    navegador -- "%s" --> %s', $p, $s['name']);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array{name: string, image: string, ports: list<string>, depends: list<string>, role: string}  $service
     * @return array{0: array{name: string, image: string, ports: list<string>, depends: list<string>, role: string}, 1: string|null}
     */
    private static function read(array $service, string $line, ?string $key): array
    {
        if (preg_match('/^    ([a-z_]+):\s*(.*)$/', $line, $m) === 1) {
            $key = $m[1];
            $service['image'] = $key === 'image' ? trim($m[2]) : $service['image'];
        } elseif ($key === 'ports' && preg_match('/^      - "?(?:[\d.]+:)?(?:\$\{[A-Z_]+:-)?(\d+)\}?:(\d+)"?/', $line, $m) === 1) {
            $service['ports'][] = $m[1];
        } elseif ($key === 'depends_on' && preg_match('/^      (?:- )?([a-z0-9_-]+):?\s*$/', $line, $m) === 1) {
            $service['depends'][] = $m[1];
        }

        return [$service, $key];
    }
}
