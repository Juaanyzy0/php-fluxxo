@extends('layouts.app')

@section('title', "Editar {$taquilla->nombre} — FLUXXO")

@section('content')
    @php
        $badgeClases = [
            'disponible' => 'bg-[#108981]/10 text-[#108981]',
            'ocupada' => 'bg-[#7C3AED]/10 text-[#7C3AED]',
            'pausada' => 'bg-amber-100 text-amber-800',
            'inactiva' => 'bg-red-100 text-red-700',
        ];
        $etiquetasEstado = [
            'disponible' => 'Disponible',
            'ocupada' => 'Ocupada',
            'pausada' => 'Pausada',
            'inactiva' => 'Inactiva',
        ];
        $badgeActual = $badgeClases[$taquilla->estado] ?? 'bg-gray-100 text-gray-700';
        $etiquetaActual = $etiquetasEstado[$taquilla->estado] ?? ucfirst($taquilla->estado);
    @endphp

    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Editar Taquilla
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
                    {{ $taquilla->nombre }}
                    <span class="text-base font-mono font-semibold text-[#7C3AED]">({{ $taquilla->codigo }})</span>
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Modifica los datos, la dependencia, el operador responsable o el estado de esta taquilla.
                </p>
            </div>

            <a
                href="{{ route('estructura.taquillas.index') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors shrink-0"
            >
                &larr; Volver a Taquillas
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Tarjeta 1: Estado actual y consistencia operativa --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-5 h-fit">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#111827]">Estado Operativo</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Organización: {{ $organizacion->nombre }}
                        </p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeActual }} shrink-0">
                        {{ $etiquetaActual }}
                    </span>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Dependencia Actual</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">
                            {{ $taquilla->dependencia?->nombre ?? '—' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Operador Asignado</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">
                            {{ $taquilla->usuarioStaff?->nombre ?? 'Sin asignar' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Turnos Activos Asociados</dt>
                        <dd class="mt-1 font-bold text-[#111827]">{{ $turnosActivosCount }}</dd>
                    </div>
                </dl>

                @if ($turnosActivosCount > 0)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 leading-relaxed">
                        Esta taquilla tiene <span class="font-semibold">{{ $turnosActivosCount }} turno(s) activo(s)</span>. No se permite cambiar su dependencia, operador ni estado hasta que finalicen o se resuelvan.
                    </div>
                @endif
            </div>

            {{-- Tarjeta 2: Formulario de edición --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm p-6">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h2 class="text-base font-semibold text-[#111827]">Datos Editables de la Taquilla</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Actualiza la identificación, sede, operador asignado y estado.
                    </p>
                </div>

                @if ($turnosActivosCount > 0)
                    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 leading-relaxed">
                        Esta taquilla tiene <span class="font-semibold">{{ $turnosActivosCount }} turno(s) activo(s)</span>: solo puedes modificar el <span class="font-semibold">código</span> y el <span class="font-semibold">nombre</span>; la dependencia, el operador y el estado deben permanecer sin cambios.
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('estructura.taquillas.update', $taquilla) }}"
                    data-validate="true"
                    novalidate
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('estructura.taquillas.partials.form-fields', ['taquilla' => $taquilla])

                    <div class="pt-4 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a
                            href="{{ route('estructura.taquillas.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-5 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-[#108981] hover:bg-[#0d726b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                        >
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
