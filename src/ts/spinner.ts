/**
 * spinner.ts
 * Delegates checkout loading states directly to WooCommerce's native jQuery blockUI,
 * styled via Tailwind CSS in src/input.css.
 */

const BLOCK_UI_OPTIONS: Record<string, unknown> = {
    message: null,
    overlayCSS: {
        background: '#fff',
        opacity: 0,
    },
};

const BLOCKED_SECTIONS_SELECTOR = [
    'form.checkout',
    'form#order_review',
    '.woocommerce-checkout-review-order',
    '.woocommerce-checkout-review-order-table',
    '.woocommerce-checkout-payment',
].join(', ');

/**
 * Block the order summary section using WooCommerce's native blockUI.
 * Used by non-jQuery fetch requests such as coupon apply/remove.
 */
export function beginAjaxLoading(): void {
    if (typeof jQuery === 'undefined') return;
    jQuery('.woocommerce-checkout-review-order').block?.(BLOCK_UI_OPTIONS);
}

/**
 * Unblock the order summary section using WooCommerce's native blockUI.
 */
export function endAjaxLoading(): void {
    if (typeof jQuery === 'undefined') return;
    jQuery('.woocommerce-checkout-review-order').unblock?.();
}

/**
 * Clear any lingering blockUI overlays or `.processing` classes when the browser
 * restores a checkout or pay-for-order page from the back-forward cache.
 */
export function initLoadingSpinner(): void {
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || typeof jQuery === 'undefined') return;

        jQuery(BLOCKED_SECTIONS_SELECTOR).unblock?.();
        jQuery(BLOCKED_SECTIONS_SELECTOR).removeClass('processing');
    });
}
