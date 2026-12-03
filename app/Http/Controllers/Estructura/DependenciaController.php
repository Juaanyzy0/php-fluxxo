<?php

namespace App\Http\Controllers\Estructura;

use App\Http\Controllers\Controller;
use App\Models\Dependencia;
use App\Models\Organizacion;
use App\Models\RegistroHistorico;
use App\Models\Taquilla;
use App\Models\Turno;
use App\Models\UsuarioStaff;
use App\Services\TurnoQueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DependenciaController extends Controller
{
    /**
     * Lista únicamente las sedes de la organización del administrador autenticado.
     */
    public function index(Request $request): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        $busqueda = trim((string) $request->query('q', ''));
        $filtroEstado = (string) $request->query('estado', 'todas');

        if (! in_array($filtroEstado, ['todas', 'activa', 'inactiva'], true)) {
            $filtroEstado = 'todas';
        }

        $query = Dependencia::withCount([
            'taquillas',
            'taquillas as taquillas_activas_count' => fn ($q) => $q->where('estado', '!=', 'inactiva'),
            'servicios',
        ])
            ->where('organizacion_id', $organizacion->id);

        if ($busqueda !== '') {
            $like = '%' . mb_strtolower($busqueda) . '%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(nombre) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(ubicacion) LIKE ?', [$like]);
            });
        }

        if ($filtroEstado !== 'todas') {
            $query->where('estado', $filtroEstado);
        }

        $dependencias = $query
            ->orderBy('estado')
            ->orderBy('nombre')
            ->get();

        $resumen = [
            'total' => Dependencia::where('organizacion_id', $organizacion->id)->count(),
            'activas' => Dependencia::where('organizacion_id', $organizacion->id)->where('estado', 'activa')->count(),
            'inactivas' => Dependencia::where('organizacion_id', $organizacion->id)->where('estado', 'inactiva')->count(),
        ];

        return view('estructura.dependencias.index', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'dependencias' => $dependencias,
            'resumen' => $resumen,
            'busqueda' => $busqueda,
            'filtroEstado' => $filtroEstado,
        ]);
    }

    /**
     * Muestra el formulario para registrar una nueva sede en la organización propia.
     */
    public function create(): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        return view('estructura.dependencias.create', [
            'staff' => $staff,
            'organizacion' => $organizacion,
        ]);
    }

    /**
     * Registra una nueva sede asignando automáticamente la organización del administrador autenticado.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        if ($request->has('organizacion_id')) {
            abort(403, 'No está permitido asignar manualmente la organización de una sede.');
        }

        if ($request->filled('codigo')) {
            $request->merge([
                'codigo' => mb_strtoupper(trim((string) $request->input('codigo'))),
            ]);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'codigo' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail) use ($organizacion): void {
                    $codigoNormalizado = mb_strtoupper(trim((string) $value));
                    $existe = Dependencia::where('organizacion_id', $organizacion->id)
                        ->whereRaw('UPPER(codigo) = ?', [$codigoNormalizado])
                        ->exists();

                    if ($existe) {
                        $fail('Ya existe una sede con ese código en tu organización.');
                    }
                },
            ],
            'ubicacion' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'organizacion_id' => ['prohibited'],
            'estado' => ['prohibited'],
        ], $this->mensajesValidacion());

        $dependenciaCreada = DB::transaction(function () use ($organizacion, $staff, $validated): Dependencia {
            $dependencia = Dependencia::create([
                'organizacion_id' => $organizacion->id,
                'nombre' => trim($validated['nombre']),
                'codigo' => mb_strtoupper(trim($validated['codigo'])),
                'ubicacion' => trim($validated['ubicacion']),
                'telefono' => filled($validated['telefono'] ?? null)
                    ? trim((string) $validated['telefono'])
                    : null,
                'estado' => 'activa',
            ]);

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'SEDE_CREADA',
                'descripcion' => "Administrador {$staff->nombre} registró la sede {$dependencia->nombre} ({$dependencia->codigo}).",
                'resultado' => 'activa',
            ]);

            return $dependencia;
        });

        return redirect()
            ->route('estructura.dependencias.index')
            ->with('success', "La sede {$dependenciaCreada->nombre} ({$dependenciaCreada->codigo}) se registró correctamente.");
    }

    /**
     * Muestra el formulario de edición de una sede perteneciente a la organización propia.
     */
    public function edit(Dependencia $dependencia): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarDependenciaPropia($dependencia, $organizacion);

        $dependencia->loadCount([
            'taquillas',
            'taquillas as taquillas_activas_count' => fn ($q) => $q->where('estado', '!=', 'inactiva'),
            'taquillas as taquillas_ocupadas_count' => fn ($q) => $q->where('estado', 'ocupada'),
            'servicios',
        ]);

        $turnosActivosCount = Turno::whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->where(function ($query) use ($dependencia): void {
                $query->whereHas('servicio', fn ($q) => $q->where('dependencia_id', $dependencia->id))
                    ->orWhereHas('taquilla', fn ($q) => $q->where('dependencia_id', $dependencia->id));
            })
            ->count();

        return view('estructura.dependencias.edit', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'dependencia' => $dependencia,
            'turnosActivosCount' => $turnosActivosCount,
        ]);
    }

    /**
     * Actualiza los datos editables de una sede sin permitir alterar su organización ni su estado directamente.
     */
    public function update(Request $request, Dependencia $dependencia): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarDependenciaPropia($dependencia, $organizacion);

        if ($request->has('organizacion_id')) {
            abort(403, 'No tienes permisos para modificar la organización propietaria de la sede.');
        }

        if ($request->filled('codigo')) {
            $request->merge([
                'codigo' => mb_strtoupper(trim((string) $request->input('codigo'))),
            ]);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'codigo' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail) use ($organizacion, $dependencia): void {
                    $codigoNormalizado = mb_strtoupper(trim((string) $value));
                    $existe = Dependencia::where('organizacion_id', $organizacion->id)
                        ->where('id', '!=', $dependencia->id)
                        ->whereRaw('UPPER(codigo) = ?', [$codigoNormalizado])
                        ->exists();

                    if ($existe) {
                        $fail('Ya existe otra sede con ese código en tu organización.');
                    }
                },
            ],
            'ubicacion' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'organizacion_id' => ['prohibited'],
            'estado' => ['prohibited'],
        ], $this->mensajesValidacion());

        DB::transaction(function () use ($dependencia, $organizacion, $staff, $validated): void {
            $dependenciaBloqueada = Dependencia::where('id', $dependencia->id)
                ->where('organizacion_id', $organizacion->id)
                ->lockForUpdate()
                ->firstOrFail();

            $dependenciaBloqueada->update([
                'nombre' => trim($validated['nombre']),
                'codigo' => mb_strtoupper(trim($validated['codigo'])),
                'ubicacion' => trim($validated['ubicacion']),
                'telefono' => filled($validated['telefono'] ?? null)
                    ? trim((string) $validated['telefono'])
                    : null,
            ]);

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'SEDE_ACTUALIZADA',
                'descripcion' => "Administrador {$staff->nombre} actualizó los datos de la sede {$dependenciaBloqueada->nombre} ({$dependenciaBloqueada->codigo}).",
                'resultado' => 'exitoso',
            ]);
        });

        return redirect()
            ->route('estructura.dependencias.edit', $dependencia)
            ->with('success', 'Los datos de la sede se actualizaron correctamente.');
    }

    /**
     * Activa o inactiva una sede aplicando las reglas de seguridad operativa sobre turnos y taquillas.
     */
    public function cambiarEstado(Request $request, Dependencia $dependencia): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarDependenciaPropia($dependencia, $organizacion);

        $validated = $request->validate([
            'estado' => ['required', Rule::in(['activa', 'inactiva'])],
        ], [
            'estado.required' => 'Debes indicar el estado destino de la sede.',
            'estado.in' => 'El estado indicado no es válido para una sede.',
        ]);

        $nuevoEstado = $validated['estado'];
        $mensajeResultado = '';

        try {
            DB::transaction(function () use ($dependencia, $organizacion, $staff, $nuevoEstado, &$mensajeResultado): void {
                $dependenciaBloqueada = Dependencia::where('id', $dependencia->id)
                    ->where('organizacion_id', $organizacion->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($dependenciaBloqueada->estado === $nuevoEstado) {
                    $mensajeResultado = $nuevoEstado === 'activa'
                        ? "La sede {$dependenciaBloqueada->nombre} ya se encontraba activa."
                        : "La sede {$dependenciaBloqueada->nombre} ya se encontraba inactiva.";

                    return;
                }

                if ($nuevoEstado === 'inactiva') {
                    $tieneTurnosActivos = Turno::whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
                        ->where(function ($query) use ($dependenciaBloqueada): void {
                            $query->whereHas('servicio', fn ($q) => $q->where('dependencia_id', $dependenciaBloqueada->id))
                                ->orWhereHas('taquilla', fn ($q) => $q->where('dependencia_id', $dependenciaBloqueada->id));
                        })
                        ->lockForUpdate()
                        ->exists();

                    $tieneTaquillasOcupadas = Taquilla::where('dependencia_id', $dependenciaBloqueada->id)
                        ->where('estado', 'ocupada')
                        ->lockForUpdate()
                        ->exists();

                    if ($tieneTurnosActivos || $tieneTaquillasOcupadas) {
                        throw new \DomainException('No se puede inactivar la sede mientras tenga turnos activos o taquillas en atención');
                    }

                    $dependenciaBloqueada->estado = 'inactiva';
                    $dependenciaBloqueada->save();

                    $taquillasInactivadas = Taquilla::where('dependencia_id', $dependenciaBloqueada->id)
                        ->lockForUpdate()
                        ->update([
                            'estado' => 'inactiva',
                            'usuario_staff_id' => null,
                        ]);

                    RegistroHistorico::create([
                        'turno_id' => null,
                        'usuario_staff_id' => $staff->id,
                        'fecha' => now(),
                        'accion' => 'SEDE_INACTIVADA',
                        'descripcion' => "Administrador {$staff->nombre} inactivó la sede {$dependenciaBloqueada->nombre} ({$dependenciaBloqueada->codigo}). Taquillas inactivadas y liberadas: {$taquillasInactivadas}.",
                        'resultado' => 'inactiva',
                    ]);

                    $mensajeResultado = "La sede {$dependenciaBloqueada->nombre} fue inactivada correctamente. Sus taquillas quedaron inactivas y sin operador asignado.";

                    return;
                }

                // Al reactivar la sede, NO se reactivan automáticamente sus taquillas.
                $dependenciaBloqueada->estado = 'activa';
                $dependenciaBloqueada->save();

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'SEDE_ACTIVADA',
                    'descripcion' => "Administrador {$staff->nombre} reactivó la sede {$dependenciaBloqueada->nombre} ({$dependenciaBloqueada->codigo}) sin reactivar automáticamente sus taquillas.",
                    'resultado' => 'activa',
                ]);

                $mensajeResultado = "La sede {$dependenciaBloqueada->nombre} fue reactivada correctamente. Sus taquillas permanecen inactivas hasta su habilitación manual.";
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->back(fallback: route('estructura.dependencias.index'))
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->back(fallback: route('estructura.dependencias.index'))
            ->with('success', $mensajeResultado);
    }

    /**
     * Obtiene la organización asociada al administrador autenticado o bloquea el acceso si no existe.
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

    /**
     * Verifica que la sede pertenezca a la organización del administrador autenticado.
     */
    private function autorizarDependenciaPropia(Dependencia $dependencia, Organizacion $organizacion): void
    {
        if ((int) $dependencia->organizacion_id !== (int) $organizacion->id) {
            abort(403, 'No tienes permisos para acceder o modificar sedes de otra organización.');
        }
    }

    /**
     * Mensajes de validación en español para el formulario de sedes.
     *
     * @return array<string, string>
     */
    private function mensajesValidacion(): array
    {
        return [
            'nombre.required' => 'El nombre de la sede es obligatorio.',
            'nombre.max' => 'El nombre de la sede no puede superar los 150 caracteres.',
            'codigo.required' => 'El código de la sede es obligatorio.',
            'codigo.max' => 'El código de la sede no puede superar los 30 caracteres.',
            'ubicacion.required' => 'La ubicación física de la sede es obligatoria.',
            'ubicacion.max' => 'La ubicación no puede superar los 255 caracteres.',
            'telefono.digits' => 'El teléfono de la sede debe tener exactamente 10 dígitos numéricos.',
            'organizacion_id.prohibited' => 'No está permitido especificar ni alterar la organización de la sede.',
            'estado.prohibited' => 'El estado de la sede debe gestionarse desde la acción de activación o inactivación.',
        ];
    }
}
