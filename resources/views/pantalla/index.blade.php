<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pantalla Pública de Turnos — {{ $organizacion?->nombre ?? 'FLUXXO' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/core/tailwind-config.js') }}"></script>
</head>
<body class="min-h-screen bg-[#111827] text-[#F9FAFB] font-sans antialiased flex flex-col">
    @php
        $staffAuth = \Illuminate\Support\Facades\Auth::guard('staff')->user();
        $clienteAuth = \Illuminate\Support\Facades\Auth::guard('cliente')->user();
        $pollUrl = route('pantalla.estado', $sedeSeleccionada ? ['sede_id' => $sedeSeleccionada->id] : []);
    @endphp

    <div
        id="pantalla-publica-root"
        data-poll-url="{{ $pollUrl }}"
        data-interval-ms="5000"
        class="flex-1 flex flex-col min-h-screen"
    >
        {{-- Encabezado Institucional Oscuro --}}
        <header class="border-b border-gray-800 bg-gray-950/70 backdrop-blur">
            <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-10 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-white p-1.5 shadow-md shrink-0">
                        <x-logo class="w-8 h-8" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg sm:text-xl font-extrabold tracking-wider text-white">FLUXXO</span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#10B981]/15 text-[#10B981] ring-1 ring-[#10B981]/30">
                                <span id="pantalla-pulso" class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                                EN VIVO &middot; 5s
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-400 truncate mt-0.5">
                            {{ $organizacion?->nombre ?? 'Sistema Inteligente de Gestión de Colas' }}
                            &mdash;
                            <span id="pantalla-sede-actual" class="font-semibold text-gray-200">
                                {{ $sedeSeleccionada?->nombre ?? 'Todas las sedes' }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between lg:justify-end gap-3 sm:gap-5">
                    {{-- Selector de Sede --}}
                    <form id="form-filtro-sede-pantalla" method="GET" action="{{ route('pantalla.publica') }}" class="flex items-center gap-2">
                        <label for="sede_id_pantalla" class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                            Sede:
                        </label>
                        <select
                            id="sede_id_pantalla"
                            name="sede_id"
                            class="rounded-xl border border-gray-700 bg-gray-900 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/30"
                        >
                            <option value="">Todas las sedes</option>
                            @foreach ($sedes as $sede)
                                <option value="{{ $sede->id }}" @selected($sedeSeleccionada && $sedeSeleccionada->id === $sede->id)>
                                    {{ $sede->nombre }} ({{ $sede->codigo }})
                                </option>
                            @endforeach
                        </select>
                    </form>

                    {{-- Reloj en Vivo --}}
                    <div class="text-right leading-tight">
                        <p id="pantalla-reloj" class="text-xl sm:text-2xl font-mono font-extrabold text-white tracking-tight">
                            {{ now()->format('h:i:s A') }}
                        </p>
                        <p id="pantalla-fecha" class="text-[11px] sm:text-xs text-gray-400 capitalize">
                            {{ now()->translatedFormat('l, d \d\e F \d\e Y') }}
                        </p>
                    </div>

                    @if ($staffAuth || $clienteAuth)
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-700 bg-gray-800/80 hover:bg-gray-800 px-3.5 py-2 text-xs font-semibold text-gray-200 hover:text-white transition-colors"
                        >
                            &larr; Panel
                        </a>
                    @else
                        <a
                            href="{{ route('cliente.login') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-[#10B981]/40 bg-[#10B981]/10 hover:bg-[#10B981]/20 px-3.5 py-2 text-xs font-semibold text-[#10B981] transition-colors"
                        >
                            Solicitar Turno &rarr;
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Contenido Principal de Pantalla --}}
        <main class="flex-1 w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-10 py-6 lg:py-8 flex flex-col gap-6">
            {{-- Indicadores Rápidos --}}
            <div class="grid grid-cols-3 gap-3 sm:gap-4">
                <div class="rounded-2xl border border-[#7C3AED]/40 bg-[#7C3AED]/10 px-4 py-3.5 sm:px-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-violet-300">Llamando Ahora</p>
                        <p class="text-xs text-gray-400 hidden sm:block mt-0.5">Acércate al módulo indicado</p>
                    </div>
                    <span id="contador-pantalla-llamados" class="text-2xl sm:text-4xl font-extrabold text-white">
                        {{ $resumen['llamados'] }}
                    </span>
                </div>

                <div class="rounded-2xl border border-[#10B981]/40 bg-[#10B981]/10 px-4 py-3.5 sm:px-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-emerald-300">En Atención</p>
                        <p class="text-xs text-gray-400 hidden sm:block mt-0.5">Siendo atendidos en taquilla</p>
                    </div>
                    <span id="contador-pantalla-atencion" class="text-2xl sm:text-4xl font-extrabold text-[#10B981]">
                        {{ $resumen['en_atencion'] }}
                    </span>
                </div>

                <div class="rounded-2xl border border-gray-800 bg-gray-900/80 px-4 py-3.5 sm:px-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">En Sala de Espera</p>
                        <p class="text-xs text-gray-500 hidden sm:block mt-0.5">Ordenados por prioridad</p>
                    </div>
                    <span id="contador-pantalla-espera" class="text-2xl sm:text-4xl font-extrabold text-gray-100">
                        {{ $resumen['en_espera'] }}
                    </span>
                </div>
            </div>

            {{-- Grilla Principal: Llamados / En Atención (Izquierda 7 cols) + Próximos en Espera (Derecha 5 cols) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 flex-1">
                {{-- Panel Izquierdo Protagonista: Turnos Llamados y En Atención --}}
                <section class="lg:col-span-7 rounded-3xl border border-gray-800 bg-gray-900/70 p-5 sm:p-6 flex flex-col">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-800">
                        <div>
                            <h1 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">
                                Turnos en Taquilla
                            </h1>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Revisa tu código de turno y dirígete a la taquilla asignada.
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#7C3AED]/20 text-violet-300 border border-[#7C3AED]/40">
                            Llamados y Atención
                        </span>
                    </div>

                    <div id="pantalla-activos-grid" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 flex-1 content-start">
                        @forelse ($turnosActivos as $turno)
                            @php
                                $esLlamado = $turno->estado === 'llamado';
                            @endphp
                            <article
                                data-turno-card="{{ $turno->id }}"
                                class="rounded-2xl border p-5 flex flex-col justify-between gap-4 transition-all {{ $esLlamado ? 'border-[#7C3AED] bg-[#7C3AED]/15 shadow-lg shadow-[#7C3AED]/10' : 'border-[#10B981]/50 bg-[#10B981]/10' }}"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $esLlamado ? 'bg-[#7C3AED] text-white' : 'bg-[#10B981] text-gray-950' }}">
                                            {{ $esLlamado ? 'LLAMADO' : 'EN ATENCIÓN' }}
                                        </span>
                                        <p class="mt-3 text-4xl sm:text-5xl font-black tracking-tight text-white">
                                            {{ $turno->codigo_turno }}
                                        </p>
                                    </div>

                                    <div class="text-right rounded-xl bg-gray-950/70 border border-gray-800 px-3.5 py-2.5 shrink-0">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Taquilla</p>
                                        <p class="text-lg sm:text-xl font-extrabold text-[#10B981] mt-0.5">
                                            {{ $turno->taquilla?->nombre ?? 'Módulo' }}
                                        </p>
                                        <p class="text-xs font-mono font-semibold text-gray-300">
                                            {{ $turno->taquilla?->codigo ?? '—' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-100 truncate">{{ $turno->servicio?->nombre ?? 'Servicio' }}</p>
                                        <p class="text-gray-400 truncate">{{ $turno->servicio?->dependencia?->nombre ?? 'Sede' }}</p>
                                    </div>
                                    @if ($turno->puntaje_prioridad > 10)
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-violet-400/20 text-violet-200 border border-violet-400/30">
                                            {{ $turno->reglaPrioridad?->nombre ?? 'Preferencial' }}
                                        </span>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 rounded-2xl border border-dashed border-gray-800 bg-gray-950/40 px-6 py-16 text-center">
                                <p class="text-base font-bold text-gray-300">No hay turnos siendo llamados en este instante</p>
                                <p class="text-xs text-gray-500 mt-1">Permanece atento a la pantalla; el próximo llamado aparecerá aquí automáticamente.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Panel Derecho: Próximos Turnos en Espera --}}
                <section class="lg:col-span-5 rounded-3xl border border-gray-800 bg-gray-900/70 p-5 sm:p-6 flex flex-col">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-800">
                        <div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">
                                Próximos en Espera
                            </h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Cola unificada ordenada por prioridad y llegada.
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#10B981]/15 text-[#10B981] border border-[#10B981]/30">
                            En Fila
                        </span>
                    </div>

                    <div class="mt-4 overflow-x-auto flex-1">
                        <table class="min-w-full divide-y divide-gray-800 text-sm">
                            <thead class="text-[11px] font-bold uppercase tracking-wider text-gray-400">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">#</th>
                                    <th class="px-3 py-2.5 text-left">Turno</th>
                                    <th class="px-3 py-2.5 text-left">Servicio / Sede</th>
                                    <th class="px-3 py-2.5 text-right">Tipo de atención</th>
                                </tr>
                            </thead>
                            <tbody id="pantalla-espera-tbody" class="divide-y divide-gray-800/80">
                                @forelse ($turnosEnEspera as $index => $turnoEspera)
                                    <tr class="{{ $index === 0 ? 'bg-[#10B981]/10' : '' }}">
                                        <td class="px-3 py-3.5 font-bold text-gray-400">{{ $index + 1 }}</td>
                                        <td class="px-3 py-3.5 font-extrabold text-lg text-white whitespace-nowrap">
                                            {{ $turnoEspera->codigo_turno }}
                                        </td>
                                        <td class="px-3 py-3.5">
                                            <p class="font-semibold text-gray-200">{{ $turnoEspera->servicio?->nombre ?? 'Servicio' }}</p>
                                            <p class="text-xs text-gray-400">{{ $turnoEspera->servicio?->dependencia?->nombre ?? 'Sede' }}</p>
                                        </td>
                                        <td class="px-3 py-3.5 text-right whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $turnoEspera->puntaje_prioridad > 10 ? 'bg-[#7C3AED]/20 text-violet-300 border border-[#7C3AED]/40' : 'bg-gray-800 text-gray-300' }}">
                                                {{ $turnoEspera->reglaPrioridad?->nombre ?? 'General' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">
                                            No hay turnos en espera en este momento.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>

        <footer class="border-t border-gray-800 bg-gray-950/60 py-3 px-4 sm:px-6 lg:px-10 text-xs text-gray-500 flex flex-wrap items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} FLUXXO &mdash; Sistema Inteligente de Gestión de Turnos</span>
            <span>Actualización automática cada 5 segundos &middot; Zona horaria {{ config('app.timezone') }}</span>
        </footer>
    </div>

    <script src="{{ asset('js/modules/pantalla-publica.js') }}" defer></script>
</body>
</html>
