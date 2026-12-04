@extends('layouts.app')

@section('title', 'Horarios de atención — FLUXXO')

@section('content')
    <a href="{{ route('servicios.index') }}" class="text-sm font-semibold text-[#7C3AED]">
        &larr; Volver a Servicios
    </a>

    <div class="my-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Horarios de atención</h1>
            <p class="text-gray-600">{{ $servicio->nombre }} · {{ $servicio->dependencia->nombre }}</p>
        </div>

        <a href="{{ route('horarios.create', $servicio) }}"
           class="rounded-lg bg-[#7C3AED] px-4 py-2 font-semibold text-white">
            Nuevo horario
        </a>
    </div>

    @if (session('horarios_mensaje'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800">
            {{ session('horarios_mensaje') }}
        </p>
    @endif

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="p-3">Tipo</th>
                    <th scope="col" class="p-3">Día o fecha</th>
                    <th scope="col" class="p-3">Inicio</th>
                    <th scope="col" class="p-3">Fin</th>
                    <th scope="col" class="p-3">Cupos</th>
                    <th scope="col" class="p-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($horarios as $horario)
                    <tr>
                        <td class="p-3">{{ $horario->es_especial ? 'Especial' : 'Semanal' }}</td>
                        <td class="p-3">
                            {{ $horario->es_especial ? $horario->fecha_especifica?->format('d/m/Y') : $horario->dia_semana }}
                        </td>
                        <td class="p-3">{{ substr($horario->hora_inicio, 0, 5) }}</td>
                        <td class="p-3">{{ substr($horario->hora_fin, 0, 5) }}</td>
                        <td class="p-3">{{ $horario->cupos_por_franja }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('horarios.edit', [$servicio, $horario]) }}"
                                   data-editar-horario aria-haspopup="dialog"
                                   class="font-semibold text-[#7C3AED]">Editar</a>

                                <form method="POST"
                                      action="{{ route('horarios.destroy', [$servicio, $horario]) }}"
                                      class="form-confirmar-eliminacion"
                                      data-confirm-title="Eliminar horario"
                                      data-confirm-message="¿Deseas eliminar esta franja de atención? Esta acción no se puede deshacer.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-red-700 hover:text-red-800 transition-colors">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            Este servicio todavía no tiene horarios.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <dialog id="modal-editar-horario" aria-labelledby="titulo-editar-horario"
            class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-gray-900/55">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-gray-200 bg-white px-5 py-4 sm:px-6">
            <div>
                <h2 id="titulo-editar-horario" class="text-xl font-bold">Editar horario</h2>
                <p class="text-sm text-gray-600">{{ $servicio->nombre }}</p>
            </div>

        <button type="button" data-cerrar-horario aria-label="Cerrar edición"
                class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-xl text-gray-600 hover:bg-gray-100 disabled:opacity-60">
            &times;
        </button>
    </div>

        <div class="p-5 sm:p-6">
           <p data-error-horario role="alert" tabindex="-1" hidden
              class="mb-4 whitespace-pre-line rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"></p>
           <div data-contenido-horario></div>
        </div>
    </dialog>
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
