<?php

namespace App\Panel;

use SimpleXMLElement;

/**
 * Tests del panel (#115), a partir del informe JUnit de Pest. Agrupa por fichero
 * (con el título de su comentario de cabecera) y junta los casos de un mismo
 * dataset en una sola fila (×N). Los críticos llevan ->group('critico').
 */
class TestReport
{
    /**
     * @param  list<string>  $critical  ficheros::nombre de los tests críticos (del informe de --group=critico)
     * @return list<array{file: string, title: string, folder: string, time: float, tests: list<array{name: string, count: int, time: float, critical: bool, failed: bool}>}>
     */
    public static function fromJunit(string $junitXml, array $critical): array
    {
        $files = [];

        foreach ((new SimpleXMLElement($junitXml))->xpath('//testcase') ?: [] as $case) {
            $file = strtok((string) $case['file'], ':') ?: '';
            $name = self::cleanName((string) $case['name']);
            $files[$file][$name] ??= ['name' => $name, 'count' => 0, 'time' => 0.0, 'critical' => false, 'failed' => false];
            $files[$file][$name]['count']++;
            $files[$file][$name]['time'] += (float) $case['time'];
            $files[$file][$name]['critical'] = $files[$file][$name]['critical'] || in_array($file.'::'.$name, $critical, true);
            $files[$file][$name]['failed'] = $files[$file][$name]['failed'] || isset($case->failure) || isset($case->error);
        }

        return array_map(self::file(...), array_keys($files), array_values($files));
    }

    /**
     * @return list<string>
     */
    public static function names(string $junitXml): array
    {
        $names = [];

        foreach ((new SimpleXMLElement($junitXml))->xpath('//testcase') ?: [] as $case) {
            $names[] = (strtok((string) $case['file'], ':') ?: '').'::'.self::cleanName((string) $case['name']);
        }

        return array_values(array_unique($names));
    }

    /** «`acceso` → it pide iniciar sesión with data set "…"» → «acceso · pide iniciar sesión» */
    public static function cleanName(string $name): string
    {
        $name = (string) preg_replace('/ with data set .*$/s', '', $name);
        $name = (string) preg_replace('/`([^`]+)` → /u', '$1 · ', $name);

        return (string) preg_replace('/(^|· )(it|test) /u', '$1', $name);
    }

    /**
     * @param  array<string, array{name: string, count: int, time: float, critical: bool, failed: bool}>  $tests
     * @return array{file: string, title: string, folder: string, time: float, tests: list<array{name: string, count: int, time: float, critical: bool, failed: bool}>}
     */
    private static function file(string $file, array $tests): array
    {
        return [
            'file' => $file,
            'title' => self::title($file),
            'folder' => dirname(substr($file, strlen('tests/'))),
            'time' => array_sum(array_column($tests, 'time')),
            'tests' => array_values($tests),
        ];
    }

    /** El título es la primera línea «| …» del comentario de cabecera del fichero de tests */
    private static function title(string $file): string
    {
        $source = (string) @file_get_contents(base_path($file));

        return preg_match('/^\|\s*(.+)$/m', $source, $m) === 1 ? trim($m[1]) : basename($file, '.php');
    }
}
