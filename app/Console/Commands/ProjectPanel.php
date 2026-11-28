<?php

namespace App\Console\Commands;

use App\Panel\ActionsCatalog;
use App\Panel\ComposeMap;
use App\Panel\DatabaseSchema;
use App\Panel\DesignScreens;
use App\Panel\GitStats;
use App\Panel\InsightsReport;
use App\Panel\RoutesCatalog;
use App\Panel\TestReport;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Panel del proyecto (#115): un HTML estático con tests, base de datos, datos,
 * Actions, rutas, calidad, pantallas validadas y contenedores.
 *
 * Los tests y PHP Insights los ejecuta antes scripts/panel.sh (make panel), en
 * su propio proceso: lanzados desde aquí heredarían el .env de desarrollo y los
 * tests podrían vaciar la base de datos que no es.
 */
class ProjectPanel extends Command
{
    public const DIR = 'app/panel';

    protected $signature = 'zbooks:panel {--dir= : Carpeta de entrada y salida (por defecto, storage/app/panel)}';

    protected $description = 'Genera el panel del proyecto en storage/app/panel/index.html (usa make panel)';

    public function handle(): int
    {
        File::ensureDirectoryExists($this->dir());
        $tables = DatabaseSchema::tables();
        $services = ComposeMap::services((string) @file_get_contents(base_path('docker-compose.yml')));
        $junit = $this->readFile('junit.xml');

        $html = view('panel.index', [
            'generatedAt' => CarbonImmutable::now(),
            'version' => (string) config('app.version'),
            'tests' => $junit ? TestReport::fromJunit($junit, TestReport::names((string) $this->readFile('junit-critico.xml', '<testsuites/>'))) : null,
            'insights' => InsightsReport::fromJson((string) $this->readFile('insights.json')),
            'tables' => $tables,
            'er' => DatabaseSchema::mermaid($tables),
            'actions' => ActionsCatalog::all(),
            'routes' => RoutesCatalog::all(),
            'screens' => DesignScreens::byVersion(),
            'services' => $services,
            'servicesDiagram' => ComposeMap::mermaid($services),
            'git' => GitStats::commits($this->readFile('git-log.txt'), CarbonImmutable::now()),
            'pullRequests' => GitStats::pullRequests((string) config('zbooks.repository')),
            'mermaid' => (string) @file_get_contents(base_path('node_modules/mermaid/dist/mermaid.min.js')),
        ])->render();

        File::put($this->dir().'/index.html', $html);
        $this->components->info('Panel generado: '.str_replace(base_path().'/', '', $this->dir()).'/index.html');

        return self::SUCCESS;
    }

    private function readFile(string $file, ?string $default = null): ?string
    {
        $path = $this->dir().'/'.$file;

        return is_file($path) ? (string) file_get_contents($path) : $default;
    }

    private function dir(): string
    {
        $dir = $this->option('dir');

        return is_string($dir) && $dir !== '' ? rtrim($dir, '/') : storage_path(self::DIR);
    }
}
