@extends('layouts.app')

@section('title', "Editar {$usuario->nombre} — FLUXXO")

@section('content')
    @php
        $estado = $usuario->estado;
        $esActivo = $estado === 'activo';
        $esPropio = (int) $usuario->id === (int) $staff->id;
        $tieneOperacionActiva = $turnosActivosCount > 0 || $taquillasOcupadasCount > 0;

        $badgeEstadoClases = [
            'activo' => 'bg-[#10B981]/10 text-[#10B981]',
            'inactivo' => 'bg-gray-200 text-gray-700',
            'bloqueado' => 'bg-red-100 text-red-700',
        ];
        $etiquetasEstado = [
            'activo' => 'Activo',
            'inactivo' => 'Inactivo',
            'bloqueado' => 'Bloqueado',
        ];
        $badgeActual = $badgeEstadoClases[$estado] ?? 'bg-gray-100 text-gray-700';
        $etiquetaActual = $etiquetasEstado[$estado] ?? ucfirst($estado);
    @endphp

    <div class="space-y-6">
        {{-- Encabezado del módulo --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Módulo 2.3 &middot; Editar Personal Staff
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
                    {{ $usuario->nombre }}
                    @if ($esPropio)
                        <span class="ml-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] align-middle">
                            Tu cuenta
                        </span>
                    @endif
                </h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Modifica los datos de contacto, rol RBAC, estado operativo o contraseña del integrante.
                </p>
            </div>

            <a
                href="{{ route('estructura.staff.index') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors shrink-0"
            >
                &larr; Volver al Personal
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Tarjeta 1: Estado y contexto operativo --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-5 h-fit">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#111827]">Estado y RBAC</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            La organización propietaria es inmutable.
                        </p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeActual }} shrink-0">
                        {{ $etiquetaActual }}
                    </span>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Organización</dt>
                        <dd class="mt-1 font-semibold text-[#111827]">{{ $organizacion->nombre }}</dd>
                    </div>

                    <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Rol Actual</dt>
                        <dd class="mt-1 font-semibold text-[#7C3AED]">{{ $usuario->rol?->nombre ?? 'Sin rol' }}</dd>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-3.5 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Taquillas Ocupadas</dt>
                            <dd class="mt-1 font-bold text-[#111827]">{{ $taquillasOcupadasCount }}</dd>
                        </div>
                        <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 px-3.5 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Turnos Activos</dt>
                            <dd class="mt-1 font-bold text-[#111827]">{{ $turnosActivosCount }}</dd>
                        </div>
                    </div>
                </dl>

                @if ($esPropio)
                    <div class="rounded-xl border border-violet-200 bg-violet-50 p-3.5 text-xs text-violet-900 leading-relaxed">
                        Estás editando tu propia cuenta administrativa. Por seguridad, no puedes desactivarte, bloquearte ni quitarte el rol de <span class="font-semibold">Administrador</span>.
                    </div>
                @elseif ($tieneOperacionActiva)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 leading-relaxed">
                        Este integrante tiene operación activa ({{ $taquillasOcupadasCount }} taquilla(s) ocupada(s) y {{ $turnosActivosCount }} turno(s) activo(s)). Debe liberar su taquilla y finalizar sus turnos antes de cambiar de estado o rol.
                    </div>
                @else
                    <div class="pt-2 border-t border-gray-100 space-y-2.5">
                        @if ($esActivo)
                            <form
                                method="POST"
                                action="{{ route('estructura.staff.estado', $usuario) }}"
                                class="form-estado-staff"
                                data-staff-nombre="{{ $usuario->nombre }}"
                                data-staff-estado="inactivo"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="estado" value="inactivo">
                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 px-4 py-2.5 text-sm font-semibold text-amber-800 transition-colors"
                                >
                                    Inactivar integrante
                                </button>
                            </form>

                            <form
                                method="POST"
                                action="{{ route('estructura.staff.estado', $usuario) }}"
                                class="form-estado-staff"
                                data-staff-nombre="{{ $usuario->nombre }}"
                                data-staff-estado="bloqueado"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="estado" value="bloqueado">
                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 px-4 py-2.5 text-sm font-semibold text-[#EF4444] transition-colors"
                                >
                                    Bloquear acceso
                                </button>
                            </form>
                        @else
                            <form
                                method="POST"
                                action="{{ route('estructura.staff.estado', $usuario) }}"
                                class="form-estado-staff"
                                data-staff-nombre="{{ $usuario->nombre }}"
                                data-staff-estado="activo"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="estado" value="activo">
                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                                >
                                    Reactivar integrante
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Tarjeta 2: Formulario de edición --}}
            <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm p-6">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h2 class="text-base font-semibold text-[#111827]">Datos Editables del Integrante</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Actualiza la identificación, contacto, rol RBAC, estado o contraseña.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('estructura.staff.update', $usuario) }}"
                    data-validate="true"
                    novalidate
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    @include('estructura.staff.partials.form-fields', ['usuario' => $usuario])

                    <div class="pt-4 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a
                            href="{{ route('estructura.staff.index') }}"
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

    @include('estructura.staff.partials.confirm-estado-script')
@endsection
