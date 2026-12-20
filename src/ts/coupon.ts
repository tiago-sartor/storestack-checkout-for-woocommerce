/**
 * coupon.ts
 * AJAX coupon handler — submits coupon code to WooCommerce, renders notices
 * directly above #coupon_code, preserves typed input across update_order_review,
 * and fires standard WC checkout update events so totals refresh.
 */

import { beginAjaxLoading, endAjaxLoading } from './spinner';

const COUPON_NOTICES_SLOT_ID = 'checkout-coupon-notices';

export function initCoupon(): void {
    const form = document.querySelector<HTMLFormElement>('form.checkout');
    if (!form) return;

    const i18n = window.storeStackCheckout?.i18n?.coupon;
    let isApplying = false;
    let pendingNoticeHtml: string | null = null;
    let preservedCouponCode = '';
    let shouldRestoreCouponFocus = false;
    let clearInputAfterUpdate = false;

    const getCouponInput = (): HTMLInputElement | null =>
        document.getElementById('coupon_code') as HTMLInputElement | null;

    const getCouponNoticesSlot = (): HTMLElement | null =>
        document.getElementById(COUPON_NOTICES_SLOT_ID);

    const clearCouponNotice = (): void => {
        const slot = getCouponNoticesSlot();
        if (slot) {
            slot.innerHTML = '';
        }

        const input = getCouponInput();
        if (input) {
            input.classList.remove('has-error');
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }
    };

    const renderCouponNotice = (html: string, isError: boolean): void => {
        clearCouponNotice();

        const slot = getCouponNoticesSlot();
        const input = getCouponInput();

        if (slot) {
            slot.insertAdjacentHTML('afterbegin', html);
        } else {
            const fallbackSlot = document.getElementById('checkout-notices-slot') ?? form;
            fallbackSlot.insertAdjacentHTML('afterbegin', html);
        }

        if (isError && input) {
            input.classList.add('has-error');
            input.setAttribute('aria-invalid', 'true');
            if (slot) {
                input.setAttribute('aria-describedby', COUPON_NOTICES_SLOT_ID);
            }

            const scrollTarget = slot ?? input;
            scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            input.focus({ preventScroll: true });
        }
    };

    form.addEventListener('click', (e) => {
        const target = e.target as HTMLElement | null;
        if (target?.closest('#apply_coupon') !== null) {
            e.preventDefault();
            const input = getCouponInput();
            if (input) {
                applyCoupon(input.value);
            }
        }
    });

    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            const target = e.target as HTMLInputElement;
            if (target.id === 'coupon_code') {
                e.preventDefault();
                applyCoupon(target.value);
            }
        }
    });

    form.addEventListener('input', (e) => {
        const target = e.target as HTMLElement | null;
        if (target?.id === 'coupon_code') {
            clearCouponNotice();
        }
    });

    // Preserve typed coupon code (and re-apply pending coupon notice) across WC fragment refreshes.
    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('update_checkout', () => {
            const input = getCouponInput();
            if (clearInputAfterUpdate) {
                preservedCouponCode = '';
                shouldRestoreCouponFocus = false;
                clearInputAfterUpdate = false;
                return;
            }
            if (input) {
                preservedCouponCode = input.value;
                shouldRestoreCouponFocus = document.activeElement === input;
            }
        });

        jQuery(document.body).on('updated_checkout', () => {
            const input = getCouponInput();
            if (input && preservedCouponCode !== '') {
                input.value = preservedCouponCode;
                if (shouldRestoreCouponFocus) {
                    input.focus({ preventScroll: true });
                }
            }
            preservedCouponCode = '';
            shouldRestoreCouponFocus = false;

            if (pendingNoticeHtml !== null) {
                const htmlToRender = pendingNoticeHtml;
                pendingNoticeHtml = null;
                renderCouponNotice(htmlToRender, false);
            }
        });
    }

    /**
     * Apply a coupon via WooCommerce AJAX.
     * @param code - Coupon code entered by the customer.
     */
    const applyCoupon = (code: string): void => {
        handleCoupon('apply_coupon', code);
    };

    /**
     * Handle coupon application via WooCommerce AJAX.
     * @param action - WooCommerce wc-ajax endpoint action.
     * @param code - Coupon code string.
     */
    const handleCoupon = async (action: string, code: string): Promise<void> => {
        if (isApplying || typeof wc_checkout_params === 'undefined') return;
        isApplying = true;

        const email = document.getElementById('billing_email') as HTMLInputElement | null;
        const input = getCouponInput();
        const button = document.getElementById('apply_coupon') as HTMLButtonElement | null;

        const url = wc_checkout_params.wc_ajax_url.toString().replace('%%endpoint%%', action);
        const params = new URLSearchParams({
            coupon_code: code,
            billing_email: email?.value ?? '',
            security: wc_checkout_params[action + '_nonce'] ?? '',
        });

        let html = '';
        let hasError = false;
        let shouldTriggerCheckoutUpdate = false;

        try {
            if (button) button.disabled = true;
            beginAjaxLoading();

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: params,
            });

            // WooCommerce returns HTML notices directly.
            html = await response.text();

            if (!response.ok || html.trim() === '-1' || html.trim() === '0' || html.trim() === '') {
                throw new Error(`Unexpected server/nonce response (HTTP ${response.status})`);
            }

            hasError = html.includes('woocommerce-error') || html.includes('is-error');

            if (hasError) {
                renderCouponNotice(html, true);
                jQuery(document.body).trigger('errored_coupon_in_checkout', [code, html]);
            } else {
                pendingNoticeHtml = html;
                clearInputAfterUpdate = true;
                if (input) input.value = '';
                shouldTriggerCheckoutUpdate = true;
                jQuery(document.body).trigger('applied_coupon_in_checkout', [code]);
            }
        } catch (error) {
            const message = i18n?.error || 'An error occurred while applying the coupon. Please try again.';
            const div = document.createElement('div');
            div.className = 'woocommerce-error';
            div.setAttribute('role', 'alert');
            div.textContent = message;

            renderCouponNotice(div.outerHTML, true);

            jQuery(document.body).trigger('errored_coupon_in_checkout', [code, div.outerHTML]);
            console.error('Coupon application failed:', error);
        } finally {
            isApplying = false;
            if (button) button.disabled = false;
            endAjaxLoading();

            if (shouldTriggerCheckoutUpdate) {
                jQuery(document.body).trigger('update_checkout', [{ update_shipping_method: false }]);
            }
        }
    };
}
