{{--
    Panel del proyecto (#115). Lo genera `make panel` en storage/app/panel/index.html:
    un único fichero que abre sin servidor ni internet (Mermaid va dentro).
    Las pantallas validadas se enlazan con rutas relativas a docs/diseno.
--}}
@php
    use App\Panel\InsightsReport;

    $raiz = '../../../';
    $appTables = array_values(array_filter($tables, fn ($t) => $t['app']));
    $frameworkTables = array_values(array_filter($tables, fn ($t) => ! $t['app']));
    $numTests = $tests ? array_sum(array_map(fn ($f) => array_sum(array_column($f['tests'], 'count')), $tests)) : null;
    $todosLosTests = $tests ? array_merge(...array_map(fn ($f) => $f['tests'], $tests)) : [];
    $numCriticos = array_sum(array_column(array_filter($todosLosTests, fn ($t) => $t['critical']), 'count'));
    $numFallos = array_sum(array_column(array_filter($todosLosTests, fn ($t) => $t['failed']), 'count'));
    $tiempoTotal = $tests ? array_sum(array_column($tests, 'time')) : 0;
    $tiempoMax = $tests ? max(array_column($tests, 'time') ?: [0.001]) : 1;
    $numPantallas = array_sum(array_map('count', $screens));
    $porDominio = array_count_values(array_column($actions, 'domain'));
    $filasMax = max(array_column($tables, 'rows') ?: [0]);
    $notas = $insights['scores'] ?? [];
    $nombresCategoria = ['Code' => 'Código', 'Complexity' => 'Complejidad', 'Architecture' => 'Arquitectura', 'Style' => 'Estilo', 'Security' => 'Seguridad'];

    // Gráficos en SVG, sin librerías
    $donut = function (float $parte, float $total, string $color = '#b3261e'): string {
        $r = 30; $c = 2 * M_PI * $r; $frac = $total > 0 ? $parte / $total : 0;
        return sprintf('<svg viewBox="0 0 80 80" width="80" height="80" aria-hidden="true"><circle cx="40" cy="40" r="%d" fill="none" stroke="#d3d9cf" stroke-width="12"/><circle cx="40" cy="40" r="%d" fill="none" stroke="%s" stroke-width="12" stroke-dasharray="%.2f %.2f" transform="rotate(-90 40 40)"/></svg>', $r, $r, $color, $c * $frac, $c);
    };
    $gauge = function (float $nota): string {
        $color = $nota >= 90 ? '#1e7a6e' : ($nota >= 80 ? '#b7791f' : '#b3261e');
        $r = 34; $c = M_PI * $r; $frac = max(0, min(1, $nota / 100));
        return sprintf('<svg viewBox="0 0 84 50" width="84" height="50" aria-hidden="true"><path d="M8 44a34 34 0 0 1 68 0" fill="none" stroke="#d3d9cf" stroke-width="9" stroke-linecap="round"/><path d="M8 44a34 34 0 0 1 68 0" fill="none" stroke="%s" stroke-width="9" stroke-linecap="round" stroke-dasharray="%.2f %.2f"/></svg>', $color, $c * $frac, $c);
    };
    $barras = function (array $valores, string $color = '#4c3ba0'): string {
        if (! $valores) { return ''; }
        $max = max($valores) ?: 1; $html = '<div class="barras">';
        foreach ($valores as $etiqueta => $v) {
            $html .= sprintf('<div class="barra"><span class="barra-etq">%s</span><span class="barra-pista"><span style="width:%.1f%%;background:%s"></span></span><span class="barra-num">%s</span></div>', e($etiqueta), 100 * $v / $max, $color, e($v));
        }
        return $html.'</div>';
    };
    $sparkline = function (array $valores): string {
        if (! $valores) { return ''; }
        $max = max($valores) ?: 1; $n = count($valores); $ancho = 160; $alto = 40; $paso = $ancho / max($n - 1, 1);
        $puntos = []; foreach (array_values($valores) as $i => $v) { $puntos[] = sprintf('%.1f,%.1f', $i * $paso, $alto - 4 - ($alto - 8) * $v / $max); }
        return sprintf('<svg viewBox="0 0 %d %d" width="%d" height="%d" aria-hidden="true"><polyline points="%s" fill="none" stroke="#1e7a6e" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/></svg>', $ancho, $alto, $ancho, $alto, implode(' ', $puntos));
    };
    $pestanas = ['resumen' => 'Resumen', 'tests' => 'Tests', 'bd' => 'Base de datos', 'datos' => 'Datos', 'actions' => 'Actions', 'rutas' => 'Rutas', 'calidad' => 'Calidad', 'pantallas' => 'Pantallas', 'contenedores' => 'Contenedores'];
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel de zBooks · v{{ $version }}</title>
<style>
:root{--papel:#f4f6f1;--hondo:#e9ede4;--tinta:#17202b;--suave:#4a5563;--sello:#4c3ba0;--linea:#d3d9cf;--rojo:#b3261e;--verde:#1e7a6e;--cartulina:#efe4c6;--ficha:#fffdf7}
*{box-sizing:border-box}
body{margin:0;background:var(--papel);color:var(--tinta);font:16px/1.55 ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
code,.mono{font-family:ui-monospace,"IBM Plex Mono",Menlo,monospace;font-size:.88em}
a{color:var(--sello)}
header{position:sticky;top:0;z-index:5;background:var(--tinta);color:#fff}
.cab{max-width:78rem;margin:0 auto;padding:14px 20px 0;display:flex;flex-wrap:wrap;align-items:baseline;gap:6px 18px}
.cab h1{margin:0;font-size:20px}
.cab .meta{color:#c7cdd6;font-size:14px}
nav[role=tablist]{max-width:78rem;margin:0 auto;padding:8px 12px 0;display:flex;gap:2px;overflow-x:auto}
nav button{border:0;background:none;color:#c7cdd6;font:inherit;font-weight:600;padding:10px 14px;border-radius:8px 8px 0 0;cursor:pointer;white-space:nowrap}
nav button[aria-selected=true]{background:var(--papel);color:var(--tinta)}
nav button:focus-visible{outline:2px solid #fff;outline-offset:-4px}
main{max-width:78rem;margin:0 auto;padding:24px 20px 64px}
section[role=tabpanel][hidden]{display:none}
h2{margin:0 0 4px;font-size:26px}
.intro{margin:0 0 20px;color:var(--suave)}
.rejilla{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr))}
.tarjeta{background:#fff;border:1px solid var(--linea);border-radius:12px;padding:16px 18px}
.tarjeta h3{margin:0 0 8px;font-size:14px;color:var(--suave);font-weight:600}
.cifra{font-size:34px;font-weight:800;line-height:1.1}
.fila{display:flex;align-items:center;gap:14px}
.pequeno{font-size:14px;color:var(--suave)}
.barras{display:flex;flex-direction:column;gap:6px;margin-top:8px}
.barra{display:grid;grid-template-columns:minmax(6rem,11rem) 1fr auto;gap:10px;align-items:center;font-size:14px}
.barra-etq{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.barra-pista{height:10px;background:var(--hondo);border-radius:5px;overflow:hidden}
.barra-pista span{display:block;height:100%;border-radius:5px}
.barra-num{font-variant-numeric:tabular-nums;color:var(--suave);min-width:2.5rem;text-align:right}
.notas{display:grid;grid-template-columns:repeat(2,1fr);gap:6px 10px}
.nota{display:flex;flex-direction:column;align-items:center;font-size:13px;color:var(--suave)}
.nota b{font-size:18px;color:var(--tinta);margin-top:-14px}
.herramientas{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;margin-bottom:16px}
.herramientas input[type=search]{min-width:16rem;height:40px;border:2px solid #b9c1b4;border-radius:8px;padding:0 12px;font:inherit}
details.grupo{background:#fff;border:1px solid var(--linea);border-radius:12px;margin-bottom:10px}
details.grupo>summary{cursor:pointer;padding:12px 16px;display:flex;flex-wrap:wrap;gap:4px 14px;align-items:center;list-style:none}
details.grupo>summary::-webkit-details-marker{display:none}
details.grupo>summary::before{content:"▸";color:var(--suave)}
details.grupo[open]>summary::before{content:"▾"}
.titulo-grupo{font-weight:700}
.tiempo{flex:1 1 8rem;max-width:14rem;height:8px;background:var(--hondo);border-radius:4px;overflow:hidden}
.tiempo span{display:block;height:100%;background:var(--sello)}
ul.lista{list-style:none;margin:0;padding:0 16px 12px}
ul.lista li{display:flex;gap:10px;align-items:baseline;padding:6px 0;border-top:1px solid var(--hondo);font-size:15px}
li.critico .nombre{color:var(--rojo);font-weight:600}
li.fallo .nombre{text-decoration:line-through}
.chip{display:inline-block;border-radius:999px;padding:1px 9px;font-size:12px;font-weight:700;background:var(--hondo);color:var(--suave);white-space:nowrap}
.chip.rojo{background:#fbe9e7;color:var(--rojo)}.chip.verde{background:#e2f1ee;color:var(--verde)}.chip.morado{background:#ece9f8;color:var(--sello)}
.derecha{margin-left:auto;font-variant-numeric:tabular-nums;color:var(--suave);font-size:13px;white-space:nowrap}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:var(--suave);font-weight:600;padding:8px 10px;border-bottom:2px solid var(--linea);white-space:nowrap}
td{padding:7px 10px;border-bottom:1px solid var(--hondo);vertical-align:top}
.caja{overflow-x:auto;background:#fff;border:1px solid var(--linea);border-radius:12px}
.diagrama{background:#fff;border:1px solid var(--linea);border-radius:12px;padding:16px;overflow:auto;margin-bottom:20px}
.diagrama pre.mermaid{margin:0;white-space:pre}
.dos{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(22rem,1fr))}
.metodo{font-weight:700;font-size:12px;border-radius:4px;padding:1px 6px;color:#fff;background:var(--suave)}
.GET{background:var(--verde)}.POST{background:var(--sello)}.PUT,.PATCH{background:#b7791f}.DELETE{background:var(--rojo)}
.pantallas{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr))}
.pantalla{background:#fff;border:1px solid var(--linea);border-radius:12px;padding:12px}
.pantalla h4{margin:0 0 8px;font-size:15px}
.capturas{display:flex;gap:8px;align-items:flex-start}
.capturas a{display:block;border:1px solid var(--linea);border-radius:6px;overflow:hidden;background:var(--hondo)}
.capturas img{display:block;width:100%;height:150px;object-fit:cover;object-position:top}
.vacio{padding:24px;text-align:center;color:var(--suave);background:#fff;border:1px dashed #b9c1b4;border-radius:12px}
@media (max-width:40rem){.barra{grid-template-columns:6rem 1fr auto}.herramientas input[type=search]{min-width:0;width:100%}}
</style>
</head>
<body>
<header>
    <div class="cab">
        <h1>Panel de zBooks</h1>
        <span class="meta">v{{ $version }} · generado el {{ $generatedAt->format('d/m/Y H:i') }}</span>
    </div>
    <nav role="tablist" aria-label="Secciones del panel">
        @foreach ($pestanas as $id => $nombre)
            <button role="tab" id="tab-{{ $id }}" aria-controls="p-{{ $id }}" aria-selected="false" data-tab="{{ $id }}">{{ $nombre }}</button>
        @endforeach
    </nav>
</header>

<main>
{{-- Resumen --}}
<section role="tabpanel" id="p-resumen" aria-labelledby="tab-resumen" hidden>
    <h2>Resumen</h2>
    <p class="intro">El proyecto de un vistazo. Cada tarjeta lleva a su pestaña.</p>
    <div class="rejilla">
        <div class="tarjeta"><h3>Versión</h3><div class="cifra">{{ $version }}</div><p class="pequeno">{{ count($appTables) }} tablas propias · {{ count($routes) }} rutas</p></div>
        <a class="tarjeta" href="#tests" style="text-decoration:none;color:inherit">
            <h3>Tests</h3>
            @if ($tests)
                <div class="fila">{!! $donut($numCriticos, $numTests) !!}<div><div class="cifra">{{ $numTests }}</div><div class="pequeno"><span style="color:var(--rojo);font-weight:700">{{ $numCriticos }} {{ $numCriticos === 1 ? 'crítico' : 'críticos' }}</span> · {{ number_format($tiempoTotal, 1, ',', '.') }} s</div>@if ($numFallos)<span class="chip rojo">{{ $numFallos }} fallan</span>@else<span class="chip verde">todos pasan</span>@endif</div></div>
            @else
                <p class="pequeno">Sin informe de tests: genera el panel con <code>make panel</code>.</p>
            @endif
        </a>
        <a class="tarjeta" href="#actions" style="text-decoration:none;color:inherit"><h3>Actions</h3><div class="cifra">{{ count($actions) }}</div>{!! $barras($porDominio) !!}</a>
        <div class="tarjeta">
            <h3>PRs y commits</h3>
            <div class="fila"><div><div class="cifra">{{ $pullRequests ?? '—' }}</div><div class="pequeno">PRs @if ($pullRequests === null)(GitHub no respondió)@endif</div></div><div><div class="cifra">{{ $git['commits'] ?? '—' }}</div><div class="pequeno">commits</div></div></div>
            @if ($git['weeks'])<div style="margin-top:8px">{!! $sparkline($git['weeks']) !!}<div class="pequeno">commits por semana, últimas {{ count($git['weeks']) }}</div></div>@endif
        </div>
        <a class="tarjeta" href="#calidad" style="text-decoration:none;color:inherit">
            <h3>PHP Insights</h3>
            @if ($insights)
                <div class="notas">@foreach ($notas as $cat => $nota)<div class="nota">{!! $gauge($nota) !!}<b>{{ rtrim(rtrim(number_format($nota, 1, ',', ''), '0'), ',') }}</b>{{ $nombresCategoria[$cat] }}</div>@endforeach</div>
            @else
                <p class="pequeno">Sin informe de PHP Insights.</p>
            @endif
        </a>
        <a class="tarjeta" href="#bd" style="text-decoration:none;color:inherit"><h3>Tablas</h3><div class="cifra">{{ count($appTables) }} <span class="pequeno">+ {{ count($frameworkTables) }} de Laravel y paquetes</span></div>{!! $barras(array_combine(array_column($appTables, 'name'), array_map(fn ($t) => count($t['columns']), $appTables)) ?: [], '#1e7a6e') !!}<p class="pequeno">columnas por tabla</p></a>
        <a class="tarjeta" href="#pantallas" style="text-decoration:none;color:inherit"><h3>Pantallas validadas</h3><div class="cifra">{{ $numPantallas }}</div>{!! $barras(array_map('count', $screens), '#b7791f') !!}</a>
        <a class="tarjeta" href="#contenedores" style="text-decoration:none;color:inherit"><h3>Contenedores</h3><div class="cifra">{{ count($services) }}</div><p class="pequeno">{{ implode(' · ', array_column($services, 'name')) }}</p></a>
    </div>
</section>

{{-- Tests --}}
<section role="tabpanel" id="p-tests" aria-labelledby="tab-tests" hidden>
    <h2>Tests</h2>
    <p class="intro">Agrupados por fichero, con su duración. En rojo, los críticos: los que llevan <code>->group('critico')</code> en el código.</p>
    @if ($tests)
        <div class="herramientas">
            <label class="pequeno" for="buscar-test">Buscar</label>
            <input type="search" id="buscar-test" placeholder="Nombre del test o fichero" data-filtro="#lista-tests">
            <label class="pequeno"><input type="checkbox" id="solo-criticos"> Solo críticos</label>
            <span class="pequeno">{{ $numTests }} tests · {{ count($tests) }} ficheros · {{ number_format($tiempoTotal, 2, ',', '.') }} s</span>
        </div>
        <div id="lista-tests">
            @foreach (collect($tests)->groupBy('folder') as $carpeta => $ficheros)
                <h3 style="margin:18px 0 8px">{{ $carpeta }}</h3>
                @foreach ($ficheros as $f)
                    @php $crit = collect($f['tests'])->where('critical', true)->sum('count'); @endphp
                    <details class="grupo filtrable" data-texto="{{ mb_strtolower($f['title'].' '.$f['file']) }}">
                        <summary>
                            <span class="titulo-grupo">{{ $f['title'] }}</span>
                            <span class="pequeno mono">{{ $f['file'] }}</span>
                            <span class="chip">{{ collect($f['tests'])->sum('count') }}</span>
                            @if ($crit)<span class="chip rojo">{{ $crit }} {{ $crit === 1 ? 'crítico' : 'críticos' }}</span>@endif
                            <span class="tiempo" title="{{ number_format($f['time'] * 1000, 0, ',', '.') }} ms"><span style="width:{{ max(2, 100 * $f['time'] / $tiempoMax) }}%"></span></span>
                            <span class="derecha">{{ number_format($f['time'] * 1000, 0, ',', '.') }} ms</span>
                        </summary>
                        <ul class="lista">
                            @foreach ($f['tests'] as $t)
                                <li @class(['filtrable-hijo', 'critico' => $t['critical'], 'fallo' => $t['failed']]) data-texto="{{ mb_strtolower($t['name']) }}" data-critico="{{ $t['critical'] ? 1 : 0 }}">
                                    <span class="nombre">{{ $t['name'] }}</span>
                                    @if ($t['count'] > 1)<span class="chip">×{{ $t['count'] }}</span>@endif
                                    @if ($t['failed'])<span class="chip rojo">falla</span>@endif
                                    <span class="derecha">{{ number_format($t['time'] * 1000, 1, ',', '.') }} ms</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            @endforeach
        </div>
    @else
        <p class="vacio">No hay informe de tests. Genera el panel con <code>make panel</code>, que ejecuta los tests antes.</p>
    @endif
</section>

{{-- Base de datos --}}
<section role="tabpanel" id="p-bd" aria-labelledby="tab-bd" hidden>
    <h2>Base de datos</h2>
    <p class="intro">El esquema real de PostgreSQL, leído de <code>pg_catalog</code>. Compara el diagrama con el <a href="{{ $raiz }}docs/diagramas/06-er.md">diagrama 06</a>, que es el diseño.</p>
    <div class="diagrama"><pre class="mermaid">{{ $er }}</pre></div>
    <div class="dos">
        @foreach ([['Tablas de zBooks', $appTables, true], ['Laravel y paquetes', $frameworkTables, false]] as [$titulo, $lista, $abiertas])
            <div>
                <h3>{{ $titulo }} <span class="chip">{{ count($lista) }}</span></h3>
                @foreach ($lista as $t)
                    <details class="grupo" @if ($abiertas) open @endif>
                        <summary><span class="titulo-grupo mono">{{ $t['name'] }}</span><span class="chip">{{ count($t['columns']) }} columnas</span><span class="derecha">{{ $t['rows'] }} filas</span></summary>
                        <div style="padding:0 12px 12px;overflow-x:auto">
                            <table>
                                <thead><tr><th>Columna</th><th>Tipo</th><th>Nula</th><th>Por defecto</th></tr></thead>
                                <tbody>
                                @foreach ($t['columns'] as $c)
                                    <tr><td class="mono">{{ $c['name'] }}</td><td class="mono">{{ $c['type'] }}</td><td>{{ $c['nullable'] ? 'sí' : '' }}</td><td class="mono pequeno">{{ $c['default'] }}</td></tr>
                                @endforeach
                                </tbody>
                            </table>
                            @if ($t['constraints'])
                                <p class="pequeno" style="margin:10px 0 4px"><b>Restricciones</b></p>
                                @foreach ($t['constraints'] as $c)
                                    <div class="pequeno"><span @class(['chip', 'morado' => $c['kind'] === 'FK', 'rojo' => $c['kind'] === 'CHECK', 'verde' => in_array($c['kind'], ['PK', 'UNIQUE'])])>{{ $c['kind'] }}</span> <code>{{ $c['definition'] }}</code></div>
                                @endforeach
                            @endif
                            @if ($t['indexes'])
                                <p class="pequeno" style="margin:10px 0 4px"><b>Índices</b></p>
                                @foreach ($t['indexes'] as $i)
                                    <div class="pequeno"><code>{{ \Illuminate\Support\Str::after($i['definition'], 'USING ') }}</code> <span class="mono">{{ $i['name'] }}</span></div>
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
<section role="tabpanel" id="p-datos" aria-labelledby="tab-datos" hidden>
    <h2>Datos</h2>
    <p class="intro">Filas por tabla en la base de datos de desarrollo. Se llenará con la demo de Barcelona (#34).</p>
    @if ($filasMax === 0)
        <p class="vacio">Todas las tablas están vacías.</p>
    @endif
    <div class="dos">
        <div class="tarjeta"><h3>Tablas de zBooks</h3>{!! $barras(array_combine(array_column($appTables, 'name'), array_column($appTables, 'rows')) ?: []) !!}</div>
        <div class="tarjeta"><h3>Laravel y paquetes</h3>{!! $barras(array_combine(array_column($frameworkTables, 'name'), array_column($frameworkTables, 'rows')) ?: [], '#4a5563') !!}</div>
    </div>
</section>

{{-- Actions --}}
<section role="tabpanel" id="p-actions" aria-labelledby="tab-actions" hidden>
    <h2>Actions</h2>
    <p class="intro">La lógica de negocio de <code>app/Actions</code>: qué hace cada una (su comentario), sus reglas de validación y qué ficheros la usan.</p>
    <div class="dos">
        @foreach ($actions as $a)
            <article class="tarjeta">
                <div class="pequeno">{{ $a['domain'] }}</div>
                <h3 style="font-size:18px;color:var(--tinta);margin:0 0 6px">{{ $a['class'] }}</h3>
                <p style="margin:0 0 10px">{{ $a['summary'] ?: 'Sin comentario.' }}</p>
                <p class="pequeno" style="margin:0 0 8px">@foreach ($a['methods'] as $m)<span class="chip morado mono">{{ $m }}()</span> @endforeach</p>
                @if ($a['rules'])
                    <table><thead><tr><th>Campo</th><th>Reglas</th></tr></thead><tbody>
                        @foreach ($a['rules'] as $campo => $reglas)<tr><td class="mono">{{ $campo }}</td><td class="mono pequeno">{{ implode(' · ', $reglas) }}</td></tr>@endforeach
                    </tbody></table>
                @endif
                <p class="pequeno" style="margin:10px 0 0"><b>La usan:</b> @forelse ($a['usedBy'] as $u)<code>{{ $u }}</code>@if (! $loop->last), @endif @empty nadie (todavía) @endforelse</p>
            </article>
        @endforeach
    </div>
</section>

{{-- Rutas --}}
<section role="tabpanel" id="p-rutas" aria-labelledby="tab-rutas" hidden>
    <h2>Rutas</h2>
    <p class="intro">Todas las rutas registradas, con su middleware. Las de zBooks primero.</p>
    <div class="herramientas">
        <label class="pequeno" for="buscar-ruta">Buscar</label>
        <input type="search" id="buscar-ruta" placeholder="URL, nombre o controlador" data-filtro="#tabla-rutas">
        <span class="pequeno">{{ count($routes) }} rutas · {{ count(array_filter($routes, fn ($r) => $r['auth'])) }} piden sesión</span>
    </div>
    <div class="caja">
        <table id="tabla-rutas">
            <thead><tr><th>Método</th><th>URL</th><th>Nombre</th><th>La atiende</th><th>Sesión</th><th>Verificado</th><th>Middleware</th><th>Origen</th></tr></thead>
            <tbody>
            @foreach ($routes as $r)
                <tr class="filtrable" data-texto="{{ mb_strtolower($r['uri'].' '.$r['name'].' '.$r['action'].' '.$r['source']) }}">
                    <td>@foreach ($r['methods'] as $m)<span class="metodo {{ $m }}">{{ $m }}</span> @endforeach</td>
                    <td class="mono">{{ $r['uri'] }}</td>
                    <td class="mono pequeno">{{ $r['name'] }}</td>
                    <td class="mono pequeno">{{ $r['action'] }}</td>
                    <td>@if ($r['auth'])<span class="chip morado">sesión</span>@endif</td>
                    <td>@if ($r['verified'])<span class="chip verde">verificado</span>@endif</td>
                    <td class="mono pequeno">{{ implode(', ', $r['middleware']) }}</td>
                    <td class="pequeno">{{ $r['source'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Calidad --}}
<section role="tabpanel" id="p-calidad" aria-labelledby="tab-calidad" hidden>
    <h2>Calidad</h2>
    <p class="intro">PHP Insights: las cuatro notas (la CI exige 90 en cada una) y los avisos, agrupados.</p>
    @if ($insights)
        <div class="rejilla" style="margin-bottom:20px">
            @foreach ($notas as $cat => $nota)
                <div class="tarjeta" style="text-align:center"><h3>{{ $nombresCategoria[$cat] }}</h3>{!! $gauge($nota) !!}<div class="cifra">{{ rtrim(rtrim(number_format($nota, 1, ',', ''), '0'), ',') }}</div></div>
            @endforeach
        </div>
        @foreach (InsightsReport::CATEGORIES as $cat)
            @php
                $grupos = $insights['groups'][$cat] ?? [];
                $n = array_sum(array_map('count', $grupos));
            @endphp
            <h3>{{ $nombresCategoria[$cat] }} <span @class(['chip', 'verde' => ! $grupos, 'rojo' => (bool) $grupos])>{{ $n }} {{ $n === 1 ? 'aviso' : 'avisos' }}</span></h3>
            @foreach ($grupos as $titulo => $donde)
                <details class="grupo"><summary><span class="titulo-grupo">{{ $titulo }}</span><span class="chip">{{ count($donde) }}</span></summary>
                    <ul class="lista">@foreach ($donde as $d)<li class="mono pequeno">{{ $d }}</li>@endforeach</ul>
                </details>
            @endforeach
        @endforeach
    @else
        <p class="vacio">No hay informe de PHP Insights. Genera el panel con <code>make panel</code>.</p>
    @endif
</section>

{{-- Pantallas validadas --}}
<section role="tabpanel" id="p-pantallas" aria-labelledby="tab-pantallas" hidden>
    <h2>Pantallas validadas</h2>
    <p class="intro">Las maquetas aprobadas de <code>docs/diseno</code>, por versión. Cada captura abre a tamaño real; el enlace HTML, la maqueta estática.</p>
    @forelse ($screens as $v => $lista)
        <h3 style="margin:20px 0 10px">{{ $v }} <span class="chip">{{ count($lista) }}</span></h3>
        <div class="pantallas">
            @foreach ($lista as $p)
                <article class="pantalla">
                    <h4>{{ \Illuminate\Support\Str::of($p['screen'])->replace('-', ' ')->ucfirst() }}</h4>
                    <div class="capturas">
                        @foreach (['movil' => '28%', 'escritorio' => '72%'] as $disp => $ancho)
                            @if ($p[$disp])
                                <a href="{{ $raiz.$p[$disp] }}" style="flex:0 0 {{ $p['movil'] && $p['escritorio'] ? $ancho : '100%' }}" title="{{ $disp === 'movil' ? 'Móvil' : 'Escritorio' }}"><img src="{{ $raiz.$p[$disp] }}" alt="{{ $p['screen'] }} en {{ $disp === 'movil' ? 'móvil' : 'escritorio' }}" loading="lazy"></a>
                            @endif
                        @endforeach
                        @foreach ($p['otras'] as $o)
                            <a href="{{ $raiz.$o }}" style="flex:1"><img src="{{ $raiz.$o }}" alt="{{ $p['screen'] }}" loading="lazy"></a>
                        @endforeach
                    </div>
                    <p class="pequeno" style="margin:8px 0 0">
                        @foreach (array_filter([$p['movil'], $p['escritorio'], ...$p['otras']]) as $png)
                            @php $html = str_replace(['/capturas/', '.png'], ['/html/', '.html'], $png); @endphp
                            @if (is_file(base_path($html)))<a href="{{ $raiz.$html }}">HTML {{ str_contains($png, 'movil-') ? 'móvil' : (str_contains($png, 'escritorio-') ? 'escritorio' : '') }}</a> @endif
                        @endforeach
                    </p>
                </article>
            @endforeach
        </div>
    @empty
        <p class="vacio">No hay capturas en <code>docs/diseno</code>.</p>
    @endforelse
</section>

{{-- Contenedores --}}
<section role="tabpanel" id="p-contenedores" aria-labelledby="tab-contenedores" hidden>
    <h2>Contenedores</h2>
    <p class="intro">Los servicios de <code>docker-compose.yml</code> y cómo se conectan: las flechas son <code>depends_on</code> y los puertos que se abren al navegador.</p>
    <div class="diagrama"><pre class="mermaid">{{ $servicesDiagram }}</pre></div>
    <div class="rejilla">
        @foreach ($services as $s)
            <div class="tarjeta">
                <h3 style="font-size:18px;color:var(--tinta)" class="mono">{{ $s['name'] }}</h3>
                <p style="margin:0 0 8px">{{ $s['role'] ?: '—' }}</p>
                <p class="pequeno mono" style="margin:0">{{ $s['image'] ?: 'imagen propia (docker/php)' }}</p>
                @if ($s['ports'])<p class="pequeno" style="margin:6px 0 0">Puertos: @foreach ($s['ports'] as $p)<span class="chip morado">{{ $p }}</span> @endforeach</p>@endif
                @if ($s['depends'])<p class="pequeno" style="margin:6px 0 0">Depende de: {{ implode(', ', $s['depends']) }}</p>@endif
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
    function mostrar(id) {
        if (!document.getElementById('p-' + id)) { id = 'resumen'; }
        tabs.forEach(function (t) {
            var activa = t.dataset.tab === id;
            t.setAttribute('aria-selected', activa);
            t.tabIndex = activa ? 0 : -1;
            document.getElementById('p-' + t.dataset.tab).hidden = !activa;
        });
        // Mermaid no sabe medir lo que está oculto: se dibuja al abrir la pestaña
        if (window.mermaid && !dibujados[id]) {
            dibujados[id] = true;
            var nodos = document.querySelectorAll('#p-' + id + ' pre.mermaid');
            if (nodos.length) { window.mermaid.run({ nodes: nodos }); }
        }
    }
    if (window.mermaid) { window.mermaid.initialize({ startOnLoad: false, theme: 'neutral', securityLevel: 'strict', er: { useMaxWidth: false } }); }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { history.replaceState(null, '', '#' + t.dataset.tab); mostrar(t.dataset.tab); });
        t.addEventListener('keydown', function (e) {
            var paso = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
            if (paso) { var sig = tabs[(i + paso + tabs.length) % tabs.length]; sig.focus(); sig.click(); }
        });
    });
    window.addEventListener('hashchange', function () { mostrar(location.hash.slice(1)); });
    mostrar(location.hash.slice(1) || 'resumen');

    // Buscadores y «solo críticos»
    function filtrar() {
        document.querySelectorAll('[data-filtro]').forEach(function (input) {
            var q = input.value.trim().toLowerCase();
            var raiz = document.querySelector(input.dataset.filtro);
            var soloCriticos = raiz.id === 'lista-tests' && document.getElementById('solo-criticos') && document.getElementById('solo-criticos').checked;
            raiz.querySelectorAll('.filtrable').forEach(function (el) {
                var hijos = el.querySelectorAll('.filtrable-hijo');
                if (!hijos.length) { el.hidden = q && el.dataset.texto.indexOf(q) === -1; return; }
                var visibles = 0, enGrupo = el.dataset.texto.indexOf(q) !== -1;
                hijos.forEach(function (h) {
                    var ok = (!q || enGrupo || h.dataset.texto.indexOf(q) !== -1) && (!soloCriticos || h.dataset.critico === '1');
                    h.hidden = !ok; if (ok) { visibles++; }
                });
                el.hidden = visibles === 0;
                if (q || soloCriticos) { el.open = visibles > 0; }
            });
        });
    }
    document.querySelectorAll('[data-filtro]').forEach(function (i) { i.addEventListener('input', filtrar); });
    var sc = document.getElementById('solo-criticos');
    if (sc) { sc.addEventListener('change', filtrar); }
})();
</script>
</body>
</html>
