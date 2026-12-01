@extends('layouts.app')

@section('title', 'Registrar Sede — FLUXXO')

@section('content')
    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Nueva Sede
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Registrar Sede o Dependencia</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    La nueva sede quedará asociada automáticamente a <span class="font-semibold text-[#111827]">{{ $organizacion->nombre }}</span>.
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
            {{-- Tarjeta lateral de contexto --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-4 h-fit">
                <div class="border-b border-gray-100 pb-4">
                    <h2 class="text-base font-semibold text-[#111827]">Asignación Automática</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Datos institucionales vinculados desde tu sesión administrativa.
                    </p>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Organización</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">{{ $organizacion->nombre }}</dd>
                    </div>
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">NIT</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">{{ $organizacion->nit }}</dd>
                    </div>
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Estado Inicial</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#10B981]/10 text-[#10B981] uppercase">
                                Activa
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Formulario de registro --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm p-6">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h2 class="text-base font-semibold text-[#111827]">Datos de la Sede</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Completa la identificación, código único y ubicación física del punto de atención.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('estructura.dependencias.store') }}"
                    data-validate="true"
                    novalidate
                    class="space-y-6"
                >
                    @csrf

                    @include('estructura.dependencias.partials.form-fields')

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
                            Guardar sede
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
