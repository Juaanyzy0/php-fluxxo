<?php

namespace App\Services;

use App\Models\ConfirmacionAsistencia;
use App\Models\HorarioAtencion;
use App\Models\Notificacion;
use App\Models\ReglaPrioridad;
use App\Models\Servicio;
use App\Models\Taquilla;
use App\Models\Turno;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TurnoQueueService
{
    public const ESTADOS_ACTIVOS = [
        'reservado',
        'confirmado',
        'en_espera',
        'llamado',
        'en_atencion',
    ];

    public const PUNTOS_AGING = 35;

    public const PENALIZACION_PUNTOS = 15;

    public const UMBRAL_PENALIZACION = 50;

    /**
     * Normaliza un día de la semana en español (sin tildes y en minúsculas).
     */
    public function normalizarDiaSemana(?string $dia): string
    {
        $texto = mb_strtolower(trim((string) $dia), 'UTF-8');

        return strtr($texto, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
        ]);
    }

    /**
     * Devuelve el nombre normalizado del día actual en español (lunes..domingo).
     */
    public function diaSemanaActualNormalizado(?Carbon $ahora = null): string
    {
        $fecha = $ahora ?? now();
        $mapa = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];

        return $mapa[$fecha->dayOfWeek];
    }

    /**
     * Obtiene las franjas activas de HorarioAtencion vigentes para el servicio en el día de hoy.
     * Prioriza horarios especiales activos de la fecha de hoy sobre los regulares.
     *
     * @return Collection<int, HorarioAtencion>
     */
    public function obtenerHorariosActivosHoy(Servicio $servicio, ?Carbon $ahora = null): Collection
    {
        $fecha = $ahora ?? now();

        $especiales = HorarioAtencion::where('servicio_id', $servicio->id)
            ->where('estado', 'activo')
            ->where('es_especial', true)
            ->whereDate('fecha_especifica', $fecha->toDateString())
            ->orderBy('hora_inicio')
            ->get();

        if ($especiales->isNotEmpty()) {
            return $especiales;
        }

        $diaHoy = $this->diaSemanaActualNormalizado($fecha);

        return HorarioAtencion::where('servicio_id', $servicio->id)
            ->where('estado', 'activo')
            ->where('es_especial', false)
            ->orderBy('hora_inicio')
            ->get()
            ->filter(fn (HorarioAtencion $h): bool => $this->normalizarDiaSemana($h->dia_semana) === $diaHoy)
            ->values();
    }

    /**
     * Calcula la cantidad de taquillas activas (ocupada o disponible) de una sede.
     */
    public function contarTaquillasActivasSede(?int $dependenciaId): int
    {
        if (! $dependenciaId) {
            return 1;
        }

        return max(
            1,
            Taquilla::where('dependencia_id', $dependenciaId)
                ->whereIn('estado', ['ocupada', 'disponible'])
                ->count()
        );
    }

    /**
     * Calcula cuántos turnos válidos de hoy (no cancelados ni ausentes) ocupan cupo en una franja horaria.
     *
     * @param  Collection<int, HorarioAtencion>  $franjasHoy
     * @param  Collection<int, Turno>|null  $turnosValidosHoy
     */
    public function contarTurnosOcupadosEnFranja(
        Servicio $servicio,
        HorarioAtencion $horario,
        Collection $franjasHoy,
        ?Carbon $ahora = null,
        ?Collection $turnosValidosHoy = null
    ): int {
        $fecha = $ahora ?? now();

        $turnos = $turnosValidosHoy ?? Turno::where('servicio_id', $servicio->id)
            ->whereDate('fecha_solicitud', $fecha->toDateString())
            ->whereNotIn('estado', ['cancelado', 'ausente'])
            ->get(['id', 'fecha_solicitud']);

        if ($franjasHoy->count() <= 1) {
            return $turnos->count();
        }

        $primeraFranja = $franjasHoy->first();
        $esPrimera = $primeraFranja && $primeraFranja->id === $horario->id;

        return $turnos->filter(function (Turno $turno) use ($horario, $esPrimera, $primeraFranja): bool {
            $horaTurno = $turno->fecha_solicitud?->format('H:i:s');
            if (! $horaTurno) {
                return false;
            }

            if ($horaTurno >= $horario->hora_inicio && $horaTurno < $horario->hora_fin) {
                return true;
            }

            // Si el ciudadano reservó antes de que abra la primera franja del día, consume cupo de esa primera franja
            if ($esPrimera && $primeraFranja && $horaTurno < $primeraFranja->hora_inicio) {
                return true;
            }

            return false;
        })->count();
    }

    /**
     * Evalúa cupos, vigencia y hora estimada para cada franja horaria activa de hoy.
     *
     * @return array<int, array<string, mixed>>
     */
    public function construirHorariosDisponiblesHoy(Servicio $servicio, ?Carbon $ahora = null): array
    {
        $fecha = $ahora ?? now();
        $franjasHoy = $this->obtenerHorariosActivosHoy($servicio, $fecha);

        if ($franjasHoy->isEmpty()) {
            return [];
        }

        $taquillasActivas = $this->contarTaquillasActivasSede($servicio->dependencia_id);

        $turnosValidosHoy = Turno::where('servicio_id', $servicio->id)
            ->whereDate('fecha_solicitud', $fecha->toDateString())
            ->whereNotIn('estado', ['cancelado', 'ausente'])
            ->get(['id', 'estado', 'fecha_solicitud']);

        $turnosEnEsperaDelServicioHoy = $turnosValidosHoy
            ->where('estado', 'en_espera')
            ->count();

        $duracionUnidad = ($servicio->duracion_min ?? 15) + ($servicio->holgura_min ?? 0);
        $bloquesEspera = intdiv($turnosEnEsperaDelServicioHoy, $taquillasActivas);
        $minutosEspera = $bloquesEspera * $duracionUnidad;

        return $franjasHoy->map(function (HorarioAtencion $horario) use (
            $servicio,
            $franjasHoy,
            $fecha,
            $turnosValidosHoy,
            $minutosEspera
        ): array {
            $vigente = $fecha->format('H:i:s') < $horario->hora_fin;
            $ocupados = $this->contarTurnosOcupadosEnFranja($servicio, $horario, $franjasHoy, $fecha, $turnosValidosHoy);
            $cuposDisponibles = max(0, (int) $horario->cupos_por_franja - $ocupados);

            $inicioFranja = Carbon::parse($fecha->toDateString().' '.$horario->hora_inicio, config('app.timezone'));
            $horaBase = $fecha->greaterThan($inicioFranja) ? $fecha->copy() : $inicioFranja->copy();
            $horaEstimada = $horaBase->copy()->addMinutes($minutosEspera)->format('h:i A');

            return [
                'id' => $horario->id,
                'hora_inicio' => $horario->hora_inicio,
                'hora_fin' => $horario->hora_fin,
                'hora_inicio_fmt' => Carbon::parse($horario->hora_inicio, config('app.timezone'))->format('h:i A'),
                'hora_fin_fmt' => Carbon::parse($horario->hora_fin, config('app.timezone'))->format('h:i A'),
                'cupos_por_franja' => (int) $horario->cupos_por_franja,
                'turnos_ocupados' => $ocupados,
                'cupos_disponibles' => $cuposDisponibles,
                'hora_estimada' => $horaEstimada,
                'vigente' => $vigente,
                'es_especial' => (bool) $horario->es_especial,
            ];
        })->values()->all();
    }

    /**
     * Calcula el puntaje inicial de prioridad a partir de la regla seleccionada.
     */
    public function calcularPuntajePrioridad(?ReglaPrioridad $regla): int
    {
        return ($regla?->peso_prioridad ?? 1) * 10;
    }

    /**
     * Genera el código de turno del día usando el prefijo del servicio y un consecutivo de 3 dígitos (ej. A-005).
     * Debe llamarse dentro de DB::transaction().
     */
    public function generarCodigoTurno(Servicio $servicio): string
    {
        $prefijo = strtoupper(trim($servicio->prefijo_turno));

        $codigosHoy = Turno::where('servicio_id', $servicio->id)
            ->whereDate('fecha_solicitud', today())
            ->lockForUpdate()
            ->pluck('codigo_turno');

        $maxConsecutivo = 0;

        foreach ($codigosHoy as $codigo) {
            if (preg_match('/-(\d+)$/', (string) $codigo, $matches)) {
                $maxConsecutivo = max($maxConsecutivo, (int) $matches[1]);
            }
        }

        $consecutivo = max($codigosHoy->count(), $maxConsecutivo) + 1;

        return sprintf('%s-%03d', $prefijo, $consecutivo);
    }

    /**
     * Genera un token alfanumérico único de 8 caracteres en mayúsculas para Check-In.
     */
    public function generarTokenCheckin(): string
    {
        do {
            $token = Str::upper(Str::random(8));
        } while (ConfirmacionAsistencia::where('token_checkin', $token)->exists());

        return $token;
    }

    /**
     * Aplica compensación Anti-Inanición (Aging) de +35 pts a turnos en_espera de hoy del mismo servicio
     * con menor puntaje de prioridad cuando ingresa un turno prioritario (> 10 pts),
     * y registra una notificación SMS de reajuste_cola para cada turno desplazado.
     * Debe llamarse dentro de DB::transaction().
     */
    public function aplicarCompensacionAging(Turno $turnoPrioritario): int
    {
        if ($turnoPrioritario->puntaje_prioridad <= 10) {
            return 0;
        }

        $desplazados = Turno::where('servicio_id', $turnoPrioritario->servicio_id)
            ->where('id', '!=', $turnoPrioritario->id)
            ->where('estado', 'en_espera')
            ->whereDate('fecha_solicitud', today())
            ->where('puntaje_prioridad', '<', $turnoPrioritario->puntaje_prioridad)
            ->lockForUpdate()
            ->get();

        $ahora = now();

        foreach ($desplazados as $desplazado) {
            $desplazado->puntaje_prioridad = $desplazado->puntaje_prioridad + self::PUNTOS_AGING;
            $desplazado->save();

            Notificacion::create([
                'turno_id' => $desplazado->id,
                'tipo' => 'reajuste_cola',
                'canal' => 'sms',
                'mensaje' => "Fluxxo SMS: Ingresó una atención prioritaria. Tu turno {$desplazado->codigo_turno} ajustó su tiempo estimado y ganó +35 pts de prioridad en fila. Si este horario no te sirve, puedes cancelar sin penalización.",
                'fecha_envio' => $ahora,
                'estado_envio' => 'enviado',
            ]);
        }

        return $desplazados->count();
    }

    /**
     * Calcula la posición en tiempo real (solo turnos de hoy), los minutos de espera divididos
     * entre taquillas activas de la sede, la hora estimada de atención y la hora sugerida de llegada.
     *
     * @return array{
     *     posicion: int|null,
     *     tiempo_estimado_min: int,
     *     hora_estimada: string,
     *     hora_llegada: string
     * }
     */
    public function calcularPosicionYEspera(Turno $turno): array
    {
        $turno->loadMissing('servicio');
        $ahora = now();

        if (in_array($turno->estado, ['llamado', 'en_atencion'], true)) {
            return [
                'posicion' => 0,
                'tiempo_estimado_min' => 0,
                'hora_estimada' => '¡Ahora!',
                'hora_llegada' => 'Acércate ahora',
            ];
        }

        if (! in_array($turno->estado, ['reservado', 'confirmado', 'en_espera'], true)) {
            return [
                'posicion' => null,
                'tiempo_estimado_min' => 0,
                'hora_estimada' => '—',
                'hora_llegada' => '—',
            ];
        }

        $delante = Turno::where('servicio_id', $turno->servicio_id)
            ->where('estado', 'en_espera')
            ->whereDate('fecha_solicitud', $ahora->toDateString())
            ->where('id', '!=', $turno->id)
            ->where(function ($query) use ($turno): void {
                $query->where('puntaje_prioridad', '>', $turno->puntaje_prioridad)
                    ->orWhere(function ($sameScore) use ($turno): void {
                        $sameScore->where('puntaje_prioridad', $turno->puntaje_prioridad)
                            ->where(function ($earlier) use ($turno): void {
                                $earlier->where('fecha_solicitud', '<', $turno->fecha_solicitud)
                                    ->orWhere(function ($sameTime) use ($turno): void {
                                        $sameTime->where('fecha_solicitud', $turno->fecha_solicitud)
                                            ->where('id', '<', $turno->id);
                                    });
                            });
                    });
            })
            ->count();

        $posicion = $delante + 1;
        $taquillasActivas = $this->contarTaquillasActivasSede($turno->servicio?->dependencia_id);
        $duracionMin = $turno->servicio?->duracion_min ?? 15;
        $holguraMin = $turno->servicio?->holgura_min ?? 0;

        $bloquesEspera = intdiv(max(0, $posicion - 1), $taquillasActivas);
        $minutosEspera = $bloquesEspera * ($duracionMin + $holguraMin);

        if ($posicion === 1) {
            $enAtencionSedeHoy = Turno::where('estado', 'en_atencion')
                ->whereDate('fecha_solicitud', $ahora->toDateString())
                ->whereHas('servicio', fn ($q) => $q->where('dependencia_id', $turno->servicio?->dependencia_id))
                ->count();

            if ($enAtencionSedeHoy >= $taquillasActivas) {
                $minutosEspera += $duracionMin;
            }
        }

        return [
            'posicion' => $posicion,
            'tiempo_estimado_min' => $minutosEspera,
            'hora_estimada' => $ahora->copy()->addMinutes($minutosEspera)->format('h:i A'),
            'hora_llegada' => $ahora->copy()->addMinutes(max(0, $minutosEspera - 5))->format('h:i A'),
        ];
    }

    /**
     * Etiqueta legible en español para el estado del turno.
     */
    public function etiquetaEstado(string $estado): string
    {
        return match ($estado) {
            'reservado' => 'Reservado (Pendiente Check-In)',
            'confirmado' => 'Confirmado',
            'en_espera' => 'En Espera en Fila',
            'llamado' => 'Llamado a Taquilla',
            'en_atencion' => 'En Atención',
            'finalizado' => 'Finalizado',
            'cancelado' => 'Cancelado',
            'ausente' => 'Ausente',
            default => ucfirst(str_replace('_', ' ', $estado)),
        };
    }
}
