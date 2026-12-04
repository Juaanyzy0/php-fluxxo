<?php

namespace App\Http\Controllers\Estructura;

use App\Http\Controllers\Controller;
use App\Models\Organizacion;
use App\Models\RegistroHistorico;
use App\Models\UsuarioStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrganizacionController extends Controller
{
    /**
     * Muestra la información de la organización del administrador autenticado
     * y el formulario para actualizar únicamente sus datos editables.
     */
    public function edit(): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        return view('estructura.organizacion.edit', [
            'staff' => $staff,
            'organizacion' => $organizacion,
        ]);
    }

    /**
     * Actualiza únicamente los campos permitidos de la organización propia.
     * Rechaza manipulaciones de campos protegidos (NIT, licencia, estado u organizacion_id).
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        // Si alguien manipula la petición intentando apuntar a otra organización, rechazamos con 403.
        if ($request->has('organizacion_id') && (int) $request->input('organizacion_id') !== (int) $organizacion->id) {
            abort(403, 'No tienes permisos para modificar otra organización.');
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'telefono' => ['required', 'digits:10'],
            'correo' => ['required', 'email', 'max:150'],
            'direccion' => ['required', 'string', 'max:255'],
            'logo_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $ruta = trim((string) $value);
                    if ($ruta !== '' && ! preg_match('/^(https?:\/\/|\/)\S+$/i', $ruta)) {
                        $fail('El logotipo debe ser una URL válida (http:// o https://) o una ruta local que inicie con "/".');
                    }
                },
            ],
            // Defensa en profundidad: rechaza cualquier envío manipulado de campos legales o de licencia.
            'nit' => ['prohibited'],
            'licencia_codigo' => ['prohibited'],
            'licencia_vencimiento' => ['prohibited'],
            'estado' => ['prohibited'],
            'organizacion_id' => ['prohibited'],
        ], [
            'nombre.required' => 'El nombre de la organización es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'telefono.required' => 'El teléfono de contacto es obligatorio.',
            'telefono.digits' => 'El teléfono debe tener exactamente 10 dígitos numéricos.',
            'correo.required' => 'El correo institucional es obligatorio.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.max' => 'El correo no puede superar los 150 caracteres.',
            'direccion.required' => 'La dirección física es obligatoria.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
            'logo_url.max' => 'La URL o ruta del logotipo no puede superar los 255 caracteres.',
            'nit.prohibited' => 'El NIT es un dato legal protegido y no puede modificarse.',
            'licencia_codigo.prohibited' => 'El código de licencia está protegido y no puede modificarse.',
            'licencia_vencimiento.prohibited' => 'La fecha de vencimiento de licencia está protegida y no puede modificarse.',
            'estado.prohibited' => 'El estado de la organización es administrado por la plataforma y no puede modificarse.',
            'organizacion_id.prohibited' => 'No está permitido alterar el identificador de la organización.',
        ]);

        DB::transaction(function () use ($organizacion, $staff, $validated): void {
            $organizacionBloqueada = Organizacion::where('id', $organizacion->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lista explícita de los únicos 5 campos que un Administrador puede editar.
            $organizacionBloqueada->update([
                'nombre' => trim($validated['nombre']),
                'telefono' => trim($validated['telefono']),
                'correo' => strtolower(trim($validated['correo'])),
                'direccion' => trim($validated['direccion']),
                'logo_url' => filled($validated['logo_url'] ?? null)
                    ? trim((string) $validated['logo_url'])
                    : null,
            ]);

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'ORGANIZACION_ACTUALIZADA',
                'descripcion' => "Administrador {$staff->nombre} actualizó los datos de la organización {$organizacionBloqueada->nombre}.",
                'resultado' => 'exitoso',
            ]);
        });

        return redirect()
            ->route('estructura.organizacion.edit')
            ->with('success', 'Los datos de tu organización se actualizaron correctamente.');
    }

    /**
     * Obtiene la organización asociada al usuario autenticado o bloquea el acceso si no existe.
     */
    private function resolverOrganizacionPropia(?UsuarioStaff $staff): Organizacion
    {
        if (! $staff || ! $staff->organizacion_id) {
            abort(403, 'Tu cuenta no tiene una organización asociada.');
        }

        $staff->loadMissing('organizacion');

        if (! $staff->organizacion) {
            abort(403, 'No se encontró la organización asociada a tu cuenta.');
        }

        return $staff->organizacion;
    }
}
