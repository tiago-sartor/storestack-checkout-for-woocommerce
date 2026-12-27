/**
 * gateways.ts
 * Frontend coordinator for official Stripe and PayPal Payments integrations:
 *  - Reveals `.storestack-express-checkout` only when a wallet button renders visibly
 *    (using off-flow collapse instead of `display: none` so async iframes still size and mount)
 *  - Recovers PayPal Smart Button wrappers if checkout initially loaded at a zero-total state
 *    and later became payable via AJAX (e.g. removing a 100% coupon after page reload)
 *  - Unblocks lingering payment/form overlays when gateway AJAX calls trigger `checkout_error`
 */

const EXPRESS_BUTTON_CANDIDATE_SELECTOR = [
    '#wc-stripe-express-checkout-element',
    '#wc-stripe-payment-request-wrapper',
    '#wc-stripe-payment-request-button',
    '.ppc-button-wrapper',
    'paypal-button',
    'paypal-pay-later-button',
    'venmo-button',
    'apple-pay-button',
    'google-pay-button',
    'iframe',
    'button',
].join(', ');

const EXPRESS_INTERACTIVE_SELECTOR = [
    'iframe',
    'button',
    'a',
    '[role="button"]',
    'paypal-button',
    'paypal-pay-later-button',
    'venmo-button',
    'apple-pay-button',
    'google-pay-button',
].join(', ');

const EXPRESS_IGNORED_SELECTOR = [
    '#wc-stripe-express-checkout-button-separator',
    '#wc-stripe-payment-request-button-separator',
].join(', ');

const PAYPAL_BUTTON_WRAPPER_SELECTOR = [
    '.ppc-button-wrapper',
    '#ppc-button-ppcp-gateway',
    '#ppc-button-ppcp-gateway-v6',
].join(', ');

const BLOCKED_GATEWAY_SELECTORS = [
    'form.checkout',
    'form#order_review',
    '.woocommerce-checkout-payment',
].join(', ');

/**
 * Determine whether the Express Checkout container holds at least one visibly rendered wallet button.
 */
function hasVisibleExpressContent(container: HTMLElement): boolean {
    const candidates = new Set<HTMLElement>();

    Array.from(container.children).forEach((child) => {
        if (child instanceof HTMLElement) {
            candidates.add(child);
        }
    });

    container.querySelectorAll<HTMLElement>(EXPRESS_BUTTON_CANDIDATE_SELECTOR).forEach((node) => {
        candidates.add(node);
    });

    for (const el of candidates) {
        if (el.hidden || el.matches(EXPRESS_IGNORED_SELECTOR)) continue;

        const style = window.getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden' || Number.parseFloat(style.opacity) === 0) {
            continue;
        }

        const rect = el.getBoundingClientRect();
        if (rect.height <= 4) continue;

        if (el.matches(EXPRESS_INTERACTIVE_SELECTOR)) {
            return true;
        }

        const nestedControl = el.querySelector<HTMLElement>(EXPRESS_INTERACTIVE_SELECTOR);
        if (nestedControl && !nestedControl.hidden && !nestedControl.matches(EXPRESS_IGNORED_SELECTOR)) {
            const nestedStyle = window.getComputedStyle(nestedControl);
            if (
                nestedStyle.display !== 'none' &&
                nestedStyle.visibility !== 'hidden' &&
                Number.parseFloat(nestedStyle.opacity) > 0 &&
                nestedControl.getBoundingClientRect().height > 4
            ) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Keep `.storestack-express-checkout` collapsed off-flow until a wallet button renders with real height.
 *
 * Avoids `hidden` / `display: none` so async cross-origin iframes (such as Stripe Express Checkout)
 * still receive column width, complete layout, and fire `ResizeObserver` when ready.
 */
function initExpressCheckoutVisibility(): void {
    const section = document.querySelector<HTMLElement>('.storestack-express-checkout');
    const buttonsContainer = section?.querySelector<HTMLElement>('.storestack-express-checkout__buttons') ?? null;
    if (!section || !buttonsContainer) return;

    let rafId: number | null = null;
    const observedElements = new WeakSet<Element>();

    let resizeObserver: ResizeObserver | null = null;

    const observeChildren = (): void => {
        if (!resizeObserver) return;

        if (!observedElements.has(buttonsContainer)) {
            observedElements.add(buttonsContainer);
            resizeObserver.observe(buttonsContainer);
        }

        buttonsContainer.querySelectorAll<HTMLElement>('*').forEach((child) => {
            if (!observedElements.has(child)) {
                observedElements.add(child);
                resizeObserver?.observe(child);
            }
        });
    };

    const setEmptyState = (isEmpty: boolean): void => {
        if (isEmpty) {
            section.dataset.expressEmpty = 'true';
            section.setAttribute('aria-hidden', 'true');
            section.inert = true;
        } else {
            delete section.dataset.expressEmpty;
            section.removeAttribute('aria-hidden');
            section.inert = false;
        }
    };

    const evaluate = (): void => {
        rafId = null;
        observeChildren();
        setEmptyState(!hasVisibleExpressContent(buttonsContainer));
    };

    const scheduleEvaluate = (): void => {
        if (rafId !== null) return;
        rafId = window.requestAnimationFrame(evaluate);
    };

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(scheduleEvaluate);
    }

    const mutationObserver = new MutationObserver(scheduleEvaluate);
    mutationObserver.observe(buttonsContainer, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['style', 'class', 'hidden'],
    });

    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('updated_checkout', scheduleEvaluate);
    }

    // Measure synchronously after initial layout; also re-check as async iframes mount.
    scheduleEvaluate();
}

/**
 * Reload once when checkout originally loaded at a zero-total state (no payment methods and no
 * PayPal button wrappers in DOM) and an AJAX update later reveals PayPal payment methods.
 *
 * Because `woocommerce_review_order_after_payment` is skipped during `update_order_review` AJAX,
 * PayPal's Smart Button wrappers and SDK scripts cannot mount unless the page reloads once.
 */
function initPayPalZeroTotalRecovery(): void {
    if (typeof jQuery === 'undefined') return;

    const form = document.querySelector<HTMLFormElement>('form.checkout');
    if (!form) return;

    const startedWithoutPaymentMethods = form.querySelector('ul.wc_payment_methods') === null;
    const startedWithoutPayPalWrappers = document.querySelector(PAYPAL_BUTTON_WRAPPER_SELECTOR) === null;
    if (!startedWithoutPaymentMethods || !startedWithoutPayPalWrappers) return;

    let reloading = false;

    jQuery(document.body).on('updated_checkout', () => {
        if (reloading) return;

        const hasPayPalGateway = form.querySelector('input[name="payment_method"][value^="ppcp-"]') !== null;
        const hasPayPalWrapper = document.querySelector(PAYPAL_BUTTON_WRAPPER_SELECTOR) !== null;

        if (hasPayPalGateway && !hasPayPalWrapper) {
            reloading = true;
            window.location.reload();
        }
    });
}

/**
 * Clear lingering blockUI overlays and `.processing` classes after gateway AJAX errors.
 */
function initCheckoutErrorUnblockGuard(): void {
    if (typeof jQuery === 'undefined') return;

    jQuery(document.body).on('checkout_error', () => {
        const $targets = jQuery(BLOCKED_GATEWAY_SELECTORS);
        $targets.removeClass('processing');
        $targets.unblock?.();
    });
}

/**
 * Initialize all payment gateway frontend compatibility modules.
 */
export function initGatewayIntegrations(): void {
    initExpressCheckoutVisibility();
    initPayPalZeroTotalRecovery();
    initCheckoutErrorUnblockGuard();
}
