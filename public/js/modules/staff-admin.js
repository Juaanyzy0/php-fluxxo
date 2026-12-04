/**
 * Fluxxo Módulo — Administración y Moderación.
 * Gestiona:
 *  - Sidebar izquierdo desplegable (colapsar en escritorio con localStorage + drawer móvil/tablet).
 *  - Confirmación de rehabilitación de clientes penalizados.
 *  - Confirmación modal de eliminaciones administrativas (sin confirm() inline).
 *  - Manejo seguro de imágenes con error de carga.
 */
(function () {
    'use strict';

<<<<<<< HEAD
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

=======
    const STORAGE_KEY = 'fluxxo_admin_sidebar_collapsed';
    const DESKTOP_BREAKPOINT = '(min-width: 1024px)';

    function readCollapsedPreference() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) === '1';
        } catch (_) {
            return false;
        }
    }

    function saveCollapsedPreference(isCollapsed) {
        try {
            window.localStorage.setItem(STORAGE_KEY, isCollapsed ? '1' : '0');
        } catch (_) {
            // Ignorar si localStorage no está disponible
        }
    }

    function initAdminSidebar() {
        const sidebar = document.getElementById('admin-sidebar');
        if (!sidebar || sidebar.dataset.sidebarBound === '1') return;
        sidebar.dataset.sidebarBound = '1';

        const shellContent = document.getElementById('admin-shell-content');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        const openBtn = document.getElementById('admin-sidebar-open');
        const closeBtn = document.getElementById('admin-sidebar-close');
        const collapseTriggers = Array.from(document.querySelectorAll('[data-sidebar-collapse-trigger]'));
        const sidebarLabels = Array.from(sidebar.querySelectorAll('[data-sidebar-label]'));
        const sidebarLinks = Array.from(sidebar.querySelectorAll('[data-sidebar-link]'));
        const sidebarHeader = sidebar.querySelector('[data-sidebar-header]');
        const sidebarUserCard = sidebar.querySelector('[data-sidebar-user-card]');
        const collapseIcons = Array.from(sidebar.querySelectorAll('[data-collapse-icon]'));
        const desktopMedia = window.matchMedia(DESKTOP_BREAKPOINT);

        let isCollapsed = readCollapsedPreference();
        let isMobileOpen = false;

        function applyDesktopCollapseState(collapsed) {
            isCollapsed = Boolean(collapsed);
            sidebar.dataset.collapsed = isCollapsed ? 'true' : 'false';

            sidebar.classList.toggle('lg:w-20', isCollapsed);
            sidebar.classList.toggle('lg:w-64', !isCollapsed);

            if (shellContent) {
                shellContent.classList.toggle('lg:pl-20', isCollapsed);
                shellContent.classList.toggle('lg:pl-64', !isCollapsed);
            }

            sidebarLabels.forEach((el) => {
                el.classList.toggle('lg:hidden', isCollapsed);
            });

            sidebarLinks.forEach((link) => {
                link.classList.toggle('lg:justify-center', isCollapsed);
                link.classList.toggle('lg:px-0', isCollapsed);
            });

            if (sidebarHeader) {
                sidebarHeader.classList.toggle('lg:justify-center', isCollapsed);
                sidebarHeader.classList.toggle('lg:px-2', isCollapsed);
            }

            if (sidebarUserCard) {
                sidebarUserCard.classList.toggle('lg:justify-center', isCollapsed);
                sidebarUserCard.classList.toggle('lg:px-0', isCollapsed);
            }

            collapseIcons.forEach((icon) => {
                icon.classList.toggle('rotate-180', isCollapsed);
            });

            collapseTriggers.forEach((trigger) => {
                trigger.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                trigger.setAttribute('title', isCollapsed ? 'Expandir barra lateral' : 'Colapsar barra lateral');
            });
        }

        function setMobileDrawerOpen(open, restoreFocus = false) {
            isMobileOpen = Boolean(open);

            sidebar.classList.toggle('-translate-x-full', !isMobileOpen);
            sidebar.classList.toggle('translate-x-0', isMobileOpen);

            if (backdrop) {
                backdrop.classList.toggle('opacity-0', !isMobileOpen);
                backdrop.classList.toggle('pointer-events-none', !isMobileOpen);
                backdrop.classList.toggle('opacity-100', isMobileOpen);
                backdrop.classList.toggle('pointer-events-auto', isMobileOpen);
                backdrop.setAttribute('aria-hidden', isMobileOpen ? 'false' : 'true');
            }

            if (openBtn) {
                openBtn.setAttribute('aria-expanded', isMobileOpen ? 'true' : 'false');
            }

            document.body.classList.toggle('overflow-hidden', isMobileOpen);
            document.body.classList.toggle('lg:overflow-auto', isMobileOpen);

            if (isMobileOpen && closeBtn) {
                closeBtn.focus();
            } else if (!isMobileOpen && restoreFocus && openBtn) {
                openBtn.focus();
            }
        }

        // Aplicar estado guardado en localStorage al cargar
        applyDesktopCollapseState(isCollapsed);

        collapseTriggers.forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const nextState = !isCollapsed;
                applyDesktopCollapseState(nextState);
                saveCollapsedPreference(nextState);
            });
        });

        if (openBtn) {
            openBtn.addEventListener('click', () => setMobileDrawerOpen(true));
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', () => setMobileDrawerOpen(false, true));
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => setMobileDrawerOpen(false, true));
        }

        sidebarLinks.forEach((link) => {
            link.addEventListener('click', () => {
                if (!desktopMedia.matches && isMobileOpen) {
                    setMobileDrawerOpen(false);
                }
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isMobileOpen) {
                setMobileDrawerOpen(false, true);
            }
        });

        const handleBreakpointChange = (event) => {
            if (event.matches && isMobileOpen) {
                setMobileDrawerOpen(false);
            }
        };

        if (typeof desktopMedia.addEventListener === 'function') {
            desktopMedia.addEventListener('change', handleBreakpointChange);
        } else if (typeof desktopMedia.addListener === 'function') {
            desktopMedia.addListener(handleBreakpointChange);
        }

        // Sincronizar resaltado de "Rehabilitación / Staff" cuando el hash apunta a la sección en el dashboard
        const syncRehabHashHighlight = () => {
            const rehabSection = document.getElementById('rehabilitacion-clientes');
            if (!rehabSection) return;

            const dashboardLink = sidebar.querySelector('[data-nav-key="dashboard"]');
            const rehabLink = sidebar.querySelector('[data-nav-key="rehabilitacion"]');
            if (!dashboardLink || !rehabLink) return;

            const isRehabHash = window.location.hash === '#rehabilitacion-clientes';
            const setLinkActive = (link, active) => {
                const activeClasses = ['bg-[#10B981]/15', 'text-[#10B981]', 'font-semibold', 'ring-1', 'ring-[#10B981]/30'];
                const inactiveClasses = ['text-gray-300', 'font-medium', 'hover:bg-gray-800/90', 'hover:text-white'];
                const icon = link.querySelector('[data-sidebar-icon]');

                activeClasses.forEach((cls) => link.classList.toggle(cls, active));
                inactiveClasses.forEach((cls) => link.classList.toggle(cls, !active));

                if (active) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }

                if (icon) {
                    icon.classList.toggle('text-[#10B981]', active);
                    icon.classList.toggle('text-gray-400', !active);
                    icon.classList.toggle('group-hover:text-[#7C3AED]', !active);
                }

                const existingBar = link.querySelector('[data-sidebar-active-bar]');
                if (active && !existingBar) {
                    const bar = document.createElement('span');
                    bar.setAttribute('data-sidebar-active-bar', '');
                    bar.setAttribute('aria-hidden', 'true');
                    bar.className = 'absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#10B981]';
                    link.prepend(bar);
                } else if (!active && existingBar) {
                    existingBar.remove();
                }
            };

            setLinkActive(rehabLink, isRehabHash);
            setLinkActive(dashboardLink, !isRehabHash);
        };

        syncRehabHashHighlight();
        window.addEventListener('hashchange', syncRehabHashHighlight);
    }

    function initRehabilitacionForms() {
>>>>>>> 9b3a9ab1c57343d3231c05c71d05a5ab49af46e9
        document.querySelectorAll('.form-rehabilitar-cliente').forEach((form) => {
            if (form.dataset.staffRehabBound === '1') return;
            form.dataset.staffRehabBound = '1';

            form.addEventListener('submit', (e) => {
                e.preventDefault();

<<<<<<< HEAD


                // Si el validador global ya marcó algún error, no abrimos confirmación
=======
>>>>>>> 9b3a9ab1c57343d3231c05c71d05a5ab49af46e9
                const obsInput = form.querySelector('input[name="observacion"]');
                if (window.FluxxoValidator && !window.FluxxoValidator.validateFields([obsInput])) {
                    return;
                }

                const nombre = form.dataset.clienteNombre || 'este cliente';
                if (window.FluxxoModal) {
                    window.FluxxoModal.confirm(
                        'Confirmar rehabilitación',
                        `¿Deseas rehabilitar a ${nombre}? Su puntaje se restablecerá a 70/100 y su cuenta volverá a estado activo.`,
                        () => form.submit(),
                        'success',
                        'Sí, rehabilitar'
                    );
                } else {
                    form.submit();
                }
            });
        });
    }

    function initConfirmDeleteForms() {
        document.querySelectorAll('.form-confirmar-eliminacion').forEach((form) => {
            if (form.dataset.confirmDeleteBound === '1') return;
            form.dataset.confirmDeleteBound = '1';

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const titulo = form.dataset.confirmTitle || 'Confirmar eliminación';
                const mensaje = form.dataset.confirmMessage || '¿Deseas eliminar este registro?';

                if (window.FluxxoModal) {
                    window.FluxxoModal.confirm(
                        titulo,
                        mensaje,
                        () => form.submit(),
                        'error',
                        'Sí, eliminar'
                    );
                } else {
                    form.submit();
                }
            });
        });
    }

    function initSafeImageFallbacks() {
        document.querySelectorAll('img[data-hide-on-error="true"]').forEach((img) => {
            if (img.dataset.errorFallbackBound === '1') return;
            img.dataset.errorFallbackBound = '1';

            const hide = () => {
                img.classList.add('hidden');
            };

            if (img.complete && img.naturalWidth === 0) {
                hide();
            } else {
                img.addEventListener('error', hide, { once: true });
            }
        });
    }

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

    function initHorarioTipoToggle() {
        const tipoSelect = document.getElementById('es_especial');
        const diaSelect = document.getElementById('dia_semana');
        const fechaInput = document.getElementById('fecha_especifica');

        if (!tipoSelect || !diaSelect || !fechaInput || tipoSelect.dataset.horarioTipoBound === '1') {
            return;
        }
        tipoSelect.dataset.horarioTipoBound = '1';

        const grupoDia = diaSelect.closest('[data-field-group]') || diaSelect.parentElement;
        const grupoFecha = fechaInput.closest('[data-field-group]') || fechaInput.parentElement;

        const sincronizarCampos = () => {
            const esEspecial = tipoSelect.value === '1';

            diaSelect.disabled = esEspecial;
            if (esEspecial) {
                diaSelect.removeAttribute('required');
                window.FluxxoValidator?.clearFieldError(diaSelect);
                grupoDia?.classList.add('opacity-60');
            } else {
                diaSelect.setAttribute('required', 'required');
                grupoDia?.classList.remove('opacity-60');
            }

            fechaInput.disabled = !esEspecial;
            if (esEspecial) {
                fechaInput.setAttribute('required', 'required');
                grupoFecha?.classList.remove('opacity-60');
            } else {
                fechaInput.removeAttribute('required');
                window.FluxxoValidator?.clearFieldError(fechaInput);
                grupoFecha?.classList.add('opacity-60');
            }
        };

        sincronizarCampos();
        tipoSelect.addEventListener('change', sincronizarCampos);
    }

    function initStaffAdmin() {
        initAdminSidebar();
        initRehabilitacionForms();
        initConfirmDeleteForms();
        initConfirmacionEstadoSede();
        initConfirmacionEstadoStaff();
        initHorarioTipoToggle();
        initSafeImageFallbacks();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStaffAdmin);
    } else {
        initStaffAdmin();
    }
})();
