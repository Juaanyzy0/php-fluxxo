/**
 * Fluxxo Core — Sistema global de alertas, confirmaciones y toasts SMS.
 */
(function () {
    'use strict';

    const iconConfigs = {
        error: {
            bg: 'bg-red-100 text-[#EF4444]',
            btn: 'bg-[#EF4444] hover:bg-red-600',
            svg: '<svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>',
        },
        success: {
            bg: 'bg-emerald-100 text-[#10B981]',
            btn: 'bg-[#10B981] hover:bg-emerald-600',
            svg: '<svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        },
        warning: {
            bg: 'bg-violet-100 text-[#7C3AED]',
            btn: 'bg-[#7C3AED] hover:bg-violet-700',
            svg: '<svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>',
        },
    };

    let activeConfirmHandler = null;
    let lastFocusedElement = null;

    function getElements() {
        return {
            modalEl: document.getElementById('fluxxo-global-modal'),
            backdropEl: document.getElementById('fluxxo-modal-backdrop'),
            cardEl: document.getElementById('fluxxo-modal-card'),
            iconEl: document.getElementById('fluxxo-modal-icon'),
            titleEl: document.getElementById('fluxxo-modal-title'),
            messageEl: document.getElementById('fluxxo-modal-message'),
            cancelBtn: document.getElementById('fluxxo-modal-cancel'),
            okBtn: document.getElementById('fluxxo-modal-ok'),
        };
    }

    function openModal({ titulo, mensaje, tipo = 'error', isConfirm = false, onConfirm = null, okText = 'Entendido' }) {
        const els = getElements();
        if (!els.modalEl) return;

        const cfg = iconConfigs[tipo] || iconConfigs.error;
        lastFocusedElement = document.activeElement;
        activeConfirmHandler = isConfirm ? onConfirm : null;

        els.titleEl.textContent = titulo;
        els.messageEl.textContent = mensaje;
        els.iconEl.className = `w-11 h-11 rounded-full flex items-center justify-center shrink-0 ${cfg.bg}`;
        els.iconEl.innerHTML = cfg.svg;

        els.okBtn.textContent = okText;
        els.okBtn.className = `inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors ${cfg.btn}`;

        if (isConfirm) {
            els.cancelBtn.classList.remove('hidden');
        } else {
            els.cancelBtn.classList.add('hidden');
        }

        els.modalEl.classList.remove('hidden');
        els.modalEl.classList.add('flex');

        requestAnimationFrame(() => {
            els.backdropEl.classList.remove('opacity-0');
            els.cardEl.classList.remove('scale-95', 'opacity-0');
            els.cardEl.classList.add('scale-100', 'opacity-100');
            els.okBtn.focus();
        });
    }

    function closeModal() {
        const els = getElements();
        if (!els.modalEl || els.modalEl.classList.contains('hidden')) return;

        els.backdropEl.classList.add('opacity-0');
        els.cardEl.classList.remove('scale-100', 'opacity-100');
        els.cardEl.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            els.modalEl.classList.add('hidden');
            els.modalEl.classList.remove('flex');
            activeConfirmHandler = null;
            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                lastFocusedElement.focus();
            }
        }, 180);
    }

    function ensureToastContainer() {
        let container = document.getElementById('fluxxo-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'fluxxo-toast-container';
            container.className = 'fixed top-20 right-4 left-4 sm:left-auto z-50 flex flex-col gap-3 sm:w-96 pointer-events-none';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }
        return container;
    }

    function showSmsToast(mensaje) {
        if (!mensaje) return;

        const container = ensureToastContainer();
        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto rounded-2xl border border-violet-200 bg-white shadow-xl p-4 flex items-start gap-3 transform translate-y-2 opacity-0 transition-all duration-200';
        toast.setAttribute('role', 'status');

        const badge = document.createElement('span');
        badge.className = 'inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#7C3AED] text-white text-xs font-bold shrink-0';
        badge.textContent = 'SMS';

        const body = document.createElement('div');
        body.className = 'flex-1 min-w-0';

        const heading = document.createElement('p');
        heading.className = 'text-xs font-bold uppercase tracking-wider text-[#7C3AED]';
        heading.textContent = 'Nuevo aviso de Fluxxo';

        const text = document.createElement('p');
        text.className = 'text-sm text-[#111827] mt-0.5 leading-snug';
        text.textContent = String(mensaje);

        body.append(heading, text);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'text-gray-400 hover:text-gray-600 p-1 rounded-lg transition-colors shrink-0';
        closeBtn.setAttribute('aria-label', 'Cerrar notificación');
        closeBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

        const dismiss = () => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 200);
        };

        closeBtn.addEventListener('click', dismiss);
        toast.append(badge, body, closeBtn);
        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-y-2');
        });

        setTimeout(dismiss, 7000);
    }

    function bindModalEvents() {
        const els = getElements();
        if (!els.modalEl || els.modalEl.dataset.fluxxoModalBound === '1') return;
        els.modalEl.dataset.fluxxoModalBound = '1';

        els.okBtn.addEventListener('click', () => {
            const cb = activeConfirmHandler;
            closeModal();
            if (typeof cb === 'function') {
                cb();
            }
        });

        els.cancelBtn.addEventListener('click', closeModal);
        els.backdropEl.addEventListener('click', closeModal);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !els.modalEl.classList.contains('hidden')) {
                closeModal();
            }
        });
    }

    window.FluxxoModal = {
        alert(titulo, mensaje, tipo = 'error') {
            openModal({ titulo, mensaje, tipo, isConfirm: false, okText: 'Entendido' });
        },
        confirm(titulo, mensaje, onConfirm, tipo = 'warning', okText = 'Confirmar') {
            openModal({ titulo, mensaje, tipo, isConfirm: true, onConfirm, okText });
        },
        showSmsToast,
        close: closeModal,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindModalEvents);
    } else {
        bindModalEvents();
    }
})();
