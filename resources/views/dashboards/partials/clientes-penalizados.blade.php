{{-- Tabla de Rehabilitación de Clientes Penalizados (Moderador y Administrador) --}}
<div id="rehabilitacion-clientes" class="scroll-mt-20 bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-[#111827]">Rehabilitación de Clientes Penalizados</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Clientes con estado <strong>penalizado</strong> o puntaje de reputación inferior a <strong>50/100</strong>. Al rehabilitar se restablece a <strong>70 pts</strong> y estado <strong>activo</strong>.
            </p>
        </div>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $clientesPenalizados->isNotEmpty() ? 'bg-red-100 text-[#EF4444]' : 'bg-emerald-50 text-emerald-700' }}">
            {{ $clientesPenalizados->count() }} {{ $clientesPenalizados->count() === 1 ? 'cliente' : 'clientes' }}
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-6 py-3 text-left">Cliente</th>
                    <th class="px-6 py-3 text-left">Cédula / Celular</th>
                    <th class="px-6 py-3 text-left">Reputación</th>
                    <th class="px-6 py-3 text-left">Estado</th>
                    <th class="px-6 py-3 text-left">Gestión de Rehabilitación</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($clientesPenalizados as $clientePenalizado)
                    <tr>
                        <td class="px-6 py-3.5">
                            <p class="font-semibold text-[#111827]">{{ $clientePenalizado->nombre }}</p>
                            <p class="text-xs text-gray-500">{{ $clientePenalizado->correo ?? 'Sin correo registrado' }}</p>
                        </td>
                        <td class="px-6 py-3.5">
                            <p class="font-medium text-[#111827]">CC {{ $clientePenalizado->cedula }}</p>
                            <p class="text-xs text-gray-500">Cel: {{ $clientePenalizado->telefono }}</p>
                        </td>
                        <td class="px-6 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-[#EF4444]">
                                {{ $clientePenalizado->puntaje_reputacion }} / 100
                            </span>
                        </td>
                        <td class="px-6 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize bg-red-100 text-[#EF4444]">
                                {{ $clientePenalizado->estado }}
                            </span>
                        </td>
                        <td class="px-6 py-3.5">
                            <form
                                method="POST"
                                action="{{ route('staff.clientes.rehabilitar', $clientePenalizado) }}"
                                class="form-rehabilitar-cliente flex flex-col sm:flex-row items-stretch sm:items-start gap-2"
                                data-cliente-nombre="{{ $clientePenalizado->nombre }}"
                                data-validate="true"
                                novalidate
                            >
                                @csrf
                                <div class="flex-1 min-w-[220px]" data-field-group>
                                    <input
                                        type="text"
                                        name="observacion"
                                        maxlength="500"
                                        required
                                        data-error-required="Debes escribir una observación antes de rehabilitar al cliente"
                                        placeholder="Motivo u observación de rehabilitación..."
                                        class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs text-[#111827] focus:border-[#10B981] focus:outline-none focus:ring-2 focus:ring-[#10B981]/20"
                                    >
                                </div>
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center rounded-lg bg-[#10B981] hover:bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors shrink-0"
                                >
                                    Rehabilitar Cliente
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-6 text-center text-gray-500">
                            No hay clientes penalizados ni con puntaje de reputación inferior a 50 en este momento.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
