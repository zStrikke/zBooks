{{--
    Panel del proyecto (#115). Lo genera `make panel` en storage/app/panel/index.html:
    un único fichero que abre sin servidor ni internet (Mermaid va dentro).
    Las pantallas validadas se enlazan con rutas relativas a docs/diseno.
--}}
@php
    use App\Panel\InsightsReport;

    $root = '../../../';
    $appTables = array_values(array_filter($tables, fn ($t) => $t['app']));
    $frameworkTables = array_values(array_filter($tables, fn ($t) => ! $t['app']));
    $numTests = $tests ? array_sum(array_map(fn ($f) => array_sum(array_column($f['tests'], 'count')), $tests)) : null;
    $allTests = $tests ? array_merge(...array_map(fn ($f) => $f['tests'], $tests)) : [];
    $numCritical = array_sum(array_column(array_filter($allTests, fn ($t) => $t['critical']), 'count'));
    $numFailed = array_sum(array_column(array_filter($allTests, fn ($t) => $t['failed']), 'count'));
    $totalTime = $tests ? array_sum(array_column($tests, 'time')) : 0;
    $maxTime = $tests ? max(array_column($tests, 'time') ?: [0.001]) : 1;
    $numScreens = array_sum(array_map('count', $screens));
    $byDomain = array_count_values(array_column($actions, 'domain'));
    $maxRows = max(array_column($tables, 'rows') ?: [0]);
    $scores = $insights['scores'] ?? [];
    $categoryNames = ['Code' => 'Código', 'Complexity' => 'Complejidad', 'Architecture' => 'Arquitectura', 'Style' => 'Estilo', 'Security' => 'Seguridad'];

    // Gráficos en SVG, sin librerías
    $donut = function (float $part, float $total, string $color = '#b3261e'): string {
        $r = 30; $c = 2 * M_PI * $r; $frac = $total > 0 ? $part / $total : 0;
        return sprintf('<svg viewBox="0 0 80 80" width="80" height="80" aria-hidden="true"><circle cx="40" cy="40" r="%d" fill="none" stroke="#d3d9cf" stroke-width="12"/><circle cx="40" cy="40" r="%d" fill="none" stroke="%s" stroke-width="12" stroke-dasharray="%.2f %.2f" transform="rotate(-90 40 40)"/></svg>', $r, $r, $color, $c * $frac, $c);
    };
    $gauge = function (float $score): string {
        $color = $score >= 90 ? '#1e7a6e' : ($score >= 80 ? '#b7791f' : '#b3261e');
        $r = 34; $c = M_PI * $r; $frac = max(0, min(1, $score / 100));
        return sprintf('<svg viewBox="0 0 84 50" width="84" height="50" aria-hidden="true"><path d="M8 44a34 34 0 0 1 68 0" fill="none" stroke="#d3d9cf" stroke-width="9" stroke-linecap="round"/><path d="M8 44a34 34 0 0 1 68 0" fill="none" stroke="%s" stroke-width="9" stroke-linecap="round" stroke-dasharray="%.2f %.2f"/></svg>', $color, $c * $frac, $c);
    };
    $bars = function (array $values, string $color = '#4c3ba0'): string {
        if (! $values) { return ''; }
        $max = max($values) ?: 1; $html = '<div class="bars">';
        foreach ($values as $barLabel => $v) {
            $html .= sprintf('<div class="bar"><span class="bar-label">%s</span><span class="bar-track"><span style="width:%.1f%%;background:%s"></span></span><span class="bar-num">%s</span></div>', e($barLabel), 100 * $v / $max, $color, e($v));
        }
        return $html.'</div>';
    };
    $sparkline = function (array $values): string {
        if (! $values) { return ''; }
        $max = max($values) ?: 1; $n = count($values); $width = 160; $height = 40; $step = $width / max($n - 1, 1);
        $points = []; foreach (array_values($values) as $i => $v) { $points[] = sprintf('%.1f,%.1f', $i * $step, $height - 4 - ($height - 8) * $v / $max); }
        return sprintf('<svg viewBox="0 0 %d %d" width="%d" height="%d" aria-hidden="true"><polyline points="%s" fill="none" stroke="#1e7a6e" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/></svg>', $width, $height, $width, $height, implode(' ', $points));
    };
    $tabs = ['summary' => 'Resumen', 'tests' => 'Tests', 'db' => 'Base de datos', 'data' => 'Datos', 'actions' => 'Actions', 'routes' => 'Rutas', 'quality' => 'Calidad', 'screens' => 'Pantallas', 'containers' => 'Contenedores'];
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel de zBooks · v{{ $version }}</title>
<style>
:root{--paper:#f4f6f1;--paper-deep:#e9ede4;--ink:#17202b;--ink-soft:#4a5563;--stamp:#4c3ba0;--line:#d3d9cf;--red:#b3261e;--green:#1e7a6e;--cardstock:#efe4c6;--catalog:#fffdf7}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:16px/1.55 ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
code,.mono{font-family:ui-monospace,"IBM Plex Mono",Menlo,monospace;font-size:.88em}
a{color:var(--stamp)}
header{position:sticky;top:0;z-index:5;background:var(--ink);color:#fff}
.top{max-width:78rem;margin:0 auto;padding:14px 20px 0;display:flex;flex-wrap:wrap;align-items:baseline;gap:6px 18px}
.top h1{margin:0;font-size:20px}
.top .meta{color:#c7cdd6;font-size:14px}
nav[role=tablist]{max-width:78rem;margin:0 auto;padding:8px 12px 0;display:flex;gap:2px;overflow-x:auto}
nav button{border:0;background:none;color:#c7cdd6;font:inherit;font-weight:600;padding:10px 14px;border-radius:8px 8px 0 0;cursor:pointer;white-space:nowrap}
nav button[aria-selected=true]{background:var(--paper);color:var(--ink)}
nav button:focus-visible{outline:2px solid #fff;outline-offset:-4px}
main{max-width:78rem;margin:0 auto;padding:24px 20px 64px}
section[role=tabpanel][hidden]{display:none}
h2{margin:0 0 4px;font-size:26px}
.intro{margin:0 0 20px;color:var(--ink-soft)}
.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr))}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px 18px}
.card h3{margin:0 0 8px;font-size:14px;color:var(--ink-soft);font-weight:600}
.figure{font-size:34px;font-weight:800;line-height:1.1}
.row{display:flex;align-items:center;gap:14px}
.small{font-size:14px;color:var(--ink-soft)}
.bars{display:flex;flex-direction:column;gap:6px;margin-top:8px}
.bar{display:grid;grid-template-columns:minmax(6rem,11rem) 1fr auto;gap:10px;align-items:center;font-size:14px}
.bar-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bar-track{height:10px;background:var(--paper-deep);border-radius:5px;overflow:hidden}
.bar-track span{display:block;height:100%;border-radius:5px}
.bar-num{font-variant-numeric:tabular-nums;color:var(--ink-soft);min-width:2.5rem;text-align:right}
.scores{display:grid;grid-template-columns:repeat(2,1fr);gap:6px 10px}
.score{display:flex;flex-direction:column;align-items:center;font-size:13px;color:var(--ink-soft)}
.score b{font-size:18px;color:var(--ink);margin-top:-14px}
.tools{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;margin-bottom:16px}
.tools input[type=search]{min-width:16rem;height:40px;border:2px solid #b9c1b4;border-radius:8px;padding:0 12px;font:inherit}
details.group{background:#fff;border:1px solid var(--line);border-radius:12px;margin-bottom:10px}
details.group>summary{cursor:pointer;padding:12px 16px;display:flex;flex-wrap:wrap;gap:4px 14px;align-items:center;list-style:none}
details.group>summary::-webkit-details-marker{display:none}
details.group>summary::before{content:"▸";color:var(--ink-soft)}
details.group[open]>summary::before{content:"▾"}
.group-title{font-weight:700}
.time{flex:1 1 8rem;max-width:14rem;height:8px;background:var(--paper-deep);border-radius:4px;overflow:hidden}
.time span{display:block;height:100%;background:var(--stamp)}
ul.list{list-style:none;margin:0;padding:0 16px 12px}
ul.list li{display:flex;gap:10px;align-items:baseline;padding:6px 0;border-top:1px solid var(--paper-deep);font-size:15px}
li.critical .name{color:var(--red);font-weight:600}
li.failed .name{text-decoration:line-through}
.chip{display:inline-block;border-radius:999px;padding:1px 9px;font-size:12px;font-weight:700;background:var(--paper-deep);color:var(--ink-soft);white-space:nowrap}
.chip.red{background:#fbe9e7;color:var(--red)}.chip.green{background:#e2f1ee;color:var(--green)}.chip.purple{background:#ece9f8;color:var(--stamp)}
.right{margin-left:auto;font-variant-numeric:tabular-nums;color:var(--ink-soft);font-size:13px;white-space:nowrap}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:var(--ink-soft);font-weight:600;padding:8px 10px;border-bottom:2px solid var(--line);white-space:nowrap}
td{padding:7px 10px;border-bottom:1px solid var(--paper-deep);vertical-align:top}
.box{overflow-x:auto;background:#fff;border:1px solid var(--line);border-radius:12px}
.diagram{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px;overflow:auto;margin-bottom:20px}
.diagram pre.mermaid{margin:0;white-space:pre}
.two{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(22rem,1fr))}
.method{font-weight:700;font-size:12px;border-radius:4px;padding:1px 6px;color:#fff;background:var(--ink-soft)}
.GET{background:var(--green)}.POST{background:var(--stamp)}.PUT,.PATCH{background:#b7791f}.DELETE{background:var(--red)}
.screens{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr))}
.screen{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px}
.screen h4{margin:0 0 8px;font-size:15px}
.shots{display:flex;gap:8px;align-items:flex-start}
.shots a{display:block;border:1px solid var(--line);border-radius:6px;overflow:hidden;background:var(--paper-deep)}
.shots img{display:block;width:100%;height:150px;object-fit:cover;object-position:top}
.empty{padding:24px;text-align:center;color:var(--ink-soft);background:#fff;border:1px dashed #b9c1b4;border-radius:12px}
@media (max-width:40rem){.bar{grid-template-columns:6rem 1fr auto}.tools input[type=search]{min-width:0;width:100%}}
</style>
</head>
<body>
<header>
    <div class="top">
        <h1>Panel de zBooks</h1>
        <span class="meta">v{{ $version }} · generado el {{ $generatedAt->format('d/m/Y H:i') }}</span>
    </div>
    <nav role="tablist" aria-label="Secciones del panel">
        @foreach ($tabs as $id => $name)
            <button role="tab" id="tab-{{ $id }}" aria-controls="p-{{ $id }}" aria-selected="false" data-tab="{{ $id }}">{{ $name }}</button>
        @endforeach
    </nav>
</header>

<main>
{{-- Resumen --}}
<section role="tabpanel" id="p-summary" aria-labelledby="tab-summary" hidden>
    <h2>Resumen</h2>
    <p class="intro">El proyecto de un vistazo. Cada tarjeta lleva a su pestaña.</p>
    <div class="grid">
        <div class="card"><h3>Versión</h3><div class="figure">{{ $version }}</div><p class="small">{{ count($appTables) }} tablas propias · {{ count($routes) }} rutas</p></div>
        <a class="card" href="#tests" style="text-decoration:none;color:inherit">
            <h3>Tests</h3>
            @if ($tests)
                <div class="row">{!! $donut($numCritical, $numTests) !!}<div><div class="figure">{{ $numTests }}</div><div class="small"><span style="color:var(--red);font-weight:700">{{ $numCritical }} {{ $numCritical === 1 ? 'crítico' : 'críticos' }}</span> · {{ number_format($totalTime, 1, ',', '.') }} s</div>@if ($numFailed)<span class="chip red">{{ $numFailed }} fallan</span>@else<span class="chip green">todos pasan</span>@endif</div></div>
            @else
                <p class="small">Sin informe de tests: genera el panel con <code>make panel</code>.</p>
            @endif
        </a>
        <a class="card" href="#actions" style="text-decoration:none;color:inherit"><h3>Actions</h3><div class="figure">{{ count($actions) }}</div>{!! $bars($byDomain) !!}</a>
        <div class="card">
            <h3>PRs y commits</h3>
            <div class="row"><div><div class="figure">{{ $pullRequests ?? '—' }}</div><div class="small">PRs @if ($pullRequests === null)(GitHub no respondió)@endif</div></div><div><div class="figure">{{ $git['commits'] ?? '—' }}</div><div class="small">commits</div></div></div>
            @if ($git['weeks'])<div style="margin-top:8px">{!! $sparkline($git['weeks']) !!}<div class="small">commits por semana, últimas {{ count($git['weeks']) }}</div></div>@endif
        </div>
        <a class="card" href="#calidad" style="text-decoration:none;color:inherit">
            <h3>PHP Insights</h3>
            @if ($insights)
                <div class="scores">@foreach ($scores as $cat => $score)<div class="score">{!! $gauge($score) !!}<b>{{ rtrim(rtrim(number_format($score, 1, ',', ''), '0'), ',') }}</b>{{ $categoryNames[$cat] }}</div>@endforeach</div>
            @else
                <p class="small">Sin informe de PHP Insights.</p>
            @endif
        </a>
        <a class="card" href="#bd" style="text-decoration:none;color:inherit"><h3>Tablas</h3><div class="figure">{{ count($appTables) }} <span class="small">+ {{ count($frameworkTables) }} de Laravel y paquetes</span></div>{!! $bars(array_combine(array_column($appTables, 'name'), array_map(fn ($t) => count($t['columns']), $appTables)) ?: [], '#1e7a6e') !!}<p class="small">columnas por tabla</p></a>
        <a class="card" href="#pantallas" style="text-decoration:none;color:inherit"><h3>Pantallas validadas</h3><div class="figure">{{ $numScreens }}</div>{!! $bars(array_map('count', $screens), '#b7791f') !!}</a>
        <a class="card" href="#contenedores" style="text-decoration:none;color:inherit"><h3>Contenedores</h3><div class="figure">{{ count($services) }}</div><p class="small">{{ implode(' · ', array_column($services, 'name')) }}</p></a>
    </div>
</section>

{{-- Tests --}}
<section role="tabpanel" id="p-tests" aria-labelledby="tab-tests" hidden>
    <h2>Tests</h2>
    <p class="intro">Agrupados por fichero, con su duración. En rojo, los críticos: los que llevan <code>->group('critico')</code> en el código.</p>
    @if ($tests)
        <div class="tools">
            <label class="small" for="test-search">Buscar</label>
            <input type="search" id="test-search" placeholder="Nombre del test o fichero" data-filter="#test-list">
            <label class="small"><input type="checkbox" id="critical-only"> Solo críticos</label>
            <span class="small">{{ $numTests }} tests · {{ count($tests) }} ficheros · {{ number_format($totalTime, 2, ',', '.') }} s</span>
        </div>
        <div id="test-list">
            @foreach (collect($tests)->groupBy('folder') as $folder => $files)
                <h3 style="margin:18px 0 8px">{{ $folder }}</h3>
                @foreach ($files as $f)
                    @php $crit = collect($f['tests'])->where('critical', true)->sum('count'); @endphp
                    <details class="group filterable" data-text="{{ mb_strtolower($f['title'].' '.$f['file']) }}">
                        <summary>
                            <span class="group-title">{{ $f['title'] }}</span>
                            <span class="small mono">{{ $f['file'] }}</span>
                            <span class="chip">{{ collect($f['tests'])->sum('count') }}</span>
                            @if ($crit)<span class="chip red">{{ $crit }} {{ $crit === 1 ? 'crítico' : 'críticos' }}</span>@endif
                            <span class="time" title="{{ number_format($f['time'] * 1000, 0, ',', '.') }} ms"><span style="width:{{ max(2, 100 * $f['time'] / $maxTime) }}%"></span></span>
                            <span class="right">{{ number_format($f['time'] * 1000, 0, ',', '.') }} ms</span>
                        </summary>
                        <ul class="list">
                            @foreach ($f['tests'] as $t)
                                <li @class(['filterable-child', 'critical' => $t['critical'], 'failed' => $t['failed']]) data-text="{{ mb_strtolower($t['name']) }}" data-critical="{{ $t['critical'] ? 1 : 0 }}">
                                    <span class="name">{{ $t['name'] }}</span>
                                    @if ($t['count'] > 1)<span class="chip">×{{ $t['count'] }}</span>@endif
                                    @if ($t['failed'])<span class="chip red">falla</span>@endif
                                    <span class="right">{{ number_format($t['time'] * 1000, 1, ',', '.') }} ms</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            @endforeach
        </div>
    @else
        <p class="empty">No hay informe de tests. Genera el panel con <code>make panel</code>, que ejecuta los tests antes.</p>
    @endif
</section>

{{-- Base de datos --}}
<section role="tabpanel" id="p-db" aria-labelledby="tab-db" hidden>
    <h2>Base de datos</h2>
    <p class="intro">El esquema real de PostgreSQL, leído de <code>pg_catalog</code>. Compara el diagrama con el <a href="{{ $root }}docs/diagramas/06-er.md">diagrama 06</a>, que es el diseño.</p>
    <div class="diagram"><pre class="mermaid">{{ $er }}</pre></div>
    <div class="two">
        @foreach ([['Tablas de zBooks', $appTables, true], ['Laravel y paquetes', $frameworkTables, false]] as [$title, $list, $open])
            <div>
                <h3>{{ $title }} <span class="chip">{{ count($list) }}</span></h3>
                @foreach ($list as $t)
                    <details class="group" @if ($open) open @endif>
                        <summary><span class="group-title mono">{{ $t['name'] }}</span><span class="chip">{{ count($t['columns']) }} columnas</span><span class="right">{{ $t['rows'] }} filas</span></summary>
                        <div style="padding:0 12px 12px;overflow-x:auto">
                            <table>
                                <thead><tr><th>Columna</th><th>Tipo</th><th>Nula</th><th>Por defecto</th></tr></thead>
                                <tbody>
                                @foreach ($t['columns'] as $c)
                                    <tr><td class="mono">{{ $c['name'] }}</td><td class="mono">{{ $c['type'] }}</td><td>{{ $c['nullable'] ? 'sí' : '' }}</td><td class="mono small">{{ $c['default'] }}</td></tr>
                                @endforeach
                                </tbody>
                            </table>
                            @if ($t['constraints'])
                                <p class="small" style="margin:10px 0 4px"><b>Restricciones</b></p>
                                @foreach ($t['constraints'] as $c)
                                    <div class="small"><span @class(['chip', 'morado' => $c['kind'] === 'FK', 'rojo' => $c['kind'] === 'CHECK', 'verde' => in_array($c['kind'], ['PK', 'UNIQUE'])])>{{ $c['kind'] }}</span> <code>{{ $c['definition'] }}</code></div>
                                @endforeach
                            @endif
                            @if ($t['indexes'])
                                <p class="small" style="margin:10px 0 4px"><b>Índices</b></p>
                                @foreach ($t['indexes'] as $i)
                                    <div class="small"><code>{{ \Illuminate\Support\Str::after($i['definition'], 'USING ') }}</code> <span class="mono">{{ $i['name'] }}</span></div>
                                @endforeach
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

{{-- Datos --}}
<section role="tabpanel" id="p-data" aria-labelledby="tab-data" hidden>
    <h2>Datos</h2>
    <p class="intro">Filas por tabla en la base de datos de desarrollo. Se llenará con la demo de Barcelona (#34).</p>
    @if ($maxRows === 0)
        <p class="empty">Todas las tablas están vacías.</p>
    @endif
    <div class="two">
        <div class="card"><h3>Tablas de zBooks</h3>{!! $bars(array_combine(array_column($appTables, 'name'), array_column($appTables, 'rows')) ?: []) !!}</div>
        <div class="card"><h3>Laravel y paquetes</h3>{!! $bars(array_combine(array_column($frameworkTables, 'name'), array_column($frameworkTables, 'rows')) ?: [], '#4a5563') !!}</div>
    </div>
</section>

{{-- Actions --}}
<section role="tabpanel" id="p-actions" aria-labelledby="tab-actions" hidden>
    <h2>Actions</h2>
    <p class="intro">La lógica de negocio de <code>app/Actions</code>: qué hace cada una (su comentario), las reglas de validación de su Form Request y qué ficheros la usan.</p>
    <div class="two">
        @foreach ($actions as $a)
            <article class="card">
                <div class="small">{{ $a['domain'] }}</div>
                <h3 style="font-size:18px;color:var(--ink);margin:0 0 6px">{{ $a['class'] }}</h3>
                <p style="margin:0 0 10px">{{ $a['summary'] ?: 'Sin comentario.' }}</p>
                <p class="small" style="margin:0 0 8px">@foreach ($a['methods'] as $m)<span class="chip purple mono">{{ $m }}()</span> @endforeach</p>
                @if ($a['rules'])
                    <table><thead><tr><th>Campo</th><th>Reglas</th></tr></thead><tbody>
                        @foreach ($a['rules'] as $field => $rules)<tr><td class="mono">{{ $field }}</td><td class="mono small">{{ implode(' · ', $rules) }}</td></tr>@endforeach
                    </tbody></table>
                @endif
                <p class="small" style="margin:10px 0 0"><b>La usan:</b> @forelse ($a['usedBy'] as $u)<code>{{ $u }}</code>@if (! $loop->last), @endif @empty nadie (todavía) @endforelse</p>
            </article>
        @endforeach
    </div>
</section>

{{-- Rutas --}}
<section role="tabpanel" id="p-routes" aria-labelledby="tab-routes" hidden>
    <h2>Rutas</h2>
    <p class="intro">Todas las rutas registradas, con su middleware. Las de zBooks primero.</p>
    <div class="tools">
        <label class="small" for="route-search">Buscar</label>
        <input type="search" id="route-search" placeholder="URL, nombre o controlador" data-filter="#route-table">
        <span class="small">{{ count($routes) }} rutas · {{ count(array_filter($routes, fn ($r) => $r['auth'])) }} piden sesión</span>
    </div>
    <div class="box">
        <table id="route-table">
            <thead><tr><th>Método</th><th>URL</th><th>Nombre</th><th>La atiende</th><th>Sesión</th><th>Verificado</th><th>Middleware</th><th>Origen</th></tr></thead>
            <tbody>
            @foreach ($routes as $r)
                <tr class="filterable" data-text="{{ mb_strtolower($r['uri'].' '.$r['name'].' '.$r['action'].' '.$r['source']) }}">
                    <td>@foreach ($r['methods'] as $m)<span class="method {{ $m }}">{{ $m }}</span> @endforeach</td>
                    <td class="mono">{{ $r['uri'] }}</td>
                    <td class="mono small">{{ $r['name'] }}</td>
                    <td class="mono small">{{ $r['action'] }}</td>
                    <td>@if ($r['auth'])<span class="chip purple">sesión</span>@endif</td>
                    <td>@if ($r['verified'])<span class="chip green">verificado</span>@endif</td>
                    <td class="mono small">{{ implode(', ', $r['middleware']) }}</td>
                    <td class="small">{{ $r['source'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Calidad --}}
<section role="tabpanel" id="p-quality" aria-labelledby="tab-quality" hidden>
    <h2>Calidad</h2>
    <p class="intro">PHP Insights: las cuatro notas (la CI exige 90 en cada una) y los avisos, agrupados.</p>
    @if ($insights)
        <div class="grid" style="margin-bottom:20px">
            @foreach ($scores as $cat => $score)
                <div class="card" style="text-align:center"><h3>{{ $categoryNames[$cat] }}</h3>{!! $gauge($score) !!}<div class="figure">{{ rtrim(rtrim(number_format($score, 1, ',', ''), '0'), ',') }}</div></div>
            @endforeach
        </div>
        @foreach (InsightsReport::CATEGORIES as $cat)
            @php
                $groups = $insights['groups'][$cat] ?? [];
                $n = array_sum(array_map('count', $groups));
            @endphp
            <h3>{{ $categoryNames[$cat] }} <span @class(['chip', 'green' => ! $groups, 'red' => (bool) $groups])>{{ $n }} {{ $n === 1 ? 'aviso' : 'avisos' }}</span></h3>
            @foreach ($groups as $title => $where)
                <details class="group"><summary><span class="group-title">{{ $title }}</span><span class="chip">{{ count($where) }}</span></summary>
                    <ul class="list">@foreach ($where as $d)<li class="mono small">{{ $d }}</li>@endforeach</ul>
                </details>
            @endforeach
        @endforeach
    @else
        <p class="empty">No hay informe de PHP Insights. Genera el panel con <code>make panel</code>.</p>
    @endif
</section>

{{-- Pantallas validadas --}}
<section role="tabpanel" id="p-screens" aria-labelledby="tab-screens" hidden>
    <h2>Pantallas validadas</h2>
    <p class="intro">Las maquetas aprobadas de <code>docs/diseno</code>, por versión. Cada captura abre a tamaño real; el enlace HTML, la maqueta estática.</p>
    @forelse ($screens as $v => $list)
        <h3 style="margin:20px 0 10px">{{ $v }} <span class="chip">{{ count($list) }}</span></h3>
        <div class="screens">
            @foreach ($list as $p)
                <article class="screen">
                    <h4>{{ \Illuminate\Support\Str::of($p['screen'])->replace('-', ' ')->ucfirst() }}</h4>
                    <div class="shots">
                        @foreach (['movil' => '28%', 'escritorio' => '72%'] as $display => $width)
                            @if ($p[$display])
                                <a href="{{ $root.$p[$display] }}" style="flex:0 0 {{ $p['movil'] && $p['escritorio'] ? $width : '100%' }}" title="{{ $display === 'movil' ? 'Móvil' : 'Escritorio' }}"><img src="{{ $root.$p[$display] }}" alt="{{ $p['screen'] }} en {{ $display === 'movil' ? 'móvil' : 'escritorio' }}" loading="lazy"></a>
                            @endif
                        @endforeach
                        @foreach ($p['otras'] as $o)
                            <a href="{{ $root.$o }}" style="flex:1"><img src="{{ $root.$o }}" alt="{{ $p['screen'] }}" loading="lazy"></a>
                        @endforeach
                    </div>
                    <p class="small" style="margin:8px 0 0">
                        @foreach (array_filter([$p['movil'], $p['escritorio'], ...$p['otras']]) as $png)
                            @php $html = str_replace(['/capturas/', '.png'], ['/html/', '.html'], $png); @endphp
                            @if (is_file(base_path($html)))<a href="{{ $root.$html }}">HTML {{ str_contains($png, 'movil-') ? 'móvil' : (str_contains($png, 'escritorio-') ? 'escritorio' : '') }}</a> @endif
                        @endforeach
                    </p>
                </article>
            @endforeach
        </div>
    @empty
        <p class="empty">No hay capturas en <code>docs/diseno</code>.</p>
    @endforelse
</section>

{{-- Contenedores --}}
<section role="tabpanel" id="p-containers" aria-labelledby="tab-containers" hidden>
    <h2>Contenedores</h2>
    <p class="intro">Los servicios de <code>docker-compose.yml</code> y cómo se conectan: las flechas son <code>depends_on</code> y los puertos que se abren al navegador.</p>
    <div class="diagram"><pre class="mermaid">{{ $servicesDiagram }}</pre></div>
    <div class="grid">
        @foreach ($services as $s)
            <div class="card">
                <h3 style="font-size:18px;color:var(--ink)" class="mono">{{ $s['name'] }}</h3>
                <p style="margin:0 0 8px">{{ $s['role'] ?: '—' }}</p>
                <p class="small mono" style="margin:0">{{ $s['image'] ?: 'imagen propia (docker/php)' }}</p>
                @if ($s['ports'])<p class="small" style="margin:6px 0 0">Puertos: @foreach ($s['ports'] as $p)<span class="chip purple">{{ $p }}</span> @endforeach</p>@endif
                @if ($s['depends'])<p class="small" style="margin:6px 0 0">Depende de: {{ implode(', ', $s['depends']) }}</p>@endif
            </div>
        @endforeach
    </div>
</section>
</main>

@if ($mermaid)
<script>{!! $mermaid !!}</script>
@endif
<script>
(function () {
    var tabs = document.querySelectorAll('[role=tab]');
    var dibujados = {};
    function show(id) {
        if (!document.getElementById('p-' + id)) { id = 'summary'; }
        tabs.forEach(function (t) {
            var active = t.dataset.tab === id;
            t.setAttribute('aria-selected', active);
            t.tabIndex = active ? 0 : -1;
            document.getElementById('p-' + t.dataset.tab).hidden = !active;
        });
        // Mermaid no sabe medir lo que está oculto: se dibuja al abrir la pestaña
        if (window.mermaid && !dibujados[id]) {
            dibujados[id] = true;
            var nodes = document.querySelectorAll('#p-' + id + ' pre.mermaid');
            if (nodes.length) { window.mermaid.run({ nodes: nodes }); }
        }
    }
    if (window.mermaid) { window.mermaid.initialize({ startOnLoad: false, theme: 'neutral', securityLevel: 'strict', er: { useMaxWidth: false } }); }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { history.replaceState(null, '', '#' + t.dataset.tab); show(t.dataset.tab); });
        t.addEventListener('keydown', function (e) {
            var paso = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
            if (paso) { var sig = tabs[(i + paso + tabs.length) % tabs.length]; sig.focus(); sig.click(); }
        });
    });
    window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });
    show(location.hash.slice(1) || 'resumen');

    // Buscadores y «solo críticos»
    function filter() {
        document.querySelectorAll('[data-filter]').forEach(function (input) {
            var q = input.value.trim().toLowerCase();
            var root = document.querySelector(input.dataset.filter);
            var criticalOnly = root.id === 'test-list' && document.getElementById('critical-only') && document.getElementById('critical-only').checked;
            root.querySelectorAll('.filterable').forEach(function (el) {
                var children = el.querySelectorAll('.filterable-child');
                if (!children.length) { el.hidden = q && el.dataset.text.indexOf(q) === -1; return; }
                var visibleCount = 0, groupMatches = el.dataset.text.indexOf(q) !== -1;
                children.forEach(function (h) {
                    var ok = (!q || groupMatches || h.dataset.text.indexOf(q) !== -1) && (!criticalOnly || h.dataset.critical === '1');
                    h.hidden = !ok; if (ok) { visibleCount++; }
                });
                el.hidden = visibleCount === 0;
                if (q || criticalOnly) { el.open = visibleCount > 0; }
            });
        });
    }
    document.querySelectorAll('[data-filter]').forEach(function (i) { i.addEventListener('input', filter); });
    var sc = document.getElementById('critical-only');
    if (sc) { sc.addEventListener('change', filter); }
})();
</script>
</body>
</html>
