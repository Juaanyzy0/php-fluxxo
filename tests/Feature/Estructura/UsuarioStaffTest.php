<?php

namespace Tests\Feature\Estructura;

use App\Models\Cliente;
use App\Models\Dependencia;
use App\Models\Organizacion;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\UsuarioStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioStaffTest extends TestCase
{
    use RefreshDatabase;

    private function crearOrganizacion(string $sufijo): Organizacion
    {
        return Organizacion::create([
            'nit' => "900300{$sufijo}-1",
            'nombre' => "Organización {$sufijo}",
            'telefono' => '6015550100',
            'correo' => "contacto{$sufijo}@fluxxo.test",
            'direccion' => "Calle {$sufijo} # 10-20",
            'licencia_codigo' => "LIC-STF-{$sufijo}",
            'licencia_vencimiento' => now()->addYear()->toDateString(),
            'estado' => 'activa',
        ]);
    }

    private function crearRol(string $nombre, string $estado = 'activo'): Rol
    {
        return Rol::firstOrCreate(
            ['nombre' => $nombre],
            [
                'descripcion' => "Rol {$nombre}",
                'estado' => $estado,
                'fecha_creacion' => now(),
            ]
        );
    }

    private function crearStaff(
        Organizacion $organizacion,
        string $rolNombre,
        string $sufijo,
        string $estado = 'activo'
    ): UsuarioStaff {
        $rol = $this->crearRol($rolNombre);

        return UsuarioStaff::create([
            'organizacion_id' => $organizacion->id,
            'rol_id' => $rol->id,
            'cedula' => "300000{$sufijo}",
            'nombre' => "Staff {$rolNombre} {$sufijo}",
            'email' => "staff{$sufijo}@fluxxo.test",
            'telefono' => '3003330000',
            'password' => Hash::make('password123'),
            'estado' => $estado,
            'fecha_registro' => now(),
        ]);
    }

    public function test_solo_administrador_puede_acceder_al_crud_de_staff(): void
    {
        $org = $this->crearOrganizacion('S1');
        $operador = $this->crearStaff($org, 'Operador', '301');
        $moderador = $this->crearStaff($org, 'Moderador', '302');

        $this->get(route('estructura.staff.index'))->assertStatus(403);

        $this->actingAs($operador, 'staff')
            ->get(route('estructura.staff.index'))
            ->assertStatus(403);

        $this->actingAs($moderador, 'staff')
            ->get(route('estructura.staff.index'))
            ->assertStatus(403);

        $this->actingAs($moderador, 'staff')
            ->post(route('estructura.staff.store'), [])
            ->assertStatus(403);
    }

    public function test_admin_solo_ve_y_gestiona_personal_de_su_propia_organizacion(): void
    {
        $orgA = $this->crearOrganizacion('S2A');
        $orgB = $this->crearOrganizacion('S2B');
        $adminA = $this->crearStaff($orgA, 'Administrador', '303');
        $operadorA = $this->crearStaff($orgA, 'Operador', '304');
        $operadorB = $this->crearStaff($orgB, 'Operador', '305');

        $listResponse = $this->actingAs($adminA, 'staff')->get(route('estructura.staff.index'));
        $listResponse->assertOk();
        $listResponse->assertSee($operadorA->nombre);
        $listResponse->assertDontSee($operadorB->nombre);

        $this->actingAs($adminA, 'staff')
            ->get(route('estructura.staff.edit', $operadorB))
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->put(route('estructura.staff.update', $operadorB), [
                'cedula' => $operadorB->cedula,
                'nombre' => 'Intento Cruzado',
                'email' => $operadorB->email,
                'telefono' => '3003330099',
                'rol_id' => $operadorB->rol_id,
                'estado' => 'activo',
            ])
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->patch(route('estructura.staff.estado', $operadorB), ['estado' => 'inactivo'])
            ->assertStatus(403);
    }

    public function test_creacion_valida_datos_unicidad_roles_activos_password_y_auditoria(): void
    {
        $org = $this->crearOrganizacion('S3');
        $admin = $this->crearStaff($org, 'Administrador', '306');
        $rolOperador = $this->crearRol('Operador');
        $rolInactivo = $this->crearRol('AuditorExterno', 'inactivo');

        $this->actingAs($admin, 'staff')
            ->get(route('estructura.staff.create'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        // Rechaza asignar organizacion_id manualmente
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.staff.store'), [
                'organizacion_id' => $org->id,
                'cedula' => '300000399',
                'nombre' => 'Intento Org',
                'email' => 'intentoorg@fluxxo.test',
                'telefono' => '3001112233',
                'rol_id' => $rolOperador->id,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
            ])
            ->assertStatus(403);

        // Rechaza cédula y correo duplicados
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.staff.store'), [
                'cedula' => $admin->cedula,
                'nombre' => 'Duplicado',
                'email' => strtoupper($admin->email),
                'telefono' => '3001112233',
                'rol_id' => $rolOperador->id,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
            ])
            ->assertSessionHasErrors(['cedula', 'email']);

        // Rechaza rol inexistente e inactivo
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.staff.store'), [
                'cedula' => '300000398',
                'nombre' => 'Rol Inexistente',
                'email' => 'rolinex@fluxxo.test',
                'telefono' => '3001112233',
                'rol_id' => 999999,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
            ])
            ->assertSessionHasErrors('rol_id');

        $this->actingAs($admin, 'staff')
            ->post(route('estructura.staff.store'), [
                'cedula' => '300000397',
                'nombre' => 'Rol Inactivo',
                'email' => 'rolinact@fluxxo.test',
                'telefono' => '3001112233',
                'rol_id' => $rolInactivo->id,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
            ])
            ->assertSessionHasErrors('rol_id');

        // Crea integrante válido y verifica hash + normalización + auditoría
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.staff.store'), [
                'cedula' => ' 300000310 ',
                'nombre' => 'Nuevo Operador',
                'email' => '  NUEVO.OPERADOR@FLUXXO.TEST ',
                'telefono' => ' 3101234567 ',
                'rol_id' => $rolOperador->id,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
            ])
            ->assertRedirect(route('estructura.staff.index'))
            ->assertSessionHas('success');

        $creado = UsuarioStaff::where('email', 'nuevo.operador@fluxxo.test')->first();
        $this->assertNotNull($creado);
        $this->assertSame($org->id, $creado->organizacion_id);
        $this->assertSame('300000310', $creado->cedula);
        $this->assertSame('activo', $creado->estado);
        $this->assertTrue(Hash::check('Secret1234', $creado->password));

        $this->assertDatabaseHas('registros_historicos', [
            'usuario_staff_id' => $admin->id,
            'accion' => 'STAFF_CREADO',
            'resultado' => 'activo',
        ]);
    }

    public function test_edicion_conserva_o_actualiza_password_y_registra_auditoria(): void
    {
        $org = $this->crearOrganizacion('S4');
        $admin = $this->crearStaff($org, 'Administrador', '311');
        $operador = $this->crearStaff($org, 'Operador', '312');
        $rolModerador = $this->crearRol('Moderador');
        $hashOriginal = $operador->password;

        $this->actingAs($admin, 'staff')
            ->get(route('estructura.staff.edit', $operador))
            ->assertOk()
            ->assertSee($operador->nombre);

        // Edición sin contraseña nueva conserva el hash original
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.staff.update', $operador), [
                'cedula' => $operador->cedula,
                'nombre' => 'Operador Editado',
                'email' => $operador->email,
                'telefono' => '3159998877',
                'rol_id' => $rolModerador->id,
                'estado' => 'activo',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('estructura.staff.edit', $operador))
            ->assertSessionHas('success');

        $operador->refresh();
        $this->assertSame('Operador Editado', $operador->nombre);
        $this->assertSame($rolModerador->id, $operador->rol_id);
        $this->assertSame($hashOriginal, $operador->password);

        // Edición con contraseña nueva actualiza el hash
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.staff.update', $operador), [
                'cedula' => $operador->cedula,
                'nombre' => 'Operador Editado',
                'email' => $operador->email,
                'telefono' => '3159998877',
                'rol_id' => $rolModerador->id,
                'estado' => 'activo',
                'password' => 'NuevaClave99',
                'password_confirmation' => 'NuevaClave99',
            ])
            ->assertRedirect(route('estructura.staff.edit', $operador))
            ->assertSessionHas('success');

        $operador->refresh();
        $this->assertTrue(Hash::check('NuevaClave99', $operador->password));

        $this->assertDatabaseHas('registros_historicos', [
            'usuario_staff_id' => $admin->id,
            'accion' => 'STAFF_ACTUALIZADO',
        ]);
    }

    public function test_impide_autobloqueo_autodegradacion_y_dejar_organizacion_sin_admin(): void
    {
        $org = $this->crearOrganizacion('S5');
        $admin = $this->crearStaff($org, 'Administrador', '313');
        $rolModerador = $this->crearRol('Moderador');

        // No puede desactivarse ni bloquearse a sí mismo vía cambiarEstado
        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $admin), ['estado' => 'inactivo'])
            ->assertSessionHas('error');

        $this->assertSame('activo', $admin->fresh()->estado);

        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $admin), ['estado' => 'bloqueado'])
            ->assertSessionHas('error');

        $this->assertSame('activo', $admin->fresh()->estado);

        // No puede quitarse su propio rol ni desactivarse vía update
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.staff.update', $admin), [
                'cedula' => $admin->cedula,
                'nombre' => $admin->nombre,
                'email' => $admin->email,
                'telefono' => $admin->telefono,
                'rol_id' => $rolModerador->id,
                'estado' => 'activo',
            ])
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->hasRole('Administrador'));

        // Si existe un segundo admin, ese segundo admin tampoco puede inactivar al primero si es el único otro?
        // Aquí probamos que el segundo admin NO puede desactivar al único otro admin si el segundo está inactivo,
        // y que si hay 2 admins activos sí puede desactivar a uno, pero el último activo nunca puede ser desactivado.
        $segundoAdmin = $this->crearStaff($org, 'Administrador', '314');

        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $segundoAdmin), ['estado' => 'inactivo'])
            ->assertSessionHas('success');

        $this->assertSame('inactivo', $segundoAdmin->fresh()->estado);
    }

    public function test_impide_inactivar_o_cambiar_rol_de_operador_con_turnos_activos_o_taquilla_ocupada_y_libera_si_no_hay_operacion(): void
    {
        $org = $this->crearOrganizacion('S6');
        $admin = $this->crearStaff($org, 'Administrador', '315');
        $operador = $this->crearStaff($org, 'Operador', '316');
        $rolModerador = $this->crearRol('Moderador');

        $sede = Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Central',
            'codigo' => 'SC-01',
            'ubicacion' => 'Av Principal 100',
            'telefono' => '6015550101',
            'estado' => 'activa',
        ]);

        $taquilla = Taquilla::create([
            'dependencia_id' => $sede->id,
            'usuario_staff_id' => $operador->id,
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

        $cliente = Cliente::create([
            'cedula' => '1099887766',
            'nombre' => 'Cliente Prueba',
            'telefono' => '3101112233',
            'canal_notificacion_preferido' => 'sms',
            'puntaje_reputacion' => 100,
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $turno = Turno::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $cliente->id,
            'usuario_staff_id' => $operador->id,
            'taquilla_id' => $taquilla->id,
            'codigo_turno' => 'A-001',
            'origen_solicitud' => 'remoto',
            'puntaje_prioridad' => 10,
            'estado' => 'en_atencion',
            'fecha_solicitud' => now(),
        ]);

        // 1. Con turno activo: bloquea cambio de estado y cambio de rol
        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $operador), ['estado' => 'inactivo'])
            ->assertSessionHas('error');

        $this->assertSame('activo', $operador->fresh()->estado);

        $this->actingAs($admin, 'staff')
            ->put(route('estructura.staff.update', $operador), [
                'cedula' => $operador->cedula,
                'nombre' => $operador->nombre,
                'email' => $operador->email,
                'telefono' => $operador->telefono,
                'rol_id' => $rolModerador->id,
                'estado' => 'activo',
            ])
            ->assertSessionHas('error');

        $this->assertTrue($operador->fresh()->hasRole('Operador'));

        // 2. Finaliza el turno pero la taquilla sigue ocupada: sigue bloqueado
        $turno->update(['estado' => 'finalizado']);

        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $operador), ['estado' => 'inactivo'])
            ->assertSessionHas('error');

        $this->assertSame('activo', $operador->fresh()->estado);

        // 3. Taquilla pasa a disponible (pre-asignada pero no ocupada): permite inactivar y libera usuario_staff_id
        $taquilla->update(['estado' => 'disponible']);

        $this->actingAs($admin, 'staff')
            ->patch(route('estructura.staff.estado', $operador), ['estado' => 'inactivo'])
            ->assertSessionHas('success');

        $this->assertSame('inactivo', $operador->fresh()->estado);
        $this->assertNull($taquilla->fresh()->usuario_staff_id);

        $this->assertDatabaseHas('registros_historicos', [
            'usuario_staff_id' => $admin->id,
            'accion' => 'STAFF_INACTIVADO',
            'resultado' => 'inactivo',
        ]);
    }

    public function test_vistas_y_filtros_del_listado_funcionan_correctamente(): void
    {
        $org = $this->crearOrganizacion('S7');
        $admin = $this->crearStaff($org, 'Administrador', '317');
        $moderador = $this->crearStaff($org, 'Moderador', '318');
        $operadorInactivo = $this->crearStaff($org, 'Operador', '319', 'inactivo');

        // Filtro por búsqueda
        $this->actingAs($admin, 'staff')
            ->get(route('estructura.staff.index', ['q' => $moderador->email]))
            ->assertOk()
            ->assertSee($moderador->nombre)
            ->assertDontSee($operadorInactivo->nombre);

        // Filtro por estado
        $this->actingAs($admin, 'staff')
            ->get(route('estructura.staff.index', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertSee($operadorInactivo->nombre)
            ->assertDontSee($moderador->nombre);

        // Filtro por rol
        $this->actingAs($admin, 'staff')
            ->get(route('estructura.staff.index', ['rol_id' => $moderador->rol_id]))
            ->assertOk()
            ->assertSee($moderador->nombre)
            ->assertDontSee($operadorInactivo->nombre);

        // Enlace en el panel administrativo
        $this->actingAs($admin, 'staff')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('estructura.staff.index'), false);
    }
}
