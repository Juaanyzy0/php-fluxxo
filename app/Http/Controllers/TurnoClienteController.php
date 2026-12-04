<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ConfirmacionAsistencia;
use App\Models\HorarioAtencion;
use App\Models\Notificacion;
use App\Models\RegistroHistorico;
use App\Models\ReglaPrioridad;
use App\Models\Servicio;
use App\Models\Turno;
use App\Services\TurnoQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TurnoClienteController extends Controller
{
    public function __construct(private readonly TurnoQueueService $queueService) {}

    /**
     * Devuelve en JSON las franjas horarias reales de hoy para un servicio con cupos y hora estimada.
     */
    public function horariosDisponibles(Servicio $servicio): JsonResponse
    {
        if ($servicio->estado !== 'activo') {
            return response()->json([
                'servicio_id' => $servicio->id,
                'servicio_nombre' => $servicio->nombre,
                'horarios' => [],
                'mensaje' => 'El servicio seleccionado no se encuentra activo.',
            ]);
        }

        $ahora = now();
        $horarios = $this->queueService->construirHorariosDisponiblesHoy($servicio, $ahora);
        $taquillasActivas = $this->queueService->contarTaquillasActivasSede($servicio->dependencia_id);

        return response()->json([
            'servicio_id' => $servicio->id,
            'servicio_nombre' => $servicio->nombre,
            'dia_actual' => ucfirst($this->queueService->diaSemanaActualNormalizado($ahora)),
            'fecha_actual' => $ahora->toDateString(),
            'hora_actual' => $ahora->format('h:i A'),
            'taquillas_activas' => $taquillasActivas,
            'horarios' => $horarios,
        ]);
    }

    /**
     * Solicita un nuevo turno remoto para el cliente autenticado.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Cliente $cliente */
        $cliente = Auth::guard('cliente')->user()->fresh();

        if ($cliente->estado === 'penalizado' || $cliente->puntaje_reputacion < TurnoQueueService::UMBRAL_PENALIZACION) {
            return redirect()
                ->route('dashboard')
                ->with(
                    'error',
                    "Tu cuenta se encuentra bloqueada por reputación baja ({$cliente->puntaje_reputacion}/100). Debes gestionar tu rehabilitación administrativa con la organización."
                );
        }

        $validated = $request->validate([
            'dependencia_id' => ['required', 'integer', 'exists:dependencias,id'],
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'regla_prioridad_id' => ['nullable', 'integer', 'exists:reglas_prioridad,id'],
            'horario_atencion_id' => ['required', 'integer', 'exists:horarios_atencion,id'],
        ], [
            'dependencia_id.required' => 'Debes seleccionar una sede.',
            'servicio_id.required' => 'Debes seleccionar un servicio.',
            'horario_atencion_id.required' => 'Debes seleccionar una franja horaria disponible.',
            'horario_atencion_id.exists' => 'La franja horaria seleccionada no existe.',
        ]);

        $servicio = Servicio::where('id', $validated['servicio_id'])
            ->where('dependencia_id', $validated['dependencia_id'])
            ->where('estado', 'activo')
            ->whereHas('dependencia', fn ($q) => $q->where('estado', 'activa'))
            ->first();

        if (! $servicio) {
            return redirect()
                ->route('dashboard')
                ->withInput()
                ->with('error', 'El servicio seleccionado no pertenece a una sede activa o no está disponible.');
        }

        $regla = null;
        if (! empty($validated['regla_prioridad_id'])) {
            $regla = $servicio->reglasPrioridad()
                ->where('reglas_prioridad.id', $validated['regla_prioridad_id'])
                ->where('reglas_prioridad.estado', 'activa')
                ->first();

            if (! $regla) {
                return redirect()
                    ->route('dashboard')
                    ->withInput()
                    ->with('error', 'El tipo de atención seleccionado no es válido para este servicio.');
            }
        } else {
            /** @var ReglaPrioridad|null $regla */
            $regla = $servicio->reglasPrioridad()
                ->where('reglas_prioridad.estado', 'activa')
                ->orderBy('peso_prioridad')
                ->first();
        }

        $turnoCreado = null;

        try {
            DB::transaction(function () use ($cliente, $servicio, $regla, $validated, &$turnoCreado): void {
                $clienteBloqueado = Cliente::where('id', $cliente->id)->lockForUpdate()->firstOrFail();

                if ($clienteBloqueado->estado === 'penalizado' || $clienteBloqueado->puntaje_reputacion < TurnoQueueService::UMBRAL_PENALIZACION) {
                    throw new \DomainException("Tu cuenta está penalizada ({$clienteBloqueado->puntaje_reputacion}/100). Gestiona tu rehabilitación administrativa.");
                }

                $ahora = now();

                $yaTieneActivo = Turno::where('cliente_id', $clienteBloqueado->id)
                    ->whereDate('fecha_solicitud', $ahora->toDateString())
                    ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
                    ->lockForUpdate()
                    ->exists();

                if ($yaTieneActivo) {
                    throw new \DomainException('Ya tienes un turno activo en curso hoy. Solo puedes tener 1 turno activo a la vez.');
                }

                $horario = HorarioAtencion::where('id', $validated['horario_atencion_id'])
                    ->where('servicio_id', $servicio->id)
                    ->where('estado', 'activo')
                    ->lockForUpdate()
                    ->first();

                if (! $horario) {
                    throw new \DomainException('La franja horaria seleccionada no pertenece a este servicio o no está activa.');
                }

                $franjasHoy = $this->queueService->obtenerHorariosActivosHoy($servicio, $ahora);
                if (! $franjasHoy->contains('id', $horario->id)) {
                    throw new \DomainException('La franja horaria seleccionada no aplica para el día de hoy.');
                }

                if ($ahora->format('H:i:s') >= $horario->hora_fin) {
                    throw new \DomainException('La franja horaria seleccionada ya cerró por la hora del día. Por favor elige otro horario.');
                }

                $turnosValidosHoy = Turno::where('servicio_id', $servicio->id)
                    ->whereDate('fecha_solicitud', $ahora->toDateString())
                    ->whereNotIn('estado', ['cancelado', 'ausente'])
                    ->lockForUpdate()
                    ->get(['id', 'fecha_solicitud']);

                $ocupados = $this->queueService->contarTurnosOcupadosEnFranja($servicio, $horario, $franjasHoy, $ahora, $turnosValidosHoy);
                $cuposDisponibles = max(0, (int) $horario->cupos_por_franja - $ocupados);

                if ($cuposDisponibles <= 0) {
                    throw new \DomainException('Los cupos para la franja horaria seleccionada ya se encuentran llenos. Elige otro horario disponible.');
                }

                $puntajePrioridad = $this->queueService->calcularPuntajePrioridad($regla);
                $codigoTurno = $this->queueService->generarCodigoTurno($servicio);

                $turno = Turno::create([
                    'servicio_id' => $servicio->id,
                    'cliente_id' => $clienteBloqueado->id,
                    'usuario_staff_id' => null,
                    'taquilla_id' => null,
                    'regla_prioridad_id' => $regla?->id,
                    'codigo_turno' => $codigoTurno,
                    'origen_solicitud' => 'remoto',
                    'puntaje_prioridad' => $puntajePrioridad,
                    'posicion_cola' => null,
                    'estado' => 'reservado',
                    'fecha_solicitud' => $ahora,
                ]);

                $tokenCheckin = $this->queueService->generarTokenCheckin();

                ConfirmacionAsistencia::create([
                    'turno_id' => $turno->id,
                    'confirmado' => false,
                    'fecha_confirmacion' => null,
                    'metodo_confirmacion' => 'pendiente',
                    'token_checkin' => $tokenCheckin,
                    'hora_checkin' => null,
                    'observacion' => null,
                ]);

                Notificacion::create([
                    'turno_id' => $turno->id,
                    'tipo' => 'recordatorio_checkin',
                    'canal' => 'sms',
                    'mensaje' => "Fluxxo SMS a {$clienteBloqueado->telefono}: Tu turno {$turno->codigo_turno} está RESERVADO. Confirma tu llegada (Check-In) para ingresar a la fila.",
                    'fecha_envio' => $ahora,
                    'estado_envio' => 'enviado',
                ]);

                RegistroHistorico::create([
                    'turno_id' => $turno->id,
                    'usuario_staff_id' => null,
                    'fecha' => $ahora,
                    'accion' => 'TURNO_RESERVADO',
                    'descripcion' => "Turno remoto {$turno->codigo_turno} reservado por {$clienteBloqueado->nombre} (CC {$clienteBloqueado->cedula}) para {$servicio->nombre} (franja {$horario->hora_inicio}-{$horario->hora_fin}).",
                    'resultado' => 'reservado',
                ]);

                $turnoCreado = $turno;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "¡Turno {$turnoCreado->codigo_turno} reservado exitosamente! Confirma tu llegada (Check-In) cuando estés listo para ingresar a la fila."
            );
    }

    /**
     * Confirma la llegada (Check-In) del cliente, ingresa el turno a la cola y aplica Aging si es prioritario.
     */
    public function checkin(Turno $turno): RedirectResponse
    {
        /** @var Cliente $cliente */
        $cliente = Auth::guard('cliente')->user();

        if ($turno->cliente_id !== $cliente->id) {
            abort(403, 'No tienes permiso para confirmar este turno.');
        }

        if ($turno->estado !== 'reservado') {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Solo los turnos en estado reservado pueden confirmar Check-In.');
        }

        $tokenGenerado = null;
        $desplazados = 0;

        try {
            DB::transaction(function () use ($turno, &$tokenGenerado, &$desplazados): void {
                $turnoBloqueado = Turno::with('confirmacionAsistencia')
                    ->where('id', $turno->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($turnoBloqueado->estado !== 'reservado') {
                    throw new \DomainException('Este turno ya realizó Check-In o cambió de estado.');
                }

                $ahora = now();
                $tokenGenerado = $turnoBloqueado->confirmacionAsistencia?->token_checkin
                    ?: $this->queueService->generarTokenCheckin();

                ConfirmacionAsistencia::updateOrCreate(
                    ['turno_id' => $turnoBloqueado->id],
                    [
                        'confirmado' => true,
                        'fecha_confirmacion' => $ahora,
                        'metodo_confirmacion' => 'portal_cliente',
                        'token_checkin' => $tokenGenerado,
                        'hora_checkin' => $ahora,
                        'observacion' => 'Check-In confirmado por el cliente desde el portal web.',
                    ]
                );

                $turnoBloqueado->estado = 'en_espera';
                $turnoBloqueado->save();

                $desplazados = $this->queueService->aplicarCompensacionAging($turnoBloqueado);

                $metricas = $this->queueService->calcularPosicionYEspera($turnoBloqueado);
                $turnoBloqueado->posicion_cola = $metricas['posicion'];
                $turnoBloqueado->save();

                RegistroHistorico::create([
                    'turno_id' => $turnoBloqueado->id,
                    'usuario_staff_id' => null,
                    'fecha' => $ahora,
                    'accion' => 'CHECKIN_CONFIRMADO',
                    'descripcion' => "Check-In confirmado desde portal cliente (token {$tokenGenerado}). Turnos compensados por aging: {$desplazados}.",
                    'resultado' => 'en_espera',
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "¡Check-In confirmado! Tu código de verificación es {$tokenGenerado} y ya ingresaste a la fila de espera."
            );
    }

    /**
     * Cancela el turno del cliente aplicando exención inteligente si fue desplazado por prioridad.
     */
    public function cancelar(Turno $turno): RedirectResponse
    {
        /** @var Cliente $cliente */
        $cliente = Auth::guard('cliente')->user();

        if ($turno->cliente_id !== $cliente->id) {
            abort(403, 'No tienes permiso para cancelar este turno.');
        }

        if (! in_array($turno->estado, ['reservado', 'en_espera'], true)) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Solo puedes cancelar turnos en estado reservado o en espera.');
        }

        $fueDesplazado = false;
        $puntajeFinal = $cliente->puntaje_reputacion;

        try {
            DB::transaction(function () use ($turno, $cliente, &$fueDesplazado, &$puntajeFinal): void {
                $turnoBloqueado = Turno::where('id', $turno->id)->lockForUpdate()->firstOrFail();
                $clienteBloqueado = Cliente::where('id', $cliente->id)->lockForUpdate()->firstOrFail();

                if (! in_array($turnoBloqueado->estado, ['reservado', 'en_espera'], true)) {
                    throw new \DomainException('Este turno ya no puede ser cancelado en su estado actual.');
                }

                $ahora = now();
                $fueDesplazado = $turnoBloqueado->notificaciones()
                    ->where('tipo', 'reajuste_cola')
                    ->exists();

                $turnoBloqueado->estado = 'cancelado';
                $turnoBloqueado->save();

                if ($fueDesplazado) {
                    $puntajeFinal = $clienteBloqueado->puntaje_reputacion;

                    RegistroHistorico::create([
                        'turno_id' => $turnoBloqueado->id,
                        'usuario_staff_id' => null,
                        'fecha' => $ahora,
                        'accion' => 'TURNO_CANCELADO_SIN_PENALIZACION',
                        'descripcion' => "Turno {$turnoBloqueado->codigo_turno} cancelado sin penalización por reajuste previo de prioridad (reajuste_cola).",
                        'resultado' => 'cancelado',
                    ]);
                } else {
                    $puntajeFinal = max(0, $clienteBloqueado->puntaje_reputacion - TurnoQueueService::PENALIZACION_PUNTOS);
                    $clienteBloqueado->puntaje_reputacion = $puntajeFinal;

                    if ($puntajeFinal < TurnoQueueService::UMBRAL_PENALIZACION) {
                        $clienteBloqueado->estado = 'penalizado';
                    }

                    $clienteBloqueado->save();

                    RegistroHistorico::create([
                        'turno_id' => $turnoBloqueado->id,
                        'usuario_staff_id' => null,
                        'fecha' => $ahora,
                        'accion' => 'TURNO_CANCELADO_CLIENTE',
                        'descripcion' => "Turno {$turnoBloqueado->codigo_turno} cancelado por el cliente (-15 pts). Reputación resultante: {$puntajeFinal}/100 ({$clienteBloqueado->estado}).",
                        'resultado' => 'cancelado',
                    ]);
                }
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        if ($fueDesplazado) {
            return redirect()
                ->route('dashboard')
                ->with('info', "Turno {$turno->codigo_turno} cancelado sin penalización (0 pts) por haber sido reajustado en fila.");
        }

        $mensaje = "Turno {$turno->codigo_turno} cancelado (-15 pts). Tu reputación actual es {$puntajeFinal}/100.";
        if ($puntajeFinal < TurnoQueueService::UMBRAL_PENALIZACION) {
            $mensaje .= ' Tu cuenta pasó a estado penalizado; gestiona tu rehabilitación administrativa.';
        }

        return redirect()
            ->route('dashboard')
            ->with('info', $mensaje);
    }

    /**
     * Endpoint JSON para AJAX Polling del turno activo del cliente.
     */
    public function estadoActivo(): JsonResponse
    {
        /** @var Cliente $cliente */
        $cliente = Auth::guard('cliente')->user()->fresh();

        $turnoActivo = Turno::with(['servicio.dependencia', 'taquilla', 'reglaPrioridad', 'confirmacionAsistencia'])
            ->where('cliente_id', $cliente->id)
            ->whereDate('fecha_solicitud', today())
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->latest('fecha_solicitud')
            ->first();

        if (! $turnoActivo) {
            return response()->json([
                'activo' => false,
                'cliente' => [
                    'estado' => $cliente->estado,
                    'puntaje_reputacion' => $cliente->puntaje_reputacion,
                    'penalizado' => $cliente->estado === 'penalizado' || $cliente->puntaje_reputacion < TurnoQueueService::UMBRAL_PENALIZACION,
                ],
                'turno' => null,
                'ultima_notificacion' => null,
            ]);
        }

        $metricas = $this->queueService->calcularPosicionYEspera($turnoActivo);
        $ultimaNotificacion = $turnoActivo->notificaciones()
            ->latest('fecha_envio')
            ->latest('id')
            ->first();
        $fueDesplazado = $turnoActivo->notificaciones()
            ->where('tipo', 'reajuste_cola')
            ->exists();

        return response()->json([
            'activo' => true,
            'cliente' => [
                'estado' => $cliente->estado,
                'puntaje_reputacion' => $cliente->puntaje_reputacion,
                'penalizado' => $cliente->estado === 'penalizado' || $cliente->puntaje_reputacion < TurnoQueueService::UMBRAL_PENALIZACION,
            ],
            'turno' => [
                'id' => $turnoActivo->id,
                'codigo_turno' => $turnoActivo->codigo_turno,
                'estado' => $turnoActivo->estado,
                'estado_label' => $this->queueService->etiquetaEstado($turnoActivo->estado),
                'puntaje_prioridad' => $turnoActivo->puntaje_prioridad,
                'tipo_atencion' => $turnoActivo->reglaPrioridad?->nombre ?? 'General',
                'servicio' => $turnoActivo->servicio?->nombre ?? 'Servicio',
                'sede' => $turnoActivo->servicio?->dependencia?->nombre ?? '—',
                'taquilla' => $turnoActivo->taquilla ? "{$turnoActivo->taquilla->nombre} ({$turnoActivo->taquilla->codigo})" : 'Por asignar',
                'token_checkin' => $turnoActivo->confirmacionAsistencia?->token_checkin,
                'qr_valor' => $turnoActivo->confirmacionAsistencia?->token_checkin ?: $turnoActivo->codigo_turno,
                'posicion_cola' => $metricas['posicion'],
                'tiempo_estimado_min' => $metricas['tiempo_estimado_min'],
                'hora_estimada_atencion' => $metricas['hora_estimada'],
                'hora_sugerida_llegada' => $metricas['hora_llegada'],
                'fue_desplazado' => $fueDesplazado,
                'puede_checkin' => $turnoActivo->estado === 'reservado',
                'puede_cancelar' => in_array($turnoActivo->estado, ['reservado', 'en_espera'], true),
            ],
            'ultima_notificacion' => $ultimaNotificacion ? [
                'id' => $ultimaNotificacion->id,
                'tipo' => $ultimaNotificacion->tipo,
                'canal' => strtoupper($ultimaNotificacion->canal),
                'mensaje' => $ultimaNotificacion->mensaje,
                'fecha_envio' => $ultimaNotificacion->fecha_envio?->format('h:i A'),
            ] : null,
        ]);
    }

    /**
     * Actualiza los datos personales del cliente autenticado desde la pestaña Mi Perfil.
     */
    public function actualizarPerfil(Request $request): RedirectResponse
    {
        /** @var Cliente $cliente */
        $cliente = Auth::guard('cliente')->user()->fresh();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'cedula' => ['required', 'string', 'max:30', Rule::unique('clientes', 'cedula')->ignore($cliente->id)],
            'telefono' => ['required', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:150'],
        ], [
            'nombre.required' => 'Ingresa tu nombre completo.',
            'cedula.required' => 'Ingresa tu número de cédula.',
            'cedula.unique' => 'Esa cédula ya está registrada en otra cuenta.',
            'telefono.required' => 'Ingresa tu número de celular.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
        ]);

        $cliente->update([
            'nombre' => trim($validated['nombre']),
            'cedula' => trim($validated['cedula']),
            'telefono' => trim($validated['telefono']),
            'correo' => filled($validated['correo'] ?? null) ? trim($validated['correo']) : null,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Tus datos de perfil se actualizaron correctamente.')
            ->with('active_tab', 'perfil');
    }
}
