<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Dependencia;
use App\Models\Notificacion;
use App\Models\Organizacion;
use App\Models\RegistroHistorico;
use App\Models\ReglaPrioridad;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\UsuarioStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PantallaYAuditoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pantalla_publica_y_endpoint_json_funcionan_sin_autenticacion(): void
    {
        $org = Organizacion::create([
            'nit' => '900999111-1',
            'nombre' => 'Clínica Demo Fluxxo',
            'telefono' => '6015550100',
            'correo' => 'demo@fluxxo.test',
            'direccion' => 'Calle 100 # 15-20',
            'licencia_codigo' => 'LIC-DEMO-001',
            'licencia_vencimiento' => now()->addYear()->toDateString(),
            'estado' => 'activa',
        ]);

        $sede = Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Principal',
            'codigo' => 'SP-01',
            'ubicacion' => 'Av 1 # 2-3',
            'telefono' => '6015550101',
            'estado' => 'activa',
        ]);

        $taquilla = Taquilla::create([
            'dependencia_id' => $sede->id,
            'usuario_staff_id' => null,
            'codigo' => 'T-01',
            'nombre' => 'Módulo 1',
            'estado' => 'ocupada',
        ]);

        $servicio = Servicio::create([
            'dependencia_id' => $sede->id,
            'nombre' => 'Atención General',
            'prefijo_turno' => 'A',
            'duracion_min' => 15,
            'holgura_min' => 5,
            'estado' => 'activo',
        ]);

        $regla = ReglaPrioridad::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Preferencial',
            'nivel' => 2,
            'peso_prioridad' => 10,
            'criterio' => 'Adulto mayor',
            'estado' => 'activa',
        ]);

        $cliente = Cliente::create([
            'cedula' => '1018452301',
            'nombre' => 'Ciudadano Prueba',
            'telefono' => '3104567890',
            'canal_notificacion_preferido' => 'sms',
            'puntaje_reputacion' => 100,
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        Turno::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $cliente->id,
            'taquilla_id' => $taquilla->id,
            'regla_prioridad_id' => $regla->id,
            'codigo_turno' => 'A-010',
            'origen_solicitud' => 'remoto',
            'puntaje_prioridad' => 100,
            'estado' => 'llamado',
            'fecha_solicitud' => now()->subMinutes(10),
            'fecha_llamado' => now()->subMinute(),
        ]);

        Turno::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $cliente->id,
            'codigo_turno' => 'A-011',
            'origen_solicitud' => 'walk_in',
            'puntaje_prioridad' => 10,
            'estado' => 'en_espera',
            'fecha_solicitud' => now()->subMinutes(5),
        ]);

        $this->get(route('pantalla.publica'))
            ->assertOk()
            ->assertSee('A-010')
            ->assertSee('Módulo 1')
            ->assertSee('A-011');

        $this->getJson(route('pantalla.estado', ['sede_id' => $sede->id]))
            ->assertOk()
            ->assertJsonPath('resumen.llamados', 1)
            ->assertJsonPath('resumen.en_espera', 1)
            ->assertJsonPath('activos.0.codigo_turno', 'A-010');
    }

    public function test_auditoria_respeta_rbac_y_filtra_historicos_y_notificaciones(): void
    {
        $org = Organizacion::create([
            'nit' => '900999222-1',
            'nombre' => 'Clínica Auditoría',
            'telefono' => '6015550200',
            'correo' => 'audit@fluxxo.test',
            'direccion' => 'Calle 50 # 10-20',
            'licencia_codigo' => 'LIC-AUD-001',
            'licencia_vencimiento' => now()->addYear()->toDateString(),
            'estado' => 'activa',
        ]);

        $rolAdmin = Rol::create(['nombre' => 'Administrador', 'estado' => 'activo', 'fecha_creacion' => now()]);
        $rolMod = Rol::create(['nombre' => 'Moderador', 'estado' => 'activo', 'fecha_creacion' => now()]);
        $rolOp = Rol::create(['nombre' => 'Operador', 'estado' => 'activo', 'fecha_creacion' => now()]);

        $admin = UsuarioStaff::create([
            'organizacion_id' => $org->id,
            'rol_id' => $rolAdmin->id,
            'cedula' => '100000901',
            'nombre' => 'Admin Audit',
            'email' => 'admin.audit@fluxxo.test',
            'telefono' => '3001119001',
            'password' => Hash::make('password123'),
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $moderador = UsuarioStaff::create([
            'organizacion_id' => $org->id,
            'rol_id' => $rolMod->id,
            'cedula' => '100000902',
            'nombre' => 'Mod Audit',
            'email' => 'mod.audit@fluxxo.test',
            'telefono' => '3001119002',
            'password' => Hash::make('password123'),
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $operador = UsuarioStaff::create([
            'organizacion_id' => $org->id,
            'rol_id' => $rolOp->id,
            'cedula' => '100000903',
            'nombre' => 'Op Audit',
            'email' => 'op.audit@fluxxo.test',
            'telefono' => '3001119003',
            'password' => Hash::make('password123'),
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $sede = Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Audit',
            'codigo' => 'SA-01',
            'ubicacion' => 'Cra 7 # 40-10',
            'estado' => 'activa',
        ]);

        $servicio = Servicio::create([
            'dependencia_id' => $sede->id,
            'nombre' => 'Caja',
            'prefijo_turno' => 'C',
            'duracion_min' => 10,
            'holgura_min' => 2,
            'estado' => 'activo',
        ]);

        $cliente = Cliente::create([
            'cedula' => '79451238',
            'nombre' => 'Cliente Audit',
            'telefono' => '3157894561',
            'canal_notificacion_preferido' => 'sms',
            'puntaje_reputacion' => 100,
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $turno = Turno::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $cliente->id,
            'codigo_turno' => 'C-077',
            'origen_solicitud' => 'remoto',
            'puntaje_prioridad' => 10,
            'estado' => 'en_espera',
            'fecha_solicitud' => now(),
        ]);

        RegistroHistorico::create([
            'turno_id' => $turno->id,
            'usuario_staff_id' => $admin->id,
            'fecha' => now(),
            'accion' => 'TURNO_RESERVADO',
            'descripcion' => 'Evento verificable en bitácora C-077',
            'resultado' => 'reservado',
        ]);

        Notificacion::create([
            'turno_id' => $turno->id,
            'tipo' => 'reajuste_cola',
            'canal' => 'sms',
            'mensaje' => 'SMS verificable compensación +35 pts C-077',
            'fecha_envio' => now(),
            'estado_envio' => 'enviado',
        ]);

        $this->get(route('auditoria.index'))->assertStatus(403);
        $this->actingAs($operador, 'staff')->get(route('auditoria.index'))->assertStatus(403);

        $this->actingAs($admin, 'staff')
            ->get(route('auditoria.index', ['seccion' => 'historicos', 'q' => 'C-077']))
            ->assertOk()
            ->assertSee('Evento verificable en bitácora C-077');

        $this->actingAs($moderador, 'staff')
            ->get(route('auditoria.index', ['seccion' => 'notificaciones', 'canal' => 'sms']))
            ->assertOk()
            ->assertSee('SMS verificable compensación +35 pts C-077');
    }
}
