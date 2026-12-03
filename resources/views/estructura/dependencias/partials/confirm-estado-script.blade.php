@push('scripts')
    <script>
        (function () {
            'use strict';

            function initConfirmacionEstadoSede() {
                document.querySelectorAll('.form-estado-dependencia').forEach((form) => {
                    if (form.dataset.estadoBound === '1') return;
                    form.dataset.estadoBound = '1';

                    form.addEventListener('submit', (e) => {
                        if (!window.FluxxoModal) return;
                        e.preventDefault();

                        const nombre = form.dataset.sedeNombre || 'esta sede';
                        const accion = form.dataset.sedeAccion || 'inactivar';
                        const esInactivar = accion === 'inactivar';

                        const titulo = esInactivar ? 'Confirmar inactivación de sede' : 'Confirmar activación de sede';
                        const mensaje = esInactivar
                            ? `¿Deseas inactivar "${nombre}"? Sus taquillas pasarán a estado inactivo y quedarán sin operador asignado.`
                            : `¿Deseas activar nuevamente "${nombre}"? Sus taquillas permanecerán inactivas hasta que las habilites manualmente.`;

                        window.FluxxoModal.confirm(
                            titulo,
                            mensaje,
                            () => form.submit(),
                            esInactivar ? 'warning' : 'success',
                            esInactivar ? 'Sí, inactivar' : 'Sí, activar'
                        );
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initConfirmacionEstadoSede);
            } else {
                initConfirmacionEstadoSede();
            }
        })();
    </script>
@endpush
