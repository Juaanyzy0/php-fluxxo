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

class DependenciaTest extends TestCase
{
    use RefreshDatabase;

    private function crearOrganizacion(string $sufijo): Organizacion
    {
        return Organizacion::create([
            'nit' => "900100{$sufijo}-1",
            'nombre' => "Organización {$sufijo}",
            'telefono' => '6015550100',
            'correo' => "contacto{$sufijo}@fluxxo.test",
            'direccion' => "Calle {$sufijo} # 10-20",
            'licencia_codigo' => "LIC-{$sufijo}-001",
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
            'cedula' => "100000{$sufijo}",
            'nombre' => "Staff {$rolNombre} {$sufijo}",
            'email' => "staff{$sufijo}@fluxxo.test",
            'telefono' => '3001110000',
            'password' => Hash::make('password123'),
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);
    }

    public function test_solo_administrador_puede_acceder_al_modulo_de_sedes(): void
    {
        $org = $this->crearOrganizacion('A1');
        $operador = $this->crearStaff($org, 'Operador', '101');
        $moderador = $this->crearStaff($org, 'Moderador', '102');

        $this->get(route('estructura.dependencias.index'))->assertStatus(403);

        $this->actingAs($operador, 'staff')
            ->get(route('estructura.dependencias.index'))
            ->assertStatus(403);

        $this->actingAs($moderador, 'staff')
            ->get(route('estructura.dependencias.index'))
            ->assertStatus(403);
    }

    public function test_admin_dashboard_enlaza_el_modulo_sedes_y_dependencias(): void
    {
        $org = $this->crearOrganizacion('A2');
        $admin = $this->crearStaff($org, 'Administrador', '103');

        $response = $this->actingAs($admin, 'staff')->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(route('estructura.dependencias.index'), false);
    }

    public function test_admin_solo_ve_y_gestiona_sedes_de_su_propia_organizacion(): void
    {
        $orgA = $this->crearOrganizacion('A3');
        $orgB = $this->crearOrganizacion('B3');
        $adminA = $this->crearStaff($orgA, 'Administrador', '104');

        $sedeA = Dependencia::create([
            'organizacion_id' => $orgA->id,
            'nombre' => 'Sede Propia Alpha',
            'codigo' => 'ALP-01',
            'ubicacion' => 'Av 1 # 10-10',
            'telefono' => '6015550111',
            'estado' => 'activa',
        ]);

        $sedeB = Dependencia::create([
            'organizacion_id' => $orgB->id,
            'nombre' => 'Sede Ajena Beta',
            'codigo' => 'BET-01',
            'ubicacion' => 'Av 2 # 20-20',
            'telefono' => '6015550222',
            'estado' => 'activa',
        ]);

        $listResponse = $this->actingAs($adminA, 'staff')->get(route('estructura.dependencias.index'));
        $listResponse->assertOk();
        $listResponse->assertSee($sedeA->nombre);
        $listResponse->assertDontSee($sedeB->nombre);

        $this->actingAs($adminA, 'staff')
            ->get(route('estructura.dependencias.edit', $sedeB))
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->put(route('estructura.dependencias.update', $sedeB), [
                'nombre' => 'Intento Cruzado',
                'codigo' => 'BET-01',
                'ubicacion' => 'Av 2 # 20-20',
            ])
            ->assertStatus(403);

        $this->actingAs($adminA, 'staff')
            ->patch(route('estructura.dependencias.estado', $sedeB), ['estado' => 'inactiva'])
            ->assertStatus(403);
    }

    public function test_registro_asigna_organizacion_automatica_y_valida_codigo_unico_por_organizacion(): void
    {
        $orgA = $this->crearOrganizacion('A4');
        $orgB = $this->crearOrganizacion('B4');
        $adminA = $this->crearStaff($orgA, 'Administrador', '105');

        // Rechaza envío manipulado de organizacion_id
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.dependencias.store'), [
                'organizacion_id' => $orgB->id,
                'nombre' => 'Sede Manipulada',
                'codigo' => 'MAN-01',
                'ubicacion' => 'Calle Falsa 123',
            ])
            ->assertStatus(403);

