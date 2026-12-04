@extends('layouts.app')

@section('title', "Editar {$dependencia->nombre} — FLUXXO")

@section('content')
    @php
        $esActiva = $dependencia->estado === 'activa';
    @endphp

    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Editar Sede
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
                    {{ $dependencia->nombre }}
                    <span class="text-base font-mono font-semibold text-[#7C3AED]">({{ $dependencia->codigo }})</span>
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Actualiza la información física de la sede o gestiona su activación operativa.
                </p>
            </div>

            <a
                href="{{ route('estructura.dependencias.index') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors shrink-0"
            >
                &larr; Volver a Sedes
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Tarjeta 1: Estado y reglas operativas --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-5 h-fit">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#111827]">Estado Operativo</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            La organización propietaria es inmutable.
                        </p>
                    </div>
                    @if ($esActiva)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold uppercase bg-[#10B981]/10 text-[#10B981] shrink-0">
                            Activa
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold uppercase bg-red-100 text-red-700 shrink-0">
                            Inactiva
                        </span>
                    @endif
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Organización Propietaria</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">{{ $organizacion->nombre }}</dd>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-3.5 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Taquillas</dt>
                            <dd class="mt-1 font-bold text-[#111827]">
                                {{ $dependencia->taquillas_activas_count }}/{{ $dependencia->taquillas_count }} activas
                            </dd>
                        </div>
                        <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-3.5 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Servicios</dt>
                            <dd class="mt-1 font-bold text-[#111827]">{{ $dependencia->servicios_count }}</dd>
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Condición para inactivar</dt>
                        <dd class="mt-1 text-xs text-gray-600">
                            Turnos activos: <span class="font-bold text-[#111827]">{{ $turnosActivosCount }}</span>
                            &middot;
                            Taquillas ocupadas: <span class="font-bold text-[#111827]">{{ $dependencia->taquillas_ocupadas_count }}</span>
                        </dd>
                    </div>
                </dl>

                <form
                    method="POST"
                    action="{{ route('estructura.dependencias.estado', $dependencia) }}"
                    class="form-estado-dependencia pt-2 border-t border-gray-100"
                    data-sede-nombre="{{ $dependencia->nombre }}"
                    data-sede-accion="{{ $esActiva ? 'inactivar' : 'activar' }}"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="estado" value="{{ $esActiva ? 'inactiva' : 'activa' }}">
                    @if ($esActiva)
                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 px-4 py-2.5 text-sm font-semibold text-[#EF4444] transition-colors"
                        >
                            Inactivar sede
                        </button>
                        <p class="text-xs text-gray-500 mt-2 leading-relaxed">
                            Al inactivar la sede, todas sus taquillas quedarán inactivas y sin operador asignado.
                        </p>
                    @else
                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                        >
                            Reactivar sede
                        </button>
                        <p class="text-xs text-gray-500 mt-2 leading-relaxed">
                            Al reactivar la sede, sus taquillas permanecerán inactivas hasta su habilitación manual.
                        </p>
                    @endif
                </form>
            </div>

            {{-- Tarjeta 2: Formulario de edición --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm p-6">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h2 class="text-base font-semibold text-[#111827]">Datos Editables de la Sede</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Modifica el nombre, código identificador, teléfono y ubicación de la sede.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('estructura.dependencias.update', $dependencia) }}"
                    data-validate="true"
                    novalidate
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('estructura.dependencias.partials.form-fields', ['dependencia' => $dependencia])

                    <div class="pt-4 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a
                            href="{{ route('estructura.dependencias.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-5 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                        >
                            Cancelar
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                        >
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('estructura.dependencias.partials.confirm-estado-script')
@endsection
