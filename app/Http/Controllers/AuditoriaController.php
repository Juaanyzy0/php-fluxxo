<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use App\Models\RegistroHistorico;
use App\Models\UsuarioStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    /**
     * Muestra el centro de auditoría filtrable de registros_historicos y notificaciones.
     */
    public function index(Request $request): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $staff->loadMissing(['organizacion', 'rol']);
        $organizacionId = (int) $staff->organizacion_id;

        $seccion = (string) $request->query('seccion', 'historicos');
        if (! in_array($seccion, ['historicos', 'notificaciones'], true)) {
            $seccion = 'historicos';
        }

        $busqueda = trim((string) $request->query('q', ''));
        $filtroAccion = trim((string) $request->query('accion', ''));
        $filtroCanal = trim((string) $request->query('canal', ''));
        $filtroTipo = trim((string) $request->query('tipo', ''));
        $fechaDesde = trim((string) $request->query('desde', ''));
        $fechaHasta = trim((string) $request->query('hasta', ''));

        $baseHistoricos = RegistroHistorico::query()
            ->where(function (Builder $query) use ($organizacionId): void {
                $query->whereHas('usuarioStaff', fn (Builder $q) => $q->where('organizacion_id', $organizacionId))
                    ->orWhereHas('turno.servicio.dependencia', fn (Builder $q) => $q->where('organizacion_id', $organizacionId));
            });

        $baseNotificaciones = Notificacion::query()
            ->whereHas('turno.servicio.dependencia', fn (Builder $q) => $q->where('organizacion_id', $organizacionId));

        $metricas = [
            'total_historicos' => (clone $baseHistoricos)->count(),
            'historicos_hoy' => (clone $baseHistoricos)->whereDate('fecha', today())->count(),
            'total_notificaciones' => (clone $baseNotificaciones)->count(),
            'reajustes_cola' => (clone $baseNotificaciones)->where('tipo', 'reajuste_cola')->count(),
        ];

        $accionesDisponibles = (clone $baseHistoricos)
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        $tiposNotificacion = (clone $baseNotificaciones)
            ->select('tipo')
            ->distinct()
            ->orderBy('tipo')
            ->pluck('tipo');

        $canalesPermitidos = ['sms', 'correo', 'whatsapp', 'push'];

        $registrosHistoricos = null;
        $notificaciones = null;

        if ($seccion === 'historicos') {
            $queryHistoricos = (clone $baseHistoricos)
                ->with(['turno.servicio.dependencia', 'turno.cliente', 'usuarioStaff.rol']);

            if ($busqueda !== '') {
                $like = '%' . mb_strtolower($busqueda, 'UTF-8') . '%';
                $queryHistoricos->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(accion) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(descripcion, "")) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(resultado, "")) LIKE ?', [$like])
                        ->orWhereHas('turno', fn (Builder $q) => $q->whereRaw('LOWER(codigo_turno) LIKE ?', [$like]))
                        ->orWhereHas('usuarioStaff', fn (Builder $q) => $q->whereRaw('LOWER(nombre) LIKE ?', [$like]));
                });
            }

            if ($filtroAccion !== '') {
                $queryHistoricos->where('accion', $filtroAccion);
            }

            if ($fechaDesde !== '') {
                $queryHistoricos->whereDate('fecha', '>=', $fechaDesde);
            }

            if ($fechaHasta !== '') {
                $queryHistoricos->whereDate('fecha', '<=', $fechaHasta);
            }

            $registrosHistoricos = $queryHistoricos
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        } else {
            $queryNotificaciones = (clone $baseNotificaciones)
                ->with(['turno.servicio.dependencia', 'turno.cliente']);

            if ($busqueda !== '') {
                $like = '%' . mb_strtolower($busqueda, 'UTF-8') . '%';
                $queryNotificaciones->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(tipo) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(mensaje) LIKE ?', [$like])
                        ->orWhereHas('turno', fn (Builder $q) => $q->whereRaw('LOWER(codigo_turno) LIKE ?', [$like]))
                        ->orWhereHas('turno.cliente', fn (Builder $q) => $q->whereRaw('LOWER(nombre) LIKE ?', [$like]));
                });
            }

            if ($filtroCanal !== '' && in_array($filtroCanal, $canalesPermitidos, true)) {
                $queryNotificaciones->where('canal', $filtroCanal);
            }

            if ($filtroTipo !== '') {
                $queryNotificaciones->where('tipo', $filtroTipo);
            }

            if ($fechaDesde !== '') {
                $queryNotificaciones->whereDate('fecha_envio', '>=', $fechaDesde);
            }

            if ($fechaHasta !== '') {
                $queryNotificaciones->whereDate('fecha_envio', '<=', $fechaHasta);
            }

            $notificaciones = $queryNotificaciones
                ->orderByDesc('fecha_envio')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        }

        return view('auditoria.index', [
            'staff' => $staff,
            'organizacion' => $staff->organizacion,
            'seccion' => $seccion,
            'metricas' => $metricas,
            'busqueda' => $busqueda,
            'filtroAccion' => $filtroAccion,
            'filtroCanal' => $filtroCanal,
            'filtroTipo' => $filtroTipo,
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'accionesDisponibles' => $accionesDisponibles,
            'tiposNotificacion' => $tiposNotificacion,
            'canalesPermitidos' => $canalesPermitidos,
            'registrosHistoricos' => $registrosHistoricos,
            'notificaciones' => $notificaciones,
        ]);
    }
}
