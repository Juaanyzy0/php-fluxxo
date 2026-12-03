@extends('layouts.app')

@section('title', 'Panel Administrador — FLUXXO')

@section('content')
    @php
        $primerServicioId = \App\Models\Servicio::query()
            ->whereHas('dependencia', fn ($q) => $q->where('organizacion_id', $staff->organizacion_id))
            ->orderBy('nombre')
            ->value('id');

        $urlHorarios = $primerServicioId
            ? route('horarios.index', $primerServicioId)
            : route('servicios.index');

        $accesosRapidos = [
            [
                'titulo' => 'Organización y Licencia',
                'desc' => 'Datos corporativos, logotipo y vigencia de licencia.',
                'url' => route('estructura.organizacion.edit'),
                'cta' => 'Editar datos',
            ],
            [
                'titulo' => 'Catálogo de Servicios',
                'desc' => 'Prefijos de turno, duración, holgura y estado.',
                'url' => route('servicios.index'),
                'cta' => 'Ver servicios',
            ],
            [
                'titulo' => 'Horarios de Atención',
                'desc' => 'Franjas semanales, fechas especiales y cupos.',
                'url' => $urlHorarios,
                'cta' => 'Configurar horarios',
            ],
            [
                'titulo' => 'Reglas de Prioridad',
                'desc' => 'Niveles, pesos y criterios de ordenamiento en cola.',
                'url' => route('reglas-prioridad.index'),
                'cta' => 'Gestionar reglas',
            ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Encabezado de Organización --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/10 text-[#7C3AED] mb-2">
                    Panel Administrativo (RBAC: Administrador)
                </span>
                <h1 class="text-2xl font-bold text-[#111827] tracking-tight">
                    {{ $organizacion?->nombre ?? 'Organización FLUXXO' }}
                </h1>
                <p class="text-sm text-gray-600 mt-1">
                    NIT: <span class="font-medium text-[#111827]">{{ $organizacion?->nit ?? '—' }}</span>
                    &middot; Licencia: <span class="font-medium text-[#111827]">{{ $organizacion?->licencia_codigo ?? '—' }}</span>
                    &middot; Vence: <span class="font-medium text-[#111827]">{{ $organizacion?->licencia_vencimiento?->format('d/m/Y') ?? '—' }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#10B981]/10 text-[#10B981] uppercase">
                    Licencia {{ $organizacion?->estado ?? 'activa' }}
                </span>
                <a
                    href="{{ route('estructura.organizacion.edit') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-[#F9FAFB] hover:border-[#7C3AED]/50 hover:text-[#7C3AED] px-3.5 py-2 text-xs font-semibold text-[#111827] transition-colors"
                >
                    Configurar organización &rarr;
                </a>
            </div>
        </div>

        {{-- Tarjetas Métricas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Sedes / Dependencias</p>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $metricas['sedes'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Puntos físicos configurados</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Taquillas / Módulos</p>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $metricas['taquillas'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Puestos de atención registrados</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Servicios Activos</p>
                    <a href="{{ route('servicios.index') }}" class="text-xs font-semibold text-[#7C3AED] hover:text-violet-800 transition-colors">
                        Ver &rarr;
                    </a>
                </div>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $metricas['servicios'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Catálogo con horarios y prefijos</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Personal Staff</p>
                <p class="mt-2 text-3xl font-bold text-[#7C3AED]">{{ $metricas['staff'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Administradores, moderadores y operadores</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Turnos del Día</p>
                <p class="mt-2 text-3xl font-bold text-[#10B981]">{{ $metricas['turnos_hoy'] }}</p>
                <p class="mt-1 text-xs text-gray-500">Solicitados hoy ({{ now()->format('d/m/Y') }})</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Turnos Activos en Cola</p>
                <p class="mt-2 text-3xl font-bold text-[#111827]">{{ $metricas['turnos_activos'] }}</p>
                <p class="mt-1 text-xs text-gray-500">En espera, llamados o en atención</p>
            </div>
        </div>

        {{-- Accesos Directos Secundarios --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Accesos Directos</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Atajos rápidos a los módulos activos (también disponibles desde el menú lateral).
                    </p>
                </div>
                <a
                    href="#rehabilitacion-clientes"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#10B981] hover:text-emerald-700 transition-colors"
                >
                    Ir a Rehabilitación &darr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                @foreach ($accesosRapidos as $acceso)
                    <a
                        href="{{ $acceso['url'] }}"
                        class="group rounded-xl border border-gray-200 hover:border-[#10B981]/60 bg-[#F9FAFB] hover:bg-white p-4 flex flex-col justify-between transition-all shadow-none hover:shadow-sm"
                    >
                        <div>
                            <h3 class="text-sm font-semibold text-[#111827] group-hover:text-[#10B981] transition-colors">
                                {{ $acceso['titulo'] }}
                            </h3>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ $acceso['desc'] }}</p>
                        </div>
                        <span class="mt-3 inline-flex items-center text-xs font-semibold text-[#7C3AED] group-hover:text-violet-800 transition-colors">
                            {{ $acceso['cta'] }} &rarr;
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Rehabilitación de Clientes Penalizados --}}
        @include('dashboards.partials.clientes-penalizados', ['clientesPenalizados' => $clientesPenalizados])
    </div>
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
