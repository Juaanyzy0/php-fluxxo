@extends('layouts.app')

@section('title', 'Mi Portal — Fluxxo')

@section('content')
    @php
        $tabInicial = session('active_tab', old('active_tab', 'turno'));
        $qrValor = $turnoActivo ? ($turnoActivo->confirmacionAsistencia?->token_checkin ?: $turnoActivo->codigo_turno) : null;
    @endphp

    <div
        id="cliente-portal"
        data-initial-tab="{{ $tabInicial }}"
        data-catalog="{{ json_encode($catalogoSedes, JSON_UNESCAPED_UNICODE) }}"
        data-has-active-turno="{{ $turnoActivo ? '1' : '0' }}"
        data-turno-estado="{{ $turnoActivo?->estado ?? '' }}"
        data-poll-url="{{ route('cliente.turnos.estado') }}"
        data-horarios-url-template="{{ route('cliente.servicios.horarios-disponibles', ['servicio' => '__SERVICIO_ID__']) }}"
        data-last-sms-id="{{ $ultimaNotificacion?->id ?? '' }}"
        class="max-w-3xl mx-auto space-y-6"
    >
        {{-- Navegación por 3 pestañas en Escritorio (md+) --}}
        <nav class="hidden md:flex items-center gap-2 bg-white border border-gray-200 rounded-2xl p-1.5 shadow-sm" aria-label="Navegación principal">
            <button
                type="button"
                data-tab-target="turno"
                class="cliente-tab-btn flex-1 inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/>
                </svg>
                <span>Mi Turno</span>
            </button>
            <button
                type="button"
                data-tab-target="historial"
                class="cliente-tab-btn flex-1 inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Historial</span>
            </button>
            <button
                type="button"
                data-tab-target="perfil"
                class="cliente-tab-btn flex-1 inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/>
                </svg>
                <span>Mi Perfil</span>
            </button>
        </nav>

        {{-- PESTAÑA 1: MI TURNO --}}
        <section id="tab-panel-turno" class="cliente-tab-panel space-y-5">
            @if ($turnoActivo)
                {{-- Tarjeta Protagonista: Mi Turno Activo --}}
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-7 py-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 class="text-lg font-bold text-[#111827]">Mi Turno Activo</h1>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Reservado a las {{ $turnoActivo->fecha_solicitud?->format('h:i A') }}
                            </p>
                        </div>
                        <span
                            id="turno-estado-badge"
                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide {{ $turnoActivo->estado === 'llamado' ? 'bg-[#7C3AED] text-white' : ($turnoActivo->estado === 'en_atencion' ? 'bg-[#10B981] text-white' : 'bg-[#10B981]/10 text-[#10B981]') }}"
                        >
                            {{ $estadoEtiqueta }}
                        </span>
                    </div>

                    <div class="p-5 sm:p-7 space-y-6">
                        {{-- Código Gigante + QR Visual --}}
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 sm:p-6 flex flex-col sm:flex-row items-center justify-between gap-6">
                            <div class="text-center sm:text-left space-y-2 flex-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Tu código de turno</p>
                                <p id="turno-codigo" class="text-5xl sm:text-6xl font-extrabold text-[#111827] tracking-tight">
                                    {{ $turnoActivo->codigo_turno }}
                                </p>
                                <div class="pt-1 space-y-1 text-sm">
                                    <p class="font-semibold text-[#111827]">
                                        {{ $turnoActivo->servicio?->nombre ?? 'Servicio' }}
                                    </p>
                                    <p class="text-gray-600">
                                        Sede: <span class="font-medium text-[#111827]">{{ $turnoActivo->servicio?->dependencia?->nombre ?? '—' }}</span>
                                    </p>
                                    <p class="text-gray-600">
                                        Tipo de atención:
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED]">
                                            {{ $turnoActivo->reglaPrioridad?->nombre ?? 'General' }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            {{-- Código QR Visual para Check-In Presencial --}}
                            <div class="bg-white border border-gray-200 rounded-2xl p-4 shadow-sm flex flex-col items-center shrink-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 mb-2">QR de Check-In</p>
                                <div
                                    id="cliente-qr-canvas"
                                    data-qr-value="{{ $qrValor }}"
                                    class="w-32 h-32 flex items-center justify-center bg-white"
                                ></div>
                                <p id="cliente-qr-texto" class="mt-2.5 text-xs font-mono font-bold tracking-widest text-[#111827] bg-[#F9FAFB] border border-gray-200 rounded-lg px-2.5 py-1">
                                    {{ $qrValor }}
                                </p>
                                <span id="cliente-qr-sub" class="text-[10px] text-gray-500 mt-1">
                                    {{ $turnoActivo->confirmacionAsistencia?->confirmado ? 'Check-In confirmado' : 'Token de Check-In en sede' }}
                                </span>
                            </div>
                        </div>

                        {{-- Horarios Estimados, Posición y Taquilla --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 p-3.5 text-center sm:text-left">
                                <p class="text-[11px] font-medium text-gray-500">Hora estimada</p>
                                <p id="turno-hora-estimada" class="text-lg font-bold text-[#111827] mt-0.5">
                                    {{ $horaEstimadaAtencion }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 p-3.5 text-center sm:text-left">
                                <p class="text-[11px] font-medium text-gray-500">Llegada sugerida</p>
                                <p id="turno-hora-llegada" class="text-lg font-bold text-[#10B981] mt-0.5">
                                    {{ $horaSugeridaLlegada }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 p-3.5 text-center sm:text-left">
                                <p class="text-[11px] font-medium text-gray-500">Posición en fila</p>
                                <p id="turno-posicion" class="text-lg font-bold text-[#7C3AED] mt-0.5">
                                    @if (in_array($turnoActivo->estado, ['llamado', 'en_atencion'], true))
                                        ¡Ahora!
                                    @elseif ($metricasCola['posicion'])
                                        #{{ $metricasCola['posicion'] }}
                                    @else
                                        —
                                    @endif
                                </p>
                            </div>
                            <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 p-3.5 text-center sm:text-left">
                                <p class="text-[11px] font-medium text-gray-500">Taquilla</p>
                                <p id="turno-taquilla" class="text-sm font-bold text-[#111827] mt-1 truncate">
                                    {{ $turnoActivo->taquilla ? "{$turnoActivo->taquilla->nombre} ({$turnoActivo->taquilla->codigo})" : 'Por asignar' }}
                                </p>
                            </div>
                        </div>

                        {{-- Último aviso recibido --}}
                        @if ($ultimaNotificacion)
                            <div id="sms-aviso-card" class="rounded-xl border border-violet-200 bg-violet-50/50 p-4">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-xs font-bold text-[#7C3AED]">Último aviso</span>
                                    <span id="sms-hora" class="text-[11px] text-gray-500">{{ $ultimaNotificacion->fecha_envio?->format('h:i A') }}</span>
                                </div>
                                <p id="sms-mensaje" class="text-sm text-[#111827] leading-relaxed">
                                    {{ $ultimaNotificacion->mensaje }}
                                </p>
                            </div>
                        @endif

                        {{-- Acciones del Turno --}}
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                            @if ($turnoActivo->estado === 'reservado')
                                <form method="POST" action="{{ route('cliente.turnos.checkin', $turnoActivo) }}" class="flex-1" novalidate>
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-4 text-base font-bold text-white shadow-md transition-colors"
                                    >
                                        Confirmar Llegada (Check-In)
                                    </button>
                                </form>
                            @endif

                            @if (in_array($turnoActivo->estado, ['reservado', 'en_espera'], true))
                                <form
                                    method="POST"
                                    action="{{ route('cliente.turnos.cancelar', $turnoActivo) }}"
                                    id="form-cancelar-turno"
                                    data-codigo="{{ $turnoActivo->codigo_turno }}"
                                    data-desplazado="{{ $fueDesplazado ? '1' : '0' }}"
                                    class="{{ $turnoActivo->estado === 'reservado' ? '' : 'w-full' }}"
                                    novalidate
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full inline-flex flex-col items-center justify-center rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 px-5 py-3 text-sm font-semibold text-[#EF4444] transition-colors"
                                    >
                                        <span>Cancelar Turno</span>
                                        <span id="cancelar-subtitulo" class="text-[11px] font-medium {{ $fueDesplazado ? 'text-emerald-700' : 'text-red-500' }}">
                                            {{ $fueDesplazado ? 'Sin penalización por reajuste' : 'Descuenta puntos de confiabilidad' }}
                                        </span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @elseif ($estaPenalizado)
                {{-- Alerta de cuenta restringida --}}
                <div class="bg-white border border-red-200 rounded-2xl shadow-sm p-8 text-center space-y-4">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-red-100 text-[#EF4444] flex items-center justify-center text-2xl font-extrabold">
                        D
                    </div>
                    <div class="space-y-1.5 max-w-md mx-auto">
                        <h1 class="text-xl font-bold text-[#111827]">Tu cuenta se encuentra restringida</h1>
                        <p class="text-sm text-gray-600">
                            Tu puntaje actual es <strong>{{ $cliente->puntaje_reputacion }}/100</strong>.
                            Para volver a solicitar turnos, acércate a la sede y solicita una rehabilitación administrativa.
                        </p>
                    </div>
                </div>
            @else
                {{-- Hero Limpio y Centrado: Sin turno activo --}}
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm px-6 py-12 sm:py-16 text-center space-y-6">
                    <div class="w-20 h-20 mx-auto rounded-3xl bg-[#10B981]/10 text-[#10B981] flex items-center justify-center">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/>
                        </svg>
                    </div>

                    <div class="space-y-2 max-w-md mx-auto">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#111827] tracking-tight">
                            Reserva tu turno ahora
                        </h1>
                        <p class="text-sm sm:text-base text-gray-600">
                            Elige tu sede, servicio y horario en menos de un minuto. Sin filas innecesarias.
                        </p>
                    </div>

                    <div>
                        <button
                            type="button"
                            id="btn-abrir-modal-reserva"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#10B981] hover:bg-emerald-600 px-8 py-4 text-base font-bold text-white shadow-md hover:shadow-lg transition-all"
                        >
                            <span>Solicitar Turno</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                            </svg>
                        </button>
                    </div>
                </div>
            @endif
        </section>

        {{-- PESTAÑA 2: HISTORIAL --}}
        <section id="tab-panel-historial" class="cliente-tab-panel hidden space-y-4">
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Historial de Turnos</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Tus atenciones finalizadas, canceladas o ausentes.</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                        {{ $historialReciente->count() }}
                    </span>
                </div>

                @if ($historialReciente->isNotEmpty())
                    {{-- Tarjetas en móvil --}}
                    <div class="divide-y divide-gray-100 sm:hidden">
                        @foreach ($historialReciente as $item)
                            <div class="p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-[#111827]">{{ $item->codigo_turno }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $item->estado === 'finalizado' ? 'bg-emerald-50 text-emerald-700' : ($item->estado === 'ausente' ? 'bg-red-50 text-[#EF4444]' : 'bg-gray-100 text-gray-600') }}">
                                            {{ str_replace('_', ' ', $item->estado) }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-medium text-gray-800 truncate mt-0.5">{{ $item->servicio?->nombre ?? 'Servicio' }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $item->servicio?->dependencia?->nombre ?? 'Sede' }} &middot; {{ $item->fecha_solicitud?->format('d/m/Y h:i A') }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Tabla en escritorio --}}
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-6 py-3 text-left">Turno</th>
                                    <th class="px-6 py-3 text-left">Servicio y Sede</th>
                                    <th class="px-6 py-3 text-left">Tipo de atención</th>
                                    <th class="px-6 py-3 text-left">Fecha</th>
                                    <th class="px-6 py-3 text-left">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($historialReciente as $item)
                                    <tr>
                                        <td class="px-6 py-3.5 font-bold text-[#111827]">{{ $item->codigo_turno }}</td>
                                        <td class="px-6 py-3.5">
                                            <p class="font-medium text-[#111827]">{{ $item->servicio?->nombre ?? 'Servicio' }}</p>
                                            <p class="text-xs text-gray-500">{{ $item->servicio?->dependencia?->nombre ?? '—' }}</p>
                                        </td>
                                        <td class="px-6 py-3.5 text-gray-600">{{ $item->reglaPrioridad?->nombre ?? 'General' }}</td>
                                        <td class="px-6 py-3.5 text-xs text-gray-500">{{ $item->fecha_solicitud?->format('d/m/Y h:i A') }}</td>
                                        <td class="px-6 py-3.5">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize {{ $item->estado === 'finalizado' ? 'bg-emerald-50 text-emerald-700' : ($item->estado === 'ausente' ? 'bg-red-50 text-[#EF4444]' : 'bg-gray-100 text-gray-600') }}">
                                                {{ str_replace('_', ' ', $item->estado) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-[#111827]">Todavía no tienes historial</p>
                        <p class="text-xs text-gray-500 mt-1">Aquí aparecerán tus turnos finalizados o cancelados.</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- PESTAÑA 3: MI PERFIL --}}
        <section id="tab-panel-perfil" class="cliente-tab-panel hidden space-y-5">
            {{-- Tarjeta Nivel de Confiabilidad por Letra (A/B/C/D) --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6 flex items-center gap-5">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl border flex items-center justify-center text-3xl sm:text-4xl font-extrabold shrink-0 {{ $nivelConfiabilidad['claseBadge'] }}">
                    {{ $nivelConfiabilidad['letra'] }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Nivel de Confiabilidad</p>
                    <h2 class="text-lg sm:text-xl font-bold text-[#111827] mt-0.5">
                        Categoría {{ $nivelConfiabilidad['letra'] }} &mdash; {{ $nivelConfiabilidad['titulo'] }}
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-600 mt-1">{{ $nivelConfiabilidad['descripcion'] }}</p>
                </div>
            </div>

            {{-- Formulario Editable de Perfil --}}
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 sm:p-6">
                <h3 class="text-base font-bold text-[#111827] mb-1">Mis Datos Personales</h3>
                <p class="text-xs text-gray-500 mb-5">Mantén actualizada tu información para recibir avisos sobre tus turnos.</p>

                <form
                    id="form-cliente-perfil"
                    method="POST"
                    action="{{ route('cliente.perfil.update') }}"
                    class="space-y-4"
                    novalidate
                    data-validate="true"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="active_tab" value="perfil">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div data-field-group>
                            <label for="perfil_nombre" class="block text-sm font-medium text-[#111827] mb-1.5">Nombre completo</label>
                            <input
                                id="perfil_nombre"
                                name="nombre"
                                type="text"
                                value="{{ old('nombre', $cliente->nombre) }}"
                                required
                                data-error-required="El nombre completo es obligatorio"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div data-field-group>
                            <label for="perfil_cedula" class="block text-sm font-medium text-[#111827] mb-1.5">Cédula</label>
                            <input
                                id="perfil_cedula"
                                name="cedula"
                                type="text"
                                inputmode="numeric"
                                value="{{ old('cedula', $cliente->cedula) }}"
                                required
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div data-field-group>
                            <label for="perfil_telefono" class="block text-sm font-medium text-[#111827] mb-1.5">Celular</label>
                            <input
                                id="perfil_telefono"
                                name="telefono"
                                type="tel"
                                inputmode="numeric"
                                value="{{ old('telefono', $cliente->telefono) }}"
                                required
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>

                        <div data-field-group>
                            <label for="perfil_correo" class="block text-sm font-medium text-[#111827] mb-1.5">Correo electrónico <span class="text-gray-400 font-normal">(opcional)</span></label>
                            <input
                                id="perfil_correo"
                                name="correo"
                                type="email"
                                value="{{ old('correo', $cliente->correo) }}"
                                placeholder="tu@correo.com"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button
                            type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition-colors"
                        >
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    {{-- Barra Fija Inferior en Móvil (md:hidden) --}}
    <nav class="fixed bottom-0 inset-x-0 z-30 bg-white border-t border-gray-200 md:hidden shadow-[0_-4px_16px_rgba(17,24,39,0.06)]" aria-label="Navegación móvil">
        <div class="grid grid-cols-3 h-16">
            <button
                type="button"
                data-tab-target="turno"
                class="cliente-tab-mobile-btn flex flex-col items-center justify-center gap-1 text-xs font-semibold transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/>
                </svg>
                <span>Mi Turno</span>
            </button>
            <button
                type="button"
                data-tab-target="historial"
                class="cliente-tab-mobile-btn flex flex-col items-center justify-center gap-1 text-xs font-semibold transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Historial</span>
            </button>
            <button
                type="button"
                data-tab-target="perfil"
                class="cliente-tab-mobile-btn flex flex-col items-center justify-center gap-1 text-xs font-semibold transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/>
                </svg>
                <span>Mi Perfil</span>
            </button>
        </div>
    </nav>

    {{-- Modal de Reserva en 2 Pasos --}}
    @if (! $turnoActivo && ! $estaPenalizado)
        <div
            id="modal-reserva-turnos"
            class="fixed inset-0 z-40 hidden items-end sm:items-center justify-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-reserva-titulo"
        >
            <div data-close-reserva class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]"></div>

            <div class="relative z-10 w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl border border-gray-200 max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-white z-10">
                    <div>
                        <p id="reserva-paso-indicador" class="text-[11px] font-bold uppercase tracking-wider text-[#10B981]">Paso 1 de 2</p>
                        <h2 id="modal-reserva-titulo" class="text-lg font-bold text-[#111827]">Solicitar Turno</h2>
                    </div>
                    <button
                        type="button"
                        data-close-reserva
                        class="w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600 transition-colors"
                        aria-label="Cerrar"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="w-full h-1 bg-gray-100">
                    <div id="reserva-barra-progreso" class="h-full bg-[#10B981] transition-all duration-300" style="width: 50%"></div>
                </div>

                <form
                    id="form-reserva-turnos"
                    method="POST"
                    action="{{ route('cliente.turnos.store') }}"
                    class="p-6"
                    novalidate
                    data-validate="true"
                >
                    @csrf

                    {{-- PASO 1: Sede, Servicio y Tipo de Atención --}}
                    <div id="reserva-paso-1" class="space-y-4">
                        <div data-field-group>
                            <label for="reserva_sede" class="block text-sm font-semibold text-[#111827] mb-1.5">Sede</label>
                            <select
                                id="reserva_sede"
                                name="dependencia_id"
                                required
                                data-error-required="Selecciona la sede donde deseas ser atendido"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-3 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                                <option value="">Selecciona una sede...</option>
                                @foreach ($dependencias as $sede)
                                    <option value="{{ $sede->id }}" @selected(old('dependencia_id') == $sede->id)>
                                        {{ $sede->nombre }} — {{ $sede->ubicacion }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div data-field-group>
                            <label for="reserva_servicio" class="block text-sm font-semibold text-[#111827] mb-1.5">Servicio</label>
                            <select
                                id="reserva_servicio"
                                name="servicio_id"
                                required
                                disabled
                                data-error-required="Selecciona el servicio que necesitas"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-3.5 py-3 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20 disabled:cursor-not-allowed"
                            >
                                <option value="">Primero selecciona una sede...</option>
                            </select>
                        </div>

                        <div data-field-group>
                            <label for="reserva_tipo_atencion" class="block text-sm font-semibold text-[#111827] mb-1.5">Tipo de atención</label>
                            <select
                                id="reserva_tipo_atencion"
                                name="regla_prioridad_id"
                                required
                                disabled
                                data-error-required="Selecciona tu tipo de atención"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-3.5 py-3 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 disabled:cursor-not-allowed"
                            >
                                <option value="">Primero selecciona un servicio...</option>
                            </select>
                            <p id="reserva-criterio-ayuda" class="text-xs text-gray-500 mt-1.5"></p>
                        </div>

                        <div class="pt-3">
                            <button
                                type="button"
                                id="btn-continuar-horario"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition-colors"
                            >
                                <span>Continuar al horario</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- PASO 2: Resumen + Horarios Disponibles Hoy --}}
                    <div id="reserva-paso-2" class="hidden space-y-5">
                        <div class="rounded-xl bg-[#F9FAFB] border border-gray-200 p-4 space-y-1.5 text-sm">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Resumen de tu selección</p>
                            <p class="text-gray-700"><span class="font-semibold text-[#111827]">Sede:</span> <span id="resumen-sede"></span></p>
                            <p class="text-gray-700"><span class="font-semibold text-[#111827]">Servicio:</span> <span id="resumen-servicio"></span></p>
                            <p class="text-gray-700"><span class="font-semibold text-[#111827]">Tipo de atención:</span> <span id="resumen-tipo"></span></p>
                            <p class="text-emerald-700 text-xs font-semibold pt-1">
                                Hora estimada de atención: <span id="resumen-hora-estimada"></span>
                            </p>
                        </div>

                        <div data-field-group>
                            <label class="block text-sm font-semibold text-[#111827] mb-2">
                                Horario disponible para hoy ({{ $diaHoy }})
                            </label>
                            <input
                                type="hidden"
                                id="reserva_horario_atencion_id"
                                name="horario_atencion_id"
                                value=""
                                required
                                data-validate-hidden
                                data-error-required="Selecciona un horario disponible para continuar"
                            >

                            {{-- Indicador de carga --}}
                            <div
                                id="reserva-horarios-loading"
                                class="hidden rounded-xl border border-gray-200 bg-[#F9FAFB] px-4 py-6 text-center"
                            >
                                <div class="inline-block w-5 h-5 border-2 border-[#10B981] border-t-transparent rounded-full animate-spin mb-2"></div>
                                <p class="text-xs font-medium text-gray-600">Consultando horarios y cupos disponibles...</p>
                            </div>

                            {{-- Estado vacío o sin cupos vigentes --}}
                            <div
                                id="reserva-horarios-vacio"
                                class="hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900"
                            >
                                No hay horarios disponibles para este servicio en lo que resta del día.
                            </div>

                            <div id="reserva-horarios-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
                        </div>

                        <div class="pt-2 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5">
                            <button
                                type="button"
                                id="btn-volver-paso-1"
                                class="sm:w-1/3 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-3 text-sm font-semibold text-gray-700 transition-colors"
                            >
                                &larr; Volver
                            </button>
                            <button
                                type="submit"
                                id="btn-confirmar-reserva"
                                disabled
                                class="sm:flex-1 inline-flex items-center justify-center rounded-xl bg-[#10B981] hover:bg-emerald-600 disabled:bg-gray-300 disabled:cursor-not-allowed px-5 py-3 text-sm font-bold text-white shadow-sm transition-colors"
                            >
                                Confirmar Reserva
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @if ($turnoActivo)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    @endif
    <script src="{{ asset('js/modules/cliente-turnos.js') }}" defer></script>
@endpush
