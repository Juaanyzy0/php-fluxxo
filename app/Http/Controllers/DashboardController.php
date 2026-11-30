<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Dependencia;
use App\Models\HorarioAtencion;
use App\Models\ReglaPrioridad;
use App\Models\Servicio;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\UsuarioStaff;
use App\Services\TurnoQueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly TurnoQueueService $queueService) {}

    public function index(): View|RedirectResponse
    {
        if (Auth::guard('staff')->check()) {
            /** @var UsuarioStaff $staff */
            $staff = Auth::guard('staff')->user();
            $staff->loadMissing(['rol', 'organizacion']);

            if ($staff->estado !== 'activo') {
                Auth::guard('staff')->logout();

                return redirect()
                    ->route('staff.login')
                    ->with('error', 'Tu cuenta de personal se encuentra inactiva.');
            }

            $rolNombre = $staff->rol?->nombre;

            return match ($rolNombre) {
                'Administrador' => $this->renderAdminDashboard($staff),
                'Moderador' => $this->renderModeradorDashboard($staff),
                'Operador' => $this->renderOperadorDashboard($staff),
                default => abort(403, 'Tu rol no tiene un panel asignado.'),
            };
        }

        if (Auth::guard('cliente')->check()) {
            /** @var Cliente $cliente */
            $cliente = Auth::guard('cliente')->user()->fresh();

            return $this->renderClienteDashboard($cliente);
        }

        return redirect()->route('cliente.login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('staff')->logout();
        Auth::guard('cliente')->logout();

        $request->session()->forget(['pending_cliente_id', 'pending_staff_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('cliente.login')
            ->with('info', 'Has cerrado sesión correctamente.');
    }

    private function renderClienteDashboard(Cliente $cliente): View
    {
        $estaPenalizado = $cliente->estado === 'penalizado'
            || $cliente->puntaje_reputacion < TurnoQueueService::UMBRAL_PENALIZACION;

        $turnoActivo = Turno::with(['servicio.dependencia', 'taquilla', 'reglaPrioridad', 'confirmacionAsistencia'])
            ->where('cliente_id', $cliente->id)
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->latest('fecha_solicitud')
            ->first();

        $metricasCola = $turnoActivo
            ? $this->queueService->calcularPosicionYEspera($turnoActivo)
            : ['posicion' => null, 'tiempo_estimado_min' => 0];

        $ultimaNotificacion = $turnoActivo
            ? $turnoActivo->notificaciones()->latest('fecha_envio')->latest('id')->first()
            : null;

        $fueDesplazado = $turnoActivo
            ? $turnoActivo->notificaciones()->where('tipo', 'reajuste_cola')->exists()
            : false;

        $dependencias = Dependencia::with([
            'servicios' => fn ($q) => $q->where('estado', 'activo')->orderBy('nombre'),
            'servicios.reglasPrioridad' => fn ($q) => $q->where('reglas_prioridad.estado', 'activa')->orderBy('peso_prioridad'),
            'servicios.horariosAtencion' => fn ($q) => $q->where('estado', 'activo')->orderBy('hora_inicio'),
        ])
            ->where('estado', 'activa')
            ->orderBy('nombre')
            ->get();

        $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $diaHoy = $diasSemana[now()->dayOfWeek];

        $conteoEnEsperaPorServicio = Turno::where('estado', 'en_espera')
            ->selectRaw('servicio_id, COUNT(*) as total')
            ->groupBy('servicio_id')
            ->pluck('total', 'servicio_id');

        $catalogoSedes = $dependencias->map(function (Dependencia $dependencia) use ($diaHoy, $conteoEnEsperaPorServicio): array {
            return [
                'id' => $dependencia->id,
                'nombre' => $dependencia->nombre,
                'ubicacion' => $dependencia->ubicacion,
                'servicios' => $dependencia->servicios->map(function (Servicio $servicio) use ($diaHoy, $conteoEnEsperaPorServicio): array {
                    $enEsperaActual = (int) ($conteoEnEsperaPorServicio[$servicio->id] ?? 0);
                    $esperaEstimadaMin = ($enEsperaActual + 1) * ($servicio->duracion_min + $servicio->holgura_min);
                    $horaEstimada = now()->addMinutes($esperaEstimadaMin)->format('h:i A');

                    $horariosHoy = $servicio->horariosAtencion
                        ->filter(fn (HorarioAtencion $h) => mb_strtolower($h->dia_semana) === mb_strtolower($diaHoy))
                        ->map(function (HorarioAtencion $h) use ($horaEstimada): array {
                            $inicio = substr((string) $h->hora_inicio, 0, 5);
                            $fin = substr((string) $h->hora_fin, 0, 5);

                            return [
                                'id' => (string) $h->id,
                                'etiqueta' => "{$inicio} – {$fin}",
                                'detalle' => "Cupos por franja: {$h->cupos_por_franja} · Estimado: {$horaEstimada}",
                            ];
                        })
                        ->values()
                        ->all();

                    if ($horariosHoy === []) {
                        $horariosHoy = [
                            ['id' => 'std-1', 'etiqueta' => '08:00 – 10:00', 'detalle' => "Jornada mañana · Estimado: {$horaEstimada}"],
                            ['id' => 'std-2', 'etiqueta' => '10:00 – 12:00', 'detalle' => "Media mañana · Estimado: {$horaEstimada}"],
                            ['id' => 'std-3', 'etiqueta' => '14:00 – 16:00', 'detalle' => "Jornada tarde · Estimado: {$horaEstimada}"],
                            ['id' => 'std-4', 'etiqueta' => '16:00 – 17:00', 'detalle' => "Última franja · Estimado: {$horaEstimada}"],
                        ];
                    }

                    return [
                        'id' => $servicio->id,
                        'nombre' => $servicio->nombre,
                        'prefijo_turno' => $servicio->prefijo_turno,
                        'duracion_min' => $servicio->duracion_min,
                        'holgura_min' => $servicio->holgura_min,
                        'espera_estimada_min' => $esperaEstimadaMin,
                        'hora_estimada_atencion' => $horaEstimada,
                        'horarios_hoy' => $horariosHoy,
                        'reglas' => $servicio->reglasPrioridad->map(function (ReglaPrioridad $regla): array {
                            return [
                                'id' => $regla->id,
                                'nombre' => $regla->nombre,
                                'peso_prioridad' => $regla->peso_prioridad,
                                'puntaje_calculado' => $regla->peso_prioridad * 10,
                                'criterio' => $regla->criterio,
                            ];
                        })->values()->all(),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $historialReciente = Turno::with(['servicio.dependencia', 'taquilla', 'reglaPrioridad'])
            ->where('cliente_id', $cliente->id)
            ->whereIn('estado', ['finalizado', 'cancelado', 'ausente'])
            ->latest('fecha_solicitud')
            ->take(15)
            ->get();

        $esLlamadoOAtencion = $turnoActivo && in_array($turnoActivo->estado, ['llamado', 'en_atencion'], true);
        $horaEstimadaAtencion = $turnoActivo
            ? ($esLlamadoOAtencion ? '¡Ahora!' : now()->addMinutes($metricasCola['tiempo_estimado_min'])->format('h:i A'))
            : null;
        $horaSugeridaLlegada = $turnoActivo
            ? ($esLlamadoOAtencion ? 'Acércate ahora' : now()->addMinutes(max(0, $metricasCola['tiempo_estimado_min'] - 5))->format('h:i A'))
            : null;

        $nivelConfiabilidad = match (true) {
            $estaPenalizado => [
                'letra' => 'D',
                'titulo' => 'Restringida',
                'claseBadge' => 'bg-red-100 text-[#EF4444] border-red-200',
                'descripcion' => 'Tu cuenta requiere rehabilitación administrativa en sede para volver a reservar.',
            ],
            $cliente->puntaje_reputacion >= 90 => [
                'letra' => 'A',
                'titulo' => 'Excelente',
                'claseBadge' => 'bg-emerald-100 text-[#10B981] border-emerald-200',
                'descripcion' => 'Tienes un historial ejemplar de puntualidad y asistencia.',
            ],
            $cliente->puntaje_reputacion >= 70 => [
                'letra' => 'B',
                'titulo' => 'Buena',
                'claseBadge' => 'bg-violet-100 text-[#7C3AED] border-violet-200',
                'descripcion' => 'Buen cumplimiento en tus reservas anteriores.',
            ],
            default => [
                'letra' => 'C',
                'titulo' => 'Regular',
                'claseBadge' => 'bg-amber-100 text-amber-700 border-amber-200',
                'descripcion' => 'Procura confirmar y asistir a tus turnos para mejorar tu nivel.',
            ],
        };

        return view('dashboards.cliente', [
            'cliente' => $cliente,
            'estaPenalizado' => $estaPenalizado,
            'nivelConfiabilidad' => $nivelConfiabilidad,
            'turnoActivo' => $turnoActivo,
            'metricasCola' => $metricasCola,
            'horaEstimadaAtencion' => $horaEstimadaAtencion,
            'horaSugeridaLlegada' => $horaSugeridaLlegada,
            'estadoEtiqueta' => $turnoActivo ? $this->queueService->etiquetaEstado($turnoActivo->estado) : null,
            'ultimaNotificacion' => $ultimaNotificacion,
            'fueDesplazado' => $fueDesplazado,
            'dependencias' => $dependencias,
            'catalogoSedes' => $catalogoSedes,
            'diaHoy' => $diaHoy,
            'historialReciente' => $historialReciente,
        ]);
    }

    private function renderAdminDashboard(UsuarioStaff $staff): View
    {
        $organizacionId = $staff->organizacion_id;

        $totalSedes = Dependencia::where('organizacion_id', $organizacionId)->count();
        $totalTaquillas = Taquilla::whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))->count();
        $totalServicios = Servicio::whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))->count();
        $totalStaff = UsuarioStaff::where('organizacion_id', $organizacionId)->count();
        $turnosHoy = Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
            ->whereDate('fecha_solicitud', today())
            ->count();
        $turnosActivos = Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->count();

        $clientesPenalizados = $this->obtenerClientesPenalizados();

        return view('dashboards.admin', [
            'staff' => $staff,
            'organizacion' => $staff->organizacion,
            'metricas' => [
                'sedes' => $totalSedes,
                'taquillas' => $totalTaquillas,
                'servicios' => $totalServicios,
                'staff' => $totalStaff,
                'turnos_hoy' => $turnosHoy,
                'turnos_activos' => $turnosActivos,
            ],
            'clientesPenalizados' => $clientesPenalizados,
        ]);
    }

    private function renderModeradorDashboard(UsuarioStaff $staff): View
    {
        $organizacionId = $staff->organizacion_id;

        $sedes = Dependencia::withCount(['taquillas', 'servicios'])
            ->where('organizacion_id', $organizacionId)
            ->orderBy('nombre')
            ->get();

        $totalHorariosActivos = HorarioAtencion::where('estado', 'activo')
            ->whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
            ->count();

        $reglasPrioridad = ReglaPrioridad::where('organizacion_id', $organizacionId)
            ->orderByDesc('peso_prioridad')
            ->get();

        $turnosRecientes = Turno::with(['servicio.dependencia', 'cliente', 'taquilla', 'reglaPrioridad'])
            ->whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
            ->latest('fecha_solicitud')
            ->take(10)
            ->get();

        $resumenEstados = [
            'en_espera' => Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
                ->where('estado', 'en_espera')->count(),
            'llamado' => Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
                ->where('estado', 'llamado')->count(),
            'en_atencion' => Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
                ->where('estado', 'en_atencion')->count(),
            'finalizado' => Turno::whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $organizacionId))
                ->where('estado', 'finalizado')->count(),
        ];

        $clientesPenalizados = $this->obtenerClientesPenalizados();

        return view('dashboards.moderador', [
            'staff' => $staff,
            'sedes' => $sedes,
            'totalHorariosActivos' => $totalHorariosActivos,
            'reglasPrioridad' => $reglasPrioridad,
            'turnosRecientes' => $turnosRecientes,
            'resumenEstados' => $resumenEstados,
            'clientesPenalizados' => $clientesPenalizados,
        ]);
    }

    private function renderOperadorDashboard(UsuarioStaff $staff): View
    {
        $taquilla = Taquilla::with('dependencia')
            ->where('usuario_staff_id', $staff->id)
            ->where('estado', 'ocupada')
            ->first();

        $taquillasDisponiblesPorSede = Taquilla::with('dependencia')
            ->where('estado', 'disponible')
            ->whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $staff->organizacion_id))
            ->orderBy('dependencia_id')
            ->orderBy('codigo')
            ->get()
            ->groupBy(fn (Taquilla $item): string => $item->dependencia?->nombre ?? 'Sede');

        $turnoActual = Turno::with(['cliente', 'servicio.dependencia', 'taquilla', 'reglaPrioridad', 'confirmacionAsistencia'])
            ->where('usuario_staff_id', $staff->id)
            ->whereIn('estado', ['llamado', 'en_atencion'])
            ->latest('fecha_llamado')
            ->first();

        $turnosCola = collect();
        $serviciosSede = collect();
        $catalogoServiciosWalkIn = [];

        if ($taquilla) {
            $turnosCola = Turno::with(['cliente', 'servicio', 'reglaPrioridad', 'confirmacionAsistencia'])
                ->withCount([
                    'notificaciones as reajustes_count' => fn ($q) => $q->where('tipo', 'reajuste_cola'),
                ])
                ->where('estado', 'en_espera')
                ->whereHas('servicio', fn ($q) => $q->where('dependencia_id', $taquilla->dependencia_id))
                ->orderByDesc('puntaje_prioridad')
                ->orderBy('fecha_solicitud')
                ->orderBy('id')
                ->get();

            $serviciosSede = Servicio::with([
                'reglasPrioridad' => fn ($q) => $q->where('reglas_prioridad.estado', 'activa')->orderBy('peso_prioridad'),
            ])
                ->where('dependencia_id', $taquilla->dependencia_id)
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get();

            $catalogoServiciosWalkIn = $serviciosSede->map(function (Servicio $servicio): array {
                return [
                    'id' => $servicio->id,
                    'nombre' => $servicio->nombre,
                    'prefijo_turno' => $servicio->prefijo_turno,
                    'reglas' => $servicio->reglasPrioridad->map(function (ReglaPrioridad $regla): array {
                        return [
                            'id' => $regla->id,
                            'nombre' => $regla->nombre,
                            'puntaje_calculado' => $regla->peso_prioridad * 10,
                        ];
                    })->values()->all(),
                ];
            })->values()->all();
        }

        $finalizadosHoy = Turno::where('usuario_staff_id', $staff->id)
            ->where('estado', 'finalizado')
            ->whereDate('fecha_fin_atencion', today())
            ->count();

        return view('dashboards.operador', [
            'staff' => $staff,
            'taquilla' => $taquilla,
            'taquillasDisponiblesPorSede' => $taquillasDisponiblesPorSede,
            'turnoActual' => $turnoActual,
            'turnosCola' => $turnosCola,
            'serviciosSede' => $serviciosSede,
            'catalogoServiciosWalkIn' => $catalogoServiciosWalkIn,
            'finalizadosHoy' => $finalizadosHoy,
        ]);
    }

    private function obtenerClientesPenalizados()
    {
        return Cliente::where('estado', 'penalizado')
            ->orWhere('puntaje_reputacion', '<', TurnoQueueService::UMBRAL_PENALIZACION)
            ->orderBy('puntaje_reputacion')
            ->orderBy('nombre')
            ->get();
    }
}
