<?php

namespace App\Http\Controllers;

use App\Models\HorarioAtencion;
use App\Models\Servicio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HorarioAtencionController extends Controller
{
    private const DIAS = [
        'Domingo', 'Lunes', 'Martes', 'Miércoles',
        'Jueves', 'Viernes', 'Sábado',
    ];

    public function index(int $servicio): View
    {
        $registro = $this->buscarServicio($servicio);

        return view('horarios.index', [
            'servicio' => $registro,
            'horarios' => $registro->horariosAtencion()
                ->orderBy('es_especial')
                ->orderBy('fecha_especifica')
                ->orderBy('hora_inicio')
                ->get(),
        ]);
    }

    public function create(int $servicio): View
    {
        return view('horarios.formulario', [
            'servicio' => $this->buscarServicio($servicio),
            'horario' => new HorarioAtencion(['cupos_por_franja' => 10]),
            'dias' => self::DIAS,
        ]);
    }

    public function store(Request $request, int $servicio): RedirectResponse
    {
        $registro = $this->buscarServicio($servicio);
        $datos = $this->validarHorario($request);

        DB::transaction(function () use ($registro, $datos) {
            Servicio::query()->lockForUpdate()->findOrFail($registro->id);

            $this->validarCruce($registro, $datos);
            $registro->horariosAtencion()->create($datos);
        });

        return redirect()->route('horarios.index', $registro)
            ->with('horarios_mensaje', 'Horario creado.');
    }

    public function edit(int $servicio, int $horario): View
    {
        $registro = $this->buscarServicio($servicio);

        return view('horarios.formulario', [
            'servicio' => $registro,
            'horario' => $registro->horariosAtencion()->findOrFail($horario),
            'dias' => self::DIAS,
        ]);
    }

    public function update(Request $request, int $servicio, int $horario): RedirectResponse
    {
        $registro = $this->buscarServicio($servicio);
        $datos = $this->validarHorario($request);

        DB::transaction(function () use ($registro, $horario, $datos) {
            Servicio::query()->lockForUpdate()->findOrFail($registro->id);

            $franja = $registro->horariosAtencion()->findOrFail($horario);
            $this->validarCruce($registro, $datos, $franja->id);
            $franja->update($datos);
        });

        return redirect()->route('horarios.index', $registro)
            ->with('horarios_mensaje', 'Horario actualizado.');
    }

    public function destroy(int $servicio, int $horario): RedirectResponse
    {
        $registro = $this->buscarServicio($servicio);
        $registro->horariosAtencion()->findOrFail($horario)->delete();

        return redirect()->route('horarios.index', $registro)
            ->with('horarios_mensaje', 'Horario eliminado.');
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

    private function validarHorario(Request $request): array
    {
        $datos = $request->validate([
            'es_especial' => ['required', 'boolean'],
            'dia_semana' => ['exclude_if:es_especial,1', 'required', Rule::in(self::DIAS)],
            'fecha_especifica' => ['exclude_if:es_especial,0', 'required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'cupos_por_franja' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
            'dia_semana.required' => 'Selecciona el día de la semana.',
            'fecha_especifica.required' => 'Selecciona la fecha especial.',
        ]);

        $datos['es_especial'] = (bool) $datos['es_especial'];
        $datos['dia_semana'] = $datos['es_especial'] ? null : $datos['dia_semana'];
        $datos['fecha_especifica'] = $datos['es_especial'] ? $datos['fecha_especifica'] : null;
        $datos['hora_inicio'] .= ':00';
        $datos['hora_fin'] .= ':00';

        return $datos;
    }

    private function validarCruce(Servicio $servicio, array $datos, ?int $ignorarId = null): void
    {
        $consulta = $servicio->horariosAtencion()
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio']);

        if ($ignorarId !== null) {
            $consulta->where('id', '<>', $ignorarId);
        }

        $diaNuevo = $datos['es_especial']
            ? self::DIAS[Carbon::parse($datos['fecha_especifica'])->dayOfWeek]
            : $datos['dia_semana'];

        foreach ($consulta->get() as $existente) {
            if ($datos['es_especial'] && $existente->es_especial) {
                $coincide = $existente->fecha_especifica?->toDateString() === $datos['fecha_especifica'];
            } else {
                $diaExistente = $existente->es_especial
                    ? self::DIAS[$existente->fecha_especifica?->dayOfWeek] ?? null
                    : $existente->dia_semana;

                $coincide = $diaExistente === $diaNuevo;
            }

            if ($coincide) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'La franja se cruza con otro horario de este servicio.',
                ]);
            }
        }
    }
}
