@extends('layouts.app')

@section('title', 'Servicios — FLUXXO')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">Servicios</h1>

        <a href="{{ route('servicios.create') }}"
           class="rounded-lg bg-[#7C3AED] px-4 py-2 text-sm font-semibold text-white">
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
                    <tr>
                        <td class="px-4 py-3">{{ $servicio->nombre }}</td>
                        <td class="px-4 py-3">{{ $servicio->dependencia->nombre }}</td>
                        <td class="px-4 py-3">{{ $servicio->prefijo_turno }}</td>
                        <td class="px-4 py-3">{{ $servicio->duracion_min }} min</td>
                        <td class="px-4 py-3">{{ $servicio->holgura_min }} min</td>
                        <td class="px-4 py-3">{{ ucfirst($servicio->estado) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('servicios.edit', $servicio) }}"
                                   class="font-semibold text-[#7C3AED]">
                                    Editar
                                </a>
                                <a href="{{ route('horarios.index', $servicio) }}"
                                   class="font-semibold text-[#7C3AED]">
                                   Horarios
                                </a>
                                <form method="POST" action="{{ route('servicios.estado', $servicio) }}">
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
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
