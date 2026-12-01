<?php

namespace App\Http\Controllers;

use App\Models\ReglaPrioridad;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReglaPrioridadController extends Controller
{
    public function index(): View
    {
        $reglas = ReglaPrioridad::query()
            ->where('organizacion_id', $this->organizacionId())
            ->orderBy('nivel')
            ->orderBy('nombre')
            ->get();

        return view('reglas_prioridad.index', ['reglas' => $reglas]);
    }

    public function create(): View
    {
        return view('reglas_prioridad.formulario', [
            'regla' => new ReglaPrioridad(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validarRegla($request);
        $datos['organizacion_id'] = $this->organizacionId();

        ReglaPrioridad::create($datos);

        return redirect()->route('reglas-prioridad.index')
            ->with('reglas_mensaje', 'Regla de prioridad creada.');
    }

    public function edit(int $regla): View
    {
        return view('reglas_prioridad.formulario', [
            'regla' => $this->buscarRegla($regla),
        ]);
    }

    public function update(Request $request, int $regla): RedirectResponse
    {
        $registro = $this->buscarRegla($regla);
        $registro->update($this->validarRegla($request));

        return redirect()->route('reglas-prioridad.index')
            ->with('reglas_mensaje', 'Regla de prioridad actualizada.');
    }

    private function buscarRegla(int $id): ReglaPrioridad
    {
        return ReglaPrioridad::query()
            ->where('organizacion_id', $this->organizacionId())
            ->findOrFail($id);
    }

    private function organizacionId(): int
    {
        return Auth::guard('staff')->user()->organizacion_id;
    }

    private function validarRegla(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'nivel' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'peso_prioridad' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'criterio' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
        ], [], [
            'peso_prioridad' => 'peso de prioridad',
            'descripcion' => 'descripción',
        ]);
    }
}
