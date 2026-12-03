<?php

use App\Http\Controllers\GraphController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GraphController::class, 'index'])->name('graphs.index');
Route::post('/grafo/generar', [GraphController::class, 'generate'])->name('graphs.generate');
Route::post('/grafo/manual', [GraphController::class, 'createManual'])->name('graphs.manual.create');
Route::post('/grafo/manual/arista', [GraphController::class, 'addEdge'])->name('graphs.edge.add');
Route::delete('/grafo/manual/arista', [GraphController::class, 'removeEdge'])->name('graphs.edge.remove');
Route::post('/grafo/restablecer', [GraphController::class, 'reset'])->name('graphs.reset');
