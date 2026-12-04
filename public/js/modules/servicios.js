(function () {
    'use strict';

    const dialogo = document.getElementById('servicio-modal');
    const titulo = document.getElementById('servicio-modal-titulo');
    const contenido = dialogo.querySelector('[data-servicio-contenido]');
    const aviso = dialogo.querySelector('[data-servicio-error]');
    const cerrar = dialogo.querySelector('button[data-servicio-cerrar]');
    let carga;

    function mostrarError(mensaje) {
        aviso.textContent = mensaje;
        aviso.hidden = !mensaje;
        if (mensaje) aviso.focus();
    }

    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (!formulario.matches('[data-servicio-estado]')) return;

        evento.preventDefault();

        const { accion, nombre } = formulario.dataset;
        const mensaje = `¿Quieres ${accion.toLowerCase()} el servicio «${nombre}»?`;
        const confirmar = () => HTMLFormElement.prototype.submit.call(formulario);

        if (window.FluxxoModal) {
            window.FluxxoModal.confirm(`${accion} servicio`, mensaje, confirmar);
        } else if (window.confirm(mensaje)) {
            confirmar();
        }
    });

    document.addEventListener('click', async (evento) => {
        const enlace = evento.target.closest('[data-servicio-modal]');
        if (!enlace || evento.button !== 0 || evento.ctrlKey || evento.metaKey
            || evento.shiftKey || evento.altKey || typeof dialogo.showModal !== 'function') return;

        evento.preventDefault();

        carga?.abort();
        const solicitud = new AbortController();
        carga = solicitud;
        titulo.textContent = enlace.dataset.servicioModal;
        mostrarError('');
        contenido.textContent = 'Cargando formulario…';
        dialogo.showModal();

        try {
            const respuesta = await fetch(enlace.href, { signal: solicitud.signal });
            if (!respuesta.ok) throw new Error();

            const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const formulario = pagina.querySelector('[data-servicio-formulario]');
            if (!formulario) throw new Error();
            if (solicitud.signal.aborted) return;

            contenido.replaceChildren(formulario);
            formulario.querySelector('select')?.focus();
        } catch {
            if (solicitud.signal.aborted) return;

            contenido.replaceChildren();
            mostrarError('No se pudo cargar el formulario. Ciérralo y vuelve a intentarlo.');
        }
    });

    dialogo.addEventListener('click', (evento) => {
        if (!evento.target.closest('[data-servicio-cerrar]')) return;

        evento.preventDefault();
        if (!cerrar.disabled) dialogo.close();
    });

    dialogo.addEventListener('cancel', (evento) => {
        if (cerrar.disabled) evento.preventDefault();
    });

    dialogo.addEventListener('close', () => {
        if (!dialogo.open) carga?.abort();
    });

    dialogo.addEventListener('submit', async (evento) => {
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