        // Crea sede correctamente en la organización del admin
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.dependencias.store'), [
                'nombre' => 'Sede Occidente',
                'codigo' => 'occ-01',
                'ubicacion' => 'Carrera 68 # 24-50',
                'telefono' => '6015550199',
            ])
            ->assertRedirect(route('estructura.dependencias.index'));

        $this->assertDatabaseHas('dependencias', [
            'organizacion_id' => $orgA->id,
            'nombre' => 'Sede Occidente',
            'codigo' => 'OCC-01',
            'estado' => 'activa',
        ]);

        // Bloquea código duplicado dentro de la misma organización (insensible a mayúsculas)
        $this->actingAs($adminA, 'staff')
            ->post(route('estructura.dependencias.store'), [
                'nombre' => 'Otra Sede',
                'codigo' => 'occ-01',
                'ubicacion' => 'Calle 50 # 12-34',
            ])
            ->assertSessionHasErrors('codigo');

        // Permite el mismo código en otra organización
        $adminB = $this->crearStaff($orgB, 'Administrador', '106');
        $this->actingAs($adminB, 'staff')
            ->post(route('estructura.dependencias.store'), [
                'nombre' => 'Sede Occidente Org B',
                'codigo' => 'OCC-01',
                'ubicacion' => 'Carrera 15 # 80-10',
            ])
            ->assertRedirect(route('estructura.dependencias.index'));
    }

    public function test_edicion_actualiza_datos_y_valida_codigo_unico_sin_permitir_cambio_de_organizacion(): void
    {
        $org = $this->crearOrganizacion('A5');
        $otherOrg = $this->crearOrganizacion('B5');
        $admin = $this->crearStaff($org, 'Administrador', '107');

        $sede1 = Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Uno',
            'codigo' => 'S-01',
            'ubicacion' => 'Calle 1',
            'telefono' => '6015550101',
            'estado' => 'activa',
        ]);

        Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Dos',
            'codigo' => 'S-02',
            'ubicacion' => 'Calle 2',
            'telefono' => null,
            'estado' => 'activa',
        ]);

        // Rechaza intento de cambiar organizacion_id
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.dependencias.update', $sede1), [
                'organizacion_id' => $otherOrg->id,
                'nombre' => 'Sede Uno Editada',
                'codigo' => 'S-01',
                'ubicacion' => 'Calle 10',
            ])
            ->assertStatus(403);

        // Rechaza colisión de código con otra sede de la misma org
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.dependencias.update', $sede1), [
                'nombre' => 'Sede Uno Editada',
                'codigo' => 's-02',
                'ubicacion' => 'Calle 10',
            ])
            ->assertSessionHasErrors('codigo');

        // Permite conservar su propio código y actualizar campos editables
        $this->actingAs($admin, 'staff')
            ->put(route('estructura.dependencias.update', $sede1), [
                'nombre' => 'Sede Uno Renovada',
                'codigo' => 's-01',
                'ubicacion' => 'Calle 100 # 15-20',
                'telefono' => '',
            ])
            ->assertRedirect(route('estructura.dependencias.edit', $sede1));

        $this->assertDatabaseHas('dependencias', [
            'id' => $sede1->id,
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Uno Renovada',
            'codigo' => 'S-01',
            'ubicacion' => 'Calle 100 # 15-20',
            'telefono' => null,
        ]);
    }

    public function test_inactivacion_se_bloquea_con_turnos_activos_o_taquillas_ocupadas(): void
    {
        $org = $this->crearOrganizacion('A6');
        $admin = $this->crearStaff($org, 'Administrador', '108');
        $operador = $this->crearStaff($org, 'Operador', '109');

        $sede = Dependencia::create([
            'organizacion_id' => $org->id,
            'nombre' => 'Sede Central',
            'codigo' => 'CEN-01',
            'ubicacion' => 'Carrera 7 # 32-16',
            'estado' => 'activa',
        ]);

        // Caso 1: Taquilla ocupada bloquea inactivación
        $taquillaOcupada = Taquilla::create([
            'dependencia_id' => $sede->id,
            'usuario_staff_id' => $operador->id,
            'codigo' => 'T-01',
            'nombre' => 'Módulo 1',
            'estado' => 'ocupada',
        ]);

        $responseOcupada = $this->actingAs($admin, 'staff')
            ->from(route('estructura.dependencias.index'))
            ->patch(route('estructura.dependencias.estado', $sede), ['estado' => 'inactiva']);

        $responseOcupada->assertRedirect(route('estructura.dependencias.index'));
        $responseOcupada->assertSessionHas(
            'error',
            'No se puede inactivar la sede mientras tenga turnos activos o taquillas en atención'
        );
        $this->assertSame('activa', $sede->fresh()->estado);

        // Liberar taquilla, pero crear un turno activo en un servicio de la sede
        $taquillaOcupada->update(['estado' => 'disponible', 'usuario_staff_id' => null]);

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
            'nombre' => 'Ciudadano Prueba',
            'telefono' => '3101234567',
            'canal_notificacion_preferido' => 'sms',
            'puntaje_reputacion' => 100,
            'estado' => 'activo',
            'fecha_registro' => now(),
        ]);

        $turno = Turno::create([
            'servicio_id' => $servicio->id,
            'cliente_id' => $cliente->id,
            'codigo_turno' => 'A-001',
            'origen_solicitud' => 'remoto',
            'puntaje_prioridad' => 10,
            'estado' => 'en_espera',
            'fecha_solicitud' => now(),
        ]);

        $responseTurno = $this->actingAs($admin, 'staff')
            ->from(route('estructura.dependencias.index'))
            ->patch(route('estructura.dependencias.estado', $sede), ['estado' => 'inactiva']);

        $responseTurno->assertSessionHas(
            'error',
            'No se puede inactivar la sede mientras tenga turnos activos o taquillas en atención'
        );
        $this->assertSame('activa', $sede->fresh()->estado);

        // Finalizar el turno: ahora debe permitir inactivar y desactivar sus taquillas sin operador
        $turno->update(['estado' => 'finalizado']);

        $taquillaPausada = Taquilla::create([
            'dependencia_id' => $sede->id,
            'usuario_staff_id' => $operador->id,
            'codigo' => 'T-02',
            'nombre' => 'Módulo 2',
            'estado' => 'pausada',
        ]);

        $this->actingAs($admin, 'staff')
            ->from(route('estructura.dependencias.index'))
            ->patch(route('estructura.dependencias.estado', $sede), ['estado' => 'inactiva'])
            ->assertRedirect(route('estructura.dependencias.index'))
            ->assertSessionHas('success');

        $this->assertSame('inactiva', $sede->fresh()->estado);
        $this->assertSame('inactiva', $taquillaOcupada->fresh()->estado);
        $this->assertNull($taquillaOcupada->fresh()->usuario_staff_id);
        $this->assertSame('inactiva', $taquillaPausada->fresh()->estado);
        $this->assertNull($taquillaPausada->fresh()->usuario_staff_id);

        // Reactivar la sede: NO debe reactivar automáticamente sus taquillas
        $this->actingAs($admin, 'staff')
            ->from(route('estructura.dependencias.index'))
            ->patch(route('estructura.dependencias.estado', $sede), ['estado' => 'activa'])
            ->assertRedirect(route('estructura.dependencias.index'))
            ->assertSessionHas('success');

        $this->assertSame('activa', $sede->fresh()->estado);
        $this->assertSame('inactiva', $taquillaOcupada->fresh()->estado);
        $this->assertSame('inactiva', $taquillaPausada->fresh()->estado);
    }
}
