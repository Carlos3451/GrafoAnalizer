<?php

namespace App\Services;

/**
 * Analiza un grafo REAL (lista de aristas) y calcula:
 *  - propiedades (conexo, simple, bipartito, regular, completo, planar)
 *  - emparejamientos: máximo, maximal y perfecto
 * También genera un grafo que cumple las 3 propiedades elegidas.
 *
 * Nada está "hardcodeado": todo se calcula a partir de las aristas.
 */
class GraphAnalyzer
{
    public const PROPERTIES = [
        'connected' => ['name' => 'Conexo', 'description' => 'Existe un camino entre cada par de vértices.'],
        'simple' => ['name' => 'Simple', 'description' => 'Sin lazos ni aristas paralelas.'],
        'bipartite' => ['name' => 'Bipartito', 'description' => 'Sus vértices se dividen en dos partes.'],
        'regular' => ['name' => 'Regular', 'description' => 'Todos sus vértices tienen el mismo grado.'],
        'complete' => ['name' => 'Completo', 'description' => 'Cada par de vértices está unido.'],
        'planar' => ['name' => 'Planar', 'description' => 'Puede dibujarse sin cruces de aristas.'],
    ];

    /* ------------------------------------------------------------------ */
    /*  GENERACIÓN POR PROPIEDADES                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Elige al azar, entre una biblioteca de grafos, uno que cumpla TODAS
     * las propiedades seleccionadas. Las propiedades se verifican sobre el
     * grafo (no se asumen), así que el resultado siempre es coherente.
     */
    public function generateFromProperties(array $selection): array
    {
        $library = $this->library();
        shuffle($library);

        foreach ($library as $candidate) {
            $analysis = $this->analyze(
                'generated',
                $candidate['n'],
                $candidate['edges'],
                $candidate['layout'],
                $candidate['name'],
            );

            $ok = true;
            foreach ($selection as $key) {
                if (!($analysis['properties'][$key] ?? false)) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                $analysis['selectedProperties'] = $selection;
                $analysis['generatedNote'] = "Se generó {$candidate['name']}: cumple las propiedades elegidas (".
                    implode(', ', array_map(fn ($k) => self::PROPERTIES[$k]['name'], $selection)).').';

                return $analysis;
            }
        }

        // K2 cumple las 6 propiedades, así que en la práctica nunca se llega aquí.
        $analysis = $this->analyze('generated', 2, [['source' => 0, 'target' => 1]], 'circle', 'K₂');
        $analysis['selectedProperties'] = $selection;
        $analysis['generatedNote'] = 'Se generó K₂.';

        return $analysis;
    }

    private function library(): array
    {
        $item = fn (string $name, int $n, array $edges, string $layout = 'circle') => compact('name', 'n', 'edges', 'layout');

        $cube = [];
        for ($a = 0; $a < 8; $a++) {
            for ($bit = 0; $bit < 3; $bit++) {
                $b = $a ^ (1 << $bit);
                if ($a < $b) {
                    $cube[] = ['source' => $a, 'target' => $b];
                }
            }
        }

        $petersen = [];
        for ($i = 0; $i < 5; $i++) {
            $petersen[] = ['source' => $i, 'target' => ($i + 1) % 5];
            $petersen[] = ['source' => $i, 'target' => $i + 5];
            $petersen[] = ['source' => 5 + $i, 'target' => 5 + (($i + 2) % 5)];
        }

        $wheel = $this->cycleEdges(5, 1);
        for ($i = 1; $i <= 5; $i++) {
            $wheel[] = ['source' => 0, 'target' => $i];
        }

        $star = [];
        for ($i = 1; $i <= 5; $i++) {
            $star[] = ['source' => 0, 'target' => $i];
        }

        return [
            $item('K₂', 2, $this->completeEdges(2)),
            $item('K₄', 4, $this->completeEdges(4)),
            $item('K₅', 5, $this->completeEdges(5)),
            $item('K₆', 6, $this->completeEdges(6)),
            $item('K₃,₃', 6, $this->bipartiteEdges(3, 3), 'bipartite'),
            $item('K₄,₄', 8, $this->bipartiteEdges(4, 4), 'bipartite'),
            $item('cubo Q₃', 8, $cube),
            $item('ciclo C₅', 5, $this->cycleEdges(5)),
            $item('ciclo C₆', 6, $this->cycleEdges(6)),
            $item('ciclo C₇', 7, $this->cycleEdges(7)),
            $item('ciclo C₈', 8, $this->cycleEdges(8)),
            $item('camino P₆', 6, $this->pathEdges(6)),
            $item('camino P₇', 7, $this->pathEdges(7)),
            $item('estrella K₁,₅', 6, $star),
            $item('rueda W₆', 6, $wheel),
            $item('grafo de Petersen', 10, $petersen),
        ];
    }

