@extends('layouts.app')

@section('title', 'Taquillas de Atención — FLUXXO')

@section('content')
    @php
        $badgeClases = [
            'disponible' => 'bg-[#108981]/10 text-[#108981]',
            'ocupada' => 'bg-[#7C3AED]/10 text-[#7C3AED]',
            'pausada' => 'bg-amber-100 text-amber-800',
            'inactiva' => 'bg-red-100 text-red-700',
        ];
        $puntoClases = [
            'disponible' => 'bg-[#108981]',
            'ocupada' => 'bg-[#7C3AED]',
            'pausada' => 'bg-amber-500',
            'inactiva' => 'bg-red-500',
        ];
        $etiquetasEstado = [
            'disponible' => 'Disponible',
            'ocupada' => 'Ocupada',
            'pausada' => 'Pausada',
            'inactiva' => 'Inactiva',
        ];
    @endphp

    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Taquillas de Atención
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Taquillas y Asignación</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Administra los puestos de atención y operadores responsables de <span class="font-semibold text-[#111827]">{{ $organizacion->nombre }}</span>.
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
                    href="{{ route('estructura.taquillas.create') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#108981] hover:bg-[#0d726b] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                >
                    + Nueva Taquilla
                </a>
            </div>
        </div>

        {{-- Resumen de estados --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total</p>
                <p class="mt-2 text-2xl font-bold text-[#111827]">{{ $resumen['total'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Disponibles</p>
                <p class="mt-2 text-2xl font-bold text-[#108981]">{{ $resumen['disponibles'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Ocupadas</p>
                <p class="mt-2 text-2xl font-bold text-[#7C3AED]">{{ $resumen['ocupadas'] }}</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Pausadas</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $resumen['pausadas'] }}</p>
            </div>
            <div class="col-span-2 lg:col-span-1 bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Inactivas</p>
                <p class="mt-2 text-2xl font-bold text-gray-500">{{ $resumen['inactivas'] }}</p>
            </div>
        </div>

        {{-- Filtros y tabla --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Taquillas Registradas</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Las taquillas con turnos activos no permiten cambiar su estado hasta finalizar la atención.
                    </p>
                </div>

                <form method="GET" action="{{ route('estructura.taquillas.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $busqueda }}"
                        placeholder="Buscar código, nombre u operador..."
                        class="w-full sm:w-56 rounded-xl border border-gray-300 px-3.5 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                    <select
                        name="dependencia_id"
                        class="w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                        <option value="">Todas las dependencias</option>
                        @foreach ($dependencias as $dep)
                            <option value="{{ $dep->id }}" @selected((string) $filtroDependencia === (string) $dep->id)>
                                {{ $dep->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <select
                        name="estado"
                        class="w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                    >
                        <option value="todas" @selected($filtroEstado === 'todas')>Todos los estados</option>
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
                    @if ($busqueda !== '' || $filtroEstado !== 'todas' || $filtroDependencia !== null)
                        <a
                            href="{{ route('estructura.taquillas.index') }}"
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
                            <th class="px-6 py-3.5 text-left">Código</th>
                            <th class="px-6 py-3.5 text-left">Nombre</th>
                            <th class="px-6 py-3.5 text-left">Dependencia</th>
                            <th class="px-6 py-3.5 text-left">Operador Responsable</th>
                            <th class="px-6 py-3.5 text-left">Estado Actual</th>
                            <th class="px-6 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($taquillas as $taquilla)
                            @php
                                $estado = $taquilla->estado;
                                $badge = $badgeClases[$estado] ?? 'bg-gray-100 text-gray-700';
                                $punto = $puntoClases[$estado] ?? 'bg-gray-400';
                                $etiqueta = $etiquetasEstado[$estado] ?? ucfirst($estado);
                                $tieneTurnosActivos = ($taquilla->turnos_activos_count ?? 0) > 0;
                            @endphp
                            <tr class="{{ $estado === 'inactiva' ? 'bg-gray-50/80 text-gray-500' : 'hover:bg-[#F9FAFB]' }} transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold {{ $estado === 'inactiva' ? 'bg-gray-200 text-gray-600' : 'bg-[#7C3AED]/10 text-[#7C3AED]' }}">
                                        {{ $taquilla->codigo }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold {{ $estado === 'inactiva' ? 'text-gray-600' : 'text-[#111827]' }}">
                                        {{ $taquilla->nombre }}
                                    </div>
                                    @if ($tieneTurnosActivos)
                                        <span class="inline-flex items-center mt-1 text-[11px] font-medium text-[#7C3AED]">
                                            {{ $taquilla->turnos_activos_count }} turno(s) activo(s)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium {{ $estado === 'inactiva' ? 'text-gray-500' : 'text-gray-800' }}">
                                        {{ $taquilla->dependencia?->nombre ?? '—' }}
                                    </div>
                                    @if ($taquilla->dependencia?->codigo)
                                        <span class="text-xs text-gray-500 font-mono">{{ $taquilla->dependencia->codigo }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if ($taquilla->usuarioStaff)
                                        <span class="font-medium text-[#111827]">{{ $taquilla->usuarioStaff->nombre }}</span>
                                    @else
                                        <span class="text-xs italic text-gray-400">Sin asignar</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badge }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $punto }}"></span>
                                        {{ $etiqueta }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a
                                            href="{{ route('estructura.taquillas.edit', $taquilla) }}"
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition-colors"
                                        >
                                            Editar
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('estructura.taquillas.estado', $taquilla) }}"
                                            class="inline-flex items-center gap-1.5"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <select
                                                name="estado"
                                                aria-label="Cambiar estado de {{ $taquilla->nombre }}"
                                                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                                            >
                                                @foreach ($estadosPermitidos as $estadoOpcion)
                                                    <option value="{{ $estadoOpcion }}" @selected($estado === $estadoOpcion)>
                                                        {{ $etiquetasEstado[$estadoOpcion] ?? ucfirst($estadoOpcion) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg bg-[#108981]/10 hover:bg-[#108981]/20 border border-[#108981]/30 px-2.5 py-1.5 text-xs font-semibold text-[#108981] transition-colors"
                                            >
                                                Cambiar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="text-sm font-semibold text-[#111827]">No se encontraron taquillas con los criterios actuales.</p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Puedes registrar una nueva taquilla desde el botón «+ Nueva Taquilla».
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
