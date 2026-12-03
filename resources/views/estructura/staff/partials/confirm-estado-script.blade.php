@push('scripts')
    <script>
        (function () {
            'use strict';

            function initConfirmacionEstadoStaff() {
                document.querySelectorAll('.form-estado-staff').forEach((form) => {
                    if (form.dataset.estadoStaffBound === '1') return;
                    form.dataset.estadoStaffBound = '1';

                    form.addEventListener('submit', (e) => {
                        if (!window.FluxxoModal) return;
                        e.preventDefault();

                        const nombre = form.dataset.staffNombre || 'este integrante';
                        const estadoDestino = form.dataset.staffEstado || 'inactivo';

                        let titulo = 'Confirmar cambio de estado';
                        let mensaje = `¿Deseas cambiar el estado de "${nombre}" a ${estadoDestino}?`;
                        let tipo = 'warning';
                        let okText = 'Confirmar';

                        if (estadoDestino === 'activo') {
                            titulo = 'Confirmar activación de personal';
                            mensaje = `¿Deseas activar nuevamente a "${nombre}"? Podrá iniciar sesión en el sistema según su rol asignado.`;
                            tipo = 'success';
                            okText = 'Sí, activar';
                        } else if (estadoDestino === 'bloqueado') {
                            titulo = 'Confirmar bloqueo de personal';
                            mensaje = `¿Deseas bloquear a "${nombre}"? No podrá iniciar sesión y se liberarán sus taquillas no ocupadas.`;
                            tipo = 'error';
                            okText = 'Sí, bloquear';
                        } else {
                            titulo = 'Confirmar inactivación de personal';
                            mensaje = `¿Deseas inactivar a "${nombre}"? No podrá iniciar sesión y se liberarán sus taquillas no ocupadas.`;
                            tipo = 'warning';
                            okText = 'Sí, inactivar';
                        }

                        window.FluxxoModal.confirm(
                            titulo,
                            mensaje,
                            () => form.submit(),
                            tipo,
                            okText
                        );
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initConfirmacionEstadoStaff);
            } else {
                initConfirmacionEstadoStaff();
            }
        })();
    </script>
@endpush
