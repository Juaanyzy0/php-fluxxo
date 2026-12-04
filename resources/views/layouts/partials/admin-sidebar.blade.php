@php
    $rolNombre = $staffAuth->rol?->nombre ?? 'Personal';
    $esAdmin = $rolNombre === 'Administrador';

    $primerServicioId = \App\Models\Servicio::query()
        ->whereHas('dependencia', fn ($query) => $query->where('organizacion_id', $staffAuth->organizacion_id))
        ->orderBy('nombre')
        ->value('id');

    $urlHorarios = $primerServicioId
        ? route('horarios.index', $primerServicioId)
        : route('servicios.index');

    $urlRehabilitacion = route('dashboard') . '#rehabilitacion-clientes';

    $navSections = [
        [
            'label' => 'Principal',
            'items' => [
                [
                    'key' => 'dashboard',
                    'label' => $esAdmin ? 'Dashboard' : 'Panel Moderador',
                    'href' => route('dashboard'),
                    'active' => request()->routeIs('dashboard'),
                    'visible' => true,
                    'icon' => 'dashboard',
                ],
                [
                    'key' => 'pantalla',
                    'label' => 'Pantalla Pública',
                    'href' => route('pantalla.publica'),
                    'active' => request()->routeIs('pantalla.*'),
                    'visible' => true,
                    'icon' => 'pantalla',
                ],
            ],
        ],
        [
            'label' => 'Estructura',
            'items' => [
                [
                    'key' => 'organizacion',
                    'label' => 'Organización',
                    'href' => route('estructura.organizacion.edit'),
                    'active' => request()->routeIs('estructura.organizacion.*'),
                    'visible' => $esAdmin,
                    'icon' => 'organizacion',
                ],
                [
                    'key' => 'sedes',
                    'label' => 'Sedes',
                    'href' => route('estructura.dependencias.index'),
                    'active' => request()->routeIs('estructura.dependencias.*'),
                    'visible' => $esAdmin,
                    'icon' => 'sedes',
                ],
                [
                    'key' => 'taquillas',
                    'label' => 'Taquillas',
                    'href' => route('estructura.taquillas.index'),
                    'active' => request()->routeIs('estructura.taquillas.*'),
                    'visible' => $esAdmin,
                    'icon' => 'taquillas',
                ],
                [
                    'key' => 'staff',
                    'label' => 'Personal Staff',
                    'href' => route('estructura.staff.index'),
                    'active' => request()->routeIs('estructura.staff.*'),
                    'visible' => $esAdmin,
                    'icon' => 'staff',
                ],
            ],
        ],
        [
            'label' => 'Operación',
            'items' => [
                [
                    'key' => 'servicios',
                    'label' => 'Servicios',
                    'href' => route('servicios.index'),
                    'active' => request()->routeIs('servicios.*'),
                    'visible' => true,
                    'icon' => 'servicios',
                ],
                [
                    'key' => 'horarios',
                    'label' => 'Horarios',
                    'href' => $urlHorarios,
                    'active' => request()->routeIs('horarios.*'),
                    'visible' => true,
                    'icon' => 'horarios',
                ],
                [
                    'key' => 'reglas',
                    'label' => 'Reglas de Prioridad',
                    'href' => route('reglas-prioridad.index'),
                    'active' => request()->routeIs('reglas-prioridad.*'),
                    'visible' => true,
                    'icon' => 'reglas',
                ],
            ],
        ],
        [
            'label' => 'Supervisión',
            'items' => [
                [
                    'key' => 'rehabilitacion',
                    'label' => 'Rehabilitación',
                    'href' => $urlRehabilitacion,
                    'active' => false,
                    'visible' => true,
                    'icon' => 'rehabilitacion',
                ],
                [
                    'key' => 'auditoria',
                    'label' => 'Auditoría',
                    'href' => route('auditoria.index'),
                    'active' => request()->routeIs('auditoria.*'),
                    'visible' => true,
                    'icon' => 'auditoria',
                ],
            ],
        ],
    ];
@endphp

{{-- Backdrop semitransparente para drawer móvil/tablet --}}
<div
    id="admin-sidebar-backdrop"
    class="fixed inset-0 z-30 bg-gray-900/60 backdrop-blur-[1px] opacity-0 pointer-events-none transition-opacity duration-200 motion-reduce:transition-none lg:hidden"
    aria-hidden="true"
></div>

{{-- Sidebar Izquierdo Desplegable --}}
<aside
    id="admin-sidebar"
    aria-label="Navegación administrativa"
    data-collapsed="false"
    class="fixed inset-y-0 left-0 z-40 flex flex-col w-64 bg-[#111827] text-gray-200 border-r border-gray-800 shadow-2xl lg:shadow-none transform -translate-x-full lg:translate-x-0 transition-[transform,width] duration-200 ease-out motion-reduce:transition-none"
