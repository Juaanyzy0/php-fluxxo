@php
    $sede = $dependencia ?? null;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2" data-field-group>
        <label for="nombre" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Nombre de la Sede <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            value="{{ old('nombre', $sede?->nombre) }}"
            maxlength="150"
            required
            data-error-required="El nombre de la sede es obligatorio"
            placeholder="Ej: Sede Norte"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('nombre') border-red-500 @enderror"
        >
        @error('nombre')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="codigo" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Código de Sede <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="codigo"
            name="codigo"
            value="{{ old('codigo', $sede?->codigo) }}"
            maxlength="30"
            required
            data-error-required="El código de la sede es obligatorio"
            placeholder="Ej: SN-01"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm font-mono uppercase text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('codigo') border-red-500 @enderror"
        >
        <p class="text-xs text-gray-500 mt-1">Debe ser único dentro de tu organización.</p>
        @error('codigo')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="telefono" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Teléfono de Contacto (opcional, 10 dígitos)
        </label>
        <input
            type="text"
            id="telefono"
            name="telefono"
            value="{{ old('telefono', $sede?->telefono) }}"
            maxlength="10"
            inputmode="numeric"
            placeholder="Ej: 6015550101"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('telefono') border-red-500 @enderror"
        >
        <p class="text-xs text-gray-500 mt-1">Déjalo vacío si la sede no tiene línea telefónica directa.</p>
        @error('telefono')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2" data-field-group>
        <label for="ubicacion" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Ubicación / Dirección Física <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="ubicacion"
            name="ubicacion"
            value="{{ old('ubicacion', $sede?->ubicacion) }}"
            maxlength="255"
            required
            data-error-required="La ubicación física de la sede es obligatoria"
            placeholder="Ej: Calle 127 # 15-40, Piso 1"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('ubicacion') border-red-500 @enderror"
        >
        @error('ubicacion')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>
</div>
