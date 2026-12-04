<?php

namespace App\Http\Controllers;

use App\Models\Dependencia;
use App\Models\Organizacion;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PantallaPublicaController extends Controller
{
    /**
     * Muestra la Pantalla Pública de llamados y turnos en atención (sin autenticación).
     */
    public function index(Request $request): View
    {
        $datos = $this->consultarEstadoPantalla($request);

        return view('pantalla.index', $datos);
    }

    /**
     * Endpoint JSON para auto-refresco cada 5 segundos en la Pantalla Pública.
     */
    public function estado(Request $request): JsonResponse
    {
        $datos = $this->consultarEstadoPantalla($request);

        return response()->json([
            'hora_servidor' => now()->format('h:i:s A'),
            'fecha_servidor' => now()->translatedFormat('l, d \d\e F \d\e Y'),
            'sede_seleccionada' => $datos['sedeSeleccionada']?->nombre ?? 'Todas las sedes',
            'resumen' => $datos['resumen'],
            'activos' => $datos['turnosActivos']->map(fn (Turno $turno): array => [
                'id' => $turno->id,
                'codigo_turno' => $turno->codigo_turno,
                'estado' => $turno->estado,
                'estado_etiqueta' => $turno->estado === 'llamado' ? 'LLAMADO' : 'EN ATENCIÓN',
                'taquilla_nombre' => $turno->taquilla?->nombre ?? 'Módulo asignado',
                'taquilla_codigo' => $turno->taquilla?->codigo ?? '—',
                'servicio_nombre' => $turno->servicio?->nombre ?? 'Servicio',
                'sede_nombre' => $turno->servicio?->dependencia?->nombre ?? 'Sede',
                'prioritario' => $turno->puntaje_prioridad > 10,
                'tipo_atencion' => $turno->reglaPrioridad?->nombre ?? 'General',
                'hora_evento' => ($turno->estado === 'en_atencion'
                    ? ($turno->fecha_inicio_atencion ?? $turno->fecha_llamado)
                    : $turno->fecha_llamado)?->format('h:i A') ?? '—',
            ])->values()->all(),
            'en_espera' => $datos['turnosEnEspera']->map(fn (Turno $turno, int $idx): array => [
                'posicion' => $idx + 1,
                'id' => $turno->id,
                'codigo_turno' => $turno->codigo_turno,
                'servicio_nombre' => $turno->servicio?->nombre ?? 'Servicio',
                'sede_nombre' => $turno->servicio?->dependencia?->nombre ?? 'Sede',
                'prioritario' => $turno->puntaje_prioridad > 10,
                'tipo_atencion' => $turno->reglaPrioridad?->nombre ?? 'General',
            ])->values()->all(),
        ]);
    }

    /**
     * Construye los datos de turnos activos (llamado / en_atencion) y próximos en_espera.
     *
     * @return array<string, mixed>
     */
    private function consultarEstadoPantalla(Request $request): array
    {
        $organizacion = Organizacion::where('estado', 'activa')->orderBy('id')->first()
            ?? Organizacion::orderBy('id')->first();

        $sedes = Dependencia::query()
            ->when($organizacion, fn ($q) => $q->where('organizacion_id', $organizacion->id))
            ->where('estado', 'activa')
            ->orderBy('nombre')
            ->get();

        $sedeIdInput = $request->query('sede_id');
        $sedeSeleccionada = null;

        if (filled($sedeIdInput)) {
            $sedeSeleccionada = $sedes->firstWhere('id', (int) $sedeIdInput);
        }

        $filtroSede = function ($query) use ($organizacion, $sedeSeleccionada): void {
            if ($sedeSeleccionada) {
                $query->where('dependencia_id', $sedeSeleccionada->id);
            } elseif ($organizacion) {
                $query->whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $organizacion->id)->where('estado', 'activa'));
            }
        };

        $turnosActivos = Turno::with(['servicio.dependencia', 'taquilla', 'reglaPrioridad'])
            ->whereIn('estado', ['llamado', 'en_atencion'])
            ->whereHas('servicio', $filtroSede)
            ->orderByRaw("CASE WHEN estado = 'llamado' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_llamado')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        $turnosEnEspera = Turno::with(['servicio.dependencia', 'reglaPrioridad'])
            ->where('estado', 'en_espera')
            ->whereHas('servicio', $filtroSede)
            ->orderByDesc('puntaje_prioridad')
            ->orderBy('fecha_solicitud')
            ->orderBy('id')
            ->take(10)
            ->get();

        $totalEnEspera = Turno::where('estado', 'en_espera')
            ->whereHas('servicio', $filtroSede)
            ->count();

        return [
            'organizacion' => $organizacion,
            'sedes' => $sedes,
            'sedeSeleccionada' => $sedeSeleccionada,
            'turnosActivos' => $turnosActivos,
            'turnosEnEspera' => $turnosEnEspera,
            'resumen' => [
                'llamados' => $turnosActivos->where('estado', 'llamado')->count(),
                'en_atencion' => $turnosActivos->where('estado', 'en_atencion')->count(),
                'en_espera' => $totalEnEspera,
            ],
        ];
    }
}
