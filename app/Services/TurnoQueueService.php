<?php

namespace App\Services;

use App\Models\ConfirmacionAsistencia;
use App\Models\Notificacion;
use App\Models\ReglaPrioridad;
use App\Models\Servicio;
use App\Models\Turno;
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
     * Aplica compensación Anti-Inanición (Aging) de +35 pts a turnos en_espera del mismo servicio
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
     * Calcula la posición en tiempo real y el tiempo estimado de espera (con holgura) de un turno.
     *
     * @return array{posicion: int|null, tiempo_estimado_min: int}
     */
    public function calcularPosicionYEspera(Turno $turno): array
    {
        $turno->loadMissing('servicio');

        if (in_array($turno->estado, ['llamado', 'en_atencion'], true)) {
            return [
                'posicion' => 0,
                'tiempo_estimado_min' => 0,
            ];
        }

        if (! in_array($turno->estado, ['reservado', 'confirmado', 'en_espera'], true)) {
            return [
                'posicion' => null,
                'tiempo_estimado_min' => 0,
            ];
        }

        $delante = Turno::where('servicio_id', $turno->servicio_id)
            ->where('estado', 'en_espera')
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
        $duracionUnidad = ($turno->servicio?->duracion_min ?? 15) + ($turno->servicio?->holgura_min ?? 0);

        return [
            'posicion' => $posicion,
            'tiempo_estimado_min' => $posicion * $duracionUnidad,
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
