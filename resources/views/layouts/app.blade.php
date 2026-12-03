<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Fluxxo — Gestión de Turnos')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/core/tailwind-config.js') }}"></script>
</head>
<body class="min-h-screen bg-[#F9FAFB] text-[#111827] font-sans antialiased flex flex-col">
    @php
        $staffAuth = \Illuminate\Support\Facades\Auth::guard('staff')->user();
        $clienteAuth = \Illuminate\Support\Facades\Auth::guard('cliente')->user();
        if ($staffAuth) {
            $staffAuth->loadMissing('rol');
        }
        $showAdminSidebar = $staffAuth && in_array($staffAuth->rol?->nombre, ['Administrador', 'Moderador'], true);
    @endphp

    @if ($showAdminSidebar)
        @include('layouts.partials.admin-sidebar', ['staffAuth' => $staffAuth])
        <div
            id="admin-shell-content"
            class="flex-1 flex flex-col min-w-0 min-h-screen transition-[padding] duration-200 ease-out motion-reduce:transition-none lg:pl-64"
        >
    @endif

    <header class="bg-white border-b border-gray-200 sticky top-0 z-20">
        <div class="{{ $showAdminSidebar ? 'w-full' : 'max-w-7xl mx-auto' }} px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            @if ($showAdminSidebar)
                <div class="flex items-center gap-2.5 min-w-0">
                    {{-- Botón Drawer Móvil / Tablet --}}
                    <button
                        type="button"
                        id="admin-sidebar-open"
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="Abrir menú de navegación"
                        class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-gray-200 bg-white text-[#111827] hover:bg-gray-100 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981] shrink-0"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                    </button>

                    {{-- Botón Colapsar / Expandir Escritorio --}}
                    <button
                        type="button"
                        data-sidebar-collapse-trigger
                        aria-controls="admin-sidebar"
                        aria-expanded="true"
                        aria-label="Alternar barra lateral"
                        title="Colapsar o expandir barra lateral"
                        class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 bg-[#F9FAFB] text-gray-600 hover:text-[#111827] hover:border-[#7C3AED]/40 hover:bg-[#7C3AED]/5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10B981] shrink-0"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h10.5m-10.5 5.25h16.5"/>
                        </svg>
                    </button>

                    {{-- Logo visible en header móvil/tablet (en escritorio reside en el sidebar) --}}
                    <a href="{{ route('dashboard') }}" class="lg:hidden flex items-center gap-2.5 group shrink-0">
                        <x-logo class="w-8 h-8 sm:w-9 sm:h-9 shrink-0" />
                        <div class="leading-tight">
                            <span class="block text-base sm:text-lg font-bold tracking-wider text-[#111827]">FLUXXO</span>
                            <span class="hidden sm:block text-[11px] font-medium text-gray-500">Gestión de Turnos</span>
                        </div>
                    </a>

                    <div class="hidden lg:flex items-center gap-2 min-w-0">
                        <span class="inline-block w-2 h-2 rounded-full bg-[#10B981] shrink-0" aria-hidden="true"></span>
                        <span class="text-sm font-semibold text-[#111827] truncate">
                            {{ $staffAuth->rol?->nombre === 'Administrador' ? 'Administración FLUXXO' : 'Moderación FLUXXO' }}
                        </span>
                    </div>
                </div>
            @else
                <a href="{{ ($staffAuth || $clienteAuth) ? route('dashboard') : route('cliente.login') }}" class="flex items-center gap-2.5 group shrink-0">
                    <x-logo class="w-8 h-8 sm:w-9 sm:h-9 shrink-0" />
                    <div class="leading-tight">
                        <span class="block text-base sm:text-lg font-bold tracking-wider text-[#111827]">FLUXXO</span>
                        <span class="hidden sm:block text-[11px] font-medium text-gray-500">Gestión de Turnos</span>
                    </div>
                </a>
            @endif

            @if ($staffAuth)
                <div class="flex items-center gap-2.5 sm:gap-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-[#7C3AED]/10 text-[#7C3AED] font-bold text-xs shrink-0">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($staffAuth->nombre, 0, 1)) }}
                        </span>
                        <div class="hidden sm:block leading-tight">
                            <p class="text-sm font-semibold text-[#111827]">{{ $staffAuth->nombre }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-full text-[11px] font-medium bg-[#7C3AED]/10 text-[#7C3AED]">
                                {{ $staffAuth->rol?->nombre ?? 'Personal' }}
                            </span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-lg text-xs sm:text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-200 transition-colors"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            @elseif ($clienteAuth)
                <div class="flex items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        data-open-cliente-tab="perfil"
                        class="inline-flex items-center gap-2 rounded-full bg-[#F9FAFB] hover:bg-gray-100 border border-gray-200 pl-1.5 pr-3 py-1 transition-colors max-w-[175px] sm:max-w-xs"
                        title="Ver Mi Perfil"
                    >
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-[#10B981]/15 text-[#10B981] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/>
                            </svg>
                        </span>
                        <span class="text-xs sm:text-sm font-semibold text-[#111827] truncate">{{ $clienteAuth->nombre }}</span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-200 transition-colors shrink-0"
                        >
                            Salir
                        </button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-2 text-xs font-medium">
                    @if (request()->routeIs('staff.*'))
                        <span class="px-2.5 py-1 rounded-full bg-[#7C3AED]/10 text-[#7C3AED]">Acceso Personal</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-[#10B981]/10 text-[#10B981]">Portal Clientes</span>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 {{ $clienteAuth ? 'pb-24 md:pb-8' : '' }}">
        {{-- Banners de alertas del servidor --}}
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm font-medium text-emerald-900 shadow-sm flex items-start gap-3" role="alert">
                <span class="inline-block w-2.5 h-2.5 mt-1.5 rounded-full bg-[#10B981] shrink-0"></span>
                <div class="flex-1">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm font-medium text-red-900 shadow-sm flex items-start gap-3" role="alert">
                <span class="inline-block w-2.5 h-2.5 mt-1.5 rounded-full bg-[#EF4444] shrink-0"></span>
                <div class="flex-1">{{ session('error') }}</div>
            </div>
        @endif

        @if (session('info'))
            <div class="mb-5 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3.5 text-sm font-medium text-violet-900 shadow-sm flex items-start gap-3" role="status">
                <span class="inline-block w-2.5 h-2.5 mt-1.5 rounded-full bg-[#7C3AED] shrink-0"></span>
                <div class="flex-1">{{ session('info') }}</div>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-900 shadow-sm" role="alert">
                <p class="font-semibold mb-1">Revisa los siguientes campos:</p>
                <ul class="list-disc list-inside space-y-0.5 text-red-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-gray-200 bg-white mt-auto {{ $clienteAuth ? 'hidden md:block' : '' }}">
        <div class="{{ $showAdminSidebar ? 'w-full' : 'max-w-7xl mx-auto' }} px-4 sm:px-6 lg:px-8 py-4 text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} Fluxxo
        </div>
    </footer>

    @if ($showAdminSidebar)
        </div>
    @endif

    {{-- Modal Global Reutilizable (controlado por public/js/core/modal.js) --}}
    <div
        id="fluxxo-global-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="fluxxo-modal-title"
        aria-describedby="fluxxo-modal-message"
    >
        <div
            id="fluxxo-modal-backdrop"
            class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px] opacity-0 transition-opacity duration-200"
        ></div>

        <div
            id="fluxxo-modal-card"
            class="relative z-10 w-full max-w-md rounded-2xl bg-white border border-gray-200 shadow-2xl p-6 transform scale-95 opacity-0 transition-all duration-200"
        >
            <div class="flex items-start gap-4">
                <div
                    id="fluxxo-modal-icon"
                    class="w-11 h-11 rounded-full flex items-center justify-center shrink-0"
                ></div>
                <div class="flex-1 min-w-0">
                    <h3 id="fluxxo-modal-title" class="text-base font-bold text-[#111827] leading-snug"></h3>
                    <p id="fluxxo-modal-message" class="text-sm text-gray-600 mt-1.5 leading-relaxed"></p>
                </div>
            </div>

            <div id="fluxxo-modal-actions" class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button
                    type="button"
                    id="fluxxo-modal-cancel"
                    class="hidden inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    id="fluxxo-modal-ok"
                    class="inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                >
                    Entendido
                </button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/core/modal.js') }}" defer></script>
    <script src="{{ asset('js/core/validation.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
