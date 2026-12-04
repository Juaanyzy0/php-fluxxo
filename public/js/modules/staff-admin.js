/**
 * Fluxxo Módulo — Administración y Moderación (Rehabilitación de clientes penalizados).
 */
(function () {
    'use strict';

    function initHorarioTipoToggle(root = document) {
        const tipo = root.querySelector('#es_especial');
        const dia = root.querySelector('#dia_semana');
        const fecha = root.querySelector('#fecha_especifica');

        if (!tipo || !dia || !fecha) return;

        function sincronizarCampos() {
            const esEspecial = tipo.value === '1';

            dia.disabled = esEspecial;
            dia.required = !esEspecial;
            fecha.disabled = !esEspecial;
            fecha.required = esEspecial;

            window.FluxxoValidator?.clearFieldError(esEspecial ? dia : fecha);
         }

        sincronizarCampos();
        tipo.addEventListener('change', sincronizarCampos);
    }

function initHorarioEdicionModal() {
    const modal = document.getElementById('modal-editar-horario');
    if (!modal || typeof modal.showModal !== 'function') return;

    const contenido = modal.querySelector('[data-contenido-horario]');
    const aviso = modal.querySelector('[data-error-horario]');
    const cerrar = modal.querySelector('button[data-cerrar-horario]');
    let carga;

    function mostrarError(mensaje) {
        aviso.textContent = mensaje;
        aviso.hidden = !mensaje;
        if (mensaje) aviso.focus();
    }

    document.querySelectorAll('[data-editar-horario]').forEach((enlace) => {
        enlace.addEventListener('click', async (evento) => {
            if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
            evento.preventDefault();

            carga?.abort();
            const solicitud = new AbortController();
            carga = solicitud;
            mostrarError('');
            contenido.textContent = 'Cargando horario…';
            modal.showModal();

            try {
                const respuesta = await fetch(enlace.href, { signal: solicitud.signal });
                if (!respuesta.ok) throw new Error();

                const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                const formulario = pagina.querySelector('[data-formulario-horario]');
                if (!formulario) throw new Error();
                if (solicitud.signal.aborted) return;

                contenido.replaceChildren(formulario);
                initHorarioTipoToggle(formulario);
                window.FluxxoValidator?.init(contenido);
                formulario.querySelector('#es_especial').focus();
            } catch {
                if (solicitud.signal.aborted) return;

                contenido.replaceChildren();
                mostrarError('No se pudo cargar el horario. Cierra el modal y vuelve a intentarlo.');
            }
        });
    });

    modal.addEventListener('click', (evento) => {
        if (!evento.target.closest('[data-cerrar-horario]')) return;

        evento.preventDefault();
        if (!cerrar.disabled) modal.close();
    });

    modal.addEventListener('cancel', (evento) => {
        if (cerrar.disabled) evento.preventDefault();
    });

    modal.addEventListener('close', () => {
        if (!modal.open) carga?.abort();
    });

    modal.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (cerrar.disabled) return;

        const formulario = evento.target;
        const guardar = formulario.querySelector('button[type="submit"]');
        mostrarError('');
        guardar.disabled = true;
        cerrar.disabled = true;
        let guardado = false;

        try {
            const respuesta = await fetch(formulario.action, {
                method: formulario.method.toUpperCase(),
                body: new FormData(formulario),
                headers: { Accept: 'application/json' },
                redirect: 'manual',
            });

            if (respuesta.type === 'opaqueredirect') {
                guardado = true;
                window.location.reload();
            } else if (respuesta.status === 422) {
                const { errors } = await respuesta.json();
                mostrarError(Object.values(errors).flat().join('\n'));
            } else {
                throw new Error();
            }
        } catch {
            mostrarError('No se pudo confirmar el guardado. Revisa tu sesión y vuelve a intentarlo.');
        } finally {
            if (!guardado) {
                guardar.disabled = false;
                cerrar.disabled = false;
            }
        }
    });
}

    function initStaffAdmin() {
        initHorarioTipoToggle();
        initHorarioEdicionModal();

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
