/**
 * Fluxxo Módulo — Portal del Cliente (Pestañas, Reserva 2 Pasos, QR, Cancelación y Polling).
 */
(function () {
    'use strict';

    function safeJsonParse(raw, fallback) {
        if (!raw) return fallback;
        try {
            return JSON.parse(raw);
        } catch (_) {
            return fallback;
        }
    }

    function initClientePortal() {
        const portal = document.getElementById('cliente-portal');
        if (!portal) return;

        const initialTab = portal.dataset.initialTab || 'turno';
        const catalogoSedes = safeJsonParse(portal.dataset.catalog, []);
        const tieneTurnoActivo = portal.dataset.hasActiveTurno === '1';
        const estadoInicial = portal.dataset.turnoEstado || '';
        const urlEstado = portal.dataset.pollUrl || '';
        const horariosUrlTemplate = portal.dataset.horariosUrlTemplate || '';
        let ultimoSmsId = portal.dataset.lastSmsId ? String(portal.dataset.lastSmsId) : '';

        // -----------------------------------------------------------
        // 1. Navegación por 3 pestañas (Mi Turno / Historial / Mi Perfil)
        // -----------------------------------------------------------
        const desktopBtns = document.querySelectorAll('.cliente-tab-btn');
        const mobileBtns = document.querySelectorAll('.cliente-tab-mobile-btn');
        const panels = {
            turno: document.getElementById('tab-panel-turno'),
            historial: document.getElementById('tab-panel-historial'),
            perfil: document.getElementById('tab-panel-perfil'),
        };

        const activarTab = (tabName) => {
            Object.entries(panels).forEach(([key, panel]) => {
                if (!panel) return;
                panel.classList.toggle('hidden', key !== tabName);
            });

            desktopBtns.forEach((btn) => {
                const active = btn.dataset.tabTarget === tabName;
                btn.classList.toggle('bg-[#10B981]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-sm', active);
                btn.classList.toggle('text-gray-600', !active);
                btn.classList.toggle('hover:bg-gray-100', !active);
            });

            mobileBtns.forEach((btn) => {
                const active = btn.dataset.tabTarget === tabName;
                btn.classList.toggle('text-[#10B981]', active);
                btn.classList.toggle('text-gray-500', !active);
            });
        };

        [...desktopBtns, ...mobileBtns].forEach((btn) => {
            btn.addEventListener('click', () => activarTab(btn.dataset.tabTarget));
        });

        document.querySelectorAll('[data-open-cliente-tab]').forEach((el) => {
            el.addEventListener('click', () => activarTab(el.dataset.openClienteTab));
        });

        activarTab(initialTab);

        // -----------------------------------------------------------
        // 2. Renderizado del Código QR del token_checkin
        // -----------------------------------------------------------
        const qrContainer = document.getElementById('cliente-qr-canvas');
        let ultimoQrValor = qrContainer?.dataset?.qrValue || '';

        const renderQr = (valor) => {
            if (!qrContainer || !valor) return;
            qrContainer.innerHTML = '';

            if (typeof window.QRCode === 'function') {
                new window.QRCode(qrContainer, {
                    text: String(valor),
                    width: 124,
                    height: 124,
                    colorDark: '#111827',
                    colorLight: '#FFFFFF',
                    correctLevel: window.QRCode.CorrectLevel.M,
                });
            } else {
                const fallback = document.createElement('div');
                fallback.className = 'text-xs font-mono font-bold text-center text-[#111827] p-2 border border-dashed border-gray-300 rounded-lg';
                fallback.textContent = String(valor);
                qrContainer.appendChild(fallback);
            }
        };

        if (ultimoQrValor) {
            renderQr(ultimoQrValor);
        }

        // -----------------------------------------------------------
        // 3. Confirmación de Cancelación con FluxxoModal.confirm
        // -----------------------------------------------------------
        const formCancelar = document.getElementById('form-cancelar-turno');
        if (formCancelar) {
            formCancelar.addEventListener('submit', (e) => {
                e.preventDefault();
                const codigo = formCancelar.dataset.codigo || '';
                const desplazado = formCancelar.dataset.desplazado === '1';
                const detalle = desplazado
                    ? `¿Deseas cancelar tu turno ${codigo}? Como tu turno fue reajustado, esta cancelación no tiene penalización.`
                    : `¿Deseas cancelar tu turno ${codigo}? Esta acción descontará 15 puntos de tu nivel de confiabilidad.`;

                window.FluxxoModal.confirm(
                    'Cancelar turno',
                    detalle,
                    () => formCancelar.submit(),
                    'error',
                    'Sí, cancelar turno'
                );
            });
        }

        // -----------------------------------------------------------
        // 4. Modal de Reserva en 2 Pasos (Cascada + Horarios + Validación)
        // -----------------------------------------------------------
        const modalReserva = document.getElementById('modal-reserva-turnos');
        const btnAbrirReserva = document.getElementById('btn-abrir-modal-reserva');
        const formReserva = document.getElementById('form-reserva-turnos');

        if (modalReserva && formReserva) {
            const paso1El = document.getElementById('reserva-paso-1');
            const paso2El = document.getElementById('reserva-paso-2');
            const pasoIndicador = document.getElementById('reserva-paso-indicador');
            const barraProgreso = document.getElementById('reserva-barra-progreso');

            const sedeSelect = document.getElementById('reserva_sede');
            const servicioSelect = document.getElementById('reserva_servicio');
            const tipoSelect = document.getElementById('reserva_tipo_atencion');
            const criterioAyuda = document.getElementById('reserva-criterio-ayuda');

            const btnContinuar = document.getElementById('btn-continuar-horario');
            const btnVolver = document.getElementById('btn-volver-paso-1');
            const btnConfirmarReserva = document.getElementById('btn-confirmar-reserva');
            const horarioInput = document.getElementById('reserva_horario_atencion_id');
            const horariosGrid = document.getElementById('reserva-horarios-grid');
            const horariosLoading = document.getElementById('reserva-horarios-loading');
            const horariosVacio = document.getElementById('reserva-horarios-vacio');
            const resumenHoraEstimada = document.getElementById('resumen-hora-estimada');

            const mostrarPaso = (numero) => {
                if (numero === 1) {
                    paso1El.classList.remove('hidden');
                    paso2El.classList.add('hidden');
                    pasoIndicador.textContent = 'Paso 1 de 2';
                    barraProgreso.style.width = '50%';
                } else {
                    paso1El.classList.add('hidden');
                    paso2El.classList.remove('hidden');
                    pasoIndicador.textContent = 'Paso 2 de 2';
                    barraProgreso.style.width = '100%';
                }
            };

            const abrirModalReserva = () => {
                window.FluxxoValidator?.clearFormErrors(formReserva);
                mostrarPaso(1);
                modalReserva.classList.remove('hidden');
                modalReserva.classList.add('flex');
            };

            const cerrarModalReserva = () => {
                modalReserva.classList.add('hidden');
                modalReserva.classList.remove('flex');
            };

            btnAbrirReserva?.addEventListener('click', abrirModalReserva);

            modalReserva.querySelectorAll('[data-close-reserva]').forEach((el) => {
                el.addEventListener('click', cerrarModalReserva);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modalReserva.classList.contains('hidden')) {
                    cerrarModalReserva();
                }
            });

            const obtenerSede = (id) => catalogoSedes.find((s) => String(s.id) === String(id));
            const obtenerServicio = (sedeId, srvId) => obtenerSede(sedeId)?.servicios.find((s) => String(s.id) === String(srvId));

            const poblarServicios = (sedeId) => {
                servicioSelect.innerHTML = '';
                tipoSelect.innerHTML = '<option value="">Primero selecciona un servicio...</option>';
                tipoSelect.disabled = true;
                tipoSelect.classList.add('bg-gray-50');
                criterioAyuda.textContent = '';

                const sede = obtenerSede(sedeId);
                if (!sede || !sede.servicios.length) {
                    servicioSelect.innerHTML = '<option value="">No hay servicios disponibles en esta sede</option>';
                    servicioSelect.disabled = true;
                    servicioSelect.classList.add('bg-gray-50');
                    return;
                }

                servicioSelect.disabled = false;
                servicioSelect.classList.remove('bg-gray-50');
                const optDefault = document.createElement('option');
                optDefault.value = '';
                optDefault.textContent = 'Selecciona un servicio...';
                servicioSelect.appendChild(optDefault);

                sede.servicios.forEach((srv) => {
                    const opt = document.createElement('option');
                    opt.value = srv.id;
                    opt.textContent = `${srv.nombre} (~${srv.duracion_min + srv.holgura_min} min)`;
                    servicioSelect.appendChild(opt);
                });
            };

            const poblarTiposAtencion = (sedeId, srvId) => {
                tipoSelect.innerHTML = '';
                criterioAyuda.textContent = '';

                const srv = obtenerServicio(sedeId, srvId);
                if (!srv || !srv.reglas.length) {
                    tipoSelect.innerHTML = '<option value="">Selecciona un tipo de atención...</option>';
                    tipoSelect.disabled = true;
                    tipoSelect.classList.add('bg-gray-50');
                    return;
                }

                tipoSelect.disabled = false;
                tipoSelect.classList.remove('bg-gray-50');

                const optDefault = document.createElement('option');
                optDefault.value = '';
                optDefault.textContent = 'Selecciona un tipo de atención...';
                tipoSelect.appendChild(optDefault);

                srv.reglas.forEach((regla) => {
                    const opt = document.createElement('option');
                    opt.value = regla.id;
                    opt.dataset.criterio = regla.criterio || '';
                    opt.textContent = regla.nombre;
                    tipoSelect.appendChild(opt);
                });
            };

            sedeSelect.addEventListener('change', (e) => poblarServicios(e.target.value));
            servicioSelect.addEventListener('change', (e) => poblarTiposAtencion(sedeSelect.value, e.target.value));
            tipoSelect.addEventListener('change', () => {
                const selected = tipoSelect.options[tipoSelect.selectedIndex];
                criterioAyuda.textContent = selected?.dataset?.criterio || '';
            });

            const renderizarHorariosDesdeApi = (horarios) => {
                horariosGrid.innerHTML = '';
                horarioInput.value = '';
                window.FluxxoValidator?.clearFieldError(horarioInput);

                if (btnConfirmarReserva) btnConfirmarReserva.disabled = true;

                if (!Array.isArray(horarios) || horarios.length === 0) {
                    horariosVacio.textContent = 'No hay horarios disponibles para este servicio en lo que resta del día.';
                    horariosVacio.classList.remove('hidden');
                    if (resumenHoraEstimada) resumenHoraEstimada.textContent = 'Sin disponibilidad hoy';
                    return;
                }

                let primeraDisponibleBtn = null;
                let totalDisponibles = 0;

                horarios.forEach((franja) => {
                    const disponible = Boolean(franja.vigente) && Number(franja.cupos_disponibles) > 0;
                    if (disponible) totalDisponibles += 1;

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.horarioId = String(franja.id);
                    btn.disabled = !disponible;
                    btn.className = disponible
                        ? 'horario-card text-left rounded-xl border border-gray-200 hover:border-[#10B981] bg-white p-3.5 transition-all'
                        : 'horario-card text-left rounded-xl border border-gray-200 bg-gray-50 p-3.5 opacity-55 cursor-not-allowed';

                    const topRow = document.createElement('div');
                    topRow.className = 'flex items-center justify-between gap-2';

                    const rango = document.createElement('p');
                    rango.className = 'text-sm font-bold text-[#111827]';
                    rango.textContent = `${franja.hora_inicio_fmt} - ${franja.hora_fin_fmt}`;
                    topRow.appendChild(rango);

                    if (franja.es_especial) {
                        const especialBadge = document.createElement('span');
                        especialBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#7C3AED]/10 text-[#7C3AED] shrink-0';
                        especialBadge.textContent = 'Especial';
                        topRow.appendChild(especialBadge);
                    }

                    const badgeRow = document.createElement('div');
                    badgeRow.className = 'mt-1.5 flex flex-wrap items-center gap-1.5';

                    const cuposBadge = document.createElement('span');
                    if (!franja.vigente) {
                        cuposBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-200 text-gray-600';
                        cuposBadge.textContent = 'Franja cerrada';
                    } else if (Number(franja.cupos_disponibles) <= 0) {
                        cuposBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-[#EF4444]';
                        cuposBadge.textContent = `0 disponibles de ${franja.cupos_por_franja}`;
                    } else {
                        cuposBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800';
                        cuposBadge.textContent = `${franja.cupos_disponibles} disponibles de ${franja.cupos_por_franja}`;
                    }
                    badgeRow.appendChild(cuposBadge);

                    const etaP = document.createElement('p');
                    etaP.className = 'text-[11px] text-gray-600 mt-1.5';
                    etaP.textContent = disponible
                        ? `Hora estimada: ${franja.hora_estimada}`
                        : (!franja.vigente ? 'Horario vencido hoy' : 'Sin cupos disponibles');

                    btn.append(topRow, badgeRow, etaP);

                    if (disponible) {
                        btn.addEventListener('click', () => {
                            horariosGrid.querySelectorAll('.horario-card:not(:disabled)').forEach((card) => {
                                card.classList.remove('border-[#10B981]', 'bg-emerald-50/60', 'ring-2', 'ring-[#10B981]/20');
                                card.classList.add('border-gray-200', 'bg-white');
                            });
                            btn.classList.remove('border-gray-200', 'bg-white');
                            btn.classList.add('border-[#10B981]', 'bg-emerald-50/60', 'ring-2', 'ring-[#10B981]/20');
                            horarioInput.value = String(franja.id);
                            if (resumenHoraEstimada) resumenHoraEstimada.textContent = franja.hora_estimada;
                            if (btnConfirmarReserva) btnConfirmarReserva.disabled = false;
                            window.FluxxoValidator?.clearFieldError(horarioInput);
                        });

                        if (!primeraDisponibleBtn) {
                            primeraDisponibleBtn = btn;
                        }
                    }

                    horariosGrid.appendChild(btn);
                });

                if (totalDisponibles === 0) {
                    horariosVacio.textContent = 'No hay horarios disponibles para este servicio en lo que resta del día.';
                    horariosVacio.classList.remove('hidden');
                    if (resumenHoraEstimada) resumenHoraEstimada.textContent = 'Sin disponibilidad hoy';
                    if (btnConfirmarReserva) btnConfirmarReserva.disabled = true;
                } else {
                    horariosVacio.classList.add('hidden');
                    if (primeraDisponibleBtn) {
                        primeraDisponibleBtn.click();
                    }
                }
            };

            const cargarHorariosPaso2 = async (servicioId) => {
                horariosGrid.innerHTML = '';
                horariosVacio.classList.add('hidden');
                horariosLoading.classList.remove('hidden');
                horarioInput.value = '';
                if (btnConfirmarReserva) btnConfirmarReserva.disabled = true;
                if (resumenHoraEstimada) resumenHoraEstimada.textContent = 'Calculando...';

                const url = horariosUrlTemplate.replace('__SERVICIO_ID__', encodeURIComponent(String(servicioId)));

                try {
                    const res = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) {
                        throw new Error('HTTP_ERROR');
                    }

                    const data = await res.json();
                    horariosLoading.classList.add('hidden');
                    renderizarHorariosDesdeApi(data.horarios || []);
                } catch (_) {
                    horariosLoading.classList.add('hidden');
                    horariosVacio.textContent = 'No fue posible cargar los horarios disponibles. Intenta nuevamente.';
                    horariosVacio.classList.remove('hidden');
                    if (resumenHoraEstimada) resumenHoraEstimada.textContent = '—';
                    if (btnConfirmarReserva) btnConfirmarReserva.disabled = true;
                }
            };

            btnContinuar.addEventListener('click', () => {
                const paso1Valido = window.FluxxoValidator.validateFields([
                    sedeSelect,
                    servicioSelect,
                    tipoSelect,
                ]);

                if (!paso1Valido) return;

                const sede = obtenerSede(sedeSelect.value);
                const srv = obtenerServicio(sedeSelect.value, servicioSelect.value);
                const tipoTexto = tipoSelect.options[tipoSelect.selectedIndex]?.textContent || 'General';

                document.getElementById('resumen-sede').textContent = sede?.nombre || '';
                document.getElementById('resumen-servicio').textContent = srv?.nombre || '';
                document.getElementById('resumen-tipo').textContent = tipoTexto;

                mostrarPaso(2);
                cargarHorariosPaso2(srv.id);
            });

            btnVolver.addEventListener('click', () => mostrarPaso(1));
        }

        // -----------------------------------------------------------
        // 5. AJAX Polling Silencioso cada 4 segundos (cuando hay turno activo)
        // -----------------------------------------------------------
        if (tieneTurnoActivo && urlEstado) {
            setInterval(async () => {
                try {
                    const res = await fetch(urlEstado, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (!data.activo || !data.turno) {
                        window.location.reload();
                        return;
                    }

                    const turno = data.turno;
                    if (turno.estado !== estadoInicial) {
                        if (data.ultima_notificacion && String(data.ultima_notificacion.id) !== ultimoSmsId) {
                            window.FluxxoModal?.showSmsToast(data.ultima_notificacion.mensaje);
                        }
                        window.location.reload();
                        return;
                    }

                    const badgeEstado = document.getElementById('turno-estado-badge');
                    if (badgeEstado) badgeEstado.textContent = turno.estado_label;

                    const horaEst = document.getElementById('turno-hora-estimada');
                    if (horaEst) horaEst.textContent = turno.hora_estimada_atencion;

                    const horaLleg = document.getElementById('turno-hora-llegada');
                    if (horaLleg) horaLleg.textContent = turno.hora_sugerida_llegada;

                    const posEl = document.getElementById('turno-posicion');
                    if (posEl) {
                        if (turno.estado === 'llamado' || turno.estado === 'en_atencion') {
                            posEl.textContent = '¡Ahora!';
                        } else if (turno.posicion_cola !== null) {
                            posEl.textContent = `#${turno.posicion_cola}`;
                        } else {
                            posEl.textContent = '—';
                        }
                    }

                    const taqEl = document.getElementById('turno-taquilla');
                    if (taqEl) taqEl.textContent = turno.taquilla;

                    if (turno.qr_valor && turno.qr_valor !== ultimoQrValor) {
                        ultimoQrValor = turno.qr_valor;
                        renderQr(turno.qr_valor);
                        const qrTexto = document.getElementById('cliente-qr-texto');
                        if (qrTexto) qrTexto.textContent = turno.qr_valor;
                    }

                    if (formCancelar) {
                        formCancelar.dataset.desplazado = turno.fue_desplazado ? '1' : '0';
                        const sub = document.getElementById('cancelar-subtitulo');
                        if (sub) {
                            sub.textContent = turno.fue_desplazado
                                ? 'Sin penalización por reajuste'
                                : 'Descuenta puntos de confiabilidad';
                            sub.classList.toggle('text-emerald-700', turno.fue_desplazado);
                            sub.classList.toggle('text-red-500', !turno.fue_desplazado);
                        }
                    }

                    if (data.ultima_notificacion) {
                        const smsId = String(data.ultima_notificacion.id);
                        const smsMsg = document.getElementById('sms-mensaje');
                        const smsHora = document.getElementById('sms-hora');
                        if (smsMsg) smsMsg.textContent = data.ultima_notificacion.mensaje;
                        if (smsHora) smsHora.textContent = data.ultima_notificacion.fecha_envio || '';

                        if (smsId && smsId !== ultimoSmsId) {
                            ultimoSmsId = smsId;
                            window.FluxxoModal?.showSmsToast(data.ultima_notificacion.mensaje);
                        }
                    }
                } catch (_) {
                    // Silencioso ante interrupciones momentáneas de red
                }
            }, 4000);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initClientePortal);
    } else {
        initClientePortal();
    }
})();
