/**
 * validation.ts
 * Client-side field validation utilities aligned with WooCommerce 11.x and Brazilian Market rules.
 */

import { isCouponActionInProgress } from './coupon';

type ErrorType = 'required' | 'invalid';
type CheckoutField = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

interface BrazilianFieldConfig {
    id: string;
    validate: (value: string) => boolean;
}

const CHECKOUT_FIELD_SELECTOR = [
    '.checkout-form-field input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="image"])',
    '.checkout-form-field select',
    '.checkout-form-field textarea',
].join(', ');

const BRAZILIAN_PHONE_FIELD_IDS = new Set(['billing_phone', 'billing_cellphone']);

const BRAZILIAN_FIELD_IDS = [
    'billing_cpf',
    'billing_cnpj',
    'billing_phone',
    'billing_cellphone',
    'billing_postcode',
    'shipping_postcode',
] as const;

/**
 * Update space-separated `aria-describedby` tokens without clobbering unrelated description IDs.
 */
function updateAriaDescribedBy(field: CheckoutField, addId: string | null, removeId: string | null): void {
    const existing = (field.getAttribute('aria-describedby') ?? '')
        .split(/\s+/)
        .filter((token) => token !== '' && token !== removeId);

    if (addId && !existing.includes(addId)) {
        existing.push(addId);
    }

    if (existing.length > 0) {
        field.setAttribute('aria-describedby', existing.join(' '));
    } else {
        field.removeAttribute('aria-describedby');
    }
}

/**
 * Remove WooCommerce 11.x inline server-error elements inside the same `.form-row`
 * so client and server validation messages never stack on top of each other.
 */
function clearWooCommerceInlineError(field: CheckoutField): void {
    const row = field.closest('.form-row');
    if (!row) return;

    row.querySelectorAll<HTMLElement>('.checkout-inline-error-message').forEach((wcError) => {
        if (wcError.id) {
            updateAriaDescribedBy(field, null, wcError.id);
        }
        wcError.remove();
    });
}

/**
 * Show a field error message in the dedicated `<span data-error-for="fieldId">` element.
 */
export function showError(type: ErrorType, fieldId: string, field: CheckoutField): void {
    clearWooCommerceInlineError(field);

    const escaped = CSS.escape(fieldId);
    let el = document.querySelector<HTMLSpanElement>(`span[data-error-for="${escaped}"]`);
    const row = field.closest('.form-row');

    if (!el && row) {
        el = document.createElement('span');
        el.dataset.errorFor = fieldId;
        el.id = `${fieldId}_error`;
        el.hidden = true;
        el.setAttribute('aria-live', 'polite');
        el.classList.add('field-error');
        row.append(el);
    }

    if (!el) return;

    if (row) {
        row.classList.remove('woocommerce-validated');
        row.classList.add('woocommerce-invalid');
    }

    el.textContent = formatErrorMessage(type, fieldLabel(field));
    el.hidden = false;
    field.setAttribute('aria-invalid', 'true');
    updateAriaDescribedBy(field, el.id, null);
}

/**
 * Format a localized validation message for a field label.
 */
function formatErrorMessage(type: ErrorType, label: string): string {
    const i18n = window.storeStackCheckout?.i18n?.validation;
    const template = i18n?.[type] || (type === 'required' ? '%s is required.' : '%s is invalid.');
    const safeLabel = label.trim() || 'This field';
    return template.replace('%s', safeLabel);
}

/**
 * Clear both StoreStack's `.field-error` and any WooCommerce `.checkout-inline-error-message`.
 */
export function clearError(fieldId: string, field: CheckoutField): void {
    clearWooCommerceInlineError(field);
    if (!fieldId) return;

    const escaped = CSS.escape(fieldId);
    const el = document.querySelector<HTMLSpanElement>(`span[data-error-for="${escaped}"]`);
    const row = field.closest('.form-row');

    row?.classList.remove(
        'woocommerce-invalid',
        'woocommerce-invalid-required-field',
        'woocommerce-invalid-email',
        'woocommerce-invalid-phone'
    );

    if (el) {
        el.textContent = '';
        el.hidden = true;
        field.removeAttribute('aria-invalid');
        updateAriaDescribedBy(field, null, el.id);
    }
}

