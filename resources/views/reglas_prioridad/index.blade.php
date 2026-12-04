@extends('layouts.app')

@section('title', 'Reglas de Prioridad — FLUXXO')

@section('content')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard') }}"
           class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            &larr; Volver al inicio
        </a>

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
                              data-editar-regla aria-haspopup="dialog"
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
<dialog id="modal-editar-regla" aria-labelledby="titulo-editar-regla"
        class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-gray-900/55">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-5 py-4 sm:px-6">
        <h2 id="titulo-editar-regla" class="text-xl font-bold">
            Editar regla de prioridad
        </h2>

        <button type="button" data-cerrar-regla aria-label="Cerrar edición"
                class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-xl text-gray-600 hover:bg-gray-100 disabled:opacity-60">
            &times;
        </button>
    </div>

    <div class="p-5 sm:p-6">
        <p data-error-regla role="alert" tabindex="-1" hidden
           class="mb-4 whitespace-pre-line rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"></p>
        <div data-contenido-regla></div>
    </div>
</dialog>

@endsection

<<<<<<< HEAD
@push('scripts')
    <script src="{{ asset('js/modules/reglas-prioridad.js') }}" defer></script>
@endpush
=======
@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
>>>>>>> 9b3a9ab1c57343d3231c05c71d05a5ab49af46e9
