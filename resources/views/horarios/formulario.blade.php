@extends('layouts.app')

@section('title', $horario->exists ? 'Editar horario — FLUXXO' : 'Nuevo horario — FLUXXO')

@section('content')
    <div class="max-w-xl rounded-xl border border-gray-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-gray-900">
            {{ $horario->exists ? 'Editar horario' : 'Nuevo horario' }}
        </h1>
        <p class="mb-5 text-gray-600">{{ $servicio->nombre }}</p>

        @if ($errors->any())
            <ul role="alert" class="mb-4 list-disc rounded-lg bg-red-50 p-3 pl-8 text-sm text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" data-formulario-horario
              action="{{ $horario->exists
                  ? route('horarios.update', [$servicio, $horario])
                  : route('horarios.store', $servicio) }}"
              data-validate="true"
              novalidate
              class="space-y-4">
            @csrf
            @if ($horario->exists)
                @method('PUT')
            @endif

            @php($tipo = (string) old('es_especial', (int) $horario->es_especial))

            <div data-field-group>
                <label for="es_especial" class="block font-semibold">Tipo de horario</label>
                <select id="es_especial" name="es_especial"
                        aria-describedby="ayuda-tipo"
                        class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                    <option value="0" @selected($tipo === '0')>Semanal</option>
                    <option value="1" @selected($tipo === '1')>Fecha especial</option>
                </select>
                <p id="ayuda-tipo" class="mt-1 text-sm text-gray-600">
                    Para «Semanal», elige el día. Para «Fecha especial», elige la fecha.
                </p>
            </div>

            <div data-field-group>
                <label for="dia_semana" class="block font-semibold">Día de la semana</label>
                <select id="dia_semana" name="dia_semana"
                        data-error-required="Selecciona el día de la semana"
                        class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                    <option value="">Selecciona un día</option>
                    @foreach ($dias as $dia)
                        <option value="{{ $dia }}" @selected(old('dia_semana', $horario->dia_semana) === $dia)>
                            {{ $dia }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div data-field-group>
                <label for="fecha_especifica" class="block font-semibold">Fecha especial</label>
                <input id="fecha_especifica" name="fecha_especifica" type="date"
                       data-error-required="Selecciona la fecha especial"
                       value="{{ old('fecha_especifica', $horario->fecha_especifica?->format('Y-m-d')) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div data-field-group>
                    <label for="hora_inicio" class="block font-semibold">Hora de inicio</label>
                    <input id="hora_inicio" name="hora_inicio" type="time" required
                           data-error-required="Indica la hora de inicio"
                           value="{{ old('hora_inicio', substr($horario->hora_inicio ?? '', 0, 5)) }}"
                           class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                </div>

                <div data-field-group>
                    <label for="hora_fin" class="block font-semibold">Hora de fin</label>
                    <input id="hora_fin" name="hora_fin" type="time" required
                           data-error-required="Indica la hora de fin"
                           value="{{ old('hora_fin', substr($horario->hora_fin ?? '', 0, 5)) }}"
                           class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                </div>
            </div>

            <div data-field-group>
                <label for="cupos_por_franja" class="block font-semibold">Cupos máximos</label>
                <input id="cupos_por_franja" name="cupos_por_franja" type="number" min="1" required
                       data-error-required="Indica los cupos máximos por franja"
                       value="{{ old('cupos_por_franja', $horario->cupos_por_franja) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="rounded-lg bg-[#7C3AED] px-4 py-2 font-semibold text-white">
                    {{ $horario->exists ? 'Guardar cambios' : 'Crear horario' }}
                </button>
                <a href="{{ route('horarios.index', $servicio) }}" data-cerrar-horario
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
