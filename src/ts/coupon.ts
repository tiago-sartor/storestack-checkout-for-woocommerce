/**
 * coupon.ts
 * Unified AJAX handler for applying and removing WooCommerce checkout coupons.
 *
 * - Renders both apply and remove notices directly above `#coupon_code` inside
 *   `#checkout-coupon-notices` without wiping unrelated notices in `#checkout-notices-slot`.
 * - Preserves typed coupon input across background `update_order_review` refreshes.
 * - Keeps `.woocommerce-checkout-review-order` smoothly blocked across the follow-up
 *   `update_checkout` cycle and guarantees unblocking on errors or aborted refreshes.
 */

import { beginAjaxLoading, endAjaxLoading } from './spinner';

const COUPON_NOTICES_SLOT_ID = 'checkout-coupon-notices';

type CouponAction = 'apply_coupon' | 'remove_coupon';

let isRequestInFlight = false;
let awaitingFragmentRefresh = false;

/**
 * Determine whether a coupon request or its follow-up fragment refresh is currently in flight.
 */
export function isCouponActionInProgress(): boolean {
    return isRequestInFlight || awaitingFragmentRefresh;
}

export function initCoupon(): void {
    const form = document.querySelector<HTMLFormElement>('form.checkout');
    if (!form) return;

    const i18n = window.storeStackCheckout?.i18n?.coupon;

    let pendingNoticeHtml: string | null = null;
    let preservedCouponCode = '';
    let shouldRestoreCouponFocus = false;
    let clearInputAfterUpdate = false;

    const getCouponInput = (): HTMLInputElement | null =>
        document.getElementById('coupon_code') as HTMLInputElement | null;

    const getCouponNoticesSlot = (): HTMLElement | null =>
        document.getElementById(COUPON_NOTICES_SLOT_ID);

    const buildErrorNoticeHtml = (message: string): string => {
        const div = document.createElement('div');
        div.className = 'woocommerce-error';
        div.setAttribute('role', 'alert');
        div.textContent = message;
        return div.outerHTML;
    };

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

    const renderCouponNotice = (html: string, isError: boolean, focusInput: boolean): void => {
        clearCouponNotice();

        const slot = getCouponNoticesSlot();
        const input = getCouponInput();
        const targetSlot = slot ?? document.getElementById('checkout-notices-slot') ?? form;

        targetSlot.insertAdjacentHTML('afterbegin', html);

        if (isError && input) {
            const summaryDetails = input.closest<HTMLDetailsElement>('details.checkout-order-summary-details');
            if (summaryDetails && !summaryDetails.open) {
                summaryDetails.open = true;
            }

            input.classList.add('has-error');
            input.setAttribute('aria-invalid', 'true');
            if (slot) {
                input.setAttribute('aria-describedby', COUPON_NOTICES_SLOT_ID);
            }

            const scrollTarget = slot ?? input;
            scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            input.focus({ preventScroll: true });
            return;
        }

        if (focusInput && input) {
            input.focus({ preventScroll: true });
        }
    };

    const finishFragmentRefresh = (renderPending: boolean): void => {
        const wasAwaiting = awaitingFragmentRefresh;
        awaitingFragmentRefresh = false;

        if (wasAwaiting) {
            endAjaxLoading();
        }

        if (pendingNoticeHtml !== null) {
            const htmlToRender = pendingNoticeHtml;
            pendingNoticeHtml = null;
            if (renderPending) {
                renderCouponNotice(htmlToRender, false, true);
            }
        }
    };

    // Intercept apply button and remove-coupon links in capture phase so WooCommerce core's
    // delegated document.body click handler does not duplicate remove_coupon requests.
    form.addEventListener(
        'click',
        (e) => {
            const target = e.target as HTMLElement | null;
            if (!target) return;

            if (target.closest('#apply_coupon') !== null) {
                e.preventDefault();
                const input = getCouponInput();
                if (input) {
                    void requestCouponAction('apply_coupon', input.value);
                }
                return;
            }

            const removeLink = target.closest<HTMLAnchorElement>('a.woocommerce-remove-coupon');
            if (removeLink) {
                e.preventDefault();
                e.stopPropagation();
                const couponCode = removeLink.dataset.coupon ?? '';
                if (couponCode) {
                    void requestCouponAction('remove_coupon', couponCode);
                }
            }
        },
        true
    );

    form.addEventListener(
        'keydown',
        (e) => {
            const target = e.target as HTMLElement | null;
            if (!target) return;

            if (e.key === 'Enter' && target.id === 'coupon_code') {
                e.preventDefault();
                void requestCouponAction('apply_coupon', (target as HTMLInputElement).value);
                return;
            }

            if (e.key === ' ' && target.closest('a.woocommerce-remove-coupon') !== null) {
                const removeLink = target.closest<HTMLAnchorElement>('a.woocommerce-remove-coupon');
                const couponCode = removeLink?.dataset.coupon ?? '';
                if (couponCode) {
                    e.preventDefault();
                    e.stopPropagation();
                    void requestCouponAction('remove_coupon', couponCode);
                }
            }
        },
        true
    );

    form.addEventListener('input', (e) => {
        const target = e.target as HTMLElement | null;
        if (target?.id === 'coupon_code' && target.getAttribute('aria-invalid') === 'true') {
            clearCouponNotice();
        }
    });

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
            if (input && preservedCouponCode !== '' && input.value === '') {
                input.value = preservedCouponCode;
                if (shouldRestoreCouponFocus) {
                    input.focus({ preventScroll: true });
                }
            }
            preservedCouponCode = '';
            shouldRestoreCouponFocus = false;

            finishFragmentRefresh(true);
        });

        jQuery(document.body).on('checkout_error', () => {
            finishFragmentRefresh(false);
        });

        // Guarantee unblock if WooCommerce's update_order_review XHR fails, and auto-reload on expired nonces.
        jQuery(document).on('ajaxComplete', (_event: unknown, jqXhr: unknown, settings: unknown) => {
            const url = (settings as { url?: string } | null)?.url ?? '';
            if (!url.includes('update_order_review')) return;

            const xhr = jqXhr as { status?: number; responseText?: string } | null;
            const status = xhr?.status ?? 200;
            const responseText = xhr?.responseText ?? '';

            if (status === 403 || responseText.trim() === '-1') {
                window.location.reload();
                return;
            }

            if (awaitingFragmentRefresh && (status === 0 || status >= 400)) {
                finishFragmentRefresh(false);
            }
        });
    }

    const buildRequestParams = (action: CouponAction, code: string): URLSearchParams => {
        if (action === 'remove_coupon') {
            return new URLSearchParams({
                coupon: code,
                security: wc_checkout_params.remove_coupon_nonce ?? '',
            });
        }

        const email = document.getElementById('billing_email') as HTMLInputElement | null;
        return new URLSearchParams({
            coupon_code: code,
            billing_email: email?.value ?? '',
            security: wc_checkout_params.apply_coupon_nonce ?? '',
        });
    };

    const requestCouponAction = async (action: CouponAction, code: string): Promise<void> => {
        if (isRequestInFlight || typeof wc_checkout_params === 'undefined') return;
        isRequestInFlight = true;

        const input = getCouponInput();
        const button = document.getElementById('apply_coupon') as HTMLButtonElement | null;
        const url = wc_checkout_params.wc_ajax_url.toString().replace('%%endpoint%%', action);
        const params = buildRequestParams(action, code);

        let shouldTriggerCheckoutUpdate = false;
        let isReloading = false;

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

            const html = await response.text();
            if (response.status === 403 || html.trim() === '-1') {
                isReloading = true;
                window.location.reload();
                return;
            }

            if (!response.ok || html.trim() === '0' || html.trim() === '') {
                throw new Error(`Unexpected server/nonce response (HTTP ${response.status})`);
            }

            const hasError =
                html.includes('woocommerce-error') ||
                html.includes('woocommerce-notice--error') ||
                html.includes('is-error');

            if (hasError) {
                renderCouponNotice(html, true, true);
                if (action === 'apply_coupon') {
                    jQuery(document.body).trigger('errored_coupon_in_checkout', [code, html]);
                }
            } else {
                pendingNoticeHtml = html;
                shouldTriggerCheckoutUpdate = true;

                if (action === 'apply_coupon') {
                    clearInputAfterUpdate = true;
                    if (input) input.value = '';
                    jQuery(document.body).trigger('applied_coupon_in_checkout', [code]);
                } else {
                    jQuery(document.body).trigger('removed_coupon_in_checkout', [code]);
                }
            }
        } catch (error) {
            const fallbackMessage =
                action === 'remove_coupon'
                    ? i18n?.removeError || 'An error occurred while removing the coupon. Please try again.'
                    : i18n?.error || 'An error occurred while applying the coupon. Please try again.';
            const noticeHtml = buildErrorNoticeHtml(fallbackMessage);

            renderCouponNotice(noticeHtml, true, true);
            if (action === 'apply_coupon') {
                jQuery(document.body).trigger('errored_coupon_in_checkout', [code, noticeHtml]);
            }
            console.error(`Coupon ${action} failed:`, error);
        } finally {
            if (isReloading) {
                return;
            }

            isRequestInFlight = false;

            if (shouldTriggerCheckoutUpdate) {
                // Keep .woocommerce-checkout-review-order blocked across update_checkout to avoid flicker.
                awaitingFragmentRefresh = true;
                jQuery(document.body).trigger('update_checkout', [{ update_shipping_method: false }]);
            } else {
                if (button) button.disabled = false;
                endAjaxLoading();
            }
        }
    };
}