>
    {{-- Encabezado del Sidebar con Logo --}}
    <div data-sidebar-header class="h-16 px-4 border-b border-gray-800 flex items-center justify-between gap-2 shrink-0">
        <a
            href="{{ route('dashboard') }}"
            class="flex items-center gap-2.5 min-w-0 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981]"
            title="FLUXXO — Ir al inicio"
        >
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white p-1 shadow-sm shrink-0">
                <x-logo class="w-7 h-7" />
            </span>
            <div class="leading-tight min-w-0" data-sidebar-label>
                <span class="block text-base sm:text-lg font-bold tracking-wider truncate text-white">FLUXXO</span>
                <span class="block text-[11px] font-medium truncate text-gray-400">
                    {{ $esAdmin ? 'Panel Admin' : 'Supervisión' }}
                </span>
            </div>
        </a>

        <button
            type="button"
            id="admin-sidebar-close"
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981]"
            aria-label="Cerrar menú lateral"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Navegación principal --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Menú principal del administrador">
        @foreach ($navSections as $section)
            @php
                $visibleItems = array_values(array_filter($section['items'], fn (array $item): bool => $item['visible']));
            @endphp

            @if ($visibleItems !== [])
                <div class="space-y-1">
                    <p
                        data-sidebar-label
                        class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-500 select-none"
                    >
                        {{ $section['label'] }}
                    </p>

                    @foreach ($visibleItems as $item)
                        @php
                            $isActive = $item['active'];
                        @endphp

                        <a
                            href="{{ $item['href'] }}"
                            title="{{ $item['label'] }}"
                            data-sidebar-link
                            data-nav-key="{{ $item['key'] }}"
                            @if ($isActive) aria-current="page" @endif
                            class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981] {{ $isActive ? 'bg-[#10B981]/15 text-[#10B981] font-semibold ring-1 ring-[#10B981]/30' : 'text-gray-300 font-medium hover:bg-gray-800/90 hover:text-white' }}"
                        >
                            @if ($isActive)
                                <span
                                    data-sidebar-active-bar
                                    class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#10B981]"
                                    aria-hidden="true"
                                ></span>
                            @endif

                            <span
                                data-sidebar-icon
                                class="inline-flex items-center justify-center w-5 h-5 shrink-0 transition-colors {{ $isActive ? 'text-[#10B981]' : 'text-gray-400 group-hover:text-[#7C3AED]' }}"
                                aria-hidden="true"
                            >
                                @switch($item['icon'])
                                    @case('dashboard')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                                        </svg>
                                        @break

                                    @case('organizacion')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/>
                                        </svg>
                                        @break

                                    @case('sedes')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                                        </svg>
                                        @break

                                    @case('taquillas')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/>
                                        </svg>
                                        @break

                                    @case('staff')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                                        </svg>
                                        @break

                                    @case('pantalla')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125z"/>
                                        </svg>
                                        @break

                                    @case('auditoria')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                        </svg>
                                        @break

                                    @case('servicios')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                                        </svg>
                                        @break

                                    @case('horarios')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        @break

                                    @case('reglas')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/>
                                        </svg>
                                        @break

                                    @case('rehabilitacion')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                        </svg>
                                        @break
                                @endswitch
                            </span>

                            <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Pie del Sidebar: identidad del rol y botón colapsar escritorio --}}
    <div class="border-t border-gray-800 p-3 space-y-2 shrink-0">
        <div
            data-sidebar-user-card
            class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl bg-gray-800/60 border border-gray-800"
        >
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-[#7C3AED]/20 text-[#A78BFA] font-bold text-xs shrink-0 ring-1 ring-[#7C3AED]/40">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($staffAuth->nombre, 0, 1)) }}
            </span>
            <div data-sidebar-label class="min-w-0 leading-tight">
                <p class="text-xs font-semibold text-white truncate">{{ $staffAuth->nombre }}</p>
                <span class="inline-flex items-center text-[11px] font-medium text-[#A78BFA]">
                    {{ $rolNombre }}
                </span>
            </div>
        </div>

        <button
            type="button"
            data-sidebar-collapse-trigger
            aria-expanded="true"
            aria-controls="admin-sidebar"
            title="Colapsar barra lateral"
            class="hidden lg:flex w-full items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-gray-300 hover:text-white bg-gray-800/70 hover:bg-[#7C3AED]/20 border border-gray-700/80 hover:border-[#7C3AED]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981]"
        >
            <svg
                data-collapse-icon
                class="w-4 h-4 shrink-0 transition-transform duration-200 motion-reduce:transition-none"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/>
            </svg>
            <span data-sidebar-label data-collapse-text>Colapsar menú</span>
        </button>
    </div>
</aside>

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
