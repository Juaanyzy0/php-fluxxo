@extends('layouts.app')

@section('title', 'Personal Staff y RBAC — FLUXXO')

@section('content')
    @php
        $badgeEstadoClases = [
            'activo' => 'bg-[#10B981]/10 text-[#10B981]',
            'inactivo' => 'bg-gray-200 text-gray-700',
            'bloqueado' => 'bg-red-100 text-red-700',
        ];
        $puntoEstadoClases = [
            'activo' => 'bg-[#10B981]',
            'inactivo' => 'bg-gray-500',
            'bloqueado' => 'bg-red-500',
        ];
        $etiquetasEstado = [
            'activo' => 'Activo',
            'inactivo' => 'Inactivo',
            'bloqueado' => 'Bloqueado',
        ];
        $badgeRolClases = [
            'Administrador' => 'bg-[#7C3AED]/10 text-[#7C3AED]',
            'Moderador' => 'bg-amber-100 text-amber-800',
            'Operador' => 'bg-[#10B981]/10 text-[#10B981]',
        ];
    @endphp

    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Personal Staff y RBAC
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Personal Staff y Roles</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Administra los usuarios internos, roles y estados de acceso de <span class="font-semibold text-[#111827]">{{ $organizacion->nombre }}</span>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                >
                    &larr; Volver al Panel
                </a>
                <a
                    href="{{ route('estructura.staff.create') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                >
                    + Nuevo Integrante
                </a>
            </div>
        </div>

        {{-- Resumen de estados --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Staff</p>
                <p class="mt-2 text-2xl font-bold text-[#111827]">{{ $resumen['total'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Activos</p>
                <p class="mt-2 text-2xl font-bold text-[#10B981]">{{ $resumen['activos'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Inactivos</p>
                <p class="mt-2 text-2xl font-bold text-gray-600">{{ $resumen['inactivos'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Bloqueados</p>
                <p class="mt-2 text-2xl font-bold text-[#EF4444]">{{ $resumen['bloqueados'] }}</p>
            </div>
        </div>

        {{-- Filtros y tabla --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Personal Registrado</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Los integrantes con turnos activos o taquilla ocupada no pueden inactivarse ni cambiar de rol hasta liberar su operación.
                    </p>
                </div>

                <form method="GET" action="{{ route('estructura.staff.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $busqueda }}"
                        placeholder="Buscar nombre, cédula, correo..."
                        class="w-full sm:w-56 rounded-xl border border-gray-300 px-3.5 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                    <select
                        name="rol_id"
                        class="w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" @selected((string) $filtroRol === (string) $rol->id)>
                                {{ $rol->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <select
                        name="estado"
                        class="w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                        <option value="todos" @selected($filtroEstado === 'todos')>Todos los estados</option>
                        @foreach ($estadosPermitidos as $estadoOpcion)
                            <option value="{{ $estadoOpcion }}" @selected($filtroEstado === $estadoOpcion)>
                                {{ $etiquetasEstado[$estadoOpcion] ?? ucfirst($estadoOpcion) }}
                            </option>
                        @endforeach
                    </select>
                    <button
                        type="submit"
                        class="rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2 text-sm font-semibold text-white transition-colors"
                    >
                        Filtrar
                    </button>
                    @if ($busqueda !== '' || $filtroEstado !== 'todos' || $filtroRol !== null)
                        <a
                            href="{{ route('estructura.staff.index') }}"
                            class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-3 py-2 text-sm font-semibold text-gray-700 transition-colors"
                        >
                            Limpiar
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3.5 text-left">Integrante</th>
                            <th class="px-6 py-3.5 text-left">Contacto</th>
                            <th class="px-6 py-3.5 text-left">Rol RBAC</th>
                            <th class="px-6 py-3.5 text-left">Operación</th>
                            <th class="px-6 py-3.5 text-left">Estado</th>
                            <th class="px-6 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($usuarios as $usuario)
                            @php
                                $estado = $usuario->estado;
                                $esActivo = $estado === 'activo';
                                $esPropio = (int) $usuario->id === (int) $staff->id;
                                $tieneOperacionActiva = ($usuario->turnos_activos_count ?? 0) > 0 || ($usuario->taquillas_ocupadas_count ?? 0) > 0;
                                $rolNombre = $usuario->rol?->nombre ?? 'Sin rol';
                                $badgeEstado = $badgeEstadoClases[$estado] ?? 'bg-gray-100 text-gray-700';
                                $puntoEstado = $puntoEstadoClases[$estado] ?? 'bg-gray-400';
                                $badgeRol = $badgeRolClases[$rolNombre] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <tr class="{{ $esActivo ? 'hover:bg-[#F9FAFB]' : 'bg-gray-50/80 text-gray-500' }} transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold {{ $esActivo ? 'text-[#111827]' : 'text-gray-600' }}">
                                            {{ $usuario->nombre }}
                                        </span>
                                        @if ($esPropio)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#7C3AED]/10 text-[#7C3AED]">
                                                Tu cuenta
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 font-mono mt-0.5">CC {{ $usuario->cedula }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="{{ $esActivo ? 'text-gray-800' : 'text-gray-500' }}">{{ $usuario->email }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $usuario->telefono }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeRol }}">
                                        {{ $rolNombre }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600">
                                    @if ($usuario->taquillas_ocupadas_count > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-[#7C3AED]/10 text-[#7C3AED]">
                                            {{ $usuario->taquillas_ocupadas_count }} taquilla(s) ocupada(s)
                                        </span>
                                    @endif
                                    @if ($usuario->turnos_activos_count > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-amber-100 text-amber-800 mt-1">
                                            {{ $usuario->turnos_activos_count }} turno(s) activo(s)
                                        </span>
                                    @endif
                                    @if (! $tieneOperacionActiva)
                                        <span class="text-gray-400">Sin operación activa</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeEstado }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $puntoEstado }}"></span>
                                        {{ $etiquetasEstado[$estado] ?? ucfirst($estado) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a
                                            href="{{ route('estructura.staff.edit', $usuario) }}"
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition-colors"
                                        >
                                            Editar
                                        </a>

                                        @if (! $esPropio && ! $tieneOperacionActiva)
                                            @if ($esActivo)
                                                <form
                                                    method="POST"
                                                    action="{{ route('estructura.staff.estado', $usuario) }}"
                                                    class="form-estado-staff inline"
                                                    data-staff-nombre="{{ $usuario->nombre }}"
                                                    data-staff-estado="inactivo"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="inactivo">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-800 transition-colors"
                                                    >
                                                        Inactivar
                                                    </button>
                                                </form>

                                                <form
                                                    method="POST"
                                                    action="{{ route('estructura.staff.estado', $usuario) }}"
                                                    class="form-estado-staff inline"
                                                    data-staff-nombre="{{ $usuario->nombre }}"
                                                    data-staff-estado="bloqueado"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="bloqueado">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-3 py-1.5 text-xs font-semibold text-[#EF4444] transition-colors"
                                                    >
                                                        Bloquear
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    method="POST"
                                                    action="{{ route('estructura.staff.estado', $usuario) }}"
                                                    class="form-estado-staff inline"
                                                    data-staff-nombre="{{ $usuario->nombre }}"
                                                    data-staff-estado="activo"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="estado" value="activo">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-[#10B981] transition-colors"
                                                    >
                                                        Activar
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="text-sm font-semibold text-[#111827]">No se encontraron integrantes con los criterios actuales.</p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Puedes registrar un nuevo integrante desde el botón «+ Nuevo Integrante».
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('estructura.staff.partials.confirm-estado-script')
@endsection
