/**
 * Fluxxo Core — Validador global en tiempo real para formularios con data-validate="true".
 */
(function () {
    'use strict';

    const DEFAULT_REQUIRED_MESSAGES = {
        cedula: 'La cédula es obligatoria',
        telefono: 'El celular es obligatorio',
        nombre: 'El nombre es obligatorio',
        email: 'El correo electrónico es obligatorio',
        correo: 'El correo electrónico es obligatorio',
        password: 'La contraseña es obligatoria',
        password_confirmation: 'Debes confirmar la contraseña',
        dependencia_id: 'Selecciona una sede',
        servicio_id: 'Selecciona un servicio',
        regla_prioridad_id: 'Selecciona un tipo de atención',
        horario_atencion_id: 'Selecciona un horario disponible',
        horario_franja: 'Selecciona un horario disponible',
        codigo_o_token: 'Ingresa el código de turno o token QR',
        observacion: 'La observación es obligatoria',
        codigo: 'El código identificador es obligatorio',
        ubicacion: 'La ubicación física es obligatoria',
        direccion: 'La dirección es obligatoria',
        prefijo_turno: 'El prefijo de turno es obligatorio',
        duracion_min: 'La duración en minutos es obligatoria',
        holgura_min: 'La holgura en minutos es obligatoria',
        dia_semana: 'Selecciona el día de la semana',
        fecha_especifica: 'Selecciona la fecha especial',
        hora_inicio: 'La hora de inicio es obligatoria',
        hora_fin: 'La hora de fin es obligatoria',
        cupos_por_franja: 'Indica los cupos máximos por franja',
        nivel: 'El nivel es obligatorio',
        peso_prioridad: 'El peso de prioridad es obligatorio',
        criterio: 'El criterio de atención es obligatorio',
        rol_id: 'Selecciona un rol',
        estado: 'Selecciona un estado',
    };

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function getRequiredMessage(field) {
        if (field.dataset.errorRequired) return field.dataset.errorRequired;
        if (field.name && DEFAULT_REQUIRED_MESSAGES[field.name]) {
            return DEFAULT_REQUIRED_MESSAGES[field.name];
        }
        return 'Este campo es obligatorio';
    }

    const FluxxoValidator = {
        clearFieldError(field) {
            if (!field) return;
            field.classList.remove('border-red-500', 'focus:border-red-500');
            field.removeAttribute('aria-invalid');
            const container = field.closest('[data-field-group]') || field.parentElement;
            const errEl = container?.querySelector('.fluxxo-error');
            if (errEl) errEl.remove();
        },

        setFieldError(field, message) {
            if (!field) return;
            this.clearFieldError(field);
            field.classList.add('border-red-500', 'focus:border-red-500');
            field.setAttribute('aria-invalid', 'true');

            const p = document.createElement('p');
            p.className = 'fluxxo-error text-xs text-red-600 mt-1';
            p.textContent = message;
            field.insertAdjacentElement('afterend', p);
        },

        clearFormErrors(scope) {
            if (!scope) return;
            scope.querySelectorAll('.fluxxo-error').forEach((el) => el.remove());
            scope.querySelectorAll('.border-red-500').forEach((el) => {
                el.classList.remove('border-red-500', 'focus:border-red-500');
                el.removeAttribute('aria-invalid');
            });
        },

        validateField(field, options = {}) {
            if (!field || field.disabled) return true;

            const isRequired = field.hasAttribute('required') || field.hasAttribute('data-required');
            const name = field.name || '';
            const type = (field.type || '').toLowerCase();
            let value = (field.value || '').trim();

            // Regla especial: Cédula (solo dígitos, 6 a 10 dígitos)
            if (name === 'cedula') {
                const digits = value.replace(/\D/g, '');
                if (field.value !== digits) {
                    field.value = digits;
                }
                value = digits;

                if (!value) {
                    if (isRequired) {
                        this.setFieldError(field, 'La cédula es obligatoria');
                        return false;
                    }
                    this.clearFieldError(field);
                    return true;
                }
                if (value.length < 6) {
                    this.setFieldError(field, 'Ese número de cédula es muy corto (mínimo 6 dígitos)');
                    return false;
                }
                if (value.length > 10) {
                    this.setFieldError(field, 'Ese número de cédula no es válido (máximo 10 dígitos)');
                    return false;
                }
                this.clearFieldError(field);
                return true;
            }

            // Regla especial: Celular (solo dígitos, exactamente 10 dígitos)
            if (name === 'telefono') {
                const digits = value.replace(/\D/g, '');
                if (field.value !== digits) {
                    field.value = digits;
                }
                value = digits;

                if (!value) {
                    if (isRequired && !options.allowEmptyOnInput) {
                        this.setFieldError(field, 'El celular es obligatorio');
                        return false;
                    }
                    this.clearFieldError(field);
                    return true;
                }
                if (value.length !== 10) {
                    this.setFieldError(field, 'El número de celular debe tener exactamente 10 dígitos');
                    return false;
                }
                this.clearFieldError(field);
                return true;
            }

            // Campos obligatorios generales
            if (isRequired && !value) {
                this.setFieldError(field, getRequiredMessage(field));
                return false;
            }

            // Correo electrónico
            if (value && type === 'email' && !EMAIL_REGEX.test(value)) {
                this.setFieldError(field, 'Ingresa un correo electrónico válido');
                return false;
            }

            this.clearFieldError(field);
            return true;
        },

        validateFields(
            fields,
            alertTitle = 'Campos incompletos o inválidos',
            alertMessage = 'Por favor corrige los campos marcados en rojo antes de continuar.'
        ) {
            let firstInvalid = null;
            let allValid = true;

            fields.forEach((item) => {
                const field = item && item.field ? item.field : item;
                if (!field) return;

                const ok = this.validateField(field);
                if (!ok) {
                    allValid = false;
                    if (!firstInvalid) firstInvalid = field;
                }
            });

            if (!allValid) {
                if (firstInvalid && typeof firstInvalid.focus === 'function') {
                    firstInvalid.focus();
                }
                if (window.FluxxoModal) {
                    window.FluxxoModal.alert(alertTitle, alertMessage, 'error');
                }
            }

            return allValid;
        },

        validateForm(form) {
            if (!form) return true;

            const fields = Array.from(form.querySelectorAll('input, select, textarea')).filter((el) => {
                if (el.disabled) return false;
                if (el.type === 'hidden' && !el.hasAttribute('data-validate-hidden')) return false;
                if (el.type === 'submit' || el.type === 'button') return false;
                return el.name === 'cedula'
                    || el.name === 'telefono'
                    || el.hasAttribute('required')
                    || el.hasAttribute('data-required')
                    || (el.type || '').toLowerCase() === 'email';
            });

            return this.validateFields(fields);
        },

        bindFieldListeners(scope) {
            if (!scope) return;

            scope.querySelectorAll('input, select, textarea').forEach((el) => {
                if (el.dataset.fluxxoFieldBound === '1') return;
                el.dataset.fluxxoFieldBound = '1';

                const name = el.name || '';

                if (name === 'cedula') {
                    el.addEventListener('input', () => {
                        const cleaned = el.value.replace(/\D/g, '');
                        if (el.value !== cleaned) el.value = cleaned;
                        this.validateField(el);
                    });
                    el.addEventListener('blur', () => this.validateField(el));
                    return;
                }

                if (name === 'telefono') {
                    el.addEventListener('input', () => {
                        const cleaned = el.value.replace(/\D/g, '');
                        if (el.value !== cleaned) el.value = cleaned;

                        if (cleaned.length === 10) {
                            this.clearFieldError(el);
                        } else if (cleaned.length > 10 || el.getAttribute('aria-invalid') === 'true') {
                            this.validateField(el, { allowEmptyOnInput: true });
                        }
                    });
                    el.addEventListener('blur', () => this.validateField(el));
                    return;
                }

                el.addEventListener('blur', () => {
                    if (
                        el.hasAttribute('required')
                        || el.hasAttribute('data-required')
                        || (el.type || '').toLowerCase() === 'email'
                    ) {
                        this.validateField(el);
                    }
                });

                el.addEventListener('input', () => {
                    if (el.getAttribute('aria-invalid') === 'true') {
                        this.validateField(el);
                    } else {
                        this.clearFieldError(el);
                    }
                });

                el.addEventListener('change', () => {
                    if (el.getAttribute('aria-invalid') === 'true' || el.tagName === 'SELECT') {
                        this.validateField(el);
                    } else {
                        this.clearFieldError(el);
                    }
                });
            });
        },

        init(root = document) {
            root.querySelectorAll('form[data-validate="true"]').forEach((form) => {
                form.setAttribute('novalidate', 'novalidate');
                this.bindFieldListeners(form);

                if (form.dataset.fluxxoSubmitBound === '1') return;
                form.dataset.fluxxoSubmitBound = '1';

                form.addEventListener('submit', (e) => {
                    if (!this.validateForm(form)) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                    }
                });
            });
        },
    };

    window.FluxxoValidator = FluxxoValidator;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => FluxxoValidator.init());
    } else {
        FluxxoValidator.init();
    }
})();
