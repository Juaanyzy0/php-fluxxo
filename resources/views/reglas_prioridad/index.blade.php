@extends('layouts.app')

@section('title', 'Reglas de Prioridad — FLUXXO')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">Reglas de Prioridad</h1>

        <a href="{{ route('reglas-prioridad.create') }}"
           class="rounded-lg bg-[#7C3AED] px-4 py-2 text-sm font-semibold text-white">
            Nueva regla
        </a>
    </div>

    @if (session('reglas_mensaje'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800">
            {{ session('reglas_mensaje') }}
        </p>
    @endif

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="p-3">Nombre</th>
                    <th scope="col" class="p-3">Nivel</th>
                    <th scope="col" class="p-3">Peso</th>
                    <th scope="col" class="p-3">Criterio</th>
                    <th scope="col" class="p-3">Estado</th>
                    <th scope="col" class="p-3">Acciones</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">
                @forelse ($reglas as $regla)
                    <tr>
                        <td class="p-3">{{ $regla->nombre }}</td>
                        <td class="p-3">{{ $regla->nivel }}</td>
                        <td class="p-3">{{ $regla->peso_prioridad }}</td>
                        <td class="p-3">{{ $regla->criterio }}</td>
                        <td class="p-3">{{ ucfirst($regla->estado) }}</td>
                        <td class="p-3">
                            <a href="{{ route('reglas-prioridad.edit', $regla) }}"
                               class="font-semibold text-[#7C3AED]">
                                Editar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            Esta organización aún no tiene reglas de prioridad.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
