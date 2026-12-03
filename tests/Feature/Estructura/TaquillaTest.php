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

class TaquillaTest extends TestCase
{
    use RefreshDatabase;

    private function crearOrganizacion(string $sufijo): Organizacion
    {
        return Organizacion::create([
            'nit' => "900200{$sufijo}-1",
            'nombre' => "Organización {$sufijo}",
            'telefono' => '6015550100',
            'correo' => "contacto{$sufijo}@fluxxo.test",
            'direccion' => "Calle {$sufijo} # 10-20",
            'licencia_codigo' => "LIC-TQ-{$sufijo}",
            'licencia_vencimiento' => now()->addYear()->toDateString(),
            'estado' => 'activa',
        ]);
    }

    private function crearStaff(Organizacion $organizacion, string $rolNombre, string $sufijo): UsuarioStaff
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => $rolNombre],
            [
                'descripcion' => "Rol {$rolNombre}",
                'estado' => 'activo',
                'fecha_creacion' => now(),
            ]
        );

        return UsuarioStaff::create([
            'organizacion_id' => $organizacion->id,
            'rol_id' => $rol->id,
            'cedula' => "200000{$sufijo}",
            'nombre' => "Staff {$rolNombre} {$sufijo}",
            'email' => "tqstaff{$sufijo}@fluxxo.test",
            'telefono' => '3002220000',
            'password' => Hash::make('password123'),
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);
    }

    private function crearDependencia(Organizacion $organizacion, string $codigo, string $nombre = 'Sede Principal', string $estado = 'activa'): Dependencia
    {
        return Dependencia::create([
            'organizacion_id' => $organizacion->id,
            'nombre' => $nombre,
            'codigo' => $codigo,
            'ubicacion' => 'Carrera 10 # 20-30',
            'telefono' => '6015550199',
            'estado' => $estado,
        ]);
    }

    public function test_solo_administrador_puede_acceder_al_modulo_de_taquillas(): void
    {
        $org = $this->crearOrganizacion('T1');
        $operador = $this->crearStaff($org, 'Operador', '201');
        $moderador = $this->crearStaff($org, 'Moderador', '202');

        $this->get(route('estructura.taquillas.index'))->assertStatus(403);

        $this->actingAs($operador, 'staff')
            ->get(route('estructura.taquillas.index'))
            ->assertStatus(403);

        $this->actingAs($moderador, 'staff')
            ->get(route('estructura.taquillas.index'))
            ->assertStatus(403);
    }

    public function test_admin_solo_ve_y_gestiona_taquillas_de_su_propia_organizacion(): void
    {
        $orgA = $this->crearOrganizacion('T2A');
        $orgB = $this->crearOrganizacion('T2B');
        $adminA = $this->crearStaff($orgA, 'Administrador', '203');

        $sedeA = $this->crearDependencia($orgA, 'SA-01', 'Sede Propia');
        $sedeB = $this->crearDependencia($orgB, 'SB-01', 'Sede Ajena');

        $taquillaA = Taquilla::create([
            'dependencia_id' => $sedeA->id,
            'usuario_staff_id' => null,
            'codigo' => 'TA-01',
            'nombre' => 'Taquilla Propia',
            'estado' => 'disponible',
        ]);

        $taquillaB = Taquilla::create([
            'dependencia_id' => $sedeB->id,
            'usuario_staff_id' => null,
            'codigo' => 'TB-01',
            'nombre' => 'Taquilla Ajena',
            'estado' => 'disponible',
        ]);

        $listResponse = $this->actingAs($adminA, 'staff')->get(route('estructura.taquillas.index'));
        $listResponse->assertOk();
        $listResponse->assertSee($taquillaA->nombre);
        $listResponse->assertDontSee($taquillaB->nombre);

        $this->actingAs($adminA, 'staff')
            ->get(route('estructura.taquillas.edit', $taquillaB))
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->put(route('estructura.taquillas.update', $taquillaB), [
                'dependencia_id' => $sedeA->id,
                'codigo' => 'TB-01',
                'nombre' => 'Intento Cruzado',
                'estado' => 'disponible',
            ])
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->patch(route('estructura.taquillas.estado', $taquillaB), ['estado' => 'inactiva'])
            ->assertStatus(403);
    }

    public function test_creacion_valida_pertenencia_codigo_unico_y_estados_permitidos(): void
    {
        $orgA = $this->crearOrganizacion('T3A');
        $orgB = $this->crearOrganizacion('T3B');
        $adminA = $this->crearStaff($orgA, 'Administrador', '204');
        $operadorA = $this->crearStaff($orgA, 'Operador', '205');
        $operadorB = $this->crearStaff($orgB, 'Operador', '206');

        $sedeA1 = $this->crearDependencia($orgA, 'SA-1', 'Sede Norte');
        $sedeA2 = $this->crearDependencia($orgA, 'SA-2', 'Sede Sur');
        $sedeB = $this->crearDependencia($orgB, 'SB-1', 'Sede Externa');

        $this->actingAs($adminA, 'staff')
            ->get(route('estructura.taquillas.create'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        // Rechaza dependencia de otra organización
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeB->id,
                'usuario_staff_id' => null,
                'codigo' => 'T-01',
                'nombre' => 'Módulo Inválido',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('dependencia_id');

        // Rechaza operador de otra organización
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeA1->id,
                'usuario_staff_id' => $operadorB->id,
                'codigo' => 'T-01',
                'nombre' => 'Módulo Operador Ajeno',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        // Rechaza estado no permitido
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeA1->id,
                'usuario_staff_id' => null,
                'codigo' => 'T-01',
                'nombre' => 'Módulo Estado Inválido',
                'estado' => 'cerrada',
            ])
            ->assertSessionHasErrors('estado');

        // Crea taquilla con operador asignado
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeA1->id,
                'usuario_staff_id' => $operadorA->id,
                'codigo' => 't-01',
                'nombre' => 'Módulo 1',
                'estado' => 'disponible',
            ])
            ->assertRedirect(route('estructura.taquillas.index'));

        $this->assertDatabaseHas('taquillas', [
            'dependencia_id' => $sedeA1->id,
            'usuario_staff_id' => $operadorA->id,
            'codigo' => 'T-01',
            'nombre' => 'Módulo 1',
            'estado' => 'disponible',
        ]);

        // Bloquea código duplicado dentro de la misma dependencia
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeA1->id,
                'usuario_staff_id' => null,
                'codigo' => 'T-01',
                'nombre' => 'Módulo Duplicado',
                'estado' => 'pausada',
            ])
            ->assertSessionHasErrors('codigo');

        // Permite mismo código en otra dependencia de la organización y sin operador
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sedeA2->id,
                'usuario_staff_id' => '',
                'codigo' => 'T-01',
                'nombre' => 'Módulo Sur 1',
                'estado' => 'pausada',
            ])
            ->assertRedirect(route('estructura.taquillas.index'));

        $this->assertDatabaseHas('taquillas', [
            'dependencia_id' => $sedeA2->id,
            'usuario_staff_id' => null,
            'codigo' => 'T-01',
            'estado' => 'pausada',
        ]);
    }

    public function test_edicion_y_cambio_estado_funcionan_y_validan_reglas(): void
    {
        $org = $this->crearOrganizacion('T4');
        $otherOrg = $this->crearOrganizacion('T4O');
        $admin = $this->crearStaff($org, 'Administrador', '207');
        $operador = $this->crearStaff($org, 'Operador', '208');
        $operadorExterno = $this->crearStaff($otherOrg, 'Operador', '209');

        $sede1 = $this->crearDependencia($org, 'S-01', 'Sede Uno');
        $sede2 = $this->crearDependencia($org, 'S-02', 'Sede Dos');

        $taquilla = Taquilla::create([
            'dependencia_id' => $sede1->id,
            'usuario_staff_id' => null,
            'codigo' => 'M-01',
            'nombre' => 'Módulo Inicial',
            'estado' => 'disponible',
        ]);

        // Rechaza asignar operador externo al editar
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede1->id,
                'usuario_staff_id' => $operadorExterno->id,
                'codigo' => 'M-01',
                'nombre' => 'Módulo Inicial',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        // Actualiza sede, operador, código, nombre y estado
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede2->id,
                'usuario_staff_id' => $operador->id,
                'codigo' => 'm-02',
                'nombre' => 'Módulo Renovado',
                'estado' => 'ocupada',
            ])
            ->assertRedirect(route('estructura.taquillas.edit', $taquilla));

        $this->assertDatabaseHas('taquillas', [
            'id' => $taquilla->id,
            'dependencia_id' => $sede2->id,
            'usuario_staff_id' => $operador->id,
            'codigo' => 'M-02',
            'nombre' => 'Módulo Renovado',
            'estado' => 'ocupada',
        ]);

        // Cambio de estado rápido válido
        $this->actingAs($admin, 'staff')
            ->from(route('estructura.taquillas.index'))
            ->patch(route('estructura.taquillas.estado', $taquilla), ['estado' => 'pausada'])
            ->assertRedirect(route('estructura.taquillas.index'))
            ->assertSessionHas('success');

        $this->assertSame('pausada', $taquilla->fresh()->estado);

        // Cambio de estado inválido rechazado
        $this->actingAs($admin, 'staff')
            ->from(route('estructura.taquillas.index'))
            ->patch(route('estructura.taquillas.estado', $taquilla), ['estado' => 'suspendida'])
            ->assertSessionHasErrors('estado');
    }

    public function test_bloquea_cambios_si_la_taquilla_tiene_turnos_activos(): void
    {
        $org = $this->crearOrganizacion('T5');
        $admin = $this->crearStaff($org, 'Administrador', '210');
        $operador = $this->crearStaff($org, 'Operador', '211');
        $otroOperador = $this->crearStaff($org, 'Operador', '212');
        $sede1 = $this->crearDependencia($org, 'S-10', 'Sede Activa');
        $sede2 = $this->crearDependencia($org, 'S-20', 'Sede Alterna');

        $taquilla = Taquilla::create([
            'dependencia_id' => $sede1->id,
            'usuario_staff_id' => $operador->id,
            'codigo' => 'T-10',
            'nombre' => 'Taquilla Activa',
            'estado' => 'ocupada',
        ]);

        $servicio = Servicio::create([
            'dependencia_id' => $sede1->id,
            'nombre' => 'Servicio General',
            'prefijo_turno' => 'G',
            'duracion_min' => 15,
            'holgura_min' => 5,
            'estado' => 'activo',
        ]);

        $cliente = Cliente::create([
            'cedula' => '1088776655',
            'nombre' => 'Cliente Turno Activo',
            'telefono' => '3109998877',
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
            'codigo_turno' => 'G-001',
            'origen_solicitud' => 'remoto',
            'puntaje_prioridad' => 10,
            'estado' => 'en_atencion',
            'fecha_solicitud' => now(),
        ]);

        // Bloquea cambio directo de estado
        $this->actingAs($admin, 'staff')
            ->from(route('estructura.taquillas.index'))
            ->patch(route('estructura.taquillas.estado', $taquilla), ['estado' => 'inactiva'])
            ->assertRedirect(route('estructura.taquillas.index'))
            ->assertSessionHas('error');

        $this->assertSame('ocupada', $taquilla->fresh()->estado);

        // Bloquea cambiar dependencia, operador o estado desde edición
        $this->actingAs($admin, 'staff')
            ->from(route('estructura.taquillas.edit', $taquilla))
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede2->id,
                'usuario_staff_id' => $otroOperador->id,
                'codigo' => 'T-10',
                'nombre' => 'Taquilla Activa',
                'estado' => 'pausada',
            ])
            ->assertRedirect(route('estructura.taquillas.edit', $taquilla))
            ->assertSessionHas('error');

        $taquillaActualizada = $taquilla->fresh();
        $this->assertSame($sede1->id, $taquillaActualizada->dependencia_id);
        $this->assertSame($operador->id, $taquillaActualizada->usuario_staff_id);
        $this->assertSame('ocupada', $taquillaActualizada->estado);

        // La vista de edición informa claramente la restricción por turnos activos
        $this->actingAs($admin, 'staff')
            ->get(route('estructura.taquillas.edit', $taquilla))
            ->assertOk()
            ->assertSee('turno(s) activo(s)', false);

        // Permite actualizar nombre y código manteniendo dependencia, operador y estado
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede1->id,
                'usuario_staff_id' => $operador->id,
                'codigo' => 'T-10B',
                'nombre' => 'Taquilla Activa Renombrada',
                'estado' => 'ocupada',
            ])
            ->assertRedirect(route('estructura.taquillas.edit', $taquilla))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('taquillas', [
            'id' => $taquilla->id,
            'codigo' => 'T-10B',
            'nombre' => 'Taquilla Activa Renombrada',
            'dependencia_id' => $sede1->id,
            'usuario_staff_id' => $operador->id,
            'estado' => 'ocupada',
        ]);

        // Al finalizar el turno, permite cambiar el estado
        $turno->update(['estado' => 'finalizado']);

        $this->actingAs($admin, 'staff')
            ->from(route('estructura.taquillas.index'))
            ->patch(route('estructura.taquillas.estado', $taquilla), ['estado' => 'disponible'])
            ->assertRedirect(route('estructura.taquillas.index'))
            ->assertSessionHas('success');

        $this->assertSame('disponible', $taquilla->fresh()->estado);
    }

    public function test_no_permite_asignar_usuario_de_otro_rol_aunque_pertenezca_a_la_organizacion(): void
    {
        $org = $this->crearOrganizacion('T6');
        $admin = $this->crearStaff($org, 'Administrador', '213');
        $moderador = $this->crearStaff($org, 'Moderador', '214');
        $operador = $this->crearStaff($org, 'Operador', '215');
        $sede = $this->crearDependencia($org, 'S-30', 'Sede Principal');

        // Rechaza asignar Administrador en creación
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sede->id,
                'usuario_staff_id' => $admin->id,
                'codigo' => 'T-30',
                'nombre' => 'Módulo Admin',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        // Rechaza asignar Moderador en creación
        $this->actingAs($admin, 'staff')
            ->post(route('estructura.taquillas.store'), [
                'dependencia_id' => $sede->id,
                'usuario_staff_id' => $moderador->id,
                'codigo' => 'T-30',
                'nombre' => 'Módulo Moderador',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        $taquilla = Taquilla::create([
            'dependencia_id' => $sede->id,
            'usuario_staff_id' => null,
            'codigo' => 'T-31',
            'nombre' => 'Módulo Válido',
            'estado' => 'disponible',
        ]);

        // Rechaza asignar Moderador o Administrador al editar
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede->id,
                'usuario_staff_id' => $moderador->id,
                'codigo' => 'T-31',
                'nombre' => 'Módulo Válido',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede->id,
                'usuario_staff_id' => $admin->id,
                'codigo' => 'T-31',
                'nombre' => 'Módulo Válido',
                'estado' => 'disponible',
            ])
            ->assertSessionHasErrors('usuario_staff_id');

        // Permite asignar Operador activo de la misma organización
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.taquillas.update', $taquilla), [
                'dependencia_id' => $sede->id,
                'usuario_staff_id' => $operador->id,
                'codigo' => 'T-31',
                'nombre' => 'Módulo Válido',
                'estado' => 'disponible',
            ])
            ->assertRedirect(route('estructura.taquillas.edit', $taquilla))
            ->assertSessionHas('success');

        $this->assertSame($operador->id, $taquilla->fresh()->usuario_staff_id);
    }
}
