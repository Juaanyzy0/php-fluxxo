@extends('layouts.app')

@section('title', 'Consola del Operador — Fluxxo')

@section('content')
    @php
        $inicioCronometro = $turnoActual
            ? ($turnoActual->estado === 'en_atencion'
                ? ($turnoActual->fecha_inicio_atencion ?? $turnoActual->fecha_llamado)
                : $turnoActual->fecha_llamado)
            : null;
    @endphp

    <div
        id="operador-consola"
        data-has-taquilla="{{ $taquilla ? '1' : '0' }}"
        data-cola-url="{{ route('operador.cola.estado') }}"
        data-turno-timestamp="{{ $inicioCronometro?->timestamp ?? '' }}"
        data-servicios="{{ json_encode($catalogoServiciosWalkIn, JSON_UNESCAPED_UNICODE) }}"
        data-old-regla-id="{{ old('regla_prioridad_id', '') }}"
        class="space-y-6"
    >
        {{-- Encabezado de Taquilla y Barra Superior de Acciones --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Consola de Atención
                </span>

                @if ($taquilla)
                    <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
                        {{ $taquilla->nombre }} ({{ $taquilla->codigo }})
                    </h1>
                    <p class="text-sm text-gray-600 mt-0.5">
                        Sede activa: <span class="font-semibold text-[#111827]">{{ $taquilla->dependencia?->nombre ?? '—' }}</span>
                        &middot; Estado:
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-[#10B981]/10 text-[#10B981] capitalize">
                            {{ $taquilla->estado }}
                        </span>
                    </p>
                @else
                    <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Selecciona tu Taquilla para Iniciar</h1>
                    <p class="text-sm text-gray-600 mt-0.5">Elige una taquilla disponible con 1 clic para habilitar la cola de su sede.</p>
                @endif
            </div>

            @if ($taquilla)
                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="POST" action="{{ route('operador.turnos.llamar-siguiente') }}" novalidate>
                        @csrf
                        <button
                            type="submit"
                            @disabled((bool) $turnoActual)
                            class="inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors {{ $turnoActual ? 'bg-gray-300 cursor-not-allowed' : 'bg-[#10B981] hover:bg-emerald-600' }}"
                        >
                            Llamar Siguiente Turno
                        </button>
                    </form>

                    <button
                        type="button"
                        id="btn-abrir-modal-walkin"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                    >
                        + Turno Presencial
                    </button>

                    <button
                        type="button"
                        id="btn-abrir-modal-qr"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#10B981] bg-emerald-50 hover:bg-emerald-100 px-4 py-2.5 text-sm font-semibold text-emerald-800 transition-colors"
                    >
                        Validar QR / Token
                    </button>

                    <a
                        href="{{ route('pantalla.publica', $taquilla->dependencia_id ? ['sede_id' => $taquilla->dependencia_id] : []) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-[#F9FAFB] hover:bg-gray-100 px-4 py-2.5 text-sm font-semibold text-[#111827] transition-colors"
                    >
                        Pantalla TV &nearr;
                    </a>

                    <form
                        id="form-liberar-taquilla"
                        method="POST"
                        action="{{ route('operador.taquilla.liberar') }}"
                        data-taquilla-nombre="{{ $taquilla->nombre }}"
                        novalidate
                    >
                        @csrf
                        <button
                            type="submit"
                            @disabled((bool) $turnoActual)
                            class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Cerrar / Liberar Taquilla
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if (! $taquilla)
            {{-- Selector rápido de 1 clic para Taquillas Disponibles agrupadas por Sede --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 space-y-5">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Taquillas Disponibles por Sede</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Haz clic en cualquier taquilla disponible para ocuparla inmediatamente.</p>
                </div>

                @forelse ($taquillasDisponiblesPorSede as $nombreSede => $taquillasSede)
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#7C3AED] border-b border-gray-100 pb-1.5">
                            {{ $nombreSede }}
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($taquillasSede as $item)
                                <form method="POST" action="{{ route('operador.taquilla.asignar') }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="taquilla_id" value="{{ $item->id }}">
                                    <button
                                        type="submit"
                                        class="w-full text-left rounded-xl border border-gray-200 hover:border-[#10B981] bg-[#F9FAFB] hover:bg-emerald-50/40 p-4 transition-all group"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold text-[#111827] group-hover:text-[#10B981]">
                                                {{ $item->nombre }}
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                {{ $item->codigo }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-2">Clic para ocupar esta taquilla &rarr;</p>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center">
                        <p class="text-sm font-medium text-[#111827]">No hay taquillas disponibles en este momento.</p>
                        <p class="text-xs text-gray-500 mt-1">Verifica con el administrador si todas las taquillas están ocupadas o inactivas.</p>
                    </div>
                @endforelse
            </div>
        @else
            {{-- Métricas superiores --}}
            @php
                $prioritariosCount = $turnosCola->filter(fn ($t) => $t->puntaje_prioridad > 10)->count();
            @endphp
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">En Espera</p>
                    <p id="contador-en-espera" class="mt-1.5 text-3xl font-bold text-[#111827]">{{ $turnosCola->count() }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Prioritarios</p>
                    <p id="contador-prioritarios" class="mt-1.5 text-3xl font-bold text-[#7C3AED]">{{ $prioritariosCount }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Generales</p>
                    <p id="contador-generales" class="mt-1.5 text-3xl font-bold text-amber-600">{{ $turnosCola->count() - $prioritariosCount }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Finalizados Hoy</p>
                    <p id="contador-finalizados" class="mt-1.5 text-3xl font-bold text-[#10B981]">{{ $finalizadosHoy }}</p>
                </div>
            </div>

            {{-- Grilla Principal: Cola Compacta Izquierda (1 col) + Turno Actual Protagonista Derecha (2 cols) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Columna Izquierda (lg:col-span-1 — Compacta): Cola Unificada --}}
                <div class="lg:col-span-1 bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden h-fit">
                    <div class="px-5 py-4 border-b border-gray-200">
                        <h2 class="text-base font-bold text-[#111827]">Cola Unificada</h2>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $taquilla->dependencia?->nombre }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                            <thead class="bg-gray-50 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-3.5 py-2.5 text-left">#</th>
                                    <th class="px-3.5 py-2.5 text-left">Turno</th>
                                    <th class="px-3.5 py-2.5 text-left">Tipo</th>
                                    <th class="px-3.5 py-2.5 text-right">Espera</th>
                                </tr>
                            </thead>
                            <tbody id="cola-operador-tbody" class="divide-y divide-gray-100 bg-white">
                                @forelse ($turnosCola as $index => $turno)
                                    @php
                                        $refEspera = $turno->confirmacionAsistencia?->hora_checkin ?? $turno->fecha_solicitud;
                                        $esperaMin = $refEspera ? (int) max(0, $refEspera->diffInMinutes(now())) : 0;
                                    @endphp
                                    <tr class="{{ $index === 0 ? 'bg-emerald-50/50' : '' }}">
                                        <td class="px-3.5 py-3 font-semibold text-gray-500">{{ $index + 1 }}</td>
                                        <td class="px-3.5 py-3 font-bold text-[#111827] whitespace-nowrap">{{ $turno->codigo_turno }}</td>
                                        <td class="px-3.5 py-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $turno->puntaje_prioridad > 10 ? 'bg-[#7C3AED]/10 text-[#7C3AED]' : 'bg-gray-100 text-gray-700' }}">
                                                {{ $turno->reglaPrioridad?->nombre ?? 'General' }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-medium text-gray-600 whitespace-nowrap">
                                            {{ $esperaMin }} min
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-xs text-gray-500">
                                            Sin turnos en espera.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Columna Derecha (lg:col-span-2 — Protagonista): Turno Actual en Taquilla --}}
                <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden h-fit">
                    <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Turno Actual en Taquilla</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Gestión directa del ciudadano en atención.</p>
                        </div>

                        @if ($turnoActual)
                            <div class="flex items-center gap-2.5">
                                <span
                                    id="turno-cronometro"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold bg-[#F9FAFB] border border-gray-200 text-[#111827]"
                                    title="Tiempo transcurrido"
                                >
                                    <span class="w-2 h-2 rounded-full {{ $turnoActual->estado === 'en_atencion' ? 'bg-[#10B981]' : 'bg-[#7C3AED]' }}"></span>
                                    <span id="turno-cronometro-valor">00:00</span>
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide {{ $turnoActual->estado === 'llamado' ? 'bg-[#7C3AED] text-white' : 'bg-[#10B981] text-white' }}">
                                    {{ str_replace('_', ' ', $turnoActual->estado) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="p-6">
                        @if ($turnoActual)
                            {{-- Cabecera protagonista del turno --}}
                            <div class="rounded-2xl border {{ $turnoActual->estado === 'llamado' ? 'border-violet-200 bg-violet-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-6 space-y-6">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-gray-200/70">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider {{ $turnoActual->estado === 'llamado' ? 'text-[#7C3AED]' : 'text-[#10B981]' }}">
                                            {{ $turnoActual->estado === 'llamado' ? 'Esperando presentación en módulo' : 'Atención en curso' }}
                                        </p>
                                        <p class="text-5xl sm:text-6xl font-extrabold text-[#111827] tracking-tight mt-1">
                                            {{ $turnoActual->codigo_turno }}
                                        </p>
                                    </div>

                                    <div class="sm:text-right space-y-1">
                                        <p class="text-lg font-bold text-[#111827]">{{ $turnoActual->cliente?->nombre ?? '—' }}</p>
                                        <p class="text-xs text-gray-600">
                                            Cédula: <span class="font-semibold text-[#111827]">{{ $turnoActual->cliente?->cedula ?? '—' }}</span>
                                        </p>
                                        <p class="text-xs text-gray-600">
                                            Celular: <span class="font-semibold text-[#111827]">{{ $turnoActual->cliente?->telefono ?? '—' }}</span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Detalle completo del turno y ciudadano --}}
                                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Servicio</dt>
                                        <dd class="font-semibold text-[#111827] mt-1">{{ $turnoActual->servicio?->nombre ?? '—' }}</dd>
                                    </div>

                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Tipo de atención</dt>
                                        <dd class="mt-1">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $turnoActual->puntaje_prioridad > 10 ? 'bg-[#7C3AED]/10 text-[#7C3AED]' : 'bg-gray-100 text-gray-700' }}">
                                                {{ $turnoActual->reglaPrioridad?->nombre ?? 'General' }}
                                            </span>
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Origen</dt>
                                        <dd class="font-semibold text-[#111827] mt-1">
                                            {{ $turnoActual->origen_solicitud === 'walk_in' ? 'Presencial' : 'Remoto' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Hora de solicitud</dt>
                                        <dd class="font-semibold text-[#111827] mt-1">
                                            {{ $turnoActual->fecha_solicitud?->format('h:i A') ?? '—' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Hora de llegada (Check-In)</dt>
                                        <dd class="font-semibold text-[#111827] mt-1">
                                            {{ $turnoActual->confirmacionAsistencia?->hora_checkin?->format('h:i A') ?? '—' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-white border border-gray-200/80 p-3.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Reputación</dt>
                                        <dd class="font-bold text-[#10B981] mt-1">
                                            {{ $turnoActual->cliente?->puntaje_reputacion ?? 100 }} / 100
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            {{-- Botones grandes y claros de acción --}}
                            <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                @if ($turnoActual->estado === 'llamado')
                                    <form method="POST" action="{{ route('operador.turnos.iniciar', $turnoActual) }}" class="flex-1" novalidate>
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-6 py-4 text-base font-bold text-white shadow-md transition-colors"
                                        >
                                            Iniciar Atención
                                        </button>
                                    </form>

                                    <form
                                        id="form-marcar-ausente"
                                        method="POST"
                                        action="{{ route('operador.turnos.ausente', $turnoActual) }}"
                                        data-codigo="{{ $turnoActual->codigo_turno }}"
                                        data-cliente="{{ $turnoActual->cliente?->nombre ?? 'el cliente' }}"
                                        class="sm:w-56"
                                        novalidate
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 px-5 py-4 text-sm font-bold text-[#EF4444] transition-colors"
                                        >
                                            Marcar Ausente
                                        </button>
                                    </form>
                                @elseif ($turnoActual->estado === 'en_atencion')
                                    <form method="POST" action="{{ route('operador.turnos.finalizar', $turnoActual) }}" class="w-full" novalidate>
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-4 text-base font-bold text-white shadow-md transition-colors"
                                        >
                                            Finalizar Atención
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-gray-300 bg-[#F9FAFB] px-6 py-14 text-center space-y-4">
                                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#10B981]/10 text-[#10B981] flex items-center justify-center">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/>
                                    </svg>
                                </div>
                                <div class="space-y-1 max-w-md mx-auto">
                                    <p class="text-base font-bold text-[#111827]">Taquilla libre y lista para atender</p>
                                    <p class="text-sm text-gray-500">Llama al siguiente ciudadano en la cola para ver su información completa aquí.</p>
                                </div>
                                <form method="POST" action="{{ route('operador.turnos.llamar-siguiente') }}" novalidate>
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition-colors"
                                    >
                                        Llamar Siguiente Turno
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- MODAL 1: Registrar Turno Presencial (Walk-In) --}}
            <div
                id="modal-walkin"
                class="fixed inset-0 z-40 hidden items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-walkin-titulo"
            >
                <div data-close-walkin class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]"></div>

                <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C3AED]">Recepción Presencial</p>
                            <h2 id="modal-walkin-titulo" class="text-lg font-bold text-[#111827]">Registrar Turno Presencial</h2>
                        </div>
                        <button
                            type="button"
                            data-close-walkin
                            class="w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600 transition-colors"
                            aria-label="Cerrar"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form
                        id="form-walkin"
                        method="POST"
                        action="{{ route('operador.turnos.walk-in') }}"
                        class="p-6 space-y-4"
                        novalidate
                        data-validate="true"
                    >
                        @csrf

                        <div data-field-group>
                            <label for="walkin_cedula" class="block text-xs font-semibold text-gray-700 mb-1">Cédula</label>
                            <input
                                id="walkin_cedula"
                                name="cedula"
                                type="text"
                                inputmode="numeric"
                                value="{{ old('cedula') }}"
                                required
                                placeholder="Ej. 1020304050"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div data-field-group>
                            <label for="walkin_nombre" class="block text-xs font-semibold text-gray-700 mb-1">Nombre completo</label>
                            <input
                                id="walkin_nombre"
                                name="nombre"
                                type="text"
                                value="{{ old('nombre') }}"
                                required
                                data-error-required="El nombre completo es obligatorio"
                                placeholder="Ej. Rosa María Duarte"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div data-field-group>
                            <label for="walkin_servicio_id" class="block text-xs font-semibold text-gray-700 mb-1">Servicio ({{ $taquilla->dependencia?->nombre }})</label>
                            <select
                                id="walkin_servicio_id"
                                name="servicio_id"
                                required
                                data-error-required="Selecciona un servicio"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                                <option value="">Selecciona un servicio...</option>
                                @foreach ($serviciosSede as $srv)
                                    <option value="{{ $srv->id }}" @selected(old('servicio_id') == $srv->id)>
                                        {{ $srv->nombre }} ({{ $srv->prefijo_turno }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div data-field-group>
                            <label for="walkin_regla_id" class="block text-xs font-semibold text-gray-700 mb-1">Tipo de atención</label>
                            <select
                                id="walkin_regla_id"
                                name="regla_prioridad_id"
                                required
                                data-error-required="Selecciona un tipo de atención"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                            >
                                <option value="">Primero selecciona un servicio...</option>
                            </select>
                        </div>

                        <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                            <button
                                type="button"
                                data-close-walkin
                                class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors"
                            >
                                Registrar en Fila
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- MODAL 2: Validar Check-In / QR --}}
            <div
                id="modal-validar-qr"
                class="fixed inset-0 z-40 hidden items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-qr-titulo"
            >
                <div data-close-qr class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]"></div>

                <div class="relative z-10 w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#10B981]">Validación en Sede</p>
                            <h2 id="modal-qr-titulo" class="text-lg font-bold text-[#111827]">Validar QR / Token</h2>
                        </div>
                        <button
                            type="button"
                            data-close-qr
                            class="w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600 transition-colors"
                            aria-label="Cerrar"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form
                        id="form-validar-qr"
                        method="POST"
                        action="{{ route('operador.turnos.validar-checkin') }}"
                        class="p-6 space-y-4"
                        novalidate
                        data-validate="true"
                    >
                        @csrf
                        <p class="text-xs text-gray-600">
                            Ingresa el token del QR o código del turno mostrado en el celular del cliente para confirmar su llegada e ingresarlo a la fila.
                        </p>

                        <div data-field-group>
                            <label for="codigo_o_token" class="block text-xs font-semibold text-gray-700 mb-1">Token QR o Código de turno</label>
                            <input
                                id="codigo_o_token"
                                name="codigo_o_token"
                                type="text"
                                required
                                data-error-required="Ingresa el token QR o el código de turno"
                                placeholder="Ej. X8K2M9QP o A-005"
                                autocomplete="off"
                                class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm font-mono uppercase text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div class="pt-1 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                            <button
                                type="button"
                                data-close-qr
                                class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="rounded-xl bg-[#10B981] hover:bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors"
                            >
                                Validar Check-In
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    @if ($taquilla)
        <script src="{{ asset('js/modules/operador-consola.js') }}" defer></script>
    @endif
@endpush
