<?php

namespace App\Http\Controllers;

use App\Services\GraphAnalyzer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GraphController extends Controller
{
    public function __construct(private readonly GraphAnalyzer $analyzer)
    {
    }

    public function index(Request $request): View
    {
        $mode = $request->query('mode', $request->session()->get('graph_mode', 'properties'));
        $mode = in_array($mode, ['properties', 'manual'], true) ? $mode : 'properties';
        $request->session()->put('graph_mode', $mode);

        $graph = $request->session()->get('graph');
        // Si en sesión quedó un grafo con la estructura antigua, se descarta.
        if (is_array($graph) && !isset($graph['matching'])) {
            $request->session()->forget('graph');
            $graph = null;
        }

        return view('graphs.index', [
            'graph' => $graph,
            'mode' => $mode,
            'properties' => GraphAnalyzer::PROPERTIES,
            'selectedProperties' => $request->session()->get('selected_properties', []),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'properties' => ['required', 'array', 'size:3'],
            'properties.*' => ['string', 'distinct', Rule::in(array_keys(GraphAnalyzer::PROPERTIES))],
        ]);

        $graph = $this->analyzer->generateFromProperties($validated['properties']);
        $request->session()->put([
            'graph' => $graph,
            'graph_mode' => 'properties',
            'selected_properties' => $validated['properties'],
        ]);

        return Redirect::route('graphs.index')->with('notice', $graph['generatedNote']);
    }

    public function createManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vertices' => ['required', 'integer', 'min:2', 'max:12'],
        ]);

        $vertices = (int) $validated['vertices'];
        $request->session()->put([
            'graph' => $this->analyzer->analyze('manual', $vertices, []),
            'graph_mode' => 'manual',
            'selected_properties' => [],
        ]);

        return Redirect::route('graphs.index', ['mode' => 'manual'])
            ->with('notice', "Grafo manual creado con {$vertices} nodos.");
    }

    public function addEdge(Request $request): RedirectResponse
    {
        $graph = $request->session()->get('graph');
        if (!is_array($graph) || ($graph['kind'] ?? null) !== 'manual') {
            return $this->backToManual()->with('error', 'Primero debes crear un grafo manual.');
        }

        $validated = $request->validate([
            'source' => ['required', 'integer'],
            'target' => ['required', 'integer'],
        ]);

        $source = (int) $validated['source'];
        $target = (int) $validated['target'];
        $vertices = (int) $graph['vertices'];

        if ($source === $target) {
            return $this->backToManual()->with('error', 'Un nodo no puede emparejarse consigo mismo.');
        }
        if ($source < 0 || $source >= $vertices || $target < 0 || $target >= $vertices) {
            return $this->backToManual()->with('error', 'Los nodos seleccionados no pertenecen al grafo.');
        }

        $edges = $this->plainEdges($graph);
        $key = $this->analyzer->edgeKey($source, $target);
        foreach ($edges as $edge) {
            if ($this->analyzer->edgeKey($edge['source'], $edge['target']) === $key) {
                return $this->backToManual()->with('error', 'Esa pareja ya existe en el grafo.');
            }
        }

        $edges[] = ['source' => $source, 'target' => $target];
        $request->session()->put('graph', $this->analyzer->analyze('manual', $vertices, $edges));

        return $this->backToManual()
            ->with('notice', 'Arista añadida: nodo '.($source + 1).' con nodo '.($target + 1).'.');
    }

    public function removeEdge(Request $request): RedirectResponse
    {
        $graph = $request->session()->get('graph');
        if (!is_array($graph) || ($graph['kind'] ?? null) !== 'manual') {
            return $this->backToManual();
        }

        $validated = $request->validate([
            'source' => ['required', 'integer'],
            'target' => ['required', 'integer'],
        ]);
        $key = $this->analyzer->edgeKey((int) $validated['source'], (int) $validated['target']);

        $edges = array_values(array_filter(
            $this->plainEdges($graph),
            fn (array $edge): bool => $this->analyzer->edgeKey($edge['source'], $edge['target']) !== $key,
        ));

        $request->session()->put('graph', $this->analyzer->analyze('manual', (int) $graph['vertices'], $edges));

        return $this->backToManual()->with(
            'notice',
            'Arista '.($validated['source'] + 1).' — '.($validated['target'] + 1).' eliminada.',
        );
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget(['graph', 'selected_properties']);

        return Redirect::route('graphs.index')->with('notice', 'El espacio de trabajo fue restablecido.');
    }

    private function plainEdges(array $graph): array
    {
        return array_map(
            fn (array $e): array => ['source' => $e['source'], 'target' => $e['target']],
            $graph['edges'] ?? [],
        );
    }

    private function backToManual(): RedirectResponse
    {
        return Redirect::route('graphs.index', ['mode' => 'manual']);
    }
}