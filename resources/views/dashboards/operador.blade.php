@extends('layouts.app')

@section('title', 'Consola del Operador — FLUXXO')

@section('content')
    <div class="space-y-6">
        {{-- Encabezado de Taquilla --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Consola de Atención (RBAC: {{ $staff->rol?->nombre ?? 'Operador' }})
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
                    <form method="POST" action="{{ route('operador.turnos.llamar-siguiente') }}">
                        @csrf
                        <button
                            type="submit"
                            @disabled((bool) $turnoActual)
                            class="inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors {{ $turnoActual ? 'bg-gray-300 cursor-not-allowed' : 'bg-[#10B981] hover:bg-emerald-600' }}"
                        >
                            Llamar Siguiente Turno
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('operador.taquilla.liberar') }}"
                        onsubmit="return confirm('¿Deseas cerrar y liberar la taquilla {{ $taquilla->nombre }}?');"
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
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-5">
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
                                <form method="POST" action="{{ route('operador.taquilla.asignar') }}">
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
            {{-- Contadores rápidos en vivo --}}
            @php
                $prioritariosCount = $turnosCola->filter(fn ($t) => $t->puntaje_prioridad > 10)->count();
            @endphp
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">En Espera (Sede)</p>
                    <p id="contador-en-espera" class="mt-1.5 text-3xl font-bold text-[#111827]">{{ $turnosCola->count() }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Prioritarios / Aging</p>
                    <p id="contador-prioritarios" class="mt-1.5 text-3xl font-bold text-[#7C3AED]">{{ $prioritariosCount }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Generales</p>
                    <p id="contador-generales" class="mt-1.5 text-3xl font-bold text-amber-600">{{ $turnosCola->count() - $prioritariosCount }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Finalizados Hoy</p>
                    <p id="contador-finalizados" class="mt-1.5 text-3xl font-bold text-[#10B981]">{{ $finalizadosHoy }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Columna Izquierda: Turno Actual + Registro Walk-In --}}
                <div class="space-y-6">
                    {{-- Turno Actual del Operador --}}
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <h2 class="text-base font-semibold text-[#111827]">Turno Actual en Taquilla</h2>
                            @if ($turnoActual)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $turnoActual->estado === 'llamado' ? 'bg-[#7C3AED] text-white' : 'bg-[#10B981] text-white' }}">
                                    {{ str_replace('_', ' ', $turnoActual->estado) }}
                                </span>
                            @endif
                        </div>

                        @if ($turnoActual)
                            <div class="rounded-xl border {{ $turnoActual->estado === 'llamado' ? 'border-violet-200 bg-violet-50/50' : 'border-emerald-200 bg-emerald-50/50' }} p-5">
                                <div class="flex items-center justify-between text-xs text-gray-600">
                                    <span class="font-semibold uppercase {{ $turnoActual->estado === 'llamado' ? 'text-[#7C3AED]' : 'text-[#10B981]' }}">
                                        {{ $turnoActual->estado === 'llamado' ? 'Esperando al cliente' : 'Atendiendo ahora' }}
                                    </span>
                                    <span>
                                        @if ($turnoActual->estado === 'en_atencion')
                                            Inicio: {{ $turnoActual->fecha_inicio_atencion?->format('H:i:s') ?? '—' }}
                                        @else
                                            Llamado: {{ $turnoActual->fecha_llamado?->format('H:i:s') ?? '—' }}
                                        @endif
                                    </span>
                                </div>

                                <p class="text-4xl font-bold text-[#111827] mt-2">{{ $turnoActual->codigo_turno }}</p>
                                <p class="text-sm font-semibold text-[#111827] mt-2">{{ $turnoActual->cliente?->nombre ?? '—' }}</p>
                                <p class="text-xs text-gray-600">
                                    CC {{ $turnoActual->cliente?->cedula ?? '—' }}
                                    &middot; Reputación: <strong>{{ $turnoActual->cliente?->puntaje_reputacion ?? 100 }}/100</strong>
                                </p>

                                <div class="mt-3 pt-3 border-t border-gray-200/70 text-xs text-gray-700 space-y-1">
                                    <p><strong>Servicio:</strong> {{ $turnoActual->servicio?->nombre ?? '—' }}</p>
                                    <p>
                                        <strong>Prioridad:</strong> {{ $turnoActual->reglaPrioridad?->nombre ?? 'General' }}
                                        ({{ $turnoActual->puntaje_prioridad }} pts)
                                    </p>
                                    <p><strong>Origen:</strong> {{ $turnoActual->origen_solicitud === 'walk_in' ? 'Presencial (Walk-In)' : 'Portal Remoto' }}</p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2.5">
                                @if ($turnoActual->estado === 'llamado')
                                    <form method="POST" action="{{ route('operador.turnos.iniciar', $turnoActual) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                                        >
                                            Iniciar Atención
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('operador.turnos.ausente', $turnoActual) }}"
                                        onsubmit="return confirm('¿Marcar al cliente como AUSENTE? Se descontarán -15 pts de su reputación.');"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 px-4 py-2.5 text-sm font-semibold text-red-700 transition-colors"
                                        >
                                            Marcar Ausente (-15 pts)
                                        </button>
                                    </form>
                                @elseif ($turnoActual->estado === 'en_atencion')
                                    <form method="POST" action="{{ route('operador.turnos.finalizar', $turnoActual) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl bg-[#10B981] hover:bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                                        >
                                            Finalizar Atención
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center">
                                <p class="text-sm font-medium text-[#111827]">Sin turno asignado ahora</p>
                                <p class="text-xs text-gray-500 mt-1">Presiona <strong>"Llamar Siguiente Turno"</strong> para atender al próximo ciudadano en la cola.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Registro de Turno Presencial / Walk-In --}}
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
                        <div class="mb-4">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#10B981]/10 text-[#10B981] mb-1.5">
                                Recepción Presencial
                            </span>
                            <h2 class="text-base font-semibold text-[#111827]">Registrar Turno Walk-In</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Ingresa ciudadanos presenciales sin celular directamente en estado <strong>en espera</strong>.</p>
                        </div>

                        <form method="POST" action="{{ route('operador.turnos.walk-in') }}" class="space-y-3.5">
                            @csrf

                            <div>
                                <label for="walkin_cedula" class="block text-xs font-semibold text-gray-700 mb-1">Cédula</label>
                                <input
                                    id="walkin_cedula"
                                    name="cedula"
                                    type="text"
                                    value="{{ old('cedula') }}"
                                    required
                                    placeholder="Ej. 1020304050"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                                >
                            </div>

                            <div>
                                <label for="walkin_nombre" class="block text-xs font-semibold text-gray-700 mb-1">Nombre completo</label>
                                <input
                                    id="walkin_nombre"
                                    name="nombre"
                                    type="text"
                                    value="{{ old('nombre') }}"
                                    required
                                    placeholder="Ej. Rosa María Duarte"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                                >
                            </div>

                            <div>
                                <label for="walkin_servicio_id" class="block text-xs font-semibold text-gray-700 mb-1">Servicio ({{ $taquilla->dependencia?->nombre }})</label>
                                <select
                                    id="walkin_servicio_id"
                                    name="servicio_id"
                                    required
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                                >
                                    <option value="">Selecciona un servicio...</option>
                                    @foreach ($serviciosSede as $srv)
                                        <option value="{{ $srv->id }}" @selected(old('servicio_id') == $srv->id)>
                                            {{ $srv->nombre }} ({{ $srv->prefijo_turno }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="walkin_regla_id" class="block text-xs font-semibold text-gray-700 mb-1">Prioridad</label>
                                <select
                                    id="walkin_regla_id"
                                    name="regla_prioridad_id"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                                >
                                    <option value="">Primero selecciona un servicio...</option>
                                </select>
                            </div>

                            <button
                                type="submit"
                                class="w-full rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                            >
                                + Ingresar Turno Walk-In
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Columna Derecha: Cola Unificada de la Sede --}}
                <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden h-fit">
                    <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#111827]">Cola Unificada — {{ $taquilla->dependencia?->nombre }}</h2>
                            <p class="text-xs text-gray-500">Ordenada estrictamente por puntaje de prioridad (DESC) y orden de llegada (ASC).</p>
                        </div>
                        <div class="inline-flex items-center gap-2 text-xs font-medium text-gray-600 bg-[#F9FAFB] border border-gray-200 rounded-full px-3 py-1">
                            <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                            <span>En vivo (4s)</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">#</th>
                                    <th class="px-4 py-3 text-left">Turno</th>
                                    <th class="px-4 py-3 text-left">Cliente</th>
                                    <th class="px-4 py-3 text-left">Servicio</th>
                                    <th class="px-4 py-3 text-left">Prioridad / Aging</th>
                                    <th class="px-4 py-3 text-left">Hora</th>
                                </tr>
                            </thead>
                            <tbody id="cola-operador-tbody" class="divide-y divide-gray-100 bg-white">
                                @forelse ($turnosCola as $index => $turno)
                                    <tr class="{{ $index === 0 ? 'bg-emerald-50/40' : '' }}">
                                        <td class="px-4 py-3.5 font-semibold text-gray-500">#{{ $index + 1 }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="font-bold text-[#111827]">{{ $turno->codigo_turno }}</span>
                                            <span class="block text-[11px] text-gray-500">
                                                {{ $turno->origen_solicitud === 'walk_in' ? 'Walk-In' : 'Remoto' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="font-medium text-[#111827]">{{ $turno->cliente?->nombre ?? '—' }}</p>
                                            <p class="text-xs text-gray-500">CC {{ $turno->cliente?->cedula ?? '—' }}</p>
                                        </td>
                                        <td class="px-4 py-3.5 text-gray-700">{{ $turno->servicio?->nombre ?? '—' }}</td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $turno->puntaje_prioridad > 10 ? 'bg-[#7C3AED]/10 text-[#7C3AED]' : 'bg-gray-100 text-gray-700' }}">
                                                    {{ $turno->reglaPrioridad?->nombre ?? 'General' }} ({{ $turno->puntaje_prioridad }} pts)
                                                </span>
                                                @if (($turno->reajustes_count ?? 0) > 0)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                                        Aging x{{ $turno->reajustes_count }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-gray-500">
                                            {{ $turno->fecha_solicitud?->format('H:i') ?? '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                            No hay turnos en espera en esta sede actualmente.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
@if ($taquilla)
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Cascada Servicio -> Reglas de Prioridad en el formulario Walk-In
        const catalogoServicios = @json($catalogoServiciosWalkIn);
        const srvSelect = document.getElementById('walkin_servicio_id');
        const reglaSelect = document.getElementById('walkin_regla_id');
        const oldReglaId = @json(old('regla_prioridad_id'));

        if (srvSelect && reglaSelect) {
            const poblarReglasWalkIn = (servicioId, preselectId = null) => {
                reglaSelect.innerHTML = '';
                const srv = catalogoServicios.find((item) => String(item.id) === String(servicioId));

                if (!srv || !srv.reglas.length) {
                    reglaSelect.innerHTML = '<option value="">General (10 pts)</option>';
                    return;
                }

                srv.reglas.forEach((regla, idx) => {
                    const opt = document.createElement('option');
                    opt.value = regla.id;
                    opt.textContent = `${regla.nombre} (${regla.puntaje_calculado} pts)`;
                    if ((preselectId && String(regla.id) === String(preselectId)) || (!preselectId && idx === 0)) {
                        opt.selected = true;
                    }
                    reglaSelect.appendChild(opt);
                });
            };

            srvSelect.addEventListener('change', (e) => poblarReglasWalkIn(e.target.value));
            if (srvSelect.value) {
                poblarReglasWalkIn(srvSelect.value, oldReglaId);
            }
        }

        // 2. AJAX Polling ligero cada 4 segundos para refrescar la cola y contadores
        const urlCola = @json(route('operador.cola.estado'));
        const tbody = document.getElementById('cola-operador-tbody');

        const renderizarFila = (item, idx) => {
            const tr = document.createElement('tr');
            if (idx === 0) tr.className = 'bg-emerald-50/40';

            const tdPos = document.createElement('td');
            tdPos.className = 'px-4 py-3.5 font-semibold text-gray-500';
            tdPos.textContent = `#${item.posicion}`;

            const tdTurno = document.createElement('td');
            tdTurno.className = 'px-4 py-3.5';
            const codeSpan = document.createElement('span');
            codeSpan.className = 'font-bold text-[#111827]';
            codeSpan.textContent = item.codigo_turno;
            const originSpan = document.createElement('span');
            originSpan.className = 'block text-[11px] text-gray-500';
            originSpan.textContent = item.origen_solicitud === 'walk_in' ? 'Walk-In' : 'Remoto';
            tdTurno.appendChild(codeSpan);
            tdTurno.appendChild(originSpan);

            const tdCliente = document.createElement('td');
            tdCliente.className = 'px-4 py-3.5';
            const nomP = document.createElement('p');
            nomP.className = 'font-medium text-[#111827]';
            nomP.textContent = item.cliente_nombre;
            const ccP = document.createElement('p');
            ccP.className = 'text-xs text-gray-500';
            ccP.textContent = `CC ${item.cliente_cedula}`;
            tdCliente.appendChild(nomP);
            tdCliente.appendChild(ccP);

            const tdServicio = document.createElement('td');
            tdServicio.className = 'px-4 py-3.5 text-gray-700';
            tdServicio.textContent = item.servicio_nombre;

            const tdPrioridad = document.createElement('td');
            tdPrioridad.className = 'px-4 py-3.5';
            const wrap = document.createElement('div');
            wrap.className = 'flex flex-wrap items-center gap-1.5';
            const badge = document.createElement('span');
            badge.className = item.puntaje_prioridad > 10
                ? 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED]'
                : 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700';
            badge.textContent = `${item.regla_nombre} (${item.puntaje_prioridad} pts)`;
            wrap.appendChild(badge);

            if (item.reajustes_count > 0) {
                const agingBadge = document.createElement('span');
                agingBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800';
                agingBadge.textContent = `Aging x${item.reajustes_count}`;
                wrap.appendChild(agingBadge);
            }
            tdPrioridad.appendChild(wrap);

            const tdHora = document.createElement('td');
            tdHora.className = 'px-4 py-3.5 text-xs text-gray-500';
            tdHora.textContent = item.hora_solicitud || '—';

            tr.append(tdPos, tdTurno, tdCliente, tdServicio, tdPrioridad, tdHora);
            return tr;
        };

        const refrescarCola = async () => {
            try {
                const res = await fetch(urlCola, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) return;
                const data = await res.json();

                if (!data.tiene_taquilla) {
                    window.location.reload();
                    return;
                }

                const cEspera = document.getElementById('contador-en-espera');
                const cPrior = document.getElementById('contador-prioritarios');
                const cGen = document.getElementById('contador-generales');
                const cFin = document.getElementById('contador-finalizados');

                if (cEspera) cEspera.textContent = String(data.contadores.en_espera);
                if (cPrior) cPrior.textContent = String(data.contadores.prioritarios);
                if (cGen) cGen.textContent = String(data.contadores.generales);
                if (cFin) cFin.textContent = String(data.contadores.finalizados_hoy);

                if (tbody) {
                    tbody.innerHTML = '';
                    if (!data.cola.length) {
                        const emptyTr = document.createElement('tr');
                        const emptyTd = document.createElement('td');
                        emptyTd.colSpan = 6;
                        emptyTd.className = 'px-6 py-8 text-center text-gray-500';
                        emptyTd.textContent = 'No hay turnos en espera en esta sede actualmente.';
                        emptyTr.appendChild(emptyTd);
                        tbody.appendChild(emptyTr);
                    } else {
                        data.cola.forEach((item, idx) => tbody.appendChild(renderizarFila(item, idx)));
                    }
                }
            } catch (err) {
                // Silencioso en caso de interrupción momentánea de red
            }
        };

        setInterval(refrescarCola, 4000);
    });
</script>
@endif
@endpush
