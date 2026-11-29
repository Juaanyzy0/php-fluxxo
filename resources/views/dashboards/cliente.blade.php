@extends('layouts.app')

@section('title', 'Mi Portal de Turnos — FLUXXO')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#10B981]/10 text-[#10B981] mb-2">
                    Panel del Cliente
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Hola, {{ $cliente->nombre }}</h1>
                <p class="text-sm text-gray-600 mt-0.5">Solicita tu turno, confirma tu llegada (Check-In) y sigue tu posición en tiempo real.</p>
            </div>

            @if ($turnoActivo)
                <div class="inline-flex items-center gap-2 rounded-xl bg-white border border-gray-200 px-4 py-2.5 text-xs font-medium text-gray-600 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                    <span>Actualización automática activa (cada 4s)</span>
                </div>
            @endif
        </div>

        {{-- Alerta de Bloqueo por Reputación / Penalización --}}
        @if ($estaPenalizado)
            <div class="rounded-xl border border-red-300 bg-red-50 p-5 shadow-sm" role="alert">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-600 text-white uppercase">
                                Cuenta Penalizada
                            </span>
                            <span class="text-sm font-bold text-red-900">
                                Puntaje actual: {{ $cliente->puntaje_reputacion }}/100
                            </span>
                        </div>
                        <p class="text-sm text-red-800 mt-2">
                            No puedes solicitar nuevos turnos porque tu puntaje de reputación es inferior a 50 puntos o tu cuenta está en estado penalizado.
                            Por favor, acércate a la organización para gestionar tu <strong>rehabilitación administrativa</strong> con un Moderador o Administrador.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Perfil del Cliente --}}
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 h-fit">
                <h2 class="text-base font-semibold text-[#111827] mb-4">Mi Perfil</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4 py-1.5 border-b border-gray-100">
                        <dt class="text-gray-500">Nombre</dt>
                        <dd class="font-medium text-[#111827] text-right">{{ $cliente->nombre }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-1.5 border-b border-gray-100">
                        <dt class="text-gray-500">Cédula</dt>
                        <dd class="font-medium text-[#111827]">{{ $cliente->cedula }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-1.5 border-b border-gray-100">
                        <dt class="text-gray-500">Teléfono</dt>
                        <dd class="font-medium text-[#111827]">{{ $cliente->telefono }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-1.5 border-b border-gray-100">
                        <dt class="text-gray-500">Estado</dt>
                        <dd>
                            <span
                                id="cliente-estado-badge"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize {{ $estaPenalizado ? 'bg-red-100 text-red-700' : 'bg-emerald-50 text-emerald-700' }}"
                            >
                                {{ $cliente->estado }}
                            </span>
                        </dd>
                    </div>
                    <div class="pt-2">
                        <div class="flex justify-between items-center gap-4 mb-1.5">
                            <dt class="text-gray-500">Puntaje de Reputación</dt>
                            <dd class="flex items-center gap-1">
                                <span
                                    id="cliente-puntaje"
                                    class="text-lg font-bold {{ $cliente->puntaje_reputacion < 50 ? 'text-red-600' : ($cliente->puntaje_reputacion < 75 ? 'text-amber-600' : 'text-[#10B981]') }}"
                                >
                                    {{ $cliente->puntaje_reputacion }}
                                </span>
                                <span class="text-xs text-gray-400">/ 100</span>
                            </dd>
                        </div>
                        <div class="w-full h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all {{ $cliente->puntaje_reputacion < 50 ? 'bg-red-500' : ($cliente->puntaje_reputacion < 75 ? 'bg-amber-500' : 'bg-[#10B981]') }}"
                                style="width: {{ min(100, max(0, $cliente->puntaje_reputacion)) }}%"
                            ></div>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-2">
                            Mínimo requerido para solicitar turnos: <strong>50 pts</strong>.
                        </p>
                    </div>
                </dl>
            </div>

            {{-- Columna Principal: Turno Activo o Formulario de Solicitud --}}
            <div class="lg:col-span-2 space-y-6">
                @if ($turnoActivo)
                    {{-- Tarjeta de Turno Activo --}}
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-semibold text-[#111827]">Mi Turno Activo</h2>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Solicitado el {{ $turnoActivo->fecha_solicitud?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <span
                                id="turno-estado-badge"
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide {{ $turnoActivo->estado === 'llamado' ? 'bg-[#7C3AED] text-white' : ($turnoActivo->estado === 'en_atencion' ? 'bg-[#10B981] text-white' : 'bg-[#10B981]/10 text-[#10B981]') }}"
                            >
                                {{ $estadoEtiqueta }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-5 flex flex-col md:flex-row md:items-center justify-between gap-6">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Código de turno</p>
                                <p id="turno-codigo" class="text-5xl font-bold text-[#111827] tracking-tight mt-1">
                                    {{ $turnoActivo->codigo_turno }}
                                </p>
                                <p class="text-sm font-semibold text-gray-800 mt-2">
                                    {{ $turnoActivo->servicio?->nombre ?? 'Servicio' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    Sede: {{ $turnoActivo->servicio?->dependencia?->nombre ?? '—' }}
                                </p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED]">
                                        {{ $turnoActivo->reglaPrioridad?->nombre ?? 'General' }}
                                    </span>
                                    <span
                                        id="turno-puntaje-badge"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white border border-gray-200 text-[#111827]"
                                    >
                                        Prioridad: <strong id="turno-puntaje" class="ml-1">{{ $turnoActivo->puntaje_prioridad }}</strong>&nbsp;pts
                                    </span>
                                    @if ($turnoActivo->confirmacionAsistencia?->token_checkin)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            Token QR/Check-In: {{ $turnoActivo->confirmacionAsistencia->token_checkin }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-sm bg-white border border-emerald-100 rounded-xl p-4 min-w-[240px] shadow-sm">
                                <div>
                                    <p class="text-xs text-gray-500">Posición en fila</p>
                                    <p id="turno-posicion" class="text-2xl font-bold text-[#111827] mt-0.5">
                                        @if (in_array($turnoActivo->estado, ['llamado', 'en_atencion'], true))
                                            ¡Ahora!
                                        @elseif ($metricasCola['posicion'])
                                            #{{ $metricasCola['posicion'] }}
                                        @else
                                            —
                                        @endif
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500">Espera estimada</p>
                                    <p id="turno-tiempo-estimado" class="text-2xl font-bold text-[#7C3AED] mt-0.5">
                                        @if (in_array($turnoActivo->estado, ['llamado', 'en_atencion'], true))
                                            0 min
                                        @else
                                            ~{{ $metricasCola['tiempo_estimado_min'] }} min
                                        @endif
                                    </p>
                                </div>
                                <div class="col-span-2 pt-2.5 border-t border-gray-100">
                                    <p class="text-xs text-gray-500">Taquilla asignada</p>
                                    <p id="turno-taquilla" class="font-semibold text-[#111827] mt-0.5">
                                        {{ $turnoActivo->taquilla ? "{$turnoActivo->taquilla->nombre} ({$turnoActivo->taquilla->codigo})" : 'Por asignar' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Panel visual: Bandeja SMS Recibida --}}
                        <div class="rounded-xl border border-violet-200 bg-violet-50/50 p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#7C3AED] text-white text-xs font-bold">
                                        SMS
                                    </span>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#7C3AED]">
                                        Bandeja SMS Recibida
                                    </h3>
                                </div>
                                <span id="sms-hora" class="text-[11px] font-medium text-gray-500">
                                    {{ $ultimaNotificacion?->fecha_envio?->format('H:i:s') ?? 'Sin mensajes' }}
                                </span>
                            </div>
                            <p id="sms-mensaje" class="text-sm text-[#111827] leading-relaxed bg-white rounded-lg border border-violet-100 px-3.5 py-2.5">
                                {{ $ultimaNotificacion?->mensaje ?? 'Aún no se han recibido notificaciones SMS para este turno.' }}
                            </p>
                            <p id="sms-tipo" class="text-[11px] text-gray-500 mt-1.5">
                                @if ($ultimaNotificacion)
                                    Tipo: <span class="font-semibold text-[#7C3AED]">{{ $ultimaNotificacion->tipo }}</span> &middot; Canal: {{ strtoupper($ultimaNotificacion->canal) }}
                                @endif
                            </p>
                        </div>

                        {{-- Botones de Acción (Check-In / Cancelar) --}}
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2 border-t border-gray-100">
                            @if ($turnoActivo->estado === 'reservado')
                                <form method="POST" action="{{ route('cliente.turnos.checkin', $turnoActivo) }}" class="flex-1" id="form-checkin">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-4 text-base font-bold text-white shadow-md transition-colors"
                                    >
                                        Confirmar Llegada / Check-In
                                    </button>
                                </form>
                            @endif

                            @if (in_array($turnoActivo->estado, ['reservado', 'en_espera'], true))
                                <form
                                    method="POST"
                                    action="{{ route('cliente.turnos.cancelar', $turnoActivo) }}"
                                    onsubmit="return confirm('¿Seguro que deseas cancelar tu turno {{ $turnoActivo->codigo_turno }}?');"
                                    id="form-cancelar"
                                    class="{{ $turnoActivo->estado === 'reservado' ? '' : 'w-full' }}"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        id="btn-cancelar-turno"
                                        class="w-full inline-flex flex-col items-center justify-center rounded-xl border border-red-300 bg-red-50 hover:bg-red-100 px-5 py-3 text-sm font-semibold text-red-700 transition-colors"
                                    >
                                        <span>Cancelar Turno</span>
                                        <span id="cancelar-subtitulo" class="text-[11px] font-medium {{ $fueDesplazado ? 'text-emerald-700' : 'text-red-600' }}">
                                            {{ $fueDesplazado ? 'Sin penalización por reajuste (0 pts)' : 'Penalización: -15 pts de reputación' }}
                                        </span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @elseif (! $estaPenalizado)
                    {{-- Formulario Dinámico de Solicitud de Turno --}}
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                        <div class="mb-5">
                            <h2 class="text-base font-semibold text-[#111827]">Solicitar Nuevo Turno</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Selecciona tu sede, el servicio que necesitas y tu condición de atención. Luego deberás confirmar tu llegada (Check-In).
                            </p>
                        </div>

                        <form method="POST" action="{{ route('cliente.turnos.store') }}" class="space-y-4">
                            @csrf

                            <div>
                                <label for="dependencia_id" class="block text-sm font-medium text-[#111827] mb-1.5">
                                    1. Sede / Dependencia
                                </label>
                                <select
                                    id="dependencia_id"
                                    name="dependencia_id"
                                    required
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                                >
                                    <option value="">Selecciona una sede...</option>
                                    @foreach ($dependencias as $dependencia)
                                        <option value="{{ $dependencia->id }}" @selected(old('dependencia_id') == $dependencia->id)>
                                            {{ $dependencia->nombre }} — {{ $dependencia->ubicacion }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="servicio_id" class="block text-sm font-medium text-[#111827] mb-1.5">
                                    2. Servicio
                                </label>
                                <select
                                    id="servicio_id"
                                    name="servicio_id"
                                    required
                                    disabled
                                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20 disabled:cursor-not-allowed"
                                >
                                    <option value="">Primero selecciona una sede...</option>
                                </select>
                            </div>

                            <div>
                                <label for="regla_prioridad_id" class="block text-sm font-medium text-[#111827] mb-1.5">
                                    3. Regla de Prioridad / Tipo de Atención
                                </label>
                                <select
                                    id="regla_prioridad_id"
                                    name="regla_prioridad_id"
                                    disabled
                                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 disabled:cursor-not-allowed"
                                >
                                    <option value="">Primero selecciona un servicio...</option>
                                </select>
                                <p id="regla-criterio-ayuda" class="text-xs text-gray-500 mt-1.5"></p>
                            </div>

                            <div class="pt-2">
                                <button
                                    type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors"
                                >
                                    + Reservar Turno Ahora
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Historial Reciente --}}
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                    <h3 class="text-sm font-semibold text-[#111827] mb-3">Historial Reciente</h3>
                    @if ($historialReciente->isNotEmpty())
                        <div class="divide-y divide-gray-100">
                            @foreach ($historialReciente as $item)
                                <div class="py-2.5 flex items-center justify-between gap-4 text-sm">
                                    <div>
                                        <span class="font-semibold text-[#111827]">{{ $item->codigo_turno }}</span>
                                        <span class="text-gray-500 ml-2">{{ $item->servicio?->nombre ?? 'Servicio' }}</span>
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="text-xs text-gray-400">{{ $item->fecha_solicitud?->format('d/m/Y H:i') }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize {{ $item->estado === 'finalizado' ? 'bg-emerald-50 text-emerald-700' : ($item->estado === 'ausente' ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-700') }}">
                                            {{ str_replace('_', ' ', $item->estado) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-500">Aún no tienes turnos finalizados o cancelados.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Cascada dinámica Sede -> Servicios -> Reglas de Prioridad
        const catalogoSedes = @json($catalogoSedes);
        const sedeSelect = document.getElementById('dependencia_id');
        const servicioSelect = document.getElementById('servicio_id');
        const reglaSelect = document.getElementById('regla_prioridad_id');
        const criterioAyuda = document.getElementById('regla-criterio-ayuda');

        const oldServicioId = @json(old('servicio_id'));
        const oldReglaId = @json(old('regla_prioridad_id'));

        if (sedeSelect && servicioSelect && reglaSelect) {
            const poblarServicios = (sedeId, preselectServicioId = null) => {
                servicioSelect.innerHTML = '';
                reglaSelect.innerHTML = '<option value="">Primero selecciona un servicio...</option>';
                reglaSelect.disabled = true;
                reglaSelect.classList.add('bg-gray-50');
                if (criterioAyuda) criterioAyuda.textContent = '';

                const sede = catalogoSedes.find((item) => String(item.id) === String(sedeId));
                if (!sede || !sede.servicios.length) {
                    servicioSelect.innerHTML = '<option value="">No hay servicios activos en esta sede</option>';
                    servicioSelect.disabled = true;
                    servicioSelect.classList.add('bg-gray-50');
                    return;
                }

                servicioSelect.disabled = false;
                servicioSelect.classList.remove('bg-gray-50');
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Selecciona un servicio...';
                servicioSelect.appendChild(placeholder);

                sede.servicios.forEach((srv) => {
                    const opt = document.createElement('option');
                    opt.value = srv.id;
                    opt.textContent = `${srv.nombre} (Prefijo ${srv.prefijo_turno} · ~${srv.duracion_min + srv.holgura_min} min)`;
                    if (preselectServicioId && String(srv.id) === String(preselectServicioId)) {
                        opt.selected = true;
                    }
                    servicioSelect.appendChild(opt);
                });

                if (preselectServicioId) {
                    poblarReglas(sedeId, preselectServicioId, oldReglaId);
                }
            };

            const poblarReglas = (sedeId, servicioId, preselectReglaId = null) => {
                reglaSelect.innerHTML = '';
                if (criterioAyuda) criterioAyuda.textContent = '';

                const sede = catalogoSedes.find((item) => String(item.id) === String(sedeId));
                const servicio = sede?.servicios.find((srv) => String(srv.id) === String(servicioId));

                if (!servicio || !servicio.reglas.length) {
                    reglaSelect.innerHTML = '<option value="">General (10 pts)</option>';
                    reglaSelect.disabled = false;
                    reglaSelect.classList.remove('bg-gray-50');
                    return;
                }

                reglaSelect.disabled = false;
                reglaSelect.classList.remove('bg-gray-50');

                servicio.reglas.forEach((regla, idx) => {
                    const opt = document.createElement('option');
                    opt.value = regla.id;
                    opt.dataset.criterio = regla.criterio || '';
                    opt.textContent = `${regla.nombre} (${regla.puntaje_calculado} pts)`;
                    if ((preselectReglaId && String(regla.id) === String(preselectReglaId)) || (!preselectReglaId && idx === 0)) {
                        opt.selected = true;
                    }
                    reglaSelect.appendChild(opt);
                });

                actualizarAyudaCriterio();
            };

            const actualizarAyudaCriterio = () => {
                if (!criterioAyuda) return;
                const selected = reglaSelect.options[reglaSelect.selectedIndex];
                criterioAyuda.textContent = selected?.dataset?.criterio ? `Criterio: ${selected.dataset.criterio}` : '';
            };

            sedeSelect.addEventListener('change', (e) => poblarServicios(e.target.value));
            servicioSelect.addEventListener('change', (e) => poblarReglas(sedeSelect.value, e.target.value));
            reglaSelect.addEventListener('change', actualizarAyudaCriterio);

            if (sedeSelect.value) {
                poblarServicios(sedeSelect.value, oldServicioId);
            }
        }

        // 2. AJAX Polling ligero cada 4 segundos cuando existe un turno activo
        const tieneTurnoActivo = @json((bool) $turnoActivo);
        const estadoInicial = @json($turnoActivo?->estado);

        if (tieneTurnoActivo) {
            const urlEstado = @json(route('cliente.turnos.estado'));
            let ultimoEstadoConocido = estadoInicial;

            const refrescarEstadoTurno = async () => {
                try {
                    const res = await fetch(urlEstado, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (!data.activo || !data.turno) {
                        window.location.reload();
                        return;
                    }

                    const turno = data.turno;

                    // Si cambió el estado principal (ej. reservado -> en_espera -> llamado -> en_atencion), recargamos para sincronizar botones
                    if (turno.estado !== ultimoEstadoConocido) {
                        window.location.reload();
                        return;
                    }

                    const badgeEstado = document.getElementById('turno-estado-badge');
                    if (badgeEstado) badgeEstado.textContent = turno.estado_label;

                    const puntajeEl = document.getElementById('turno-puntaje');
                    if (puntajeEl) puntajeEl.textContent = String(turno.puntaje_prioridad);

                    const posicionEl = document.getElementById('turno-posicion');
                    if (posicionEl) {
                        if (turno.estado === 'llamado' || turno.estado === 'en_atencion') {
                            posicionEl.textContent = '¡Ahora!';
                        } else if (turno.posicion_cola !== null) {
                            posicionEl.textContent = `#${turno.posicion_cola}`;
                        } else {
                            posicionEl.textContent = '—';
                        }
                    }

                    const tiempoEl = document.getElementById('turno-tiempo-estimado');
                    if (tiempoEl) {
                        tiempoEl.textContent = (turno.estado === 'llamado' || turno.estado === 'en_atencion')
                            ? '0 min'
                            : `~${turno.tiempo_estimado_min} min`;
                    }

                    const taquillaEl = document.getElementById('turno-taquilla');
                    if (taquillaEl) taquillaEl.textContent = turno.taquilla;

                    const cancelarSub = document.getElementById('cancelar-subtitulo');
                    if (cancelarSub) {
                        if (turno.fue_desplazado) {
                            cancelarSub.textContent = 'Sin penalización por reajuste (0 pts)';
                            cancelarSub.classList.remove('text-red-600');
                            cancelarSub.classList.add('text-emerald-700');
                        } else {
                            cancelarSub.textContent = 'Penalización: -15 pts de reputación';
                            cancelarSub.classList.remove('text-emerald-700');
                            cancelarSub.classList.add('text-red-600');
                        }
                    }

                    if (data.ultima_notificacion) {
                        const smsMensaje = document.getElementById('sms-mensaje');
                        const smsHora = document.getElementById('sms-hora');
                        const smsTipo = document.getElementById('sms-tipo');
                        if (smsMensaje) smsMensaje.textContent = data.ultima_notificacion.mensaje;
                        if (smsHora) smsHora.textContent = data.ultima_notificacion.fecha_envio || '';
                        if (smsTipo) smsTipo.textContent = `Tipo: ${data.ultima_notificacion.tipo} · Canal: ${data.ultima_notificacion.canal}`;
                    }
                } catch (err) {
                    // Silencioso en caso de interrupción momentánea de red
                }
            };

            setInterval(refrescarEstadoTurno, 4000);
        }
    });
</script>
@endpush
