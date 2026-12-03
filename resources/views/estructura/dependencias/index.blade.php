@extends('layouts.app')

@section('title', 'Sedes y Dependencias — FLUXXO')

@section('content')
    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Sedes y Dependencias
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Sedes y Dependencias</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Administra los puntos físicos de atención de <span class="font-semibold text-[#111827]">{{ $organizacion->nombre }}</span>.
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
                    href="{{ route('estructura.dependencias.create') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                >
                    + Nueva Sede
                </a>
            </div>
        </div>

        {{-- Resumen de sedes --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total de Sedes</p>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $resumen['total'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sedes Activas</p>
                <p class="mt-2 text-3xl font-bold text-[#10B981]">{{ $resumen['activas'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sedes Inactivas</p>
                <p class="mt-2 text-3xl font-bold text-gray-500">{{ $resumen['inactivas'] }}</p>
            </div>
        </div>

        {{-- Filtros y listado --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Sedes Registradas</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Las sedes inactivas no reciben nuevas reservas ni permiten ocupar taquillas.
                    </p>
                </div>

                <form method="GET" action="{{ route('estructura.dependencias.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $busqueda }}"
                        placeholder="Buscar nombre, código o dirección..."
                        class="w-full sm:w-64 rounded-xl border border-gray-300 px-3.5 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                    <select
                        name="estado"
                        class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                        <option value="todas" @selected($filtroEstado === 'todas')>Todos los estados</option>
                        <option value="activa" @selected($filtroEstado === 'activa')>Solo activas</option>
                        <option value="inactiva" @selected($filtroEstado === 'inactiva')>Solo inactivas</option>
                    </select>
                    <button
                        type="submit"
                        class="rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2 text-sm font-semibold text-white transition-colors"
                    >
                        Filtrar
                    </button>
                    @if ($busqueda !== '' || $filtroEstado !== 'todas')
                        <a
                            href="{{ route('estructura.dependencias.index') }}"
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
                            <th class="px-6 py-3.5 text-left">Sede</th>
                            <th class="px-6 py-3.5 text-left">Código</th>
                            <th class="px-6 py-3.5 text-left">Ubicación</th>
                            <th class="px-6 py-3.5 text-left">Teléfono</th>
                            <th class="px-6 py-3.5 text-left">Capacidad</th>
                            <th class="px-6 py-3.5 text-left">Estado</th>
                            <th class="px-6 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($dependencias as $sede)
                            @php
                                $esActiva = $sede->estado === 'activa';
                            @endphp
                            <tr class="{{ $esActiva ? 'hover:bg-[#F9FAFB]' : 'bg-gray-50/80 text-gray-500' }} transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold {{ $esActiva ? 'text-[#111827]' : 'text-gray-600' }}">
                                        {{ $sede->nombre }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold {{ $esActiva ? 'bg-[#7C3AED]/10 text-[#7C3AED]' : 'bg-gray-200 text-gray-600' }}">
                                        {{ $sede->codigo }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 {{ $esActiva ? 'text-gray-700' : 'text-gray-500' }}">
                                    {{ $sede->ubicacion }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap {{ $esActiva ? 'text-gray-700' : 'text-gray-500' }}">
                                    {{ $sede->telefono ?: '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                    <span class="font-semibold text-[#111827]">{{ $sede->taquillas_activas_count }}/{{ $sede->taquillas_count }}</span> taquillas activas
                                    &middot;
                                    <span class="font-semibold text-[#111827]">{{ $sede->servicios_count }}</span> servicios
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($esActiva)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#10B981]/10 text-[#10B981] uppercase">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                            Activa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700 uppercase">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            Inactiva
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('estructura.dependencias.edit', $sede) }}"
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition-colors"
                                        >
                                            Editar
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('estructura.dependencias.estado', $sede) }}"
                                            class="form-estado-dependencia inline"
                                            data-sede-nombre="{{ $sede->nombre }}"
                                            data-sede-accion="{{ $esActiva ? 'inactivar' : 'activar' }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="estado" value="{{ $esActiva ? 'inactiva' : 'activa' }}">
                                            @if ($esActiva)
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-3 py-1.5 text-xs font-semibold text-[#EF4444] transition-colors"
                                                >
                                                    Inactivar
                                                </button>
                                            @else
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-[#10B981] transition-colors"
                                                >
                                                    Activar
                                                </button>
                                            @endif
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <p class="text-sm font-semibold text-[#111827]">No se encontraron sedes con los criterios actuales.</p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Puedes registrar una nueva sede desde el botón «+ Nueva Sede».
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('estructura.dependencias.partials.confirm-estado-script')
@endsection
