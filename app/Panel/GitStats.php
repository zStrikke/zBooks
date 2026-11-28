<?php

namespace App\Panel;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Actividad del repositorio para el panel (#115). Los commits salen de un
 * fichero que escribe `make panel` en tu equipo (en el contenedor no hay git);
 * las PRs, de la API pública de GitHub. Si falta alguno, se dice, no se inventa.
 */
class GitStats
{
    public const LOG_FILE = 'panel/git-log.txt';

    public const WEEKS = 12;

    /**
     * @param  string|null  $log  una fecha AAAA-MM-DD por commit (git log --format=%cs)
     * @return array{commits: int|null, weeks: array<string, int>}
     */
    public static function commits(?string $log, CarbonImmutable $today): array
    {
        if ($log === null || trim($log) === '') {
            return ['commits' => null, 'weeks' => []];
        }

        $dates = array_filter(array_map(trim(...), explode("\n", $log)));
        $weeks = [];

        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $weeks[$today->subWeeks($i)->startOfWeek()->toDateString()] = 0;
        }

        foreach ($dates as $date) {
            $week = CarbonImmutable::parse($date)->startOfWeek()->toDateString();
            if (isset($weeks[$week])) {
                $weeks[$week]++;
            }
        }

        return ['commits' => count($dates), 'weeks' => $weeks];
    }

    /** Número de PRs (abiertas y cerradas), o null si GitHub no responde */
    public static function pullRequests(string $repository): ?int
    {
        try {
            $response = Http::timeout(5)->acceptJson()->get("https://api.github.com/repos/{$repository}/pulls", ['state' => 'all', 'per_page' => 1]);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        return preg_match('/[?&]page=(\d+)>; rel="last"/', (string) $response->header('Link'), $m) === 1 ? (int) $m[1] : count((array) $response->json());
    }
}
