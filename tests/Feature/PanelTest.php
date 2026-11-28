<?php

use App\Panel\ActionsCatalog;
use App\Panel\ComposeMap;
use App\Panel\DatabaseSchema;
use App\Panel\DesignScreens;
use App\Panel\GitStats;
use App\Panel\InsightsReport;
use App\Panel\RoutesCatalog;
use App\Panel\TestReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/*
| Panel del proyecto (#115): cada fuente de datos y el HTML final
*/

describe('tests', function () {
    it('limpia los nombres de Pest', function (string $junit, string $limpio) {
        expect(TestReport::cleanName($junit))->toBe($limpio);
    })->with([
        'it' => ['it pide iniciar sesión', 'pide iniciar sesión'],
        'describe' => ['`acceso` → it pide iniciar sesión', 'acceso · pide iniciar sesión'],
        'dataset' => ['it acepta 7k3m with data set "dataset "sin guion""', 'acepta 7k3m'],
    ]);

    it('agrupa por fichero, junta los datasets y marca los críticos y los que fallan', function () {
        $junit = <<<'XML'
            <testsuites><testsuite name="x">
              <testcase name="it lee with data set &quot;a&quot;" file="tests/Unit/ZbidTest.php::it lee with data set &quot;a&quot;" time="0.5"/>
              <testcase name="it lee with data set &quot;b&quot;" file="tests/Unit/ZbidTest.php::it lee with data set &quot;b&quot;" time="0.25"/>
              <testcase name="it falla" file="tests/Unit/ZbidTest.php::it falla" time="0.1"><failure>no</failure></testcase>
            </testsuite></testsuites>
            XML;

        $ficheros = TestReport::fromJunit($junit, ['tests/Unit/ZbidTest.php::lee']);

        expect($ficheros)->toHaveCount(1)
            ->and($ficheros[0]['title'])->toStartWith('ZBID (#107')
            ->and($ficheros[0]['folder'])->toBe('Unit')
            ->and($ficheros[0]['tests'][0])->toMatchArray(['name' => 'lee', 'count' => 2, 'time' => 0.75, 'critical' => true, 'failed' => false])
            ->and($ficheros[0]['tests'][1])->toMatchArray(['name' => 'falla', 'critical' => false, 'failed' => true]);
    });
});