/**
 * Validate an email address.
 */
export function isValidEmail(value: string): boolean {
    const trimmed = value.trim();
    if (trimmed.includes('..')) return false;
    return /^[^\s@]+@(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]*[a-zA-Z0-9])?\.)+[a-zA-Z]{2,}$/.test(trimmed);
}

/**
 * Validate a Brazilian CPF (Cadastro de Pessoas Físicas).
 */
export function isValidCPF(value: string): boolean {
    const cpf = value.replace(/\D/g, '');
    if (cpf.length !== 11 || /^(\d)\1+$/.test(cpf)) return false;

    const weightedSum = (cpfSlice: string, weight: number): number => {
        let total = 0;
        for (let i = 0; i < cpfSlice.length; i++) {
            total += Number(cpfSlice.charAt(i)) * (weight - i);
        }
        const remainder = (total * 10) % 11;
        return remainder >= 10 ? 0 : remainder;
    };

    if (weightedSum(cpf.substring(0, 9), 10) !== Number(cpf.charAt(9))) {
        return false;
    }

    return weightedSum(cpf.substring(0, 10), 11) === Number(cpf.charAt(10));
}

/**
 * Validate a Brazilian CNPJ (supports numeric and Receita Federal 2026 alphanumeric base).
 */
export function isValidCNPJ(value: string): boolean {
    const cnpj = String(value).toUpperCase().replace(/[^A-Z0-9]/g, '');
    if (cnpj.length !== 14 || /^([A-Z0-9])\1+$/.test(cnpj)) return false;

    const base = cnpj.substring(0, 12);

    const weightedSum = (cnpjSlice: string, weights: number[]): number => {
        let total = 0;
        for (let i = 0; i < cnpjSlice.length; i++) {
            total += (cnpjSlice.charCodeAt(i) - 48) * weights[i];
        }
        const remainder = total % 11;
        return remainder < 2 ? 0 : 11 - remainder;
    };

    const firstWeights = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    const secondWeights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    const firstDigit = weightedSum(base, firstWeights);
    const secondDigit = weightedSum(base + firstDigit.toString(), secondWeights);

    return firstDigit.toString() + secondDigit.toString() === cnpj.substring(12);
}

/**
 * Strip Brazilian trunk prefix leading zeroes from a phone number string
 * while preserving formatting punctuation and non-BR international `+` numbers.
 */
