/**
 * Fluxxo Módulo — Consola del Operador (Cronómetro, Modales Walk-In/QR, Confirmaciones y Polling).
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

    function initOperadorConsola() {
        const root = document.getElementById('operador-consola');
        if (!root || root.dataset.hasTaquilla !== '1') return;

        const urlCola = root.dataset.colaUrl || '';
        const startTimestampRaw = root.dataset.turnoTimestamp || '';
        const catalogoServicios = safeJsonParse(root.dataset.servicios, []);
        const oldReglaId = root.dataset.oldReglaId || '';

        // -----------------------------------------------------------
        // 1. Cronómetro en vivo (mm:ss) para el Turno Actual en Taquilla
        // -----------------------------------------------------------
        const cronometroValor = document.getElementById('turno-cronometro-valor');
        if (cronometroValor && startTimestampRaw) {
            const startSec = Number(startTimestampRaw);
            if (!Number.isNaN(startSec) && startSec > 0) {
                const actualizarCronometro = () => {
                    const elapsed = Math.max(0, Math.floor(Date.now() / 1000) - startSec);
                    const mins = String(Math.floor(elapsed / 60)).padStart(2, '0');
                    const secs = String(elapsed % 60).padStart(2, '0');
                    cronometroValor.textContent = `${mins}:${secs}`;
                };
                actualizarCronometro();
                setInterval(actualizarCronometro, 1000);
            }
        }

        // -----------------------------------------------------------
        // 2. Confirmaciones con FluxxoModal (Marcar Ausente y Liberar Taquilla)
        // -----------------------------------------------------------
        const formAusente = document.getElementById('form-marcar-ausente');
        if (formAusente) {
            formAusente.addEventListener('submit', (e) => {
                e.preventDefault();
                const codigo = formAusente.dataset.codigo || '';
                const cliente = formAusente.dataset.cliente || 'el cliente';
                window.FluxxoModal.confirm(
                    'Marcar cliente ausente',
                    `¿Confirmas marcar como ausente a ${cliente} en el turno ${codigo}? Se descontarán 15 puntos de su reputación.`,
                    () => formAusente.submit(),
                    'error',
                    'Sí, marcar ausente'
                );
            });
        }

        const formLiberar = document.getElementById('form-liberar-taquilla');
        if (formLiberar) {
            formLiberar.addEventListener('submit', (e) => {
                e.preventDefault();
                const nombre = formLiberar.dataset.taquillaNombre || 'esta taquilla';
                window.FluxxoModal.confirm(
                    'Cerrar y liberar taquilla',
                    `¿Deseas liberar ${nombre}? Quedará disponible para otro operador.`,
                    () => formLiberar.submit(),
                    'warning',
                    'Sí, liberar'
                );
            });
        }

        // -----------------------------------------------------------
        // 3. Modales: "+ Turno Presencial" (Walk-In) y "Validar QR / Token"
        // -----------------------------------------------------------
        const modalWalkIn = document.getElementById('modal-walkin');
        const btnAbrirWalkIn = document.getElementById('btn-abrir-modal-walkin');
        const formWalkIn = document.getElementById('form-walkin');
        const srvSelect = document.getElementById('walkin_servicio_id');
        const reglaSelect = document.getElementById('walkin_regla_id');

        const modalQr = document.getElementById('modal-validar-qr');
        const btnAbrirQr = document.getElementById('btn-abrir-modal-qr');
        const formQr = document.getElementById('form-validar-qr');
        const inputQr = document.getElementById('codigo_o_token');

        const toggleModal = (el, open) => {
            if (!el) return;
            el.classList.toggle('hidden', !open);
            el.classList.toggle('flex', open);
        };

        if (modalWalkIn && formWalkIn) {
            const poblarReglasWalkIn = (servicioId, preselectId = null) => {
                reglaSelect.innerHTML = '';
                const srv = catalogoServicios.find((item) => String(item.id) === String(servicioId));

                if (!srv || !srv.reglas.length) {
                    reglaSelect.innerHTML = '<option value="">Selecciona un servicio primero...</option>';
                    return;
                }

                srv.reglas.forEach((regla, idx) => {
                    const opt = document.createElement('option');
                    opt.value = regla.id;
                    opt.textContent = `${regla.nombre} (${regla.puntaje_calculado} pts)`;
                    if ((preselectId && String(regla.id) === String(preselectId)) || (!preselectId && idx === 0)) {
                        opt.selected = true;
                    }
                    reglaSelect.appendChild(opt);
                });
            };

            srvSelect?.addEventListener('change', (e) => poblarReglasWalkIn(e.target.value));
            if (srvSelect?.value) {
                poblarReglasWalkIn(srvSelect.value, oldReglaId);
            }

            btnAbrirWalkIn?.addEventListener('click', () => {
                window.FluxxoValidator?.clearFormErrors(formWalkIn);
                toggleModal(modalWalkIn, true);
                document.getElementById('walkin_cedula')?.focus();
            });

            modalWalkIn.querySelectorAll('[data-close-walkin]').forEach((el) => {
                el.addEventListener('click', () => toggleModal(modalWalkIn, false));
            });
        }

        if (modalQr && formQr) {
            btnAbrirQr?.addEventListener('click', () => {
                window.FluxxoValidator?.clearFormErrors(formQr);
                toggleModal(modalQr, true);
                inputQr?.focus();
            });

            modalQr.querySelectorAll('[data-close-qr]').forEach((el) => {
                el.addEventListener('click', () => toggleModal(modalQr, false));
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                toggleModal(modalWalkIn, false);
                toggleModal(modalQr, false);
            }
        });

        // -----------------------------------------------------------
        // 4. AJAX Polling Silencioso cada 4 segundos para Cola Compacta y Métricas
        // -----------------------------------------------------------
        const tbody = document.getElementById('cola-operador-tbody');

        const renderizarFilaCompacta = (item, idx) => {
            const tr = document.createElement('tr');
            if (idx === 0) tr.className = 'bg-emerald-50/50';

            const tdPos = document.createElement('td');
            tdPos.className = 'px-3.5 py-3 font-semibold text-gray-500';
            tdPos.textContent = String(item.posicion);

            const tdTurno = document.createElement('td');
            tdTurno.className = 'px-3.5 py-3 font-bold text-[#111827] whitespace-nowrap';
            tdTurno.textContent = item.codigo_turno;

            const tdTipo = document.createElement('td');
            tdTipo.className = 'px-3.5 py-3';
            const badge = document.createElement('span');
            badge.className = item.puntaje_prioridad > 10
                ? 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#7C3AED]/10 text-[#7C3AED]'
                : 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700';
            badge.textContent = item.regla_nombre;
            tdTipo.appendChild(badge);

            const tdEspera = document.createElement('td');
            tdEspera.className = 'px-3.5 py-3 text-right font-medium text-gray-600 whitespace-nowrap';
            tdEspera.textContent = `${item.espera_min} min`;

            tr.append(tdPos, tdTurno, tdTipo, tdEspera);
            return tr;
        };

        if (urlCola) {
            setInterval(async () => {
                try {
                    const res = await fetch(urlCola, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (!data.tiene_taquilla) {
                        window.location.reload();
                        return;
                    }

                    const cEspera = document.getElementById('contador-en-espera');
                    const cPrior = document.getElementById('contador-prioritarios');
                    const cGen = document.getElementById('contador-generales');
                    const cFin = document.getElementById('contador-finalizados');

                    if (cEspera) cEspera.textContent = String(data.contadores.en_espera);
                    if (cPrior) cPrior.textContent = String(data.contadores.prioritarios);
                    if (cGen) cGen.textContent = String(data.contadores.generales);
                    if (cFin) cFin.textContent = String(data.contadores.finalizados_hoy);

                    if (tbody) {
                        tbody.innerHTML = '';
                        if (!data.cola.length) {
                            const emptyTr = document.createElement('tr');
                            const emptyTd = document.createElement('td');
                            emptyTd.colSpan = 4;
                            emptyTd.className = 'px-4 py-8 text-center text-xs text-gray-500';
                            emptyTd.textContent = 'Sin turnos en espera.';
                            emptyTr.appendChild(emptyTd);
                            tbody.appendChild(emptyTr);
                        } else {
                            data.cola.forEach((item, idx) => tbody.appendChild(renderizarFilaCompacta(item, idx)));
                        }
                    }
                } catch (_) {
                    // Silencioso ante interrupciones momentáneas de red
                }
            }, 4000);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOperadorConsola);
    } else {
        initOperadorConsola();
    }
})();
