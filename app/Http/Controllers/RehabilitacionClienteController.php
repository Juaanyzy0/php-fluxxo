<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\RegistroHistorico;
use App\Models\UsuarioStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RehabilitacionClienteController extends Controller
{
    /**
     * Rehabilita administrativamente a un cliente penalizado o con reputación menor a 50.
     */
    public function rehabilitar(Request $request, Cliente $cliente): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();

        $validated = $request->validate([
            'observacion' => ['required', 'string', 'max:500'],
        ], [
            'observacion.required' => 'Debes ingresar una observación para rehabilitar al cliente.',
        ]);

        $observacion = trim((string) ($validated['observacion'] ?? ''));

        DB::transaction(function () use ($cliente, $staff, $observacion): void {
            $clienteBloqueado = Cliente::where('id', $cliente->id)->lockForUpdate()->firstOrFail();
            $puntajeAnterior = $clienteBloqueado->puntaje_reputacion;

            $clienteBloqueado->puntaje_reputacion = 70;
            $clienteBloqueado->estado = 'activo';
            $clienteBloqueado->bloqueado_hasta = null;
            $clienteBloqueado->save();

            $detalle = "Cliente {$clienteBloqueado->nombre} (CC {$clienteBloqueado->cedula}) rehabilitado administrativamente ({$puntajeAnterior} -> 70 pts).";
            if ($observacion !== '') {
                $detalle .= " Observación: {$observacion}";
            }

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'CLIENTE_REHABILITADO',
                'descripcion' => $detalle,
                'resultado' => 'activo',
            ]);
        });

        return redirect()
            ->route('dashboard')
            ->with('success', "Cliente {$cliente->nombre} (CC {$cliente->cedula}) rehabilitado exitosamente (70/100 pts, estado activo).");
    }
}
