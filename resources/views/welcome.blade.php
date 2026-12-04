@extends('layouts.app')

@section('title', 'FLUXXO — Sistema Inteligente de Gestión de Turnos')

@section('content')
    <div class="max-w-2xl mx-auto py-12 text-center space-y-6">
        <x-logo class="w-16 h-16 mx-auto" />
        <h1 class="text-3xl font-extrabold text-[#111827] tracking-tight">Bienvenido a FLUXXO</h1>
        <p class="text-sm sm:text-base text-gray-600">
            Plataforma inteligente para reserva remota, gestión de colas con prioridad dinámica y atención en sede.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a
                href="{{ route('cliente.login') }}"
                class="inline-flex items-center justify-center rounded-xl bg-[#10B981] hover:bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition-colors"
            >
                Portal Ciudadanos
            </a>
            <a
                href="{{ route('staff.login') }}"
                class="inline-flex items-center justify-center rounded-xl bg-[#7C3AED] hover:bg-violet-700 px-6 py-3 text-sm font-bold text-white shadow-sm transition-colors"
            >
                Acceso Staff
            </a>
            <a
                href="{{ route('pantalla.publica') }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-6 py-3 text-sm font-semibold text-[#111827] transition-colors"
            >
                Pantalla Pública
            </a>
        </div>
    </div>
@endsection
