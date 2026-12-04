@extends('layouts.app')

@section('title', 'Mi Organización y Licencia — FLUXXO')

@section('content')
    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                @if ($organizacion->logo_url)
                    <img
                        src="{{ $organizacion->logo_url }}"
                        alt="Logo de {{ $organizacion->nombre }}"
                        class="w-14 h-14 rounded-xl object-cover border border-gray-200 bg-[#F9FAFB] shrink-0"
                        data-hide-on-error="true"
                    >
                @else
                    <div class="w-14 h-14 rounded-xl bg-[#7C3AED]/10 text-[#7C3AED] flex items-center justify-center font-bold text-xl shrink-0">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($organizacion->nombre, 0, 2)) }}
                    </div>
                @endif

                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-1.5">
                        Módulo A &middot; Organización
                    </span>
                    <h1 class="text-2xl font-bold text-[#111827] tracking-tight">{{ $organizacion->nombre }}</h1>
                    <p class="text-sm text-gray-600 mt-0.5">
                        Consulta la información legal de tu licencia y actualiza los datos de contacto corporativos.
                    </p>
                </div>
            </div>

            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors shrink-0"
            >
                &larr; Volver al Panel
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Tarjeta 1: Datos Protegidos (Solo Lectura) --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-5">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#111827]">Información Legal y Licencia</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Datos administrados exclusivamente por el proveedor de FLUXXO.
                        </p>
                    </div>
                    @php
                        $badgeEstado = match ($organizacion->estado) {
                            'activa' => 'bg-[#10B981]/10 text-[#10B981]',
                            'suspendida' => 'bg-amber-100 text-amber-800',
                            default => 'bg-red-100 text-red-700',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeEstado }} shrink-0">
                        {{ $organizacion->estado }}
                    </span>
                </div>

                <dl class="space-y-4 text-sm">
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">NIT</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">{{ $organizacion->nit }}</dd>
                    </div>

                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Código de Licencia</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-[#7C3AED] break-all">{{ $organizacion->licencia_codigo }}</dd>
                    </div>

                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Vencimiento de Licencia</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">
                            {{ $organizacion->licencia_vencimiento?->format('d/m/Y') ?? '—' }}
                        </dd>
                    </div>

                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Estado Comercial</dt>
                        <dd class="mt-1 font-semibold capitalize text-[#111827]">{{ $organizacion->estado }}</dd>
                    </div>
                </dl>

                <p class="text-xs text-gray-500 leading-relaxed">
                    Si necesitas renovar tu licencia o corregir el NIT registrado, contacta al soporte de la plataforma FLUXXO.
                </p>
            </div>

            {{-- Tarjeta 2: Datos Editables --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm p-6">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h2 class="text-base font-semibold text-[#111827]">Datos Corporativos Editables</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Actualiza el nombre visible, contacto e imagen institucional de tu organización.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('estructura.organizacion.update') }}"
                    data-validate="true"
                    novalidate
                    class="space-y-5"
                >
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2" data-field-group>
                            <label for="nombre" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Nombre de la Organización <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                value="{{ old('nombre', $organizacion->nombre) }}"
                                maxlength="150"
                                required
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('nombre') border-red-500 @enderror"
                            >
                            @error('nombre')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div data-field-group>
                            <label for="telefono" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Teléfono de Contacto (10 dígitos) <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="telefono"
                                name="telefono"
                                value="{{ old('telefono', $organizacion->telefono) }}"
                                maxlength="10"
                                inputmode="numeric"
                                required
                                placeholder="Ej: 6015550100"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('telefono') border-red-500 @enderror"
                            >
                            @error('telefono')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div data-field-group>
                            <label for="correo" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Correo Institucional <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                value="{{ old('correo', $organizacion->correo) }}"
                                maxlength="150"
                                required
                                placeholder="contacto@organizacion.com"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('correo') border-red-500 @enderror"
                            >
                            @error('correo')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2" data-field-group>
                            <label for="direccion" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                Dirección Principal <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="direccion"
                                name="direccion"
                                value="{{ old('direccion', $organizacion->direccion) }}"
                                maxlength="255"
                                required
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('direccion') border-red-500 @enderror"
                            >
                            @error('direccion')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2" data-field-group>
                            <label for="logo_url" class="block text-sm font-semibold text-[#111827] mb-1.5">
                                URL o Ruta del Logotipo (opcional)
                            </label>
                            <input
                                type="text"
                                id="logo_url"
                                name="logo_url"
                                value="{{ old('logo_url', $organizacion->logo_url) }}"
                                maxlength="255"
                                placeholder="https://ejemplo.com/logo.png o /images/logo.png"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('logo_url') border-red-500 @enderror"
                            >
                            <p class="text-xs text-gray-500 mt-1">
                                Ingresa una URL externa (https://...) o ruta pública local (/...). Déjalo vacío si no deseas mostrar logotipo.
                            </p>
                            @error('logo_url')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a
                            href="{{ route('dashboard') }}"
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
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
