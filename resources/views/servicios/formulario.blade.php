@extends('layouts.app')

@section('title', $servicio->exists ? 'Editar servicio — FLUXXO' : 'Nuevo servicio — FLUXXO')

@section('content')
    <div class="max-w-xl rounded-xl border border-gray-200 bg-white p-6">
        <h1 class="mb-5 text-2xl font-bold text-gray-900">
            {{ $servicio->exists ? 'Editar servicio' : 'Nuevo servicio' }}
        </h1>

        <form method="POST" data-servicio-formulario
              action="{{ $servicio->exists
                  ? route('servicios.update', $servicio)
                  : route('servicios.store') }}"
              data-validate="true"
              novalidate
              class="space-y-4">
            @csrf

            @if ($servicio->exists)
                @method('PUT')
            @endif

            <div data-field-group>
                <label for="dependencia_id" class="block text-sm font-semibold">Sede</label>
                <select id="dependencia_id" name="dependencia_id" required
                        data-error-required="Selecciona una sede"
                        class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                    <option value="">Selecciona una sede</option>
                    @foreach ($sedes as $sede)
                        <option value="{{ $sede->id }}"
                            @selected((string) old('dependencia_id', $servicio->dependencia_id) === (string) $sede->id)>
                            {{ $sede->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('dependencia_id')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div data-field-group>
                <label for="nombre" class="block text-sm font-semibold">Nombre del servicio</label>
                <input id="nombre" name="nombre" type="text" required maxlength="150"
                       data-error-required="El nombre del servicio es obligatorio"
                       value="{{ old('nombre', $servicio->nombre) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                @error('nombre')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div data-field-group>
                <label for="prefijo_turno" class="block text-sm font-semibold">Prefijo de turno</label>
                <input id="prefijo_turno" name="prefijo_turno" type="text" required maxlength="10"
                       data-error-required="El prefijo de turno es obligatorio"
                       value="{{ old('prefijo_turno', $servicio->prefijo_turno) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                @error('prefijo_turno')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div data-field-group>
                <label for="duracion_min" class="block text-sm font-semibold">Duración en minutos</label>
                <input id="duracion_min" name="duracion_min" type="number" required min="1"
                       data-error-required="Indica la duración en minutos"
                       value="{{ old('duracion_min', $servicio->duracion_min) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                @error('duracion_min')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div data-field-group>
                <label for="holgura_min" class="block text-sm font-semibold">Holgura en minutos</label>
                <input id="holgura_min" name="holgura_min" type="number" required min="0"
                       data-error-required="Indica la holgura en minutos"
                       value="{{ old('holgura_min', $servicio->holgura_min) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                @error('holgura_min')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
@if ($servicio->exists)
    @php
        $reglasMarcadas = array_map('strval', (array) old(
            'reglas_prioridad',
            old('actualizar_reglas') ? [] : $reglasAsignadas
        ));
    @endphp

    <fieldset class="space-y-2 rounded-lg border border-gray-200 p-4">
        <legend class="px-1 text-sm font-semibold">Tipos de atención habilitados</legend>

        <input type="hidden" name="actualizar_reglas" value="1">

        @forelse ($reglasPrioridad as $regla)
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox"
                       name="reglas_prioridad[]"
                       value="{{ $regla->id }}"
                       @checked(in_array((string) $regla->id, $reglasMarcadas, true))>

                <span>
                    {{ $regla->nombre }} · Nivel {{ $regla->nivel }} · Peso {{ $regla->peso_prioridad }}
                    @if ($regla->estado === 'inactiva')
                        <span class="text-gray-500">(Inactiva)</span>
                    @endif
                </span>
            </label>
        @empty
            <p class="text-sm text-gray-600">
                Todavía no hay reglas de prioridad para esta organización.
            </p>
        @endforelse

        @error('reglas_prioridad')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        @foreach ($errors->get('reglas_prioridad.*') as $mensajes)
            @foreach ($mensajes as $mensaje)
                <p role="alert" class="text-sm text-red-700">{{ $mensaje }}</p>
            @endforeach
        @endforeach
    </fieldset>
@endif
            <div class="flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-[#7C3AED] px-4 py-2 font-semibold text-white">
                    {{ $servicio->exists ? 'Guardar cambios' : 'Crear servicio' }}
                </button>
                <a href="{{ route('servicios.index') }}" data-servicio-cerrar
                 class="text-sm font-semibold text-gray-700">
                 Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection

@pushOnce('scripts', 'staff-admin-js')
    <script src="{{ asset('js/modules/staff-admin.js') }}" defer></script>
@endPushOnce