export function stripLeadingZeroesFromBRPhone(value: string): string {
    const strippedLocal = value.replace(/^(\s*\(?\s*)0+/, '$1');
    if (strippedLocal !== value) {
        return strippedLocal;
    }

    const strippedWithPlusCode = value.replace(/^(\s*\+55[\s(-]*)0+/, '$1');
    if (strippedWithPlusCode !== value) {
        return strippedWithPlusCode;
    }

    const digits = value.replace(/\D/g, '');
    if (digits.length >= 12 && digits.startsWith('55')) {
        return value.replace(/^(\s*55[\s(-]*)0+/, '$1');
    }

    return value;
}

/**
 * Validate a Brazilian or international phone number, matching Extra_Checkout_Fields_For_Brazil_Phone::parse().
 *
 * - International numbers prefixed with `+` (non-`+55`) follow E.164 length (8–15 digits).
 * - Brazilian numbers strip leading trunk `0`s and optional `+55`/`55` country code,
 *   requiring valid 2-digit DDD (`[1-9]{2}`) + 8 or 9 subscriber digits (`/^[1-9]{2}9?\d{8}$/`).
 */
export function isValidBRPhone(value: string): boolean {
    const trimmed = stripLeadingZeroesFromBRPhone(value).trim();
    const digits = trimmed.replace(/\D/g, '');
    if (!digits) return false;

    if (trimmed.startsWith('+') && !digits.startsWith('55')) {
        return digits.length >= 8 && digits.length <= 15;
    }

    let national = digits;
    if (national.length >= 12 && national.startsWith('55')) {
        national = national.slice(2);
    }

    national = national.replace(/^0+/, '');

    return /^[1-9]{2}9?\d{8}$/.test(national);
}

/**
 * Strip leading zeroes directly from a Brazilian phone input element while preserving caret position.
 */
function normalizeBRPhoneInput(field: HTMLInputElement): void {
    const countryField = document.getElementById('billing_country') as HTMLSelectElement | HTMLInputElement | null;
    if (countryField?.value !== 'BR') return;

    const original = field.value;
    const normalized = stripLeadingZeroesFromBRPhone(original);
    if (normalized === original) return;

    const start = field.selectionStart;
    const end = field.selectionEnd;
    const delta = original.length - normalized.length;

    field.value = normalized;

    if (start !== null && end !== null) {
        field.setSelectionRange(Math.max(0, start - delta), Math.max(0, end - delta));
    }
}

/**
 * Validate a Brazilian postcode (CEP): strictly 8 digits with optional hyphen (`00000-000` or `00000000`).
 */
export function isValidBRPostcode(value: string): boolean {
    return /^\d{5}-?\d{3}$/.test(value.trim());
}

const brazilianConfigFields: BrazilianFieldConfig[] = [
    { id: 'billing_cpf', validate: isValidCPF },
    { id: 'billing_cnpj', validate: isValidCNPJ },
    { id: 'billing_phone', validate: isValidBRPhone },
    { id: 'billing_cellphone', validate: isValidBRPhone },
    { id: 'billing_postcode', validate: isValidBRPostcode },
    { id: 'shipping_postcode', validate: isValidBRPostcode },
];

/**
 * Determine whether an element is an enabled, visible checkout field.
 */
function isEligibleField(element: Element | null): element is CheckoutField {
    if (!(element instanceof HTMLInputElement || element instanceof HTMLSelectElement || element instanceof HTMLTextAreaElement)) {
        return false;
    }

    if (
        element.disabled ||
        (element instanceof HTMLInputElement &&
            ['hidden', 'submit', 'button', 'reset', 'image'].includes(element.type))
    ) {
        return false;
    }

    return element.checkVisibility();
}

/**
 * Determine whether a checkout field has a meaningful value.
 */
function fieldHasValue(field: CheckoutField, form: HTMLFormElement): boolean {
    if (field instanceof HTMLInputElement) {
        if (field.type === 'checkbox') return field.checked;
        if (field.type === 'radio') {
            return Array.from(form.querySelectorAll<HTMLInputElement>('input[type="radio"]')).some(
                (radio) => radio.name === field.name && radio.checked
            );
        }
        if (field.type === 'file') return field.files !== null && field.files.length > 0;
    }

    if (field instanceof HTMLSelectElement && field.multiple) {
        return Array.from(field.selectedOptions).some((option) => option.value !== '');
    }

    return field.value.trim() !== '';
}

/**
 * Extract clean human-readable label text, stripping WooCommerce's `.optional` suffix and trailing `*`.
 */
function extractCleanLabelText(labelEl: HTMLElement | null): string {
    if (!labelEl) return '';
    const clone = labelEl.cloneNode(true) as HTMLElement;
    clone.querySelectorAll('.optional, abbr.required, .screen-reader-text').forEach((node) => node.remove());
    return (clone.textContent ?? '')
        .replace(/\s+/g, ' ')
        .replace(/\s*\*+\s*$/, '')
        .trim();
}

/**
 * Get a normalized human-readable label for a checkout field.
 */
function fieldLabel(field: CheckoutField): string {
    const associatedLabel = Array.from(field.labels ?? [])
        .map((label) => extractCleanLabelText(label))
        .find((text) => text !== '');
    const wrapperLabel = extractCleanLabelText(field.closest('.form-row')?.querySelector('label') ?? null);
    return associatedLabel || wrapperLabel || '';
}

/**
 * Determine whether a checkout field belongs to the shipping address.
 */
function isShippingField(field: CheckoutField): boolean {
    return field.id.startsWith('shipping_') || field.name.startsWith('shipping_');
}

/**
 * Read active person type value regardless of whether `#billing_persontype` is a `<select>` or radio group.
 */
function getActivePersonType(form: HTMLFormElement): string {
    const select = document.getElementById('billing_persontype');
    if (isEligibleField(select)) {
        return select.value;
    }

    const checkedRadio = form.querySelector<HTMLInputElement>('input[name="billing_persontype"]:checked');
    return checkedRadio && isEligibleField(checkedRadio) ? checkedRadio.value : '';
}

/**
 * Determine whether a Brazilian validation rule should run for the given field and country.
 */
function shouldRunBrazilianRule(fieldId: string, isBrazil: boolean): boolean {
    const config = window.storeStackCheckout?.brazilianValidation;

    if (config) {
        if (config.enabled === false) return false;
        if (fieldId === 'billing_cpf' && config.validateCpf === false) return false;
        if (fieldId === 'billing_cnpj' && config.validateCnpj === false) return false;

        // CPF/CNPJ may apply outside Brazil when merchant disabled `only_brazil`.
        if ((fieldId === 'billing_cpf' || fieldId === 'billing_cnpj') && config.onlyBrazil === false) {
            return true;
        }
    }

    return isBrazil;
}

/**
 * Validate a configured Brazilian field according to the selected person type.
 */
function validateBrazilianField(
    field: CheckoutField,
    fieldId: string,
    brazilianFieldConfig: BrazilianFieldConfig,
    personType: string
): boolean {
    if (
        (personType && fieldId === 'billing_cpf' && personType !== '1') ||
        (personType && fieldId === 'billing_cnpj' && personType !== '2')
    ) {
        clearError(fieldId, field);
        return true;
    }

    const value = field.value.trim();
    if (!value) {
        clearError(fieldId, field);
        return true;
    }

    if (brazilianFieldConfig.validate(value)) {
        clearError(fieldId, field);
        return true;
    }

    return false;
}

/**
 * Validate a field's required value, native constraints, and configured Brazilian format.
 */
function validateField(field: CheckoutField, form: HTMLFormElement, isRequired: boolean): boolean {
    const fieldId = field.type === 'radio' ? field.name : field.id;
    if (!fieldId) return true;

    if (isRequired && !fieldHasValue(field, form)) {
        showError('required', fieldId, field);
        return false;
    }

    if (!field.validity.valid) {
        showError('invalid', fieldId, field);
        return false;
    }

    if (
        field instanceof HTMLInputElement &&
        (field.type === 'email' || field.closest('.validate-email')) &&
        field.value.trim() !== '' &&
        !isValidEmail(field.value)
    ) {
        showError('invalid', fieldId, field);
        return false;
    }

    const brazilianFieldConfig = brazilianConfigFields.find((config) => config.id === field.id);
    if (brazilianFieldConfig) {
        const countryFieldId = field.id.startsWith('billing_') ? 'billing_country' : 'shipping_country';
        const countryField = document.getElementById(countryFieldId) as HTMLSelectElement | HTMLInputElement | null;
        const isBrazil = countryField?.value === 'BR';

        if (isBrazil && field instanceof HTMLInputElement && BRAZILIAN_PHONE_FIELD_IDS.has(field.id)) {
            normalizeBRPhoneInput(field);
        }

        if (shouldRunBrazilianRule(field.id, isBrazil)) {
            const personTypeValue = getActivePersonType(form);
            if (!validateBrazilianField(field, fieldId, brazilianFieldConfig, personTypeValue)) {
                showError('invalid', fieldId, field);
                return false;
            }
        }
    }

    clearError(fieldId, field);
    return true;
}

/**
 * Validate all eligible checkout fields, excluding shipping fields when shipping to another address is off.
 */
function validateFields(form: HTMLFormElement): boolean {
    let valid = true;
    const requiredFields = new Set<CheckoutField>();
    const nativeConstraintFields = new Set<CheckoutField>();
    const shipToDifferentAddress = form.querySelector<HTMLInputElement>('#ship-to-different-address-checkbox');
    const validateShippingFields = shipToDifferentAddress ? shipToDifferentAddress.checked : true;

    const shouldValidateField = (field: CheckoutField): field is CheckoutField => {
        if (!isEligibleField(field) || (!validateShippingFields && isShippingField(field))) {
            const id = field.type === 'radio' ? field.name : field.id;
            clearError(id || '', field);
            return false;
        }
        return true;
    };

    form.querySelectorAll('.validate-required').forEach((wrapper) => {
        wrapper.querySelectorAll<CheckoutField>(CHECKOUT_FIELD_SELECTOR).forEach((field) => {
            if (shouldValidateField(field)) requiredFields.add(field);
        });
    });

    form.querySelectorAll<CheckoutField>(CHECKOUT_FIELD_SELECTOR).forEach((field) => {
        if (!shouldValidateField(field) || !field.willValidate) return;
        nativeConstraintFields.add(field);
        if (field.required) requiredFields.add(field);
    });

    new Set([...requiredFields, ...nativeConstraintFields]).forEach((field) => {
        if (!validateField(field, form, requiredFields.has(field))) valid = false;
    });

    return valid;
}

/**
 * Focus the visible control associated with the first displayed validation error.
 */
function focusFirstInvalidField(form: HTMLFormElement): void {
    const errors = form.querySelectorAll<HTMLSpanElement>('span[data-error-for]');

    for (const error of errors) {
        if (error.hidden || !error.textContent?.trim()) continue;

        const fieldId = error.dataset.errorFor;
        if (!fieldId) continue;

        const escaped = CSS.escape(fieldId);
        const field =
            form.querySelector<HTMLElement>(`#${escaped}`) ??
            form.querySelector<HTMLElement>(`[name="${escaped}"]`);

        if (!field || !field.checkVisibility()) continue;

        const select2Target = field.classList.contains('select2-hidden-accessible')
            ? field.closest('.form-row')?.querySelector<HTMLElement>('.select2-selection')
            : null;
        const focusTarget = select2Target ?? field;

        focusTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        focusTarget.focus({ preventScroll: true });
        return;
    }
}

/**
 * Clear stale validation errors on state and country-dependent fields inside a wrapper.
 */
function clearStaleCountryErrors(container: ParentNode): void {
    const fieldIds = ['billing_state', 'shipping_state', ...BRAZILIAN_FIELD_IDS];

    for (const id of fieldIds) {
        const el = container.querySelector<CheckoutField>(`#${CSS.escape(id)}`);
        if (el) {
            clearError(id, el);
        }
    }
}

/**
 * Attach live validation and country/person-type error-clearing handlers to a checkout form.
 */
function attachFieldHandlers(form: HTMLFormElement): void {
    const resolveTargetField = (target: unknown): CheckoutField | null => {
        if (!(target instanceof Element)) return null;
        const field = target.closest(CHECKOUT_FIELD_SELECTOR);
        return isEligibleField(field) && form.contains(field) ? field : null;
    };

    const resolveEventField = (event: Event): CheckoutField | null => resolveTargetField(event.target);

    const syncErrorAriaAndClasses = (field: CheckoutField): void => {
        const fieldId = field.type === 'radio' ? field.name : field.id;
        if (!fieldId) return;

        const errorEl = document.querySelector<HTMLSpanElement>(`span[data-error-for="${CSS.escape(fieldId)}"]`);
        if (!errorEl || errorEl.hidden) return;

        const row = field.closest('.form-row');
        if (row) {
            row.classList.remove('woocommerce-validated');
            row.classList.add('woocommerce-invalid');
        }

        field.setAttribute('aria-invalid', 'true');
        updateAriaDescribedBy(field, errorEl.id, null);
    };

    const validateOnEvent = (event: Event): void => {
        const field = resolveEventField(event);
        if (!field) return;

        queueMicrotask(() => {
            const isRequired = field.required || field.closest('.validate-required') !== null;
            validateField(field, form, isRequired);
        });
    };

    // Live error clearing on input: once a previously invalid field becomes valid, clear immediately.
    const clearValidOnInput = (event: Event): void => {
        const field = resolveEventField(event);
        if (!field) return;

        const fieldId = field.type === 'radio' ? field.name : field.id;
        if (!fieldId) return;

        const errorEl = document.querySelector<HTMLSpanElement>(`span[data-error-for="${CSS.escape(fieldId)}"]`);
        const hasVisibleError = Boolean(errorEl && !errorEl.hidden);
        if (!hasVisibleError) return;

        queueMicrotask(() => {
            const isRequired = field.required || field.closest('.validate-required') !== null;
            validateField(field, form, isRequired);
        });
    };

    // Strip leading trunk zeroes from Brazilian phone fields in capture phase (before input masks).
    form.addEventListener(
        'input',
        (event) => {
            if (event.target instanceof HTMLInputElement && BRAZILIAN_PHONE_FIELD_IDS.has(event.target.id)) {
                normalizeBRPhoneInput(event.target);
            }
        },
        true
    );

    form.addEventListener('change', (event) => {
        if (event.target instanceof Element && event.target.id === 'billing_persontype') {
            ['billing_cpf', 'billing_cnpj'].forEach((id) => {
                const docField = form.querySelector<CheckoutField>(`#${id}`);
                if (docField) clearError(id, docField);
            });
        }

        validateOnEvent(event);
    });
    form.addEventListener('blur', validateOnEvent, true);
    form.addEventListener('focusout', validateOnEvent);
    form.addEventListener('input', clearValidOnInput);

    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('country_to_state_changed', (_event: unknown, _country: unknown, $wrapper: unknown) => {
            const wrapperEl =
                $wrapper && typeof $wrapper === 'object' && 0 in ($wrapper as Record<number, unknown>)
                    ? (($wrapper as Record<number, unknown>)[0] as ParentNode | undefined)
                    : undefined;
            clearStaleCountryErrors(wrapperEl ?? form);
        });

        // Re-sync ARIA & invalid classes after WooCommerce's delegated validate_field handler runs.
        jQuery(() => {
            const $form = jQuery(form);
            $form.on('validate focusout change input', (event: unknown) => {
                const field = event instanceof Event ? resolveEventField(event) : null;
                if (field) {
                    syncErrorAriaAndClasses(field);
                    return;
                }

                const resolved = resolveTargetField((event as { target?: unknown } | null)?.target);
                if (resolved) {
                    syncErrorAriaAndClasses(resolved);
                }
            });
        });
    }
}

/**
 * Initialize checkout submission validation, in-flight update guards, and field event handlers.
 */
export function initCheckoutValidation(): void {
    const form = document.querySelector<HTMLFormElement>('form.checkout, form.woocommerce-checkout');
    if (!form) return;

    const activeUpdateXhrs = new Set<unknown>();
    let pendingUpdateCheckoutAt = 0;

    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('update_checkout', () => {
            pendingUpdateCheckoutAt = performance.now();
        });

        jQuery(document.body).on('updated_checkout checkout_error', () => {
            pendingUpdateCheckoutAt = 0;
        });

        jQuery(document).on('ajaxSend', (_e: unknown, jqXhr: unknown, settings: unknown) => {
            const url = (settings as { url?: string } | null)?.url ?? '';
            if (url.includes('wc-ajax=update_order_review')) {
                pendingUpdateCheckoutAt = 0;
                activeUpdateXhrs.add(jqXhr);
            }
        });

        jQuery(document).on('ajaxComplete', (_e: unknown, jqXhr: unknown) => {
            activeUpdateXhrs.delete(jqXhr);
        });
    }

    const isCheckoutUpdateInProgress = (): boolean =>
        activeUpdateXhrs.size > 0 ||
        (pendingUpdateCheckoutAt > 0 && performance.now() - pendingUpdateCheckoutAt < 250) ||
        isCouponActionInProgress();

    const guardSubmission = (event: Event): void => {
        if (isCheckoutUpdateInProgress()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        try {
            if (validateFields(form)) return;

            event.preventDefault();
            event.stopImmediatePropagation();
            focusFirstInvalidField(form);
        } catch (error) {
            console.error('Checkout client validation error:', error);
        }
    };

    const handlePlaceOrderClick = (event: MouseEvent): void => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('#place_order, .ppcp-dcc-order-button, .ppcp-axo-order-button');
        if (!trigger) return;

        guardSubmission(event);
    };

    form.addEventListener('submit', guardSubmission, true);
    form.addEventListener('click', handlePlaceOrderClick, true);

    if (typeof jQuery !== 'undefined') {
        jQuery(() => {
            jQuery(form).on('checkout_place_order', () => !isCheckoutUpdateInProgress());
        });
    }

    attachFieldHandlers(form);
}
