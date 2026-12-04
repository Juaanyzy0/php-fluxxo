@extends('layouts.app')

@section('title', 'Servicios — FLUXXO')

@section('content')
   <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard') }}"
         class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
         &larr; Volver al inicio
        </a>

        <a href="{{ route('servicios.create') }}" data-servicio-modal="Nuevo servicio"
         class="rounded-lg bg-[#7C3AED] px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
         Nuevo servicio
        </a>
    </div>

    @if (session('servicios_mensaje'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
            {{ session('servicios_mensaje') }}
        </p>
    @endif

    @error('estado')
        <p role="alert" class="mb-4 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Nombre</th>
                    <th scope="col" class="px-4 py-3">Sede</th>
                    <th scope="col" class="px-4 py-3">Prefijo</th>
                    <th scope="col" class="px-4 py-3">Duración</th>
                    <th scope="col" class="px-4 py-3">Holgura</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($servicios as $servicio)
                @php($activo = $servicio->estado === 'activo')
                    <tr>
                        <td class="px-4 py-3">{{ $servicio->nombre }}</td>
                        <td class="px-4 py-3">{{ $servicio->dependencia->nombre }}</td>
                        <td class="px-4 py-3">{{ $servicio->prefijo_turno }}</td>
                        <td class="px-4 py-3">{{ $servicio->duracion_min }} min</td>
                        <td class="px-4 py-3">{{ $servicio->holgura_min }} min</td>
                        <td class="px-4 py-3">
                            <span @class([
                               'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                               'bg-[#10B981]/10 text-emerald-800' => $activo,
                               'bg-gray-100 text-gray-700' => ! $activo,
                            ])>
                               {{ $activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('servicios.edit', $servicio) }}" data-servicio-modal="Editar servicio"
                                   class="font-semibold text-[#7C3AED]">
                                   Editar
                                </a>
                                <a href="{{ route('horarios.index', $servicio) }}"
                                   class="font-semibold text-[#7C3AED]">
                                   Horarios
                                </a>
                                <form method="POST" action="{{ route('servicios.estado', $servicio) }}"
                                      data-servicio-estado data-nombre="{{ $servicio->nombre }}"
                                      data-accion="{{ $activo ? 'Inactivar' : 'Activar' }}">
                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden" name="estado" value="{{ $activo ? 'inactivo' : 'activo' }}">

                                    <button type="submit" @class([
                                       'rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors',
                                       'border-amber-200 text-amber-900 hover:bg-amber-50' => $activo,
                                       'border-emerald-200 text-emerald-800 hover:bg-emerald-50' => ! $activo,
                                    ])>
                                        {{ $activo ? 'Inactivar' : 'Activar' }}
                                    </button>
                                </form>
                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden" name="estado"
                                           value="{{ $servicio->estado === 'activo' ? 'inactivo' : 'activo' }}">

                                    <button type="submit" class="font-semibold text-gray-700">
                                        {{ $servicio->estado === 'activo' ? 'Inactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                            No hay servicios registrados para esta organización.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <dialog id="servicio-modal" aria-labelledby="servicio-modal-titulo"
            class="m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-xl overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-gray-900/55">
        <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-5 py-4 sm:px-6">
        <h2 id="servicio-modal-titulo" class="text-xl font-bold"></h2>

            <button type="button" data-servicio-cerrar aria-label="Cerrar formulario"
                    class="grid h-9 w-9 place-items-center rounded-lg text-xl text-gray-600 hover:bg-gray-100 disabled:opacity-60">
                &times;
            </button>
         </div>

        <div class="p-5 sm:p-6">
            <p data-servicio-error role="alert" tabindex="-1" hidden
               class="mb-4 whitespace-pre-line rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"></p>
            <div data-servicio-contenido></div>
        </div>
    </dialog>
@endsection
<<<<<<< HEAD
@push('scripts')
    <script src="{{ asset('js/modules/servicios.js') }}" defer></script>
@endpush
=======

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
>>>>>>> 9b3a9ab1c57343d3231c05c71d05a5ab49af46e9
