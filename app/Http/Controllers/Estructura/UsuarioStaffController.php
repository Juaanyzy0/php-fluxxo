<?php

namespace App\Http\Controllers\Estructura;

use App\Http\Controllers\Controller;
use App\Models\Organizacion;
use App\Models\RegistroHistorico;
use App\Models\Rol;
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
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UsuarioStaffController extends Controller
{
    public const ESTADOS_PERMITIDOS = [
        'activo',
        'inactivo',
        'bloqueado',
    ];

    /**
     * Lista el personal Staff perteneciente a la organización del administrador autenticado.
     */
    public function index(Request $request): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        $busqueda = trim((string) $request->query('q', ''));
        $filtroEstado = (string) $request->query('estado', 'todos');
        $filtroRol = $request->query('rol_id');

        if (! in_array($filtroEstado, array_merge(['todos'], self::ESTADOS_PERMITIDOS), true)) {
            $filtroEstado = 'todos';
        }

        $roles = $this->obtenerRolesActivos();

        $rolIdFiltro = null;
        if (filled($filtroRol) && $roles->contains('id', (int) $filtroRol)) {
            $rolIdFiltro = (int) $filtroRol;
        }

        $query = UsuarioStaff::with(['rol', 'taquillas'])
            ->withCount([
                'taquillas as taquillas_ocupadas_count' => fn ($q) => $q->where('estado', 'ocupada'),
                'turnos as turnos_activos_count' => fn ($q) => $q->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS),
            ])
            ->where('organizacion_id', $organizacion->id);

        if ($busqueda !== '') {
            $like = '%'.mb_strtolower($busqueda).'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(nombre) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(cedula) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(telefono) LIKE ?', [$like]);
            });
        }

        if ($rolIdFiltro !== null) {
            $query->where('rol_id', $rolIdFiltro);
        }

        if ($filtroEstado !== 'todos') {
            $query->where('estado', $filtroEstado);
        }

        $usuarios = $query
            ->orderByRaw("CASE WHEN estado = 'activo' THEN 0 WHEN estado = 'inactivo' THEN 1 ELSE 2 END")
            ->orderBy('nombre')
            ->get();

        $baseResumen = UsuarioStaff::where('organizacion_id', $organizacion->id);

        $resumen = [
            'total' => (clone $baseResumen)->count(),
            'activos' => (clone $baseResumen)->where('estado', 'activo')->count(),
            'inactivos' => (clone $baseResumen)->where('estado', 'inactivo')->count(),
            'bloqueados' => (clone $baseResumen)->where('estado', 'bloqueado')->count(),
        ];

        return view('estructura.staff.index', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'usuarios' => $usuarios,
            'roles' => $roles,
            'resumen' => $resumen,
            'busqueda' => $busqueda,
            'filtroEstado' => $filtroEstado,
            'filtroRol' => $rolIdFiltro,
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
        ]);
    }

    /**
     * Muestra el formulario para registrar un nuevo integrante del personal Staff.
     */
    public function create(): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        return view('estructura.staff.create', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'roles' => $this->obtenerRolesActivos(),
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
        ]);
    }

    /**
     * Registra un nuevo integrante del personal Staff en la organización del administrador autenticado.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);

        if ($request->has('organizacion_id')) {
            abort(403, 'No está permitido asignar manualmente la organización de un miembro del personal.');
        }

        $this->normalizarEntrada($request);
        $validated = $this->validarDatos($request);

        $rol = Rol::where('id', $validated['rol_id'])
            ->where('estado', 'activo')
            ->firstOrFail();

        $usuarioCreado = DB::transaction(function () use ($organizacion, $staff, $validated, $rol): UsuarioStaff {
            $nuevoUsuario = UsuarioStaff::create([
                'organizacion_id' => $organizacion->id,
                'rol_id' => $rol->id,
                'cedula' => $validated['cedula'],
                'nombre' => trim($validated['nombre']),
                'email' => $validated['email'],
                'telefono' => $validated['telefono'],
                'password' => $validated['password'],
                'estado' => 'activo',
                'fecha_registro' => now(),
            ]);

            RegistroHistorico::create([
                'turno_id' => null,
                'usuario_staff_id' => $staff->id,
                'fecha' => now(),
                'accion' => 'STAFF_CREADO',
                'descripcion' => "Administrador {$staff->nombre} registró a {$nuevoUsuario->nombre} ({$nuevoUsuario->email}) con rol {$rol->nombre}.",
                'resultado' => 'activo',
            ]);

            return $nuevoUsuario;
        });

        return redirect()
            ->route('estructura.staff.index')
            ->with('success', "El integrante {$usuarioCreado->nombre} fue registrado correctamente con el rol {$rol->nombre}.");
    }

    /**
     * Muestra el formulario de edición de un integrante perteneciente a la organización propia.
     */
    public function edit(UsuarioStaff $usuarioStaff): View
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarStaffPropio($usuarioStaff, $organizacion);

        $usuarioStaff->load(['rol', 'taquillas.dependencia']);

        $turnosActivosCount = Turno::where('usuario_staff_id', $usuarioStaff->id)
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->count();

        $taquillasOcupadasCount = Taquilla::where('usuario_staff_id', $usuarioStaff->id)
            ->where('estado', 'ocupada')
            ->count();

        return view('estructura.staff.edit', [
            'staff' => $staff,
            'organizacion' => $organizacion,
            'usuario' => $usuarioStaff,
            'roles' => $this->obtenerRolesActivos($usuarioStaff->rol_id),
            'estadosPermitidos' => self::ESTADOS_PERMITIDOS,
            'turnosActivosCount' => $turnosActivosCount,
            'taquillasOcupadasCount' => $taquillasOcupadasCount,
        ]);
    }

    /**
     * Actualiza la información, rol y opcionalmente la contraseña de un integrante del personal Staff.
     */
    public function update(Request $request, UsuarioStaff $usuarioStaff): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarStaffPropio($usuarioStaff, $organizacion);

        if ($request->has('organizacion_id')) {
            abort(403, 'No tienes permisos para modificar la organización de un miembro del personal.');
        }

        $this->normalizarEntrada($request);
        $validated = $this->validarDatos($request, $usuarioStaff);

        $rolDestino = Rol::where('id', $validated['rol_id'])
            ->where('estado', 'activo')
            ->firstOrFail();

        $estadoDestino = $validated['estado'];

        try {
            DB::transaction(function () use ($usuarioStaff, $organizacion, $staff, $validated, $rolDestino, $estadoDestino): void {
                // Bloqueamos la fila de la organización para serializar cambios críticos de RBAC/administración.
                Organizacion::where('id', $organizacion->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $usuarioBloqueado = UsuarioStaff::with('rol')
                    ->where('id', $usuarioStaff->id)
                    ->where('organizacion_id', $organizacion->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $esMismoUsuario = (int) $usuarioBloqueado->id === (int) $staff->id;
                $rolActualEsAdmin = $usuarioBloqueado->hasRole('Administrador');
                $rolDestinoEsAdmin = strcasecmp($rolDestino->nombre, 'Administrador') === 0;
                $rolActualEsOperador = $usuarioBloqueado->hasRole('Operador');
                $rolDestinoEsOperador = strcasecmp($rolDestino->nombre, 'Operador') === 0;

                if ($esMismoUsuario && $estadoDestino !== 'activo') {
                    throw new \DomainException('No puedes desactivar ni bloquear tu propia cuenta administrativa.');
                }

                if ($esMismoUsuario && ! $rolDestinoEsAdmin) {
                    throw new \DomainException('No puedes quitarte el rol de Administrador a ti mismo.');
                }

                $dejaDeSerAdminActivo = $rolActualEsAdmin
                    && $usuarioBloqueado->estado === 'activo'
                    && ($estadoDestino !== 'activo' || ! $rolDestinoEsAdmin);

                if ($dejaDeSerAdminActivo) {
                    $this->verificarExisteOtroAdministradorActivo($organizacion->id, $usuarioBloqueado->id);
                }

                $pierdeOperatividad = ($usuarioBloqueado->estado === 'activo' && $estadoDestino !== 'activo')
                    || ($rolActualEsOperador && ! $rolDestinoEsOperador);

                $taquillasLiberadas = 0;
                if ($pierdeOperatividad) {
                    $this->verificarSinOperacionActiva($usuarioBloqueado->id);
                    $taquillasLiberadas = $this->liberarTaquillasNoOcupadas($usuarioBloqueado->id);
                }

                $datosActualizar = [
                    'rol_id' => $rolDestino->id,
                    'cedula' => $validated['cedula'],
                    'nombre' => trim($validated['nombre']),
                    'email' => $validated['email'],
                    'telefono' => $validated['telefono'],
                    'estado' => $estadoDestino,
                ];

                if (filled($validated['password'] ?? null)) {
                    $datosActualizar['password'] = $validated['password'];
                }

                $usuarioBloqueado->update($datosActualizar);

                $detalle = "Administrador {$staff->nombre} actualizó a {$usuarioBloqueado->nombre} (rol: {$rolDestino->nombre}, estado: {$estadoDestino}).";
                if ($taquillasLiberadas > 0) {
                    $detalle .= " Taquillas liberadas: {$taquillasLiberadas}.";
                }

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => 'STAFF_ACTUALIZADO',
                    'descripcion' => $detalle,
                    'resultado' => $estadoDestino,
                ]);
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('estructura.staff.edit', $usuarioStaff)
            ->with('success', 'Los datos del integrante del personal se actualizaron correctamente.');
    }

    /**
     * Cambia el estado del integrante del personal (activo, inactivo o bloqueado) aplicando reglas de seguridad.
     */
    public function cambiarEstado(Request $request, UsuarioStaff $usuarioStaff): RedirectResponse
    {
        /** @var UsuarioStaff $staff */
        $staff = Auth::guard('staff')->user();
        $organizacion = $this->resolverOrganizacionPropia($staff);
        $this->autorizarStaffPropio($usuarioStaff, $organizacion);

        $validated = $request->validate([
            'estado' => ['required', Rule::in(self::ESTADOS_PERMITIDOS)],
        ], [
            'estado.required' => 'Debes indicar el estado destino del integrante.',
            'estado.in' => 'El estado indicado no es válido para un usuario Staff.',
        ]);

        $nuevoEstado = $validated['estado'];
        $mensajeResultado = '';

        try {
            DB::transaction(function () use ($usuarioStaff, $organizacion, $staff, $nuevoEstado, &$mensajeResultado): void {
                Organizacion::where('id', $organizacion->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $usuarioBloqueado = UsuarioStaff::with('rol')
                    ->where('id', $usuarioStaff->id)
                    ->where('organizacion_id', $organizacion->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($usuarioBloqueado->estado === $nuevoEstado) {
                    $mensajeResultado = "El usuario {$usuarioBloqueado->nombre} ya se encontraba en estado {$nuevoEstado}.";

                    return;
                }

                if ((int) $usuarioBloqueado->id === (int) $staff->id && $nuevoEstado !== 'activo') {
                    throw new \DomainException('No puedes desactivar ni bloquear tu propia cuenta administrativa.');
                }

                if ($usuarioBloqueado->hasRole('Administrador') && $usuarioBloqueado->estado === 'activo' && $nuevoEstado !== 'activo') {
                    $this->verificarExisteOtroAdministradorActivo($organizacion->id, $usuarioBloqueado->id);
                }

                $taquillasLiberadas = 0;
                if ($nuevoEstado !== 'activo') {
                    $this->verificarSinOperacionActiva($usuarioBloqueado->id);
                    $taquillasLiberadas = $this->liberarTaquillasNoOcupadas($usuarioBloqueado->id);
                }

                $usuarioBloqueado->estado = $nuevoEstado;
                $usuarioBloqueado->save();

                $accion = match ($nuevoEstado) {
                    'activo' => 'STAFF_ACTIVADO',
                    'bloqueado' => 'STAFF_BLOQUEADO',
                    default => 'STAFF_INACTIVADO',
                };

                $detalle = "Administrador {$staff->nombre} cambió el estado de {$usuarioBloqueado->nombre} a {$nuevoEstado}.";
                if ($taquillasLiberadas > 0) {
                    $detalle .= " Taquillas liberadas: {$taquillasLiberadas}.";
                }

                RegistroHistorico::create([
                    'turno_id' => null,
                    'usuario_staff_id' => $staff->id,
                    'fecha' => now(),
                    'accion' => $accion,
                    'descripcion' => $detalle,
                    'resultado' => $nuevoEstado,
                ]);

                $mensajeResultado = "El estado de {$usuarioBloqueado->nombre} cambió a {$nuevoEstado}.";
            });
        } catch (\DomainException $exception) {
            return redirect()
                ->back(fallback: route('estructura.staff.index'))
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->back(fallback: route('estructura.staff.index'))
            ->with('success', $mensajeResultado);
    }

    /**
     * Verifica que exista al menos otro Administrador activo en la organización.
     */
    private function verificarExisteOtroAdministradorActivo(int $organizacionId, int $usuarioExcluidoId): void
    {
        $existeOtro = UsuarioStaff::where('organizacion_id', $organizacionId)
            ->where('id', '!=', $usuarioExcluidoId)
            ->where('estado', 'activo')
            ->whereHas('rol', fn ($q) => $q->where('nombre', 'Administrador'))
            ->lockForUpdate()
            ->exists();

        if (! $existeOtro) {
            throw new \DomainException('No se puede completar la operación porque la organización quedaría sin ningún Administrador activo.');
        }
    }

    /**
     * Impide inactivar, bloquear o cambiar el rol si el usuario tiene turnos activos o taquillas ocupadas.
     */
    private function verificarSinOperacionActiva(int $usuarioStaffId): void
    {
        $tieneTurnosActivos = Turno::where('usuario_staff_id', $usuarioStaffId)
            ->whereIn('estado', TurnoQueueService::ESTADOS_ACTIVOS)
            ->lockForUpdate()
            ->exists();

        if ($tieneTurnosActivos) {
            throw new \DomainException('No se puede modificar el estado ni el rol del usuario mientras tenga turnos activos asignados.');
        }

        $tieneTaquillasOcupadas = Taquilla::where('usuario_staff_id', $usuarioStaffId)
            ->where('estado', 'ocupada')
            ->lockForUpdate()
            ->exists();

        if ($tieneTaquillasOcupadas) {
            throw new \DomainException('No se puede modificar el estado ni el rol del usuario mientras tenga una taquilla en estado ocupada.');
        }
    }

    /**
     * Libera la asignación de taquillas no ocupadas cuando el usuario deja de estar activo o deja de ser Operador.
     */
    private function liberarTaquillasNoOcupadas(int $usuarioStaffId): int
    {
        return Taquilla::where('usuario_staff_id', $usuarioStaffId)
            ->where('estado', '!=', 'ocupada')
            ->lockForUpdate()
            ->update(['usuario_staff_id' => null]);
    }

    /**
     * Normaliza el correo en minúsculas y recorta espacios en cédula y teléfono.
     */
    private function normalizarEntrada(Request $request): void
    {
        $merge = [];

        if ($request->has('email')) {
            $merge['email'] = mb_strtolower(trim((string) $request->input('email')));
        }

        if ($request->has('cedula')) {
            $merge['cedula'] = trim((string) $request->input('cedula'));
        }

        if ($request->has('telefono')) {
            $merge['telefono'] = trim((string) $request->input('telefono'));
        }

        if ($merge !== []) {
            $request->merge($merge);
        }
    }

    /**
     * Valida los datos del formulario de creación y edición de personal Staff.
     *
     * @return array<string, mixed>
     */
    private function validarDatos(Request $request, ?UsuarioStaff $usuarioActual = null): array
    {
        $reglas = [
            'cedula' => [
                'required',
                'string',
                'max:30',
                Rule::unique('usuarios_staff', 'cedula')->ignore($usuarioActual?->id),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('usuarios_staff', 'email')->ignore($usuarioActual?->id),
            ],
            'telefono' => ['required', 'string', 'max:20'],
            'rol_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('estado', 'activo'),
            ],
            'organizacion_id' => ['prohibited'],
        ];

        if ($usuarioActual === null) {
            $reglas['password'] = ['required', 'string', Password::min(8), 'confirmed'];
            $reglas['estado'] = ['prohibited'];
        } else {
            $reglas['password'] = ['nullable', 'string', Password::min(8), 'confirmed'];
            $reglas['estado'] = ['required', Rule::in(self::ESTADOS_PERMITIDOS)];
        }

        return $request->validate($reglas, $this->mensajesValidacion());
    }

    /**
     * Obtiene los roles activos disponibles para asignación RBAC.
     *
     * @return Collection<int, Rol>
     */
    private function obtenerRolesActivos(?int $rolActualId = null): Collection
    {
        return Rol::where(function ($query) use ($rolActualId): void {
            $query->where('estado', 'activo');

            if ($rolActualId !== null) {
                $query->orWhere('id', $rolActualId);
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
     * Verifica que el integrante pertenezca a la organización del administrador autenticado.
     */
    private function autorizarStaffPropio(UsuarioStaff $usuarioStaff, Organizacion $organizacion): void
    {
        if ((int) $usuarioStaff->organizacion_id !== (int) $organizacion->id) {
            abort(403, 'No tienes permisos para acceder o modificar personal de otra organización.');
        }
    }

    /**
     * Mensajes de validación en español para el módulo de personal Staff.
     *
     * @return array<string, string>
     */
    private function mensajesValidacion(): array
    {
        return [
            'cedula.required' => 'La cédula es obligatoria.',
            'cedula.max' => 'La cédula no puede superar los 30 caracteres.',
            'cedula.unique' => 'Ya existe un usuario registrado con esa cédula.',
            'nombre.required' => 'El nombre completo es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.max' => 'El correo electrónico no puede superar los 150 caracteres.',
            'email.unique' => 'Ya existe un usuario registrado con ese correo electrónico.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
            'rol_id.required' => 'Debes seleccionar un rol para el integrante.',
            'rol_id.integer' => 'El rol seleccionado no es válido.',
            'rol_id.exists' => 'El rol seleccionado no existe o no se encuentra activo.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'estado.required' => 'Debes seleccionar el estado del integrante.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'estado.prohibited' => 'El estado inicial del integrante se asigna automáticamente como activo.',
            'organizacion_id.prohibited' => 'No está permitido especificar ni alterar la organización del integrante.',
        ];
    }
}