    private function completeEdges(int $n): array
    {
        $edges = [];
        for ($a = 0; $a < $n; $a++) {
            for ($b = $a + 1; $b < $n; $b++) {
                $edges[] = ['source' => $a, 'target' => $b];
            }
        }

        return $edges;
    }

    private function bipartiteEdges(int $left, int $right): array
    {
        $edges = [];
        for ($a = 0; $a < $left; $a++) {
            for ($b = $left; $b < $left + $right; $b++) {
                $edges[] = ['source' => $a, 'target' => $b];
            }
        }

        return $edges;
    }

    private function cycleEdges(int $n, int $offset = 0): array
    {
        $edges = [];
        for ($i = 0; $i < $n; $i++) {
            $edges[] = ['source' => $offset + $i, 'target' => $offset + (($i + 1) % $n)];
        }

        return $edges;
    }

    private function pathEdges(int $n): array
    {
        $edges = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $edges[] = ['source' => $i, 'target' => $i + 1];
        }

        return $edges;
    }

    /* ------------------------------------------------------------------ */
    /*  ANÁLISIS                                                           */
    /* ------------------------------------------------------------------ */

    public function analyze(string $kind, int $vertices, array $edges, string $layout = 'circle', ?string $name = null): array
    {
        $edges = array_values(array_map(
            fn (array $e): array => ['source' => (int) $e['source'], 'target' => (int) $e['target']],
            $edges,
        ));

        $degrees = array_fill(0, $vertices, 0);
        $hasLoop = false;
        foreach ($edges as $edge) {
            $degrees[$edge['source']]++;
            $degrees[$edge['target']]++;
            $hasLoop = $hasLoop || $edge['source'] === $edge['target'];
        }

        $pairs = $this->simplePairs($edges);
        $adj = $this->adjacency($vertices, $pairs);
        $possible = intdiv($vertices * ($vertices - 1), 2);
        $isSimple = !$hasLoop && count($pairs) === count($edges);
        $bipartition = $hasLoop ? null : $this->bipartition($vertices, $adj);

        $properties = [
            'connected' => $this->isConnected($vertices, $adj),
            'simple' => $isSimple,
            'bipartite' => $bipartition !== null,
            'regular' => $vertices > 0 && count(array_unique($degrees)) === 1,
            'complete' => $isSimple && count($pairs) === $possible,
            'planar' => $this->isPlanar($vertices, $adj, count($pairs)),
        ];

        // ---- Emparejamientos (sobre el grafo simple subyacente) ----
        $maximum = $this->maximumMatching($vertices, $adj);
        $maximal = $this->smallestMaximalMatching($pairs, $degrees);
        $perfect = $vertices > 0 && 2 * count($maximum) === $vertices;

        $maximumKeys = array_map(fn ($p) => $this->edgeKey($p[0], $p[1]), $maximum);
        $maximalKeys = array_map(fn ($p) => $this->edgeKey($p[0], $p[1]), $maximal);

        $edgesOut = array_map(function (array $e) use ($maximumKeys, $maximalKeys): array {
            $key = $this->edgeKey($e['source'], $e['target']);
            $e['maximum'] = in_array($key, $maximumKeys, true);
            $e['maximal'] = in_array($key, $maximalKeys, true);

            return $e;
        }, $edges);

        $covered = [];
        foreach ($maximum as [$a, $b]) {
            $covered[$a] = $covered[$b] = true;
        }
        $unmatched = array_values(array_filter(range(0, max(0, $vertices - 1)), fn ($v) => !isset($covered[$v])));

        $matching = [
            'maximum' => ['size' => count($maximum), 'pairs' => $maximum],
            'maximal' => ['size' => count($maximal), 'pairs' => $maximal, 'isMaximum' => count($maximal) === count($maximum)],
            'perfect' => $perfect,
            'unmatched' => $unmatched,
        ];

        return [
            'kind' => $kind,
            'layout' => $layout,
            'name' => $name,
            'vertices' => $vertices,
            'points' => $this->makePoints($vertices, $layout, $bipartition),
            'edges' => $edgesOut,
            'degrees' => $degrees,
            'properties' => $properties,
            'edgeCount' => count($edges),
            'averageDegree' => $vertices > 0 ? array_sum($degrees) / $vertices : 0,
            'density' => $possible > 0 ? count($pairs) / $possible : 0,
            'matching' => $matching,
            'perfect' => $perfect,
            'classification' => $perfect ? 'Emparejamiento perfecto' : 'Emparejamiento máximo (no perfecto)',
            'explanation' => $this->explain($vertices, $matching),
        ];
    }

    private function explain(int $n, array $m): string
    {
        $k = $m['maximum']['size'];
        $text = "El mayor emparejamiento posible tiene {$k} arista(s) y cubre ".(2 * $k)." de {$n} vértices. ";

        if ($m['perfect']) {
            $text .= 'Como cubre todos los vértices, es un emparejamiento perfecto. ';
        } elseif ($n % 2 === 1) {
            $text .= 'Con un número impar de vértices nunca puede ser perfecto (siempre sobra uno). ';
        } else {
            $left = implode(', ', array_map(fn ($v) => $v + 1, $m['unmatched']));
            $text .= "No es perfecto: quedan sin emparejar los nodos {$left}. ";
        }

        if ($m['maximal']['isMaximum']) {
            $text .= 'El emparejamiento maximal calculado coincide en tamaño con el máximo.';
        } else {
            $text .= "Existe un emparejamiento maximal de solo {$m['maximal']['size']} arista(s): no se le puede añadir ninguna arista, pero no es máximo.";
        }

        return $text;
    }

    /* ------------------------------------------------------------------ */
    /*  EMPAREJAMIENTOS                                                    */
    /* ------------------------------------------------------------------ */

    /** Emparejamiento MÁXIMO exacto (DP sobre máscaras de bits; n ≤ ~16). */
    private function maximumMatching(int $n, array $adj): array
    {
        if ($n === 0) {
            return [];
        }
        $masks = array_fill(0, $n, 0);
        foreach ($adj as $v => $neighbors) {
            foreach ($neighbors as $u) {
                $masks[$v] |= (1 << $u);
            }
        }

        $memo = [];
        $solve = function (int $free) use (&$solve, &$memo, $masks, $n): array {
            if ($free === 0) {
                return [];
            }
            if (isset($memo[$free])) {
                return $memo[$free];
            }
            $v = 0;
            while ((($free >> $v) & 1) === 0) {
                $v++;
            }
            $rest = $free & ~(1 << $v);
            $best = $solve($rest); // v queda sin emparejar
            $candidates = $masks[$v] & $rest;
            for ($u = 0; $u < $n; $u++) {
                if ((($candidates >> $u) & 1) === 1) {
                    $try = $solve($rest & ~(1 << $u));
                    if (count($try) + 1 > count($best)) {
                        $best = array_merge([[$v, $u]], $try);
                    }
                }
            }

            return $memo[$free] = $best;
        };

        return $solve((1 << $n) - 1);
    }

    /**
     * Emparejamiento MAXIMAL: se construye de forma voraz (siempre es maximal)
     * probando varios órdenes de aristas y quedándonos con el más pequeño,
     * para mostrar la diferencia con el máximo cuando existe.
     */
    private function smallestMaximalMatching(array $pairs, array $degrees): array
    {
        if (!$pairs) {
            return [];
        }

        $orders = [
            $pairs,
            array_reverse($pairs),
        ];
        $byDegreeDesc = $pairs;
        usort($byDegreeDesc, fn ($a, $b) => ($degrees[$b[0]] + $degrees[$b[1]]) <=> ($degrees[$a[0]] + $degrees[$a[1]]));
        $orders[] = $byDegreeDesc;

        // Órdenes pseudo-aleatorios pero deterministas (no tocan el generador global)
        for ($i = 0; $i < 40; $i++) {
            $shuffled = $pairs;
            usort($shuffled, fn ($a, $b) => crc32("{$i}:{$a[0]}-{$a[1]}") <=> crc32("{$i}:{$b[0]}-{$b[1]}"));
            $orders[] = $shuffled;
        }

        $best = null;
        foreach ($orders as $order) {
            $used = [];
            $matching = [];
            foreach ($order as [$a, $b]) {
                if (!isset($used[$a]) && !isset($used[$b])) {
                    $used[$a] = $used[$b] = true;
                    $matching[] = [$a, $b];
                }
            }
            if ($best === null || count($matching) < count($best)) {
                $best = $matching;
            }
        }

        return $best;
    }

    /* ------------------------------------------------------------------ */
    /*  PROPIEDADES                                                        */
    /* ------------------------------------------------------------------ */

    private function simplePairs(array $edges): array
    {
        $pairs = [];
        foreach ($edges as $e) {
            if ($e['source'] === $e['target']) {
                continue;
            }
            $pairs[$this->edgeKey($e['source'], $e['target'])] = [min($e['source'], $e['target']), max($e['source'], $e['target'])];
        }

        return array_values($pairs);
    }

    private function adjacency(int $n, array $pairs): array
    {
        $adj = array_fill(0, $n, []);
        foreach ($pairs as [$a, $b]) {
            $adj[$a][] = $b;
            $adj[$b][] = $a;
        }

        return $adj;
    }

    private function isConnected(int $n, array $adj): bool
    {
        if ($n === 0) {
            return false;
        }
        $seen = [0 => true];
        $queue = [0];
        for ($i = 0; $i < count($queue); $i++) {
            foreach ($adj[$queue[$i]] as $next) {
                if (!isset($seen[$next])) {
                    $seen[$next] = true;
                    $queue[] = $next;
                }
            }
        }

        return count($seen) === $n;
    }

    private function bipartition(int $n, array $adj): ?array
    {
        $color = array_fill(0, $n, -1);
        for ($start = 0; $start < $n; $start++) {
            if ($color[$start] !== -1) {
                continue;
            }
            $color[$start] = 0;
            $queue = [$start];
            for ($i = 0; $i < count($queue); $i++) {
                $current = $queue[$i];
                foreach ($adj[$current] as $next) {
                    if ($color[$next] === -1) {
                        $color[$next] = 1 - $color[$current];
                        $queue[] = $next;
                    } elseif ($color[$next] === $color[$current]) {
                        return null;
                    }
                }
            }
        }

        return [
            array_keys(array_filter($color, fn ($c) => $c === 0)),
            array_keys(array_filter($color, fn ($c) => $c === 1)),
        ];
    }

    /**
     * Planaridad EXACTA (teorema de Kuratowski): un grafo es planar si y solo
     * si no contiene una subdivisión de K5 ni de K3,3.
     */
    private function isPlanar(int $n, array $adj, int $edgeCount): bool
    {
        if ($n < 5) {
            return true;
        }
        if ($edgeCount > 3 * $n - 6) {
            return false;
        }

        // K5: 5 vértices de grado >= 4 con 10 caminos internamente disjuntos
        $deg4 = array_values(array_filter(range(0, $n - 1), fn ($v) => count($adj[$v]) >= 4));
        foreach ($this->combinations($deg4, 5) as $set) {
            $pairs = [];
            for ($i = 0; $i < 5; $i++) {
                for ($j = $i + 1; $j < 5; $j++) {
                    $pairs[] = [$set[$i], $set[$j]];
                }
            }
            if ($this->routePairs($pairs, 0, $adj, array_flip($set), $used)) {
                return false;
            }
            $used = [];
        }

        // K3,3: 6 vértices de grado >= 3 con 9 caminos internamente disjuntos
        $deg3 = array_values(array_filter(range(0, $n - 1), fn ($v) => count($adj[$v]) >= 3));
        foreach ($this->combinations($deg3, 6) as $set) {
            $first = $set[0];
            foreach ($this->combinations(array_slice($set, 1), 2) as $mates) {
                $partA = array_merge([$first], $mates);
                $partB = array_values(array_diff($set, $partA));
                $pairs = [];
                foreach ($partA as $a) {
                    foreach ($partB as $b) {
                        $pairs[] = [$a, $b];
                    }
                }
                $used = [];
                if ($this->routePairs($pairs, 0, $adj, array_flip($set), $used)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function routePairs(array $pairs, int $i, array $adj, array $branch, ?array &$used): bool
    {
        $used ??= [];
        if ($i === count($pairs)) {
            return true;
        }
        [$s, $t] = $pairs[$i];

        return $this->extendPath($s, $t, $pairs, $i, $adj, $branch, $used);
    }

    private function extendPath(int $current, int $target, array $pairs, int $i, array $adj, array $branch, array &$used): bool
    {
        foreach ($adj[$current] as $next) {
            if ($next === $target) {
                if ($this->routePairs($pairs, $i + 1, $adj, $branch, $used)) {
                    return true;
                }
                continue;
            }
            if (isset($branch[$next]) || isset($used[$next])) {
                continue;
            }
            $used[$next] = true;
            if ($this->extendPath($next, $target, $pairs, $i, $adj, $branch, $used)) {
                return true;
            }
            unset($used[$next]);
        }

        return false;
    }

    private function combinations(array $items, int $k): array
    {
        if ($k === 0) {
            return [[]];
        }
        if (count($items) < $k) {
            return [];
        }
        $head = array_shift($items);
        $with = array_map(fn ($c) => array_merge([$head], $c), $this->combinations($items, $k - 1));

        return array_merge($with, $this->combinations($items, $k));
    }

    /* ------------------------------------------------------------------ */
    /*  DIBUJO                                                             */
    /* ------------------------------------------------------------------ */

    private function makePoints(int $n, string $layout, ?array $bipartition): array
    {
        $points = [];

        if ($layout === 'bipartite' && $bipartition !== null) {
            foreach ([0, 1] as $side) {
                $count = count($bipartition[$side]);
                foreach ($bipartition[$side] as $index => $id) {
                    $points[$id] = [
                        'id' => $id,
                        'x' => $side === 0 ? 145 : 375,
                        'y' => $count === 1 ? 180 : 50 + $index * (240 / ($count - 1)),
                    ];
                }
            }
            ksort($points);

            return array_values($points);
        }

        for ($id = 0; $id < $n; $id++) {
            $angle = -M_PI / 2 + ($id * 2 * M_PI) / max(1, $n);
            $points[] = ['id' => $id, 'x' => round(260 + cos($angle) * 126, 2), 'y' => round(180 + sin($angle) * 126, 2)];
        }

        return $points;
    }

    public function edgeKey(int $a, int $b): string
    {
        return min($a, $b).'-'.max($a, $b);
    }
}