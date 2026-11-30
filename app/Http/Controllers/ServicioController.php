<?php

namespace App\Http\Controllers;

use App\Models\ReglaPrioridad;
use Illuminate\Support\Facades\DB;
use App\Models\Servicio;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Dependencia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicioController extends Controller
{
    public function index(): View
    {
        $organizacionId = Auth::guard('staff')->user()->organizacion_id;

        $servicios = Servicio::query()
            ->with('dependencia')
            ->whereHas('dependencia', function ($consulta) use ($organizacionId) {
                $consulta->where('organizacion_id', $organizacionId);
            })
            ->orderBy('nombre')
            ->get();

        return view('servicios.index', ['servicios' => $servicios]);
    }
    public function create(): View
{
    return view('servicios.formulario', [
        'servicio' => new Servicio(['holgura_min' => 0]),
        'sedes' => $this->sedesDisponibles(),
    ]);
}

public function store(Request $request): RedirectResponse
{
    Servicio::create($this->validarServicio($request));

    return redirect()->route('servicios.index')
        ->with('servicios_mensaje', 'Servicio creado correctamente.');
}

public function edit(int $servicio): View
{
    $registro = $this->buscarServicio($servicio);
    $organizacionId = Auth::guard('staff')->user()->organizacion_id;

    return view('servicios.formulario', [
        'servicio' => $registro,
        'sedes' => $this->sedesDisponibles(),
        'reglasPrioridad' => ReglaPrioridad::query()
            ->where('organizacion_id', $organizacionId)
            ->orderBy('nivel')
            ->orderBy('nombre')
            ->get(),
        'reglasAsignadas' => $registro->reglasPrioridad()
            ->pluck('reglas_prioridad.id')
            ->all(),
    ]);
}

public function update(Request $request, int $servicio): RedirectResponse
{
    $registro = $this->buscarServicio($servicio);
    $datosServicio = $this->validarServicio($request);
    $organizacionId = Auth::guard('staff')->user()->organizacion_id;

    $datosPrioridad = $request->validate([
        'actualizar_reglas' => ['sometimes', 'accepted'],
        'reglas_prioridad' => ['sometimes', 'array'],
        'reglas_prioridad.*' => [
            'required',
            'integer',
            'distinct',
            Rule::exists('reglas_prioridad', 'id')
                ->where('organizacion_id', $organizacionId),
        ],
    ], [
        'reglas_prioridad.*.exists' => 'Selecciona reglas de prioridad de tu organización.',
    ]);

    DB::transaction(function () use ($registro, $datosServicio, $datosPrioridad) {
        $registro->update($datosServicio);

        if (isset($datosPrioridad['actualizar_reglas'])) {
            $registro->reglasPrioridad()->sync($datosPrioridad['reglas_prioridad'] ?? []);
        }
    });

    return redirect()->route('servicios.index')
        ->with('servicios_mensaje', 'Servicio actualizado correctamente.');
}

public function updateEstado(Request $request, int $servicio): RedirectResponse
{
    $registro = $this->buscarServicio($servicio);

    $datos = $request->validate([
        'estado' => ['required', Rule::in(['activo', 'inactivo'])],
    ]);

    $registro->update($datos);

    return redirect()->route('servicios.index')
        ->with('servicios_mensaje', 'Estado del servicio actualizado.');
}

private function sedesDisponibles()
{
    $organizacionId = Auth::guard('staff')->user()->organizacion_id;

    return Dependencia::query()
        ->where('organizacion_id', $organizacionId)
        ->orderBy('nombre')
        ->get(['id', 'nombre']);
}

private function buscarServicio(int $id): Servicio
{
    $organizacionId = Auth::guard('staff')->user()->organizacion_id;

    return Servicio::query()
        ->whereHas('dependencia', function ($consulta) use ($organizacionId) {
            $consulta->where('organizacion_id', $organizacionId);
        })
        ->findOrFail($id);
}

private function validarServicio(Request $request): array
{
    $organizacionId = Auth::guard('staff')->user()->organizacion_id;

    return $request->validate([
        'dependencia_id' => [
            'required',
            'integer',
            Rule::exists('dependencias', 'id')->where('organizacion_id', $organizacionId),
        ],
        'nombre' => ['required', 'string', 'max:150'],
        'prefijo_turno' => ['required', 'string', 'max:10'],
        'duracion_min' => ['required', 'integer', 'min:1', 'max:2147483647'],
        'holgura_min' => ['required', 'integer', 'min:0', 'max:2147483647'],
    ], [], [
        'dependencia_id' => 'sede',
        'prefijo_turno' => 'prefijo de turno',
        'duracion_min' => 'duración',
        'holgura_min' => 'holgura',
    ]);
}
}
