@php
    $registro = $taquilla ?? null;
    $etiquetasEstado = [
        'disponible' => 'Disponible',
        'ocupada' => 'Ocupada',
        'pausada' => 'Pausada',
        'inactiva' => 'Inactiva',
    ];
    $estadoSeleccionado = old('estado', $registro?->estado ?? 'disponible');
    $dependenciaSeleccionada = old('dependencia_id', $registro?->dependencia_id);
    $operadorSeleccionado = old('usuario_staff_id', $registro?->usuario_staff_id);
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div data-field-group>
        <label for="dependencia_id" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Dependencia / Sede <span class="text-red-500">*</span>
        </label>
        <select
            id="dependencia_id"
            name="dependencia_id"
            required
            data-error-required="Debes seleccionar una dependencia"
            class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('dependencia_id') border-red-500 @enderror"
        >
            <option value="">Selecciona una dependencia...</option>
            @foreach ($dependencias as $dep)
                <option value="{{ $dep->id }}" @selected((string) $dependenciaSeleccionada === (string) $dep->id)>
                    {{ $dep->nombre }} ({{ $dep->codigo }})@if ($dep->estado !== 'activa') — Inactiva @endif
                </option>
            @endforeach
        </select>
        @if ($dependencias->isEmpty())
            <p class="text-xs text-amber-700 mt-1">
                No hay dependencias registradas en tu organización. Registra una sede primero.
            </p>
        @endif
        @error('dependencia_id')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="usuario_staff_id" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Operador Responsable (opcional)
        </label>
        <select
            id="usuario_staff_id"
            name="usuario_staff_id"
            class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('usuario_staff_id') border-red-500 @enderror"
        >
            <option value="">Sin operador asignado</option>
            @foreach ($operadores as $operador)
                <option value="{{ $operador->id }}" @selected((string) $operadorSeleccionado === (string) $operador->id)>
                    {{ $operador->nombre }}@if ($operador->rol?->nombre) ({{ $operador->rol->nombre }}) @endif
                </option>
            @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">
            Solo se muestran operadores pertenecientes a tu organización.
        </p>
        @error('usuario_staff_id')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="codigo" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Código de Taquilla <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="codigo"
            name="codigo"
            value="{{ old('codigo', $registro?->codigo) }}"
            maxlength="30"
            required
            data-error-required="El código de la taquilla es obligatorio"
            placeholder="Ej: T-01"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm font-mono uppercase text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('codigo') border-red-500 @enderror"
        >
        <p class="text-xs text-gray-500 mt-1">Debe ser único dentro de la dependencia seleccionada.</p>
        @error('codigo')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="nombre" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Nombre de la Taquilla <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            value="{{ old('nombre', $registro?->nombre) }}"
            maxlength="100"
            required
            data-error-required="El nombre de la taquilla es obligatorio"
            placeholder="Ej: Módulo 1"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('nombre') border-red-500 @enderror"
        >
        @error('nombre')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2" data-field-group>
        <label for="estado" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Estado <span class="text-red-500">*</span>
        </label>
        <select
            id="estado"
            name="estado"
            required
            data-error-required="Debes definir el estado de la taquilla"
            class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('estado') border-red-500 @enderror"
        >
            @foreach ($estadosPermitidos as $estadoOpcion)
                <option value="{{ $estadoOpcion }}" @selected($estadoSeleccionado === $estadoOpcion)>
                    {{ $etiquetasEstado[$estadoOpcion] ?? ucfirst($estadoOpcion) }}
                </option>
            @endforeach
        </select>
        @error('estado')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>
</div>
