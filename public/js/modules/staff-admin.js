/**
 * Fluxxo Módulo — Administración y Moderación (Rehabilitación de clientes penalizados).
 */
(function () {
    'use strict';

    function initStaffAdmin() {
        document.querySelectorAll('.form-rehabilitar-cliente').forEach((form) => {
            if (form.dataset.staffRehabBound === '1') return;
            form.dataset.staffRehabBound = '1';

            form.addEventListener('submit', (e) => {
                e.preventDefault();

                // Si el validador global ya marcó algún error, no abrimos confirmación
                const obsInput = form.querySelector('input[name="observacion"]');
                if (!window.FluxxoValidator.validateFields([obsInput])) {
                    return;
                }

                const nombre = form.dataset.clienteNombre || 'este cliente';
                window.FluxxoModal.confirm(
                    'Confirmar rehabilitación',
                    `¿Deseas rehabilitar a ${nombre}? Su puntaje se restablecerá a 70/100 y su cuenta volverá a estado activo.`,
                    () => form.submit(),
                    'success',
                    'Sí, rehabilitar'
                );
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStaffAdmin);
    } else {
        initStaffAdmin();
    }
})();
