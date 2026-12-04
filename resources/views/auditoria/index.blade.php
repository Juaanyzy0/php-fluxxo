@extends('layouts.app')

@section('title', 'Auditoría y Trazabilidad — FLUXXO')

@section('content')
    <div class="space-y-6">
        {{-- Encabezado --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Control y Trazabilidad ({{ $staff->rol?->nombre ?? 'Staff' }})
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">Centro de Auditoría y Notificaciones</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    Consulta la bitácora histórica de operaciones y el registro de avisos enviados en <span class="font-semibold text-[#111827]">{{ $organizacion?->nombre ?? 'tu organización' }}</span>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('pantalla.publica') }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#10B981]/40 bg-emerald-50 hover:bg-emerald-100 px-4 py-2.5 text-xs sm:text-sm font-semibold text-emerald-800 transition-colors"
                >
                    Ver Pantalla Pública &nearr;
                </a>
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 transition-colors"
                >
                    &larr; Volver al Panel
                </a>
            </div>
        </div>

        {{-- Métricas Resumen --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Eventos Históricos</p>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $metricas['total_historicos'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Total registrados en bitácora</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Eventos de Hoy</p>
                <p class="mt-2 text-3xl font-bold text-[#10B981]">{{ $metricas['historicos_hoy'] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ now()->format('d/m/Y') }}</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Avisos Enviados</p>
                <p class="mt-2 text-3xl font-bold text-[#7C3AED]">{{ $metricas['total_notificaciones'] }}</p>
                <p class="mt-1 text-xs text-gray-500">SMS, correo y WhatsApp</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Reajustes Anti-Inanición</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ $metricas['reajustes_cola'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Compensaciones +35 pts (Aging)</p>
            </div>
        </div>

        {{-- Selector de Sección (Registros Históricos vs Notificaciones) --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 pt-4 border-b border-gray-200 flex flex-wrap items-center gap-2 bg-[#F9FAFB]">
                <a
                    href="{{ route('auditoria.index', ['seccion' => 'historicos']) }}"
                    class="px-4 py-2.5 rounded-t-xl text-sm font-semibold border-b-2 transition-colors {{ $seccion === 'historicos' ? 'bg-white text-[#10B981] border-[#10B981]' : 'text-gray-600 hover:text-[#111827] border-transparent' }}"
                >
                    Bitácora de Operaciones ({{ $metricas['total_historicos'] }})
                </a>
                <a
                    href="{{ route('auditoria.index', ['seccion' => 'notificaciones']) }}"
                    class="px-4 py-2.5 rounded-t-xl text-sm font-semibold border-b-2 transition-colors {{ $seccion === 'notificaciones' ? 'bg-white text-[#7C3AED] border-[#7C3AED]' : 'text-gray-600 hover:text-[#111827] border-transparent' }}"
                >
                    Registro de Notificaciones ({{ $metricas['total_notificaciones'] }})
                </a>
            </div>

            {{-- Barra de Filtros --}}
            <div class="p-5 border-b border-gray-200 bg-white">
                <form method="GET" action="{{ route('auditoria.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <input type="hidden" name="seccion" value="{{ $seccion }}">

                    <div class="lg:col-span-2">
                        <label for="filtro_q" class="block text-xs font-semibold text-gray-600 mb-1">Buscar</label>
                        <input
                            type="text"
                            id="filtro_q"
                            name="q"
                            value="{{ $busqueda }}"
                            placeholder="{{ $seccion === 'historicos' ? 'Turno, acción, personal o detalle...' : 'Turno, cliente o texto del mensaje...' }}"
                            class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                        >
                    </div>

                    @if ($seccion === 'historicos')
                        <div>
                            <label for="filtro_accion" class="block text-xs font-semibold text-gray-600 mb-1">Tipo de evento</label>
                            <select
                                id="filtro_accion"
                                name="accion"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                            >
                                <option value="">Todas las acciones</option>
                                @foreach ($accionesDisponibles as $acc)
                                    <option value="{{ $acc }}" @selected($filtroAccion === $acc)>
                                        {{ str_replace('_', ' ', $acc) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="filtro_canal" class="block text-xs font-semibold text-gray-600 mb-1">Canal</label>
                            <select
                                id="filtro_canal"
                                name="canal"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
                            >
                                <option value="">Todos los canales</option>
                                @foreach ($canalesPermitidos as $canal)
                                    <option value="{{ $canal }}" @selected($filtroCanal === $canal)>
                                        {{ strtoupper($canal) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="filtro_desde" class="block text-xs font-semibold text-gray-600 mb-1">Desde</label>
                        <input
                            type="date"
                            id="filtro_desde"
                            name="desde"
                            value="{{ $fechaDesde }}"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                        >
                    </div>

                    <div>
                        <label for="filtro_hasta" class="block text-xs font-semibold text-gray-600 mb-1">Hasta</label>
                        <input
                            type="date"
                            id="filtro_hasta"
                            name="hasta"
                            value="{{ $fechaHasta }}"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-4 py-2 text-sm font-semibold text-white transition-colors"
                        >
                            Filtrar
                        </button>
                        @if ($busqueda !== '' || $filtroAccion !== '' || $filtroCanal !== '' || $filtroTipo !== '' || $fechaDesde !== '' || $fechaHasta !== '')
                            <a
                                href="{{ route('auditoria.index', ['seccion' => $seccion]) }}"
                                class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-3 py-2 text-sm font-semibold text-gray-700 transition-colors"
                            >
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Listado según sección activa --}}
            @if ($seccion === 'historicos' && $registrosHistoricos)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3.5 text-left">Fecha y Hora</th>
                                <th class="px-6 py-3.5 text-left">Evento</th>
                                <th class="px-6 py-3.5 text-left">Turno</th>
                                <th class="px-6 py-3.5 text-left">Personal Responsable</th>
                                <th class="px-6 py-3.5 text-left">Detalle</th>
                                <th class="px-6 py-3.5 text-left">Resultado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($registrosHistoricos as $item)
                                <tr class="hover:bg-[#F9FAFB] transition-colors">
                                    <td class="px-6 py-3.5 whitespace-nowrap text-xs text-gray-600">
                                        <span class="font-semibold text-[#111827] block">{{ $item->fecha?->format('d/m/Y') ?? '—' }}</span>
                                        <span>{{ $item->fecha?->format('h:i:s A') ?? '' }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-[#7C3AED]/10 text-[#7C3AED]">
                                            {{ str_replace('_', ' ', strtoupper($item->accion)) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        @if ($item->turno)
                                            <span class="font-bold text-[#111827]">{{ $item->turno->codigo_turno }}</span>
                                            <span class="block text-xs text-gray-500">{{ $item->turno->servicio?->dependencia?->nombre ?? '' }}</span>
                                        @else
                                            <span class="text-xs text-gray-400">Administrativo</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        @if ($item->usuarioStaff)
                                            <span class="font-medium text-[#111827]">{{ $item->usuarioStaff->nombre }}</span>
                                            <span class="block text-xs text-gray-500">{{ $item->usuarioStaff->rol?->nombre ?? 'Staff' }}</span>
                                        @else
                                            <span class="text-xs text-gray-500">Portal Ciudadano</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-gray-700 max-w-md">
                                        {{ $item->descripcion ?? '—' }}
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize bg-[#10B981]/10 text-[#10B981]">
                                            {{ str_replace('_', ' ', $item->resultado ?? 'registrado') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                        No se encontraron registros históricos con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($registrosHistoricos->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 bg-[#F9FAFB]">
                        {{ $registrosHistoricos->links() }}
                    </div>
                @endif
            @elseif ($notificaciones)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3.5 text-left">Fecha de Envío</th>
                                <th class="px-6 py-3.5 text-left">Turno y Ciudadano</th>
                                <th class="px-6 py-3.5 text-left">Tipo de Aviso</th>
                                <th class="px-6 py-3.5 text-left">Canal</th>
                                <th class="px-6 py-3.5 text-left">Mensaje</th>
                                <th class="px-6 py-3.5 text-left">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($notificaciones as $notif)
                                <tr class="hover:bg-[#F9FAFB] transition-colors">
                                    <td class="px-6 py-3.5 whitespace-nowrap text-xs text-gray-600">
                                        <span class="font-semibold text-[#111827] block">{{ $notif->fecha_envio?->format('d/m/Y') ?? '—' }}</span>
                                        <span>{{ $notif->fecha_envio?->format('h:i:s A') ?? '' }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="font-bold text-[#111827]">{{ $notif->turno?->codigo_turno ?? '—' }}</span>
                                        <span class="block text-xs text-gray-500">{{ $notif->turno?->cliente?->nombre ?? '—' }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $notif->tipo === 'reajuste_cola' ? 'bg-amber-100 text-amber-800' : 'bg-[#7C3AED]/10 text-[#7C3AED]' }}">
                                            {{ str_replace('_', ' ', $notif->tipo) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-bold uppercase bg-gray-100 text-gray-700">
                                            {{ $notif->canal }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 text-gray-700 max-w-lg">
                                        {{ $notif->mensaje }}
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize {{ $notif->estado_envio === 'enviado' ? 'bg-[#10B981]/10 text-[#10B981]' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $notif->estado_envio }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                        No se encontraron notificaciones con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($notificaciones->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200 bg-[#F9FAFB]">
                        {{ $notificaciones->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
