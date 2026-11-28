<?php

namespace App\Panel;

/**
 * Resumen de PHP Insights para el panel (#115): las cuatro notas y los avisos
 * agrupados por categoría y por tipo.
 */
class InsightsReport
{
    public const CATEGORIES = ['Code', 'Complexity', 'Architecture', 'Style', 'Security'];

    /**
     * @return array{scores: array<string, float>, groups: array<string, array<string, list<string>>>}|null
     */
    public static function fromJson(string $json): ?array
    {
        $data = json_decode($json, true);

        if (! is_array($data) || ! isset($data['summary']) || ! is_array($data['summary'])) {
            return null;
        }

        return [
            'scores' => [
                'Code' => (float) ($data['summary']['code'] ?? 0),
                'Complexity' => (float) ($data['summary']['complexity'] ?? 0),
                'Architecture' => (float) ($data['summary']['architecture'] ?? 0),
                'Style' => (float) ($data['summary']['style'] ?? 0),
            ],
            'groups' => array_map(self::group(...), array_intersect_key($data, array_flip(self::CATEGORIES))),
        ];
    }

    /**
     * @return array<string, list<string>> título del aviso → dónde (fichero:línea o mensaje)
     */
    private static function group(mixed $issues): array
    {
        $groups = [];

        foreach (is_array($issues) ? $issues : [] as $issue) {
            $where = isset($issue['file']) ? $issue['file'].(isset($issue['line']) ? ':'.$issue['line'] : '').' — '.($issue['message'] ?? '') : ($issue['message'] ?? '');
            $groups[(string) ($issue['title'] ?? '?')][] = (string) $where;
        }

        return $groups;
    }
}
