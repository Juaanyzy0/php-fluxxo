/**
 * Fluxxo Módulo — Pantalla Pública de Turnos (/pantalla).
 * Gestiona:
 *  - Auto-refresco silencioso cada 5 segundos vía fetch JSON.
 *  - Reloj local en tiempo real y envío automático del filtro por sede.
 *  - Resaltado visual cuando aparece un nuevo turno en estado llamado.
 */
(function () {
    'use strict';

    function initPantallaPublica() {
        const root = document.getElementById('pantalla-publica-root');
        if (!root) return;

        const pollUrl = root.dataset.pollUrl || '';
        const intervalMs = Math.max(3000, Number(root.dataset.intervalMs || 5000));

        const formSede = document.getElementById('form-filtro-sede-pantalla');
        const selectSede = document.getElementById('sede_id_pantalla');
        const relojEl = document.getElementById('pantalla-reloj');
        const fechaEl = document.getElementById('pantalla-fecha');
        const sedeActualEl = document.getElementById('pantalla-sede-actual');

        const cLlamados = document.getElementById('contador-pantalla-llamados');
        const cAtencion = document.getElementById('contador-pantalla-atencion');
        const cEspera = document.getElementById('contador-pantalla-espera');

        const activosGrid = document.getElementById('pantalla-activos-grid');
        const esperaTbody = document.getElementById('pantalla-espera-tbody');

        const llamadosConocidos = new Set();
        document.querySelectorAll('[data-turno-card]').forEach((card) => {
            llamadosConocidos.add(String(card.dataset.turnoCard));
        });

        // Envío limpio al cambiar de sede sin atributos onchange inline
        if (selectSede && formSede) {
            selectSede.addEventListener('change', () => {
                formSede.submit();
            });
        }

        // Reloj local cada segundo (sincronizado también con respuesta del servidor)
        const actualizarRelojLocal = () => {
            if (!relojEl) return;
            try {
                const ahora = new Date();
                relojEl.textContent = ahora.toLocaleTimeString('es-CO', {
                    timeZone: 'America/Bogota',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true,
                });
            } catch (_) {
                // Mantiene hora renderizada por el servidor
            }
        };
        setInterval(actualizarRelojLocal, 1000);

        const crearTarjetaActivo = (item, esNuevoLlamado) => {
            const esLlamado = item.estado === 'llamado';
            const article = document.createElement('article');
            article.dataset.turnoCard = String(item.id);
            article.className = esLlamado
                ? 'rounded-2xl border border-[#7C3AED] bg-[#7C3AED]/15 shadow-lg shadow-[#7C3AED]/10 p-5 flex flex-col justify-between gap-4 transition-all'
                : 'rounded-2xl border border-[#10B981]/50 bg-[#10B981]/10 p-5 flex flex-col justify-between gap-4 transition-all';

            if (esNuevoLlamado) {
                article.classList.add('ring-2', 'ring-[#7C3AED]', 'animate-pulse');
                setTimeout(() => {
                    article.classList.remove('animate-pulse');
                }, 4000);
            }

            const top = document.createElement('div');
            top.className = 'flex items-start justify-between gap-3';

            const left = document.createElement('div');
            const badge = document.createElement('span');
            badge.className = esLlamado
                ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#7C3AED] text-white'
                : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#10B981] text-gray-950';
            badge.textContent = item.estado_etiqueta;

            const codigo = document.createElement('p');
            codigo.className = 'mt-3 text-4xl sm:text-5xl font-black tracking-tight text-white';
            codigo.textContent = item.codigo_turno;
            left.append(badge, codigo);

            const right = document.createElement('div');
            right.className = 'text-right rounded-xl bg-gray-950/70 border border-gray-800 px-3.5 py-2.5 shrink-0';

            const lblTaquilla = document.createElement('p');
            lblTaquilla.className = 'text-[10px] font-bold uppercase tracking-wider text-gray-400';
            lblTaquilla.textContent = 'Taquilla';

            const nomTaquilla = document.createElement('p');
            nomTaquilla.className = 'text-lg sm:text-xl font-extrabold text-[#10B981] mt-0.5';
            nomTaquilla.textContent = item.taquilla_nombre;

            const codTaquilla = document.createElement('p');
            codTaquilla.className = 'text-xs font-mono font-semibold text-gray-300';
            codTaquilla.textContent = item.taquilla_codigo;

            right.append(lblTaquilla, nomTaquilla, codTaquilla);
            top.append(left, right);

            const bottom = document.createElement('div');
            bottom.className = 'pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs';

            const infoDiv = document.createElement('div');
            infoDiv.className = 'min-w-0';

            const srvP = document.createElement('p');
            srvP.className = 'font-semibold text-gray-100 truncate';
            srvP.textContent = item.servicio_nombre;

            const sedeP = document.createElement('p');
            sedeP.className = 'text-gray-400 truncate';
            sedeP.textContent = item.sede_nombre;

            infoDiv.append(srvP, sedeP);
            bottom.appendChild(infoDiv);

            if (item.prioritario) {
                const prioBadge = document.createElement('span');
                prioBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-violet-400/20 text-violet-200 border border-violet-400/30';
                prioBadge.textContent = item.tipo_atencion;
                bottom.appendChild(prioBadge);
            }

            article.append(top, bottom);
            return article;
        };

        const crearFilaEspera = (item, idx) => {
            const tr = document.createElement('tr');
            if (idx === 0) tr.className = 'bg-[#10B981]/10';

            const tdPos = document.createElement('td');
            tdPos.className = 'px-3 py-3.5 font-bold text-gray-400';
            tdPos.textContent = String(item.posicion);

            const tdCodigo = document.createElement('td');
            tdCodigo.className = 'px-3 py-3.5 font-extrabold text-lg text-white whitespace-nowrap';
            tdCodigo.textContent = item.codigo_turno;

            const tdSrv = document.createElement('td');
            tdSrv.className = 'px-3 py-3.5';
            const pSrv = document.createElement('p');
            pSrv.className = 'font-semibold text-gray-200';
            pSrv.textContent = item.servicio_nombre;
            const pSede = document.createElement('p');
            pSede.className = 'text-xs text-gray-400';
            pSede.textContent = item.sede_nombre;
            tdSrv.append(pSrv, pSede);

            const tdTipo = document.createElement('td');
            tdTipo.className = 'px-3 py-3.5 text-right whitespace-nowrap';
            const badge = document.createElement('span');
            badge.className = item.prioritario
                ? 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7C3AED]/20 text-violet-300 border border-[#7C3AED]/40'
                : 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-800 text-gray-300';
            badge.textContent = item.tipo_atencion;
            tdTipo.appendChild(badge);

            tr.append(tdPos, tdCodigo, tdSrv, tdTipo);
            return tr;
        };

        if (pollUrl) {
            setInterval(async () => {
                try {
                    const res = await fetch(pollUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (fechaEl && data.fecha_servidor) fechaEl.textContent = data.fecha_servidor;
                    if (sedeActualEl && data.sede_seleccionada) sedeActualEl.textContent = data.sede_seleccionada;

                    if (data.resumen) {
                        if (cLlamados) cLlamados.textContent = String(data.resumen.llamados ?? 0);
                        if (cAtencion) cAtencion.textContent = String(data.resumen.en_atencion ?? 0);
                        if (cEspera) cEspera.textContent = String(data.resumen.en_espera ?? 0);
                    }

                    if (activosGrid && Array.isArray(data.activos)) {
                        activosGrid.innerHTML = '';
                        if (data.activos.length === 0) {
                            const emptyDiv = document.createElement('div');
                            emptyDiv.className = 'sm:col-span-2 rounded-2xl border border-dashed border-gray-800 bg-gray-950/40 px-6 py-16 text-center';
                            const p1 = document.createElement('p');
                            p1.className = 'text-base font-bold text-gray-300';
                            p1.textContent = 'No hay turnos siendo llamados en este instante';
                            const p2 = document.createElement('p');
                            p2.className = 'text-xs text-gray-500 mt-1';
                            p2.textContent = 'Permanece atento a la pantalla; el próximo llamado aparecerá aquí automáticamente.';
                            emptyDiv.append(p1, p2);
                            activosGrid.appendChild(emptyDiv);
                        } else {
                            data.activos.forEach((item) => {
                                const key = String(item.id);
                                const esNuevo = item.estado === 'llamado' && !llamadosConocidos.has(key);
                                llamadosConocidos.add(key);
                                activosGrid.appendChild(crearTarjetaActivo(item, esNuevo));
                            });
                        }
                    }

                    if (esperaTbody && Array.isArray(data.en_espera)) {
                        esperaTbody.innerHTML = '';
                        if (data.en_espera.length === 0) {
                            const tr = document.createElement('tr');
                            const td = document.createElement('td');
                            td.colSpan = 4;
                            td.className = 'px-4 py-12 text-center text-sm text-gray-500';
                            td.textContent = 'No hay turnos en espera en este momento.';
                            tr.appendChild(td);
                            esperaTbody.appendChild(tr);
                        } else {
                            data.en_espera.forEach((item, idx) => {
                                esperaTbody.appendChild(crearFilaEspera(item, idx));
                            });
                        }
                    }
                } catch (_) {
                    // Silencioso ante cortes momentáneos de red
                }
            }, intervalMs);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPantallaPublica);
    } else {
        initPantallaPublica();
    }
})();
