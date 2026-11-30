/**
 * Fluxxo Módulo — Inputs OTP de 6 dígitos (Cliente y Staff).
 */
(function () {
    'use strict';

    function initOtpForms() {
        document.querySelectorAll('form[data-otp-form]').forEach((form) => {
            const inputs = Array.from(form.querySelectorAll('[data-otp-digit]'));
            const hiddenInput = form.querySelector('[data-otp-hidden]');

            if (!inputs.length || !hiddenInput) return;

            const syncHidden = () => {
                hiddenInput.value = inputs.map((el) => el.value).join('');
            };

            inputs[0].focus();

            inputs.forEach((input, idx) => {
                input.addEventListener('input', (event) => {
                    const digits = event.target.value.replace(/\D/g, '');
                    if (!digits) {
                        event.target.value = '';
                        syncHidden();
                        return;
                    }

                    if (digits.length > 1) {
                        digits.slice(0, 6 - idx).split('').forEach((char, offset) => {
                            if (inputs[idx + offset]) {
                                inputs[idx + offset].value = char;
                            }
                        });
                        const nextIndex = Math.min(idx + digits.length, inputs.length - 1);
                        inputs[nextIndex].focus();
                    } else {
                        event.target.value = digits;
                        if (idx < inputs.length - 1) {
                            inputs[idx + 1].focus();
                        }
                    }

                    inputs.forEach((el) => el.classList.remove('border-red-500'));
                    syncHidden();
                });

                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && !input.value && idx > 0) {
                        inputs[idx - 1].value = '';
                        inputs[idx - 1].focus();
                        syncHidden();
                    } else if (event.key === 'ArrowLeft' && idx > 0) {
                        inputs[idx - 1].focus();
                    } else if (event.key === 'ArrowRight' && idx < inputs.length - 1) {
                        inputs[idx + 1].focus();
                    }
                });

                input.addEventListener('paste', (event) => {
                    const pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                    if (!pasted) return;
                    event.preventDefault();
                    pasted.slice(0, 6).split('').forEach((char, i) => {
                        if (inputs[i]) inputs[i].value = char;
                    });
                    const focusIndex = Math.min(pasted.length, inputs.length - 1);
                    inputs[focusIndex].focus();
                    inputs.forEach((el) => el.classList.remove('border-red-500'));
                    syncHidden();
                });
            });

            form.addEventListener('submit', (e) => {
                syncHidden();
                if (hiddenInput.value.length !== 6) {
                    e.preventDefault();
                    inputs.forEach((el) => {
                        if (!el.value) el.classList.add('border-red-500');
                    });
                    const firstEmpty = inputs.find((el) => !el.value) || inputs[0];
                    firstEmpty.focus();
                    window.FluxxoModal?.alert(
                        'Código OTP incompleto',
                        'Ingresa los 6 dígitos del código de verificación para continuar.',
                        'error'
                    );
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOtpForms);
    } else {
        initOtpForms();
    }
})();
