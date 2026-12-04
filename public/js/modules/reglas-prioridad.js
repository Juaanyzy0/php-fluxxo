(function () {
    'use strict';

    const modal = document.getElementById('modal-editar-regla');
    if (!modal || typeof modal.showModal !== 'function') return;

    const contenido = modal.querySelector('[data-contenido-regla]');
    const aviso = modal.querySelector('[data-error-regla]');
    const cerrar = modal.querySelector('button[data-cerrar-regla]');
    let carga;

    function mostrarError(mensaje) {
        aviso.textContent = mensaje;
        aviso.hidden = !mensaje;
        if (mensaje) aviso.focus();
    }

    document.querySelectorAll('[data-editar-regla]').forEach((enlace) => {
        enlace.addEventListener('click', async (evento) => {
            if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
            evento.preventDefault();

            carga?.abort();
            const solicitud = new AbortController();
            carga = solicitud;
            mostrarError('');
            contenido.textContent = 'Cargando regla…';
            modal.showModal();

            try {
                const respuesta = await fetch(enlace.href, { signal: solicitud.signal });
                if (!respuesta.ok) throw new Error();

                const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                const formulario = pagina.querySelector('[data-formulario-regla]');
                if (!formulario) throw new Error();
                if (solicitud.signal.aborted) return;

                contenido.replaceChildren(formulario);
                window.FluxxoValidator?.init(contenido);
                formulario.querySelector('[name="nombre"]').focus();
            } catch {
                if (solicitud.signal.aborted) return;

                contenido.replaceChildren();
                mostrarError('No se pudo cargar la regla. Cierra el modal y vuelve a intentarlo.');
            }
        });
    });

    modal.addEventListener('click', (evento) => {
        if (!evento.target.closest('[data-cerrar-regla]')) return;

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
})();
