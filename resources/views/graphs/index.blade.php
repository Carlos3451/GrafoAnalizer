@extends('layouts.app')

@section('content')
<style>
    .graph-edge.is-matched { stroke: #0f766e; stroke-width: 5; }
    .graph-node.is-covered { stroke: #0f766e; stroke-width: 4; }
    .matching-toggle { display: flex; gap: .5rem; }
    .matching-toggle .btn.active { background: #0f766e; border-color: #0f766e; color: #fff; }
    .matching-pairs { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .5rem; }
    .matching-pair { display: inline-flex; align-items: center; gap: .35rem; padding: .25rem .6rem; border: 1px solid #0f766e; border-radius: 999px; background: #e6f4f1; }
</style>
<main class="app-shell">
    <div class="container page-wrap">
        <header class="topbar">
            <a class="brand-mark" href="{{ route('graphs.index') }}">
                <span><span class="brand-name">Analizador de Grafos</span></span>
            </a>
        </header>

        <section class="hero row align-items-end g-5">
            <div class="col-lg-7">
                <span class="eyebrow">ANÁLISIS DE ESTRUCTURAS DISCRETAS</span>
            </div>
        </section>

        @if (session('notice'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('notice') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Revisa los datos:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="workspace-grid row g-4" id="configuracion">
            <div class="col-lg-4">
                <div class="panel panel-pad h-100">
                    <div class="panel-heading">
                        <div>
                            <h2 class="panel-title">Define el experimento</h2>
                            <p class="panel-subtitle">Elige una forma de construir tu grafo.</p>
                        </div>
                    </div>

                    <div class="mode-switch">
                        <a class="mode-button {{ $mode === 'properties' ? 'is-active' : '' }}" href="{{ route('graphs.index', ['mode' => 'properties']) }}">Por propiedades</a>
                        <a class="mode-button {{ $mode === 'manual' ? 'is-active' : '' }}" href="{{ route('graphs.index', ['mode' => 'manual']) }}">Manual</a>
                    </div>

                    @if ($mode === 'properties')
                        <form action="{{ route('graphs.generate') }}" method="POST" id="properties-form">
                            @csrf
                            <div class="property-list">
                                @foreach ($properties as $key => $property)
                                    <label class="property-card">
                                        <input class="form-check-input property-check" type="checkbox" name="properties[]" value="{{ $key }}" {{ in_array($key, old('properties', $selectedProperties), true) ? 'checked' : '' }}>
                                        <span>
                                            <span class="property-name">{{ $property['name'] }}</span>
                                            <span class="property-description">{{ $property['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="selection-foot">
                                <span class="selection-hint"><strong id="selected-count">{{ count(old('properties', $selectedProperties)) }}</strong> de 3 seleccionadas</span>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-secondary btn-sm" type="submit" formaction="{{ route('graphs.reset') }}">Restablecer</button>
                                    <button class="btn btn-primary btn-sm" type="submit" id="generate-button" disabled>Generar grafo</button>
                                </div>
                            </div>
                        </form>
                    @else
                        <form action="{{ route('graphs.manual.create') }}" method="POST">
                            @csrf
                            <label class="field-label" for="vertices">Número de nodos</label>
                            <div class="input-group mt-2">
                                <input class="form-control" id="vertices" name="vertices" type="number" min="2" max="12" value="{{ old('vertices', $graph['vertices'] ?? 6) }}">
                                <button class="btn btn-primary" type="submit">Crear grafo</button>
                            </div>
                        </form>

                        @if ($graph && $graph['kind'] === 'manual')
                            <hr>
                            <p class="manual-help">Selecciona dos nodos y crea una arista entre ellos.</p>
                            <form action="{{ route('graphs.edge.add') }}" method="POST">
                                @csrf
                                <div class="row g-2 align-items-end">
                                    <div class="col-5">
                                        <label class="field-label" for="source">Nodo A</label>
                                        <select class="form-select form-select-sm" id="source" name="source">
                                            @for ($node = 0; $node < $graph['vertices']; $node++)
                                                <option value="{{ $node }}">Nodo {{ $node + 1 }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    <div class="col-2 text-center pair-symbol">+</div>
                                    <div class="col-5">
                                        <label class="field-label" for="target">Nodo B</label>
                                        <select class="form-select form-select-sm" id="target" name="target">
                                            @for ($node = 0; $node < $graph['vertices']; $node++)
                                                <option value="{{ $node }}" {{ $node === 1 ? 'selected' : '' }}>Nodo {{ $node + 1 }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                                <button class="btn btn-primary w-100 mt-3" type="submit">Añadir arista</button>
                            </form>
                            <div class="pair-list-heading"><span>Aristas</span><strong>{{ $graph['edgeCount'] }}</strong></div>
                            @forelse ($graph['edges'] as $edge)
                                <div class="pair-item">
                                    <span><span class="pair-node-dot">{{ $edge['source'] + 1 }}</span> — <span class="pair-node-dot">{{ $edge['target'] + 1 }}</span></span>
                                    <form action="{{ route('graphs.edge.remove') }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="source" value="{{ $edge['source'] }}">
                                        <input type="hidden" name="target" value="{{ $edge['target'] }}">
                                        <button class="btn btn-sm btn-link text-danger p-0" type="submit" aria-label="Eliminar arista">Eliminar</button>
                                    </form>
                                </div>
                            @empty
                                <p class="empty-pairs">Aún no hay aristas. Añade algunas para calcular los emparejamientos.</p>
                            @endforelse
                        @else
                            <p class="manual-empty">Define cuántos nodos tendrá el grafo y pulsa «Crear grafo» para empezar.</p>
                        @endif
                    @endif

                    <details class="guide">
                        <summary>Guía rápida de lectura</summary>
                        <div class="guide-copy">
                            <p><strong>Emparejamiento:</strong> conjunto de aristas que no comparten ningún vértice.</p>
                            <p><strong>Máximo:</strong> tiene el mayor número posible de aristas.</p>
                            <p><strong>Maximal:</strong> no se le puede añadir ninguna arista sin que deje de ser emparejamiento (todo máximo es maximal, pero no al revés).</p>
                            <p><strong>Perfecto:</strong> cubre todos los vértices (cada nodo tiene pareja).</p>
                        </div>
                    </details>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="panel canvas-panel">
                    <div class="canvas-header">
                        <span class="canvas-header-label">Visualización del grafo{{ $graph && $graph['name'] ? ' — '.$graph['name'] : '' }}</span>
                        <span class="canvas-status">{{ $graph ? $graph['edgeCount'].' aristas' : 'en espera' }}</span>
                    </div>
                    @if ($graph)
                        <div class="matching-toggle px-3 pt-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-matching-mode="maximum">Ver emparejamiento máximo</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-matching-mode="maximal">Ver emparejamiento maximal</button>
                        </div>
                    @endif
                    <div class="graph-stage">
                        @if ($graph)
                            <svg class="graph-svg" viewBox="0 0 520 360" role="img" aria-label="Grafo con {{ $graph['vertices'] }} vértices y {{ $graph['edgeCount'] }} aristas">
                                <title>Visualización del grafo</title>
                                @foreach ($graph['edges'] as $edge)
                                    @php
                                        $sourcePoint = $graph['points'][$edge['source']];
                                        $targetPoint = $graph['points'][$edge['target']];
                                    @endphp
                                    <line class="graph-edge"
                                          data-source="{{ $edge['source'] }}" data-target="{{ $edge['target'] }}"
                                          data-maximum="{{ (int) $edge['maximum'] }}" data-maximal="{{ (int) $edge['maximal'] }}"
                                          x1="{{ $sourcePoint['x'] }}" y1="{{ $sourcePoint['y'] }}" x2="{{ $targetPoint['x'] }}" y2="{{ $targetPoint['y'] }}"></line>
                                @endforeach
                                @foreach ($graph['points'] as $point)
                                    <circle class="graph-node" data-node="{{ $point['id'] }}" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="17"></circle>
                                    <text class="graph-node-label" x="{{ $point['x'] }}" y="{{ $point['y'] }}">{{ $point['id'] + 1 }}</text>
                                @endforeach
                                @if ($graph['layout'] === 'bipartite')
                                    <text class="graph-center-label" x="145" y="333">Parte A</text>
                                    <text class="graph-center-label" x="375" y="333">Parte B</text>
                                @endif
                            </svg>
                        @else
                            <div class="empty-graph"><div class="empty-graph-icon">G</div><h3>El lienzo está en blanco</h3><p>Escoge tres propiedades o crea un grafo manual para comenzar.</p></div>
                        @endif
                    </div>
                    <div class="graph-caption"><span><i class="legend-node"></i>Vértice</span><span><i class="legend-line"></i>Arista</span><span>Verde: arista del emparejamiento</span></div>
                </div>

                @if ($graph)
                    @php $m = $graph['matching']; @endphp
                    <div class="result-grid row g-4 mt-0">
                        <article class="panel analysis-panel col-lg-8">
                            <div class="analysis-topline">Lectura estructural</div>
                            <h2 class="analysis-title">Resultado: <span class="accent">{{ $graph['classification'] }}</span></h2>
                            <p class="analysis-copy">{{ $graph['explanation'] }}</p>
                            <div class="classification-row">
                                <span class="classification-pill">Máximo: {{ $m['maximum']['size'] }} {{ $m['maximum']['size'] === 1 ? 'arista' : 'aristas' }}</span>
                                <span class="classification-pill {{ $m['maximal']['isMaximum'] ? '' : 'is-muted' }}">Maximal: {{ $m['maximal']['size'] }} {{ $m['maximal']['size'] === 1 ? 'arista' : 'aristas' }}</span>
                                <span class="classification-pill {{ $graph['perfect'] ? '' : 'is-muted' }}">{{ $graph['perfect'] ? 'Perfecto' : 'No perfecto' }}</span>
                            </div>
                        </article>
                        <aside class="panel metrics-panel col-lg-4">
                            <h3 class="metrics-title">Medidas del grafo</h3>
                            <div class="metrics-list">
                                <div class="metric"><span class="metric-label">vértices</span><span class="metric-value">{{ $graph['vertices'] }}</span></div>
                                <div class="metric"><span class="metric-label">aristas</span><span class="metric-value">{{ $graph['edgeCount'] }}</span></div>
                                <div class="metric"><span class="metric-label">grado medio</span><span class="metric-value">{{ number_format($graph['averageDegree'], 2, ',', '.') }}</span></div>
                                <div class="metric"><span class="metric-label">densidad</span><span class="metric-value">{{ number_format($graph['density'] * 100, 2, ',', '.') }}%</span></div>
                            </div>
                        </aside>
                    </div>

                    <section class="panel checks-panel">
                        <div class="checks-heading"><h3>Emparejamiento de los nodos</h3><span>pareja = arista sin vértices repetidos</span></div>
                        <p class="mb-1"><strong>Máximo</strong> ({{ $m['maximum']['size'] }}):</p>
                        <div class="matching-pairs">
                            @forelse ($m['maximum']['pairs'] as [$a, $b])
                                <span class="matching-pair"><span class="pair-node-dot">{{ $a + 1 }}</span>—<span class="pair-node-dot">{{ $b + 1 }}</span></span>
                            @empty
                                <span class="empty-pairs">Sin aristas: no hay emparejamiento posible.</span>
                            @endforelse
                        </div>
                        @if (count($m['unmatched']))
                            <p class="mt-2 mb-0 text-muted">Sin pareja: {{ implode(', ', array_map(fn ($v) => 'nodo '.($v + 1), $m['unmatched'])) }}.</p>
                        @endif
                        <p class="mt-3 mb-1"><strong>Maximal</strong> ({{ $m['maximal']['size'] }}){{ $m['maximal']['isMaximum'] ? ' — coincide con el máximo' : ' — no es máximo' }}:</p>
                        <div class="matching-pairs">
                            @forelse ($m['maximal']['pairs'] as [$a, $b])
                                <span class="matching-pair"><span class="pair-node-dot">{{ $a + 1 }}</span>—<span class="pair-node-dot">{{ $b + 1 }}</span></span>
                            @empty
                                <span class="empty-pairs">Sin aristas.</span>
                            @endforelse
                        </div>
                    </section>

                    <section class="panel checks-panel">
                        <div class="checks-heading"><h3>Propiedades comprobadas</h3><span>calculadas sobre las aristas reales</span></div>
                        <div class="checks-list">
                            @foreach ($properties as $key => $property)
                                <div class="check-result {{ $graph['properties'][$key] ? 'is-true' : '' }}">
                                    <span>{{ $graph['properties'][$key] ? 'Sí' : 'No' }}</span>{{ $property['name'] }}
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="panel edge-list-panel">
                        <div class="checks-heading"><h3>Lista de aristas</h3><span>{{ $graph['edgeCount'] }} aristas</span></div>
                        @if ($graph['edges'])
                            <div class="edge-list">
                                @foreach ($graph['edges'] as $index => $edge)
                                    <div class="edge-list-item"><span class="edge-index">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="pair-node-dot">{{ $edge['source'] + 1 }}</span><span>—</span><span class="pair-node-dot">{{ $edge['target'] + 1 }}</span><span class="edge-list-label">Nodo {{ $edge['source'] + 1 }} con nodo {{ $edge['target'] + 1 }}{{ $edge['maximum'] ? ' · en el máximo' : '' }}</span></div>
                                @endforeach
                            </div>
                        @else
                            <p class="empty-pairs">Este grafo todavía no tiene aristas.</p>
                        @endif
                    </section>
                @endif
            </div>
        </section>

        <footer class="footer"><span>Analizador de Grafos</span></footer>
    </div>
</main>
<script>
    const checks = [...document.querySelectorAll('.property-check')];
    const count = document.querySelector('#selected-count');
    const button = document.querySelector('#generate-button');
    const updateProperties = () => {
        const selected = checks.filter((check) => check.checked);
        checks.forEach((check) => { check.disabled = selected.length >= 3 && !check.checked; });
        if (count) count.textContent = selected.length;
        if (button) button.disabled = selected.length !== 3;
    };
    checks.forEach((check) => check.addEventListener('change', updateProperties));
    updateProperties();

    // Resaltar el emparejamiento máximo / maximal sobre el grafo
    const lines = [...document.querySelectorAll('.graph-edge')];
    const nodes = [...document.querySelectorAll('.graph-node')];
    const showMatching = (mode) => {
        const covered = new Set();
        lines.forEach((line) => {
            const on = line.dataset[mode] === '1';
            line.classList.toggle('is-matched', on);
            if (on) { covered.add(line.dataset.source); covered.add(line.dataset.target); }
        });
        nodes.forEach((node) => node.classList.toggle('is-covered', covered.has(node.dataset.node)));
        document.querySelectorAll('[data-matching-mode]').forEach((b) => b.classList.toggle('active', b.dataset.matchingMode === mode));
    };
    document.querySelectorAll('[data-matching-mode]').forEach((b) => b.addEventListener('click', () => showMatching(b.dataset.matchingMode)));
    if (lines.length) showMatching('maximum');
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endsection