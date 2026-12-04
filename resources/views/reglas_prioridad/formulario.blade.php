@extends('layouts.app')

@section('title', $regla->exists ? 'Editar regla — FLUXXO' : 'Nueva regla — FLUXXO')

@section('content')
    <div class="max-w-xl rounded-xl border border-gray-200 bg-white p-6">
        <h1 class="mb-5 text-2xl font-bold text-gray-900">
            {{ $regla->exists ? 'Editar regla de prioridad' : 'Nueva regla de prioridad' }}
        </h1>

        @if ($errors->any())
            <ul role="alert" class="mb-4 list-disc rounded-lg bg-red-50 p-3 pl-8 text-sm text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" data-formulario-regla
              action="{{ $regla->exists
                  ? route('reglas-prioridad.update', $regla)
                  : route('reglas-prioridad.store') }}"
              data-validate="true"
              novalidate
              class="space-y-4">
            @csrf

            @if ($regla->exists)
                @method('PUT')
            @endif

            <div data-field-group>
                <label for="nombre" class="block font-semibold">Nombre del tipo de atención</label>
                <input id="nombre" name="nombre" type="text" required maxlength="100"
                       data-error-required="El nombre es obligatorio"
                       value="{{ old('nombre', $regla->nombre) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div data-field-group>
                    <label for="nivel" class="block font-semibold">Nivel</label>
                    <input id="nivel" name="nivel" type="number" min="1" max="2147483647" required
                           data-error-required="El nivel es obligatorio"
                           value="{{ old('nivel', $regla->nivel) }}"
                           class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                </div>

                <div data-field-group>
                    <label for="peso_prioridad" class="block font-semibold">Peso de prioridad</label>
                    <input id="peso_prioridad" name="peso_prioridad" type="number" min="0"
                           data-error-required="El peso de prioridad es obligatorio"
                           max="2147483647" required value="{{ old('peso_prioridad', $regla->peso_prioridad) }}"
                           class="mt-1 w-full rounded-lg border border-gray-300 p-2">
                </div>
            </div>

            <div data-field-group>
                <label for="criterio" class="block font-semibold">Criterio de aplicación</label>
                <input id="criterio" name="criterio" type="text" required maxlength="150"
                       data-error-required="El criterio es obligatorio"
                       value="{{ old('criterio', $regla->criterio) }}"
                       class="mt-1 w-full rounded-lg border border-gray-300 p-2">
            </div>

            <div data-field-group>
                <label for="descripcion" class="block font-semibold">Descripción (opcional)</label>
                <textarea id="descripcion" name="descripcion" rows="3" maxlength="10000"
                          class="mt-1 w-full rounded-lg border border-gray-300 p-2">{{ old('descripcion', $regla->descripcion) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="rounded-lg bg-[#7C3AED] px-4 py-2 font-semibold text-white">
                    {{ $regla->exists ? 'Guardar cambios' : 'Crear regla' }}
                </button>

                <a href="{{ route('reglas-prioridad.index') }}" data-cerrar-regla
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