describe('fuentes', function () {
    it('resume PHP Insights: notas y avisos agrupados', function () {
        $informe = InsightsReport::fromJson(json_encode([
            'summary' => ['code' => 98.8, 'complexity' => 99.3, 'architecture' => 100, 'style' => 100],
            'Code' => [['title' => 'Forbidden setter', 'file' => 'app/X.php', 'line' => 49, 'message' => 'No']],
            'Style' => [],
        ]));

        expect($informe['scores'])->toBe(['Code' => 98.8, 'Complexity' => 99.3, 'Architecture' => 100.0, 'Style' => 100.0])
            ->and($informe['groups']['Code'])->toBe(['Forbidden setter' => ['app/X.php:49 — No']])
            ->and(InsightsReport::fromJson('no es json'))->toBeNull();
    });

    it('lee el esquema real de la base de datos y dibuja sus claves foráneas', function () {
        $tablas = collect(DatabaseSchema::tables())->keyBy('name');

        expect($tablas['user_zones']['app'])->toBeTrue()
            ->and($tablas['migrations']['app'])->toBeFalse()
            ->and(collect($tablas['user_zones']['columns'])->firstWhere('name', 'location')['type'])->toBe('geography(Point,4326)')
            ->and(collect($tablas['user_zones']['constraints'])->pluck('kind'))->toContain('FK', 'CHECK')
            ->and(DatabaseSchema::mermaid($tablas->values()->all()))->toContain('users ||--o{ user_zones : "user_id"')->not->toContain('migrations {');
    });

    it('describe las Actions: comentario, reglas y quién las usa', function () {
        $zona = collect(ActionsCatalog::all())->firstWhere('class', 'SetHomeZone');

        expect($zona['domain'])->toBe('Zones')
            ->and($zona['summary'])->toStartWith('Fija la zona habitual')
            ->and($zona['rules'])->toHaveKey('radius_m')
            ->and($zona['usedBy'])->toContain('app/Http/Controllers/ZoneController.php');
    });

    it('sabe qué rutas piden sesión y email verificado', function () {
        $cuenta = collect(RoutesCatalog::all())->firstWhere('name', 'account');

        expect($cuenta)->toMatchArray(['uri' => '/account', 'auth' => true, 'verified' => true, 'source' => 'zBooks']);
    });

    it('lee los contenedores de docker-compose.yml', function () {
        $servicios = collect(ComposeMap::services(File::get(base_path('docker-compose.yml'))))->keyBy('name');

        expect($servicios->keys()->all())->toContain('app', 'web', 'db', 'queue')->not->toContain('pgdata')
            ->and($servicios['web']['ports'])->toBe(['80'])
            ->and($servicios['app']['depends'])->toBe(['db', 'redis'])
            ->and(ComposeMap::mermaid($servicios->values()->all()))->toContain('navegador -- "80" --> web');
    });

    it('empareja las pantallas validadas en móvil y escritorio', function () {
        $v020 = collect(DesignScreens::byVersion()['v0.2.0'])->keyBy('screen');

        expect($v020['login'])->toMatchArray([
            'movil' => 'docs/diseno/v0.2.0/capturas/movil-login.png',
            'escritorio' => 'docs/diseno/v0.2.0/capturas/escritorio-login.png',
        ]);
    });

    it('cuenta los commits por semana y no inventa si no hay registro de git', function () {
        $hoy = CarbonImmutable::parse('2026-11-28');
        $git = GitStats::commits("2026-11-27\n2026-11-24\n2026-11-02\n2025-01-01", $hoy);

        expect($git['commits'])->toBe(4)
            ->and($git['weeks'])->toHaveCount(GitStats::WEEKS)
            ->and($git['weeks']['2026-11-23'])->toBe(2)
            ->and(GitStats::commits(null, $hoy))->toBe(['commits' => null, 'weeks' => []]);
    });

    it('cuenta las PRs con la API de GitHub', function () {
        Http::fake(['api.github.com/*' => Http::response([['number' => 1]], 200, ['Link' => '<https://api.github.com/x?page=2>; rel="next", <https://api.github.com/x?per_page=1&page=113>; rel="last"'])]);

        expect(GitStats::pullRequests('zStrikke/zBooks'))->toBe(113);
    });

    it('si GitHub no responde, no inventa el número de PRs', function () {
        Http::fake(['api.github.com/*' => Http::response([], 503)]);

        expect(GitStats::pullRequests('zStrikke/zBooks'))->toBeNull();
    });
});

describe('HTML', function () {
    beforeEach(function () {
        Http::fake(['api.github.com/*' => Http::response([], 503)]);
        $this->dir = sys_get_temp_dir().'/zbooks-panel-'.uniqid();
    });

    afterEach(fn () => File::deleteDirectory($this->dir));

    it('sin informes, genera todas las pestañas y dice qué falta', function () {
        $this->artisan('zbooks:panel', ['--dir' => $this->dir])->assertSuccessful();

        expect(File::get($this->dir.'/index.html'))
            ->toContain('Panel de zBooks', 'id="p-tests"', 'id="p-bd"', 'id="p-pantallas"', 'id="p-contenedores"', 'erDiagram')
            ->toContain('No hay informe de tests', 'No hay informe de PHP Insights');
    });

    it('con los informes de tests, Insights y git, pinta todas las secciones', function () {
        File::ensureDirectoryExists($this->dir);
        $junit = '<testsuites><testcase name="it lee" file="tests/Unit/ZbidTest.php::it lee" time="0.1"/></testsuites>';
        File::put($this->dir.'/junit.xml', $junit);
        File::put($this->dir.'/junit-critico.xml', $junit);
        File::put($this->dir.'/git-log.txt', now()->toDateString()."\n");
        File::put($this->dir.'/insights.json', json_encode([
            'summary' => ['code' => 98.8, 'complexity' => 99.3, 'architecture' => 100, 'style' => 100],
            'Code' => [['title' => 'Forbidden setter', 'file' => 'app/X.php', 'line' => 49, 'message' => 'No']],
            'Complexity' => [], 'Architecture' => [], 'Style' => [], 'Security' => [],
        ]));

        $this->artisan('zbooks:panel', ['--dir' => $this->dir])->assertSuccessful();

        expect(File::get($this->dir.'/index.html'))
            ->toContain('1 crítico', 'Forbidden setter', '1 aviso', '0 avisos', 'commits por semana')
            ->not->toContain('No hay informe');
    });
});
