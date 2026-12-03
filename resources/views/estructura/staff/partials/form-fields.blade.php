@php
    $registro = $usuario ?? null;
    $esEdicion = $registro !== null;
    $esMismoUsuario = $esEdicion && (int) $registro->id === (int) $staff->id;
    $rolSeleccionado = old('rol_id', $registro?->rol_id);
    $estadoSeleccionado = old('estado', $registro?->estado ?? 'activo');
    $etiquetasEstado = [
        'activo' => 'Activo',
        'inactivo' => 'Inactivo',
        'bloqueado' => 'Bloqueado',
    ];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div data-field-group>
        <label for="cedula" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Cédula <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="cedula"
            name="cedula"
            value="{{ old('cedula', $registro?->cedula) }}"
            maxlength="30"
            inputmode="numeric"
            required
            data-error-required="La cédula es obligatoria"
            placeholder="Ej: 1000000004"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('cedula') border-red-500 @enderror"
        >
        @error('cedula')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="nombre" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Nombre Completo <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            value="{{ old('nombre', $registro?->nombre) }}"
            maxlength="150"
            required
            data-error-required="El nombre completo es obligatorio"
            placeholder="Ej: Laura Marcela Gómez"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('nombre') border-red-500 @enderror"
        >
        @error('nombre')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="email" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Correo Electrónico Institucional <span class="text-red-500">*</span>
        </label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email', $registro?->email) }}"
            maxlength="150"
            required
            data-error-required="El correo electrónico es obligatorio"
            placeholder="ejemplo@fluxxo.com"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('email') border-red-500 @enderror"
        >
        @error('email')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="telefono" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Teléfono Celular (10 dígitos) <span class="text-red-500">*</span>
        </label>
        <input
            type="text"
            id="telefono"
            name="telefono"
            value="{{ old('telefono', $registro?->telefono) }}"
            maxlength="20"
            inputmode="numeric"
            required
            data-error-required="El teléfono es obligatorio"
            placeholder="Ej: 3001110004"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('telefono') border-red-500 @enderror"
        >
        @error('telefono')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="{{ $esEdicion ? '' : 'sm:col-span-2' }}" data-field-group>
        <label for="rol_id" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Rol RBAC <span class="text-red-500">*</span>
        </label>
        @if ($esMismoUsuario)
            <input type="hidden" name="rol_id" value="{{ $registro->rol_id }}">
        @endif
        <select
            id="rol_id"
            name="{{ $esMismoUsuario ? '_rol_id_display' : 'rol_id' }}"
            @disabled($esMismoUsuario)
            required
            data-error-required="Debes seleccionar un rol para el integrante"
            class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 disabled:bg-gray-100 disabled:text-gray-500 @error('rol_id') border-red-500 @enderror"
        >
            <option value="">Selecciona un rol...</option>
            @foreach ($roles as $rol)
                <option value="{{ $rol->id }}" @selected((string) $rolSeleccionado === (string) $rol->id)>
                    {{ $rol->nombre }}@if ($rol->estado !== 'activo') (Inactivo) @endif
                </option>
            @endforeach
        </select>
        @if ($esMismoUsuario)
            <p class="text-xs text-gray-500 mt-1">No puedes quitarte tu propio rol de Administrador.</p>
        @endif
        @error('rol_id')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    @if ($esEdicion)
        <div data-field-group>
            <label for="estado" class="block text-sm font-semibold text-[#111827] mb-1.5">
                Estado <span class="text-red-500">*</span>
            </label>
            @if ($esMismoUsuario)
                <input type="hidden" name="estado" value="{{ $registro->estado }}">
            @endif
            <select
                id="estado"
                name="{{ $esMismoUsuario ? '_estado_display' : 'estado' }}"
                @disabled($esMismoUsuario)
                required
                data-error-required="Debes seleccionar el estado del integrante"
                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 disabled:bg-gray-100 disabled:text-gray-500 @error('estado') border-red-500 @enderror"
            >
                @foreach ($estadosPermitidos as $estadoOpcion)
                    <option value="{{ $estadoOpcion }}" @selected($estadoSeleccionado === $estadoOpcion)>
                        {{ $etiquetasEstado[$estadoOpcion] ?? ucfirst($estadoOpcion) }}
                    </option>
                @endforeach
            </select>
            @if ($esMismoUsuario)
                <p class="text-xs text-gray-500 mt-1">No puedes desactivar ni bloquear tu propia cuenta.</p>
            @endif
            @error('estado')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div data-field-group>
        <label for="password" class="block text-sm font-semibold text-[#111827] mb-1.5">
            {{ $esEdicion ? 'Nueva Contraseña (opcional)' : 'Contraseña' }}
            @unless ($esEdicion)
                <span class="text-red-500">*</span>
            @endunless
        </label>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="new-password"
            @unless ($esEdicion)
                required
                data-error-required="La contraseña es obligatoria"
            @endunless
            placeholder="{{ $esEdicion ? 'Dejar vacío para conservar la actual' : 'Mínimo 8 caracteres' }}"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20 @error('password') border-red-500 @enderror"
        >
        <p class="text-xs text-gray-500 mt-1">
            {{ $esEdicion ? 'Déjala vacía si no deseas cambiar la contraseña actual.' : 'Debe tener al menos 8 caracteres.' }}
        </p>
        @error('password')
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div data-field-group>
        <label for="password_confirmation" class="block text-sm font-semibold text-[#111827] mb-1.5">
            Confirmar Contraseña
            @unless ($esEdicion)
                <span class="text-red-500">*</span>
            @endunless
        </label>
        <input
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            autocomplete="new-password"
            @unless ($esEdicion)
                required
                data-error-required="Debes confirmar la contraseña"
            @endunless
            placeholder="Repite la contraseña"
            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm text-[#111827] focus:border-[#7C3AED] focus:outline-none focus:ring-2 focus:ring-[#7C3AED]/20"
        >
    </div>
</div>
