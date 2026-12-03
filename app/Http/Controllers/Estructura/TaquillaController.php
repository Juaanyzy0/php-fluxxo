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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaquillaController extends Controller
{
    public const ESTADOS_PERMITIDOS = [
        'disponible',
        'ocupada',
        'pausada',
        'inactiva',
    ];

    /**
     * Lista las taquillas pertenecientes a las dependencias de la organización del administrador.
     */
    public function index(Request $request): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        $busqueda = trim((string) $request->query('q', ''));
        $filtroEstado = (string) $request->query('estado', 'todas');
        $filtroDependencia = $request->query('dependencia_id');

        if (! in_array($filtroEstado, array_merge(['todas'], self::ESTADOS_PERMITIDOS), true)) {
            $filtroEstado = 'todas';
        }

        $dependencias = $this->obtenerDependenciasOrganizacion($organizacion);

        $dependenciaIdFiltro = null;
        if (filled($filtroDependencia) && $dependencias->contains('id', (int) $filtroDependencia)) {
            $dependenciaIdFiltro = (int) $filtroDependencia;
        }

        $query = Taquilla::with(['dependencia', 'usuarioStaff.rol'])
            ->withCount([
                'turnos as turnos_activos_count' => fn ($q) => $q->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS),
            ])
            ->whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $organizacion->id));

        if ($busqueda !== '') {
            $like = '%' . mb_strtolower($busqueda) . '%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nombre) LIKE ?', [$like])
                    ->orWhereHas('dependencia', fn ($q) => $q->whereRaw('LOWER(nombre) LIKE ?', [$like]))
                    ->orWhereHas('usuarioStaff', fn ($q) => $q->whereRaw('LOWER(nombre) LIKE ?', [$like]));
            });
        }

        if ($dependenciaIdFiltro !== null) {
            $query->where('dependencia_id', $dependenciaIdFiltro);
        }

        if ($filtroEstado !== 'todas') {
            $query->where('estado', $filtroEstado);
        }

        $taquillas = $query
            ->orderBy('dependencia_id')
            ->orderBy('codigo')
            ->get();

        $baseResumen = Taquilla::whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $organizacion->id));

        $resumen = [
            'total' => (clone $baseResumen)->count(),
            'disponibles' => (clone $baseResumen)->where('estado', 'disponible')->count(),
            'ocupadas' => (clone $baseResumen)->where('estado', 'ocupada')->count(),
            'pausadas' => (clone $baseResumen)->where('estado', 'pausada')->count(),
            'inactivas' => (clone $baseResumen)->where('estado', 'inactiva')->count(),
        ];

        return view('estructura.taquillas.index', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'taquillas' => $taquillas,
            'dependencias' => $dependencias,
            'resumen' => $resumen,
            'busqueda' => $busqueda,
            'filtroEstado' => $filtroEstado,
            'filtroDependencia' => $dependenciaIdFiltro,
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
        ]);
    }

    /**
     * Muestra el formulario para registrar una nueva taquilla en la organización propia.
     */
    public function create(): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        return view('estructura.taquillas.create', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'dependencias' => $this->obtenerDependenciasOrganizacion($organizacion),
            'operadores' => $this->obtenerOperadoresOrganizacion($organizacion),
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
        ]);
    }

    /**
     * Registra una nueva taquilla validando pertenencia a la organización del administrador.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        $this->normalizarEntrada($request);
        $validated = $this->validarDatos($request, $organizacion);

        $dependencia = Dependencia::where('id', $validated['dependencia_id'])
            ->where('organizacion_id', $organizacion->id)
            ->firstOrFail();

        if ($dependencia->estado !== 'activa' && $validated['estado'] !== 'inactiva') {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'estado' => 'No se puede registrar una taquilla habilitada en una sede inactiva. Seleccione el estado inactiva o active la sede primero.',
                ]);
        }

        $taquillaCreada = DB::transaction(function () use ($staff, $validated, $dependencia): Taquilla {
            $taquilla = Taquilla::create([
                'dependencia_id' => $dependencia->id,
                'usuario_staff_id' => $validated['usuario_staff_id'] ?? null,
                'codigo' => $validated['codigo'],
                'nombre' => trim($validated['nombre']),
                'estado' => $validated['estado'],
            ]);

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'TAQUILLA_CREADA',
                'descripcion' => "Administrador {$staff->nombre} registró la taquilla {$taquilla->nombre} ({$taquilla->codigo}) en {$dependencia->nombre}.",
                'resultado' => $taquilla->estado,
            ]);

            return $taquilla;
        });

        return redirect()
            ->route('estructura.taquillas.index')
            ->with('success', "La taquilla {$taquillaCreada->nombre} ({$taquillaCreada->codigo}) se registró correctamente.");
    }

    /**
     * Muestra el formulario de edición de una taquilla perteneciente a la organización propia.
     */
    public function edit(Taquilla $taquilla): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarTaquillaPropia($taquilla, $organizacion);

        $taquilla->load(['dependencia', 'usuarioStaff.rol']);

        $turnosActivosCount = Turno::where('taquilla_id', $taquilla->id)
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->count();

        return view('estructura.taquillas.edit', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'taquilla' => $taquilla,
            'dependencias' => $this->obtenerDependenciasOrganizacion($organizacion),
            'operadores' => $this->obtenerOperadoresOrganizacion($organizacion, $taquilla->usuario_staff_id),
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
            'turnosActivosCount' => $turnosActivosCount,
        ]);
    }

    /**
     * Actualiza los datos de una taquilla respetando pertenencia y consistencia de turnos activos.
     */
    public function update(Request $request, Taquilla $taquilla): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarTaquillaPropia($taquilla, $organizacion);

        $this->normalizarEntrada($request);
        $validated = $this->validarDatos($request, $organizacion, $taquilla);

        $dependenciaDestino = Dependencia::where('id', $validated['dependencia_id'])
            ->where('organizacion_id', $organizacion->id)
            ->firstOrFail();

        if ($dependenciaDestino->estado !== 'activa' && $validated['estado'] !== 'inactiva') {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'estado' => 'No se puede asignar un estado habilitado mientras la sede seleccionada esté inactiva.',
                ]);
        }

        try {
            DB::transaction(function () use ($taquilla, $staff, $validated, $dependenciaDestino): void {
                $taquillaBloqueada = Taquilla::where('id', $taquilla->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $tieneTurnosActivos = $this->tieneTurnosActivos($taquillaBloqueada->id);

                $nuevoOperadorId = isset($validated['usuario_staff_id']) ? (int) $validated['usuario_staff_id'] : null;
                $operadorActualId = $taquillaBloqueada->usuario_staff_id !== null ? (int) $taquillaBloqueada->usuario_staff_id : null;

                $cambiaRelacionOEstado = (int) $taquillaBloqueada->dependencia_id !== $dependenciaDestino->id
                    || $operadorActualId !== $nuevoOperadorId
                    || $taquillaBloqueada->estado !== $validated['estado'];

                if ($tieneTurnosActivos && $cambiaRelacionOEstado) {
                    throw new \DomainException('No se puede cambiar la dependencia, el operador asignado ni el estado mientras la taquilla tenga turnos activos.');
                }

                $taquillaBloqueada->update([
                    'dependencia_id' => $dependenciaDestino->id,
                    'usuario_staff_id' => $nuevoOperadorId,
                    'codigo' => $validated['codigo'],
                    'nombre' => trim($validated['nombre']),
                    'estado' => $validated['estado'],
                ]);

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'TAQUILLA_ACTUALIZADA',
                    'descripcion' => "Administrador {$staff->nombre} actualizó la taquilla {$taquillaBloqueada->nombre} ({$taquillaBloqueada->codigo}).",
                    'resultado' => $taquillaBloqueada->estado,
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('estructura.taquillas.edit', $taquilla)
            ->with('success', 'Los datos de la taquilla se actualizaron correctamente.');
    }

    /**
     * Cambia el estado operativo de la taquilla validando que no afecte turnos activos.
     */
    public function cambiarEstado(Request $request, Taquilla $taquilla): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarTaquillaPropia($taquilla, $organizacion);

        $validated = $request->validate([
            'estado' => ['required', Rule::in(self::ESTADOS_PERMITIDOS)],
        ], [
            'estado.required' => 'Debes seleccionar el nuevo estado de la taquilla.',
            'estado.in' => 'El estado seleccionado no es válido para una taquilla.',
        ]);

        $nuevoEstado = $validated['estado'];
        $mensajeResultado = '';

        try {
            DB::transaction(function () use ($taquilla, $staff, $nuevoEstado, &$mensajeResultado): void {
                $taquillaBloqueada = Taquilla::with('dependencia')
                    ->where('id', $taquilla->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($taquillaBloqueada->estado === $nuevoEstado) {
                    $mensajeResultado = "La taquilla {$taquillaBloqueada->nombre} ya se encontraba en estado {$nuevoEstado}.";

                    return;
                }

                if ($this->tieneTurnosActivos($taquillaBloqueada->id)) {
                    throw new \DomainException('No se puede cambiar el estado de la taquilla mientras tenga turnos activos.');
                }

                if ($nuevoEstado !== 'inactiva' && $taquillaBloqueada->dependencia?->estado !== 'activa') {
                    throw new \DomainException('No se puede habilitar la taquilla porque su sede se encuentra inactiva.');
                }

                $taquillaBloqueada->estado = $nuevoEstado;
                $taquillaBloqueada->save();

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'TAQUILLA_ESTADO_ACTUALIZADO',
                    'descripcion' => "Administrador {$staff->nombre} cambió el estado de la taquilla {$taquillaBloqueada->nombre} ({$taquillaBloqueada->codigo}) a {$nuevoEstado}.",
                    'resultado' => $nuevoEstado,
                ]);

                $mensajeResultado = "El estado de la taquilla {$taquillaBloqueada->nombre} ({$taquillaBloqueada->codigo}) cambió a {$nuevoEstado}.";
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->back(fallback: route('estructura.taquillas.index'))
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->back(fallback: route('estructura.taquillas.index'))
            ->with('success', $mensajeResultado);
    }

    /**
     * Normaliza el código en mayúsculas y convierte operador vacío en null.
     */
    private function normalizarEntrada(Request $request): void
    {
        if ($request->filled('codigo')) {
            $request->merge([
                'codigo' => mb_strtoupper(trim((string) $request->input('codigo'))),
            ]);
        }

        if ($request->has('usuario_staff_id') && trim((string) $request->input('usuario_staff_id')) === '') {
            $request->merge(['usuario_staff_id' => null]);
        }
    }

    /**
     * Valida los datos del formulario de creación y edición de taquillas.
     *
     * @return array<string, mixed>
     */
    private function validarDatos(Request $request, Organizacion $organizacion, ?Taquilla $taquillaActual = null): array
    {
        $dependenciaId = (int) $request->input('dependencia_id');

        return $request->validate([
            'dependencia_id' => [
                'required',
                'integer',
                Rule::exists('dependencias', 'id')->where('organizacion_id', $organizacion->id),
            ],
            'usuario_staff_id' => [
                'nullable',
                'integer',
                Rule::exists('usuarios_staff', 'id')->where('organizacion_id', $organizacion->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($organizacion, $taquillaActual): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $operador = UsuarioStaff::with('rol')
                        ->where('id', (int) $value)
                        ->where('organizacion_id', $organizacion->id)
                        ->first();

                    if (! $operador) {
                        return;
                    }

                    $esMismoActual = $taquillaActual && (int) $taquillaActual->usuario_staff_id === (int) $operador->id;
                    if (! $esMismoActual && ! $operador->hasRole('Operador')) {
                        $fail('El usuario seleccionado debe tener el rol Operador.');

                        return;
                    }

                    if (! $esMismoActual && $operador->estado !== 'activo') {
                        $fail('El operador seleccionado no se encuentra activo.');
                    }
                },
            ],
            'codigo' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail) use ($dependenciaId, $taquillaActual): void {
                    if ($dependenciaId <= 0) {
                        return;
                    }

                    $codigoNormalizado = mb_strtoupper(trim((string) $value));
                    $query = Taquilla::where('dependencia_id', $dependenciaId)
                        ->whereRaw('UPPER(codigo) = ?', [$codigoNormalizado]);

                    if ($taquillaActual) {
                        $query->where('id', '!=', $taquillaActual->id);
                    }

                    if ($query->exists()) {
                        $fail('Ya existe una taquilla con ese código en la dependencia seleccionada.');
                    }
                },
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'estado' => ['required', Rule::in(self::ESTADOS_PERMITIDOS)],
        ], $this->mensajesValidacion());
    }

    /**
     * Verifica si la taquilla tiene turnos en alguno de los estados activos del sistema.
     */
    private function tieneTurnosActivos(int $taquillaId): bool
    {
        return Turno::where('taquilla_id', $taquillaId)
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->lockForUpdate()
            ->exists();
    }

    /**
     * Obtiene las dependencias pertenecientes a la organización del administrador.
     *
     * @return Collection<int, Dependencia>
     */
    private function obtenerDependenciasOrganizacion(Organizacion $organizacion): Collection
    {
        return Dependencia::where('organizacion_id', $organizacion->id)
            ->orderByRaw("CASE WHEN estado = 'activa' THEN 0 ELSE 1 END")
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Obtiene los operadores activos de la organización (incluyendo el asignado actual si aplica).
     *
     * @return Collection<int, UsuarioStaff>
     */
    private function obtenerOperadoresOrganizacion(Organizacion $organizacion, ?int $operadorActualId = null): Collection
    {
        return UsuarioStaff::with('rol')
            ->where('organizacion_id', $organizacion->id)
            ->where(function ($query) use ($operadorActualId): void {
                $query->where(function ($activos): void {
                    $activos->where('estado', 'activo')
                        ->whereHas('rol', fn ($rol) => $rol->where('nombre', 'Operador'));
                });

                if ($operadorActualId !== null) {
                    $query->orWhere('id', $operadorActualId);
                }
            })
            ->orderBy('nombre')
            ->get();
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
     * Verifica que la taquilla pertenezca a una dependencia de la organización del administrador autenticado.
     */
    private function autorizarTaquillaPropia(Taquilla $taquilla, Organizacion $organizacion): void
    {
        $taquilla->loadMissing('dependencia');

        if (! $taquilla->dependencia || (int) $taquilla->dependencia->organizacion_id !== (int) $organizacion->id) {
            abort(403, 'No tienes permisos para acceder o modificar taquillas de otra organización.');
        }
    }

    /**
     * Mensajes de validación en español para el módulo de taquillas.
     *
     * @return array<string, string>
     */
    private function mensajesValidacion(): array
    {
        return [
            'dependencia_id.required' => 'Debes seleccionar una dependencia.',
            'dependencia_id.integer' => 'La dependencia seleccionada no es válida.',
            'dependencia_id.exists' => 'La dependencia seleccionada no pertenece a tu organización.',
            'usuario_staff_id.integer' => 'El operador seleccionado no es válido.',
            'usuario_staff_id.exists' => 'El operador seleccionado no pertenece a tu organización.',
            'codigo.required' => 'El código de la taquilla es obligatorio.',
            'codigo.max' => 'El código de la taquilla no puede superar los 30 caracteres.',
            'nombre.required' => 'El nombre de la taquilla es obligatorio.',
            'nombre.max' => 'El nombre de la taquilla no puede superar los 100 caracteres.',
            'estado.required' => 'Debes definir el estado de la taquilla.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
