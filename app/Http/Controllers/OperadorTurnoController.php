<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ConfirmacionAsistencia;
use App\Models\Notificacion;
use App\Models\RegistroHistorico;
use App\Models\ReglaPrioridad;
use App\Models\Servicio;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\UsuarioStaff;
use App\Services\TurnoQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OperadorTurnoController extends Controller
{
    public function __construct(private readonly TurnoQueueService $queueService) {}

    /**
     * Asigna y ocupa una taquilla disponible para el operador autenticado.
     */
    public function asignarTaquilla(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        $validated = $request->validate([
            'taquilla_id' => ['required', 'integer', 'exists:taquillas,id'],
        ]);

        try {
            $taquillaAsignada = DB::transaction(function () use ($staff, $validated): Taquilla {
                $actual = Taquilla::where('usuario_staff_id', $staff->id)
                    ->where('estado', 'ocupada')
                    ->lockForUpdate()
                    ->first();

                if ($actual) {
                    throw new \DomainException("Ya tienes ocupada la taquilla {$actual->nombre} ({$actual->codigo}). Libérala primero.");
                }

                $taquilla = Taquilla::with('dependencia')
                    ->where('id', $validated['taquilla_id'])
                    ->whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $staff->organizacion_id))
                    ->lockForUpdate()
                    ->first();

                if (! $taquilla || $taquilla->estado !== 'disponible') {
                    throw new \DomainException('La taquilla seleccionada ya no está disponible.');
                }

                $taquilla->usuario_staff_id = $staff->id;
                $taquilla->estado = 'ocupada';
                $taquilla->save();

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'TAQUILLA_ASIGNADA',
                    'descripcion' => "Operador {$staff->nombre} ocupó {$taquilla->nombre} ({$taquilla->codigo}) en {$taquilla->dependencia?->nombre}.",
                    'resultado' => 'ocupada',
                ]);

                return $taquilla;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Taquilla {$taquillaAsignada->nombre} ({$taquillaAsignada->codigo}) abierta correctamente.");
    }

    /**
     * Libera la taquilla ocupada actualmente por el operador autenticado.
     */
    public function liberarTaquilla(): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        try {
            $taquillaLiberada = DB::transaction(function () use ($staff): Taquilla {
                $taquilla = Taquilla::with('dependencia')
                    ->where('usuario_staff_id', $staff->id)
                    ->where('estado', 'ocupada')
                    ->lockForUpdate()
                    ->first();

                if (! $taquilla) {
                    throw new \DomainException('No tienes ninguna taquilla ocupada actualmente.');
                }

                $tieneTurnoEnCurso = Turno::where('usuario_staff_id', $staff->id)
                    ->whereIn('estado', ['llamado', 'en_atencion'])
                    ->lockForUpdate()
                    ->exists();

                if ($tieneTurnoEnCurso) {
                    throw new \DomainException('Finaliza o marca como ausente tu turno actual antes de cerrar la taquilla.');
                }

                $taquilla->usuario_staff_id = null;
                $taquilla->estado = 'disponible';
                $taquilla->save();

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'TAQUILLA_LIBERADA',
                    'descripcion' => "Operador {$staff->nombre} liberó {$taquilla->nombre} ({$taquilla->codigo}).",
                    'resultado' => 'disponible',
                ]);

                return $taquilla;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('info', "Has liberado {$taquillaLiberada->nombre} ({$taquillaLiberada->codigo}).");
    }

    /**
     * Llama al siguiente turno en espera de la sede (puntaje_prioridad DESC, fecha_solicitud ASC).
     */
    public function llamarSiguiente(): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        try {
            $turnoLlamado = DB::transaction(function () use ($staff): ?Turno {
                $taquilla = Taquilla::with('dependencia')
                    ->where('usuario_staff_id', $staff->id)
                    ->where('estado', 'ocupada')
                    ->lockForUpdate()
                    ->first();

                if (! $taquilla) {
                    throw new \DomainException('Debes ocupar una taquilla antes de llamar un turno.');
                }

                $turnoActual = Turno::where('usuario_staff_id', $staff->id)
                    ->whereIn('estado', ['llamado', 'en_atencion'])
                    ->lockForUpdate()
                    ->first();

                if ($turnoActual) {
                    throw new \DomainException("Ya tienes el turno {$turnoActual->codigo_turno} ({$turnoActual->estado}). Atiéndelo o márcalo ausente antes de llamar al siguiente.");
                }

                $siguiente = Turno::with(['cliente', 'servicio'])
                    ->where('estado', 'en_espera')
                    ->whereHas('servicio', fn ($q) => $q->where('dependencia_id', $taquilla->dependencia_id))
                    ->orderByDesc('puntaje_prioridad')
                    ->orderBy('fecha_solicitud')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (! $siguiente) {
                    return null;
                }

                $ahora = now();

                $siguiente->estado = 'llamado';
                $siguiente->taquilla_id = $taquilla->id;
                $siguiente->usuario_staff_id = $staff->id;
                $siguiente->fecha_llamado = $ahora;
                $siguiente->save();

                Notificacion::create([
                    'turno_id' => $siguiente->id,
                    'tipo' => 'llamado_taquilla',
                    'canal' => 'sms',
                    'mensaje' => "Turno {$siguiente->codigo_turno}: Acércate a {$taquilla->nombre}",
                    'fecha_envio' => $ahora,
                    'estado_envio' => 'enviado',
                ]);

                RegistroHistorico::create([
                    'turno_id' => $siguiente->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'TURNO_LLAMADO',
                    'descripcion' => "Turno {$siguiente->codigo_turno} llamado a {$taquilla->nombre} ({$taquilla->codigo}) con prioridad {$siguiente->puntaje_prioridad}.",
                    'resultado' => 'llamado',
                ]);

                return $siguiente;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        if (! $turnoLlamado) {
            return redirect()
                ->route('dashboard')
                ->with('info', 'No hay turnos en espera disponibles en tu sede en este momento.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Turno {$turnoLlamado->codigo_turno} llamado correctamente. Se envió notificación SMS al cliente.");
    }

    /**
     * Inicia la atención de un turno en estado llamado.
     */
    public function iniciarAtencion(Turno $turno): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        if ($turno->usuario_staff_id !== $staff->id) {
            abort(403, 'Este turno no está asignado a tu puesto de atención.');
        }

        try {
            DB::transaction(function () use ($turno, $staff): void {
                $turnoBloqueado = Turno::with('taquilla')->where('id', $turno->id)->lockForUpdate()->firstOrFail();

                if ($turnoBloqueado->estado !== 'llamado') {
                    throw new \DomainException('Solo puedes iniciar atención sobre un turno en estado llamado.');
                }

                $ahora = now();
                $turnoBloqueado->estado = 'en_atencion';
                $turnoBloqueado->fecha_inicio_atencion = $ahora;
                $turnoBloqueado->save();

                $taquillaNombre = $turnoBloqueado->taquilla?->nombre ?? 'taquilla';

                Notificacion::create([
                    'turno_id' => $turnoBloqueado->id,
                    'tipo' => 'inicio_atencion',
                    'canal' => 'sms',
                    'mensaje' => "Fluxxo SMS: Tu atención para el turno {$turnoBloqueado->codigo_turno} ha iniciado en {$taquillaNombre}.",
                    'fecha_envio' => $ahora,
                    'estado_envio' => 'enviado',
                ]);

                RegistroHistorico::create([
                    'turno_id' => $turnoBloqueado->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'ATENCION_INICIADA',
                    'descripcion' => "Atención iniciada para el turno {$turnoBloqueado->codigo_turno} en {$taquillaNombre}.",
                    'resultado' => 'en_atencion',
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Atención iniciada para el turno {$turno->codigo_turno}.");
    }

    /**
     * Finaliza la atención de un turno en estado en_atencion.
     */
    public function finalizarAtencion(Turno $turno): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        if ($turno->usuario_staff_id !== $staff->id) {
            abort(403, 'Este turno no está asignado a tu puesto de atención.');
        }

        try {
            DB::transaction(function () use ($turno, $staff): void {
                $turnoBloqueado = Turno::with('taquilla')->where('id', $turno->id)->lockForUpdate()->firstOrFail();

                if ($turnoBloqueado->estado !== 'en_atencion') {
                    throw new \DomainException('Solo puedes finalizar un turno que esté en atención.');
                }

                $ahora = now();
                $turnoBloqueado->estado = 'finalizado';
                $turnoBloqueado->fecha_fin_atencion = $ahora;
                $turnoBloqueado->save();

                Notificacion::create([
                    'turno_id' => $turnoBloqueado->id,
                    'tipo' => 'atencion_finalizada',
                    'canal' => 'sms',
                    'mensaje' => "Fluxxo SMS: Tu atención para el turno {$turnoBloqueado->codigo_turno} ha finalizado. ¡Gracias por utilizar Fluxxo!",
                    'fecha_envio' => $ahora,
                    'estado_envio' => 'enviado',
                ]);

                RegistroHistorico::create([
                    'turno_id' => $turnoBloqueado->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'ATENCION_FINALIZADA',
                    'descripcion' => "Atención finalizada satisfactoriamente para el turno {$turnoBloqueado->codigo_turno}.",
                    'resultado' => 'finalizado',
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Turno {$turno->codigo_turno} finalizado correctamente.");
    }

    /**
     * Marca como ausente un turno en estado llamado y aplica penalización de -15 pts al cliente.
     */
    public function marcarAusente(Turno $turno): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        if ($turno->usuario_staff_id !== $staff->id) {
            abort(403, 'Este turno no está asignado a tu puesto de atención.');
        }

        $puntajeRestante = null;

        try {
            DB::transaction(function () use ($turno, $staff, &$puntajeRestante): void {
                $turnoBloqueado = Turno::where('id', $turno->id)->lockForUpdate()->firstOrFail();

                if ($turnoBloqueado->estado !== 'llamado') {
                    throw new \DomainException('Solo puedes marcar como ausente un turno en estado llamado.');
                }

                $cliente = Cliente::where('id', $turnoBloqueado->cliente_id)->lockForUpdate()->firstOrFail();
                $ahora = now();

                $turnoBloqueado->estado = 'ausente';
                $turnoBloqueado->fecha_fin_atencion = $ahora;
                $turnoBloqueado->save();

                $puntajeRestante = max(0, $cliente->puntaje_reputacion - TurnoQueueService::PENALIZACION_PUNTOS);
                $cliente->puntaje_reputacion = $puntajeRestante;

                if ($puntajeRestante < TurnoQueueService::UMBRAL_PENALIZACION) {
                    $cliente->estado = 'penalizado';
                }

                $cliente->save();

                Notificacion::create([
                    'turno_id' => $turnoBloqueado->id,
                    'tipo' => 'inasistencia_turno',
                    'canal' => 'sms',
                    'mensaje' => "Fluxxo SMS: No te presentaste al llamado del turno {$turnoBloqueado->codigo_turno}. Se descontaron -15 pts de reputación (actual: {$puntajeRestante}/100).",
                    'fecha_envio' => $ahora,
                    'estado_envio' => 'enviado',
                ]);

                RegistroHistorico::create([
                    'turno_id' => $turnoBloqueado->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'TURNO_AUSENTE',
                    'descripcion' => "Cliente {$cliente->nombre} (CC {$cliente->cedula}) marcado como ausente en turno {$turnoBloqueado->codigo_turno} (-15 pts). Reputación: {$puntajeRestante}/100 ({$cliente->estado}).",
                    'resultado' => 'ausente',
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('info', "Turno {$turno->codigo_turno} marcado como ausente. Reputación del cliente actualizada a {$puntajeRestante}/100.");
    }

    /**
     * Registra un turno presencial (Walk-In) directamente en estado en_espera y aplica Aging si es prioritario.
     */
    public function registrarWalkIn(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        $validated = $request->validate([
            'cedula' => ['required', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:150'],
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'regla_prioridad_id' => ['nullable', 'integer', 'exists:reglas_prioridad,id'],
        ], [
            'cedula.required' => 'Ingresa la cédula del ciudadano.',
            'nombre.required' => 'Ingresa el nombre del ciudadano.',
            'servicio_id.required' => 'Selecciona el servicio solicitado.',
        ]);

        $taquilla = Taquilla::where('usuario_staff_id', $staff->id)
            ->where('estado', 'ocupada')
            ->first();

        if (! $taquilla) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Debes ocupar una taquilla antes de registrar un turno presencial.');
        }

        $servicio = Servicio::where('id', $validated['servicio_id'])
            ->where('dependencia_id', $taquilla->dependencia_id)
            ->where('estado', 'activo')
            ->first();

        if (! $servicio) {
            return redirect()
                ->route('dashboard')
                ->withInput()
                ->with('error', 'El servicio seleccionado no pertenece a la sede de tu taquilla activa.');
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
                    ->with('error', 'La regla de prioridad seleccionada no está disponible para ese servicio.');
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
            DB::transaction(function () use ($staff, $servicio, $regla, $validated, &$turnoCreado): void {
                $cedula = trim($validated['cedula']);
                $nombre = trim($validated['nombre']);
                $ahora = now();

                $cliente = Cliente::firstOrCreate(
                    ['cedula' => $cedula],
                    [
                        'nombre' => $nombre,
                        'telefono' => '0000000000',
                        'correo' => null,
                        'canal_notificacion_preferido' => 'sms',
                        'puntaje_reputacion' => 100,
                        'bloqueado_hasta' => null,
                        'estado' => 'activo',
                        'fecha_registro' => $ahora,
                    ]
                );

                $yaTieneActivo = Turno::where('cliente_id', $cliente->id)
                    ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
                    ->lockForUpdate()
                    ->exists();

                if ($yaTieneActivo) {
                    throw new \DomainException("El ciudadano {$cliente->nombre} (CC {$cliente->cedula}) ya tiene un turno activo en el sistema.");
                }

                $puntajePrioridad = $this->queueService->calcularPuntajePrioridad($regla);
                $codigoTurno = $this->queueService->generarCodigoTurno($servicio);

                $turno = Turno::create([
                    'servicio_id' => $servicio->id,
                    'cliente_id' => $cliente->id,
                    'usuario_staff_id' => null,
                    'taquilla_id' => null,
                    'regla_prioridad_id' => $regla?->id,
                    'codigo_turno' => $codigoTurno,
                    'origen_solicitud' => 'walk_in',
                    'puntaje_prioridad' => $puntajePrioridad,
                    'posicion_cola' => null,
                    'estado' => 'en_espera',
                    'fecha_solicitud' => $ahora,
                ]);

                $tokenCheckin = $this->queueService->generarTokenCheckin();

                ConfirmacionAsistencia::create([
                    'turno_id' => $turno->id,
                    'confirmado' => true,
                    'fecha_confirmacion' => $ahora,
                    'metodo_confirmacion' => 'presencial_sede',
                    'token_checkin' => $tokenCheckin,
                    'hora_checkin' => $ahora,
                    'observacion' => "Registro presencial (Walk-In) gestionado por {$staff->nombre}.",
                ]);

                $desplazados = $this->queueService->aplicarCompensacionAging($turno);

                $metricas = $this->queueService->calcularPosicionYEspera($turno);
                $turno->posicion_cola = $metricas['posicion'];
                $turno->save();

                RegistroHistorico::create([
                    'turno_id' => $turno->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'TURNO_PRESENCIAL_CREADO',
                    'descripcion' => "Turno presencial Walk-In {$turno->codigo_turno} creado para {$cliente->nombre} (CC {$cliente->cedula}) en {$servicio->nombre}. Compensados aging: {$desplazados}.",
                    'resultado' => 'en_espera',
                ]);

                $turnoCreado = $turno;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Turno presencial {$turnoCreado->codigo_turno} ingresado directamente a la fila de espera.");
    }

    /**
     * Valida presencialmente un código de turno o token QR para pasar de reservado a en_espera.
     */
    public function validarCheckin(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        $validated = $request->validate([
            'codigo_o_token' => ['required', 'string', 'max:100'],
        ], [
            'codigo_o_token.required' => 'Ingresa el código de turno o token QR del cliente.',
        ]);

        $taquilla = Taquilla::where('usuario_staff_id', $staff->id)
            ->where('estado', 'ocupada')
            ->first();

        if (! $taquilla) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Debes ocupar una taquilla antes de validar un Check-In.');
        }

        $busqueda = strtoupper(trim($validated['codigo_o_token']));
        $turnoValidado = null;
        $tokenConfirmado = null;

        try {
            DB::transaction(function () use ($staff, $taquilla, $busqueda, &$turnoValidado, &$tokenConfirmado): void {
                $turno = Turno::with(['confirmacionAsistencia', 'cliente', 'servicio'])
                    ->whereHas('servicio.dependencia', fn ($q) => $q->where('organizacion_id', $staff->organizacion_id))
                    ->where(function ($query) use ($busqueda): void {
                        $query->whereRaw('UPPER(codigo_turno) = ?', [$busqueda])
                            ->orWhereHas('confirmacionAsistencia', fn ($q) => $q->whereRaw('UPPER(token_checkin) = ?', [$busqueda]));
                    })
                    ->orderByRaw("CASE WHEN estado IN ('reservado', 'confirmado') THEN 0 ELSE 1 END")
                    ->latest('fecha_solicitud')
                    ->lockForUpdate()
                    ->first();

                if (! $turno) {
                    throw new \DomainException("No se encontró ningún turno con el código o token «{$busqueda}».");
                }

                if ($turno->estado === 'en_espera') {
                    throw new \DomainException("El turno {$turno->codigo_turno} ya completó su Check-In y se encuentra en fila de espera.");
                }

                if (! in_array($turno->estado, ['reservado', 'confirmado'], true)) {
                    $motivo = match ($turno->estado) {
                        'llamado', 'en_atencion' => 'ya está siendo atendido en taquilla',
                        'finalizado' => 'ya fue atendido y finalizado',
                        'cancelado' => 'fue cancelado previamente',
                        'ausente' => 'fue marcado como ausente',
                        default => "se encuentra en estado «{$turno->estado}»",
                    };

                    throw new \DomainException("El turno {$turno->codigo_turno} {$motivo} y no puede validar Check-In.");
                }

                $ahora = now();
                $tokenConfirmado = $turno->confirmacionAsistencia?->token_checkin ?: $this->queueService->generarTokenCheckin();

                ConfirmacionAsistencia::updateOrCreate(
                    ['turno_id' => $turno->id],
                    [
                        'confirmado' => true,
                        'fecha_confirmacion' => $ahora,
                        'metodo_confirmacion' => 'qr_sede',
                        'token_checkin' => $tokenConfirmado,
                        'hora_checkin' => $ahora,
                        'observacion' => "Check-In validado por QR/Token en {$taquilla->nombre} por {$staff->nombre}.",
                    ]
                );

                $turno->estado = 'en_espera';
                $turno->save();

                $desplazados = $this->queueService->aplicarCompensacionAging($turno);

                $metricas = $this->queueService->calcularPosicionYEspera($turno);
                $turno->posicion_cola = $metricas['posicion'];
                $turno->save();

                RegistroHistorico::create([
                    'turno_id' => $turno->id,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => $ahora,
                    'accion' => 'CHECKIN_QR_SEDE',
                    'descripcion' => "Check-In validado en sede (QR/Token {$tokenConfirmado}) para {$turno->cliente?->nombre} (CC {$turno->cliente?->cedula}), turno {$turno->codigo_turno}. Compensados aging: {$desplazados}.",
                    'resultado' => 'en_espera',
                ]);

                $turnoValidado = $turno;
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->route('dashboard')
                ->with('error', $exception->getMessage());
        }

        $nombreCiudadano = $turnoValidado->cliente?->nombre ?? 'Ciudadano';
        $cedulaCiudadano = $turnoValidado->cliente?->cedula ?? '—';

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "Check-In confirmado para {$nombreCiudadano} (CC {$cedulaCiudadano}) — Turno {$turnoValidado->codigo_turno} (Token {$tokenConfirmado}). Ya ingresó a la fila de espera."
            );
    }

    /**
     * Endpoint JSON para AJAX Polling de la cola de la sede del operador.
     */
    public function estadoCola(): JsonResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        $taquilla = Taquilla::with('dependencia')
            ->where('usuario_staff_id', $staff->id)
            ->where('estado', 'ocupada')
            ->first();

        if (! $taquilla) {
            return response()->json([
                'tiene_taquilla' => false,
                'contadores' => [
                    'en_espera' => 0,
                    'prioritarios' => 0,
                    'generales' => 0,
                    'finalizados_hoy' => 0,
                ],
                'cola' => [],
            ]);
        }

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

        $finalizadosHoy = Turno::where('usuario_staff_id', $staff->id)
            ->where('estado', 'finalizado')
            ->whereDate('fecha_fin_atencion', today())
            ->count();

        $prioritarios = $turnosCola->filter(fn (Turno $t) => $t->puntaje_prioridad > 10)->count();

        return response()->json([
            'tiene_taquilla' => true,
            'taquilla' => [
                'id' => $taquilla->id,
                'codigo' => $taquilla->codigo,
                'nombre' => $taquilla->nombre,
                'dependencia' => $taquilla->dependencia?->nombre ?? '—',
            ],
            'contadores' => [
                'en_espera' => $turnosCola->count(),
                'prioritarios' => $prioritarios,
                'generales' => $turnosCola->count() - $prioritarios,
                'finalizados_hoy' => $finalizadosHoy,
            ],
            'cola' => $turnosCola->values()->map(function (Turno $turno, int $index): array {
                $referenciaEspera = $turno->confirmacionAsistencia?->hora_checkin ?? $turno->fecha_solicitud;
                $esperaMin = $referenciaEspera ? (int) max(0, $referenciaEspera->diffInMinutes(now())) : 0;

                return [
                    'posicion' => $index + 1,
                    'id' => $turno->id,
                    'codigo_turno' => $turno->codigo_turno,
                    'cliente_nombre' => $turno->cliente?->nombre ?? '—',
                    'cliente_cedula' => $turno->cliente?->cedula ?? '—',
                    'servicio_nombre' => $turno->servicio?->nombre ?? '—',
                    'regla_nombre' => $turno->reglaPrioridad?->nombre ?? 'General',
                    'puntaje_prioridad' => $turno->puntaje_prioridad,
                    'origen_solicitud' => $turno->origen_solicitud,
                    'hora_solicitud' => $turno->fecha_solicitud?->format('H:i'),
                    'espera_min' => $esperaMin,
                    'reajustes_count' => (int) ($turno->reajustes_count ?? 0),
                ];
            }),
        ]);
    }
}
