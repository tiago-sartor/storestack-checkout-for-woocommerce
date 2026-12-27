/**
 * ui.ts
 * UI coordinator:
 *  - Opens / closes the native HTML5 `<dialog id="checkout-login-dialog">`
 *  - Prevents accidental form submissions on Enter (coupon input excluded)
 *  - Syncs the real-time order total shown in the mobile summary bar on `updated_checkout`
 *  - Relocates top-level checkout notices into `#checkout-notices-slot`
 *  - Switches address containers between `layout-brazil` and `layout-international`
 *  - Syncs optional `#order_comments` textarea disabled state with `#order-notes`
 */

/**
 * Initialize the native `<dialog>` login modal.
 * Tracks pointerdown origin so dragging text out to the backdrop does not dismiss the dialog.
 */
export function initLoginDialog(): void {
    const dialog = document.getElementById('checkout-login-dialog') as HTMLDialogElement | null;
    if (!dialog) return;

    const focusPrimaryInput = (): void => {
        const username = dialog.querySelector<HTMLInputElement>('#username');
        const password = dialog.querySelector<HTMLInputElement>('#password');
        const target = username && username.value.trim() !== '' && password ? password : username;
        target?.focus();
    };

    if (dialog.dataset.open === 'true') {
        dialog.showModal();
        focusPrimaryInput();
    }

    document.querySelectorAll<HTMLElement>('[data-open-login-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            dialog.showModal();
            focusPrimaryInput();
        });
    });

    dialog.querySelectorAll<HTMLElement>('[data-close-login-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => dialog.close());
    });

    let pointerDownOnBackdrop = false;
    dialog.addEventListener('pointerdown', (e) => {
        pointerDownOnBackdrop = e.target === dialog;
    });

    dialog.addEventListener('click', (e) => {
        if (pointerDownOnBackdrop && e.target === dialog) {
            dialog.close();
        }
        pointerDownOnBackdrop = false;
    });

    // Open dialog when clicking "click here to login" inside WooCommerce registration error notices.
    document.addEventListener(
        'click',
        (e) => {
            const showLogin = e.target instanceof Element && e.target.closest('a.showlogin');
            if (showLogin) {
                e.preventDefault();
                e.stopPropagation();
                if (!dialog.open) {
                    dialog.showModal();
                    focusPrimaryInput();
                }
            }
        },
        true
    );
}

/**
 * Prevent unintentional form submission when pressing Enter in text inputs
 * across both checkout and pay-for-order forms (coupon input excluded).
 */
export function preventEnterSubmit(): void {
    const form = document.querySelector<HTMLFormElement>('form.woocommerce-checkout, form#order_review');
    if (!form) return;

    form.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;

        const target = e.target as HTMLElement;
        const tag = target.tagName.toLowerCase();
        const type = (target as HTMLInputElement).type?.toLowerCase();

        const isTextInput =
            tag === 'input' &&
            target.id !== 'coupon_code' &&
            !['submit', 'button', 'image', 'reset', 'checkbox', 'radio'].includes(type) &&
            !target.classList.contains('select2-search__field');

        if (isTextInput) {
            e.preventDefault();
        }
    });
}

/**
 * Sync the mobile order summary total badge whenever WooCommerce fires `updated_checkout`.
 */
export function initMobileTotalSync(): void {
    const mobileTotalEl = document.getElementById('checkout-mobile-total');
    if (!mobileTotalEl) return;

    const syncTotal = (): void => {
        const totalEl = document.querySelector<HTMLElement>('#order_review .order-total .woocommerce-Price-amount');
        if (totalEl) {
            mobileTotalEl.innerHTML = totalEl.outerHTML;
        }
    };

    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('updated_checkout', syncTotal);
    }

    syncTotal();
}

/**
 * Collapse the Order Summary `<details>` accordion by default on mobile (`< 1024px`)
 * while keeping it open on desktop (`>= 1024px`) and reopening automatically when
 * resizing from mobile to desktop.
 */
export function initOrderSummaryAccordion(): void {
    const details = document.querySelector<HTMLDetailsElement>('details.checkout-order-summary-details');
    if (!details) return;

    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    // Collapsed by default on mobile (< 1024px), open on desktop (>= 1024px).
    details.open = desktopQuery.matches;

    const ensureOpenOnDesktop = (): void => {
        if (desktopQuery.matches && !details.open) {
            details.open = true;
        }
    };

    desktopQuery.addEventListener('change', ensureOpenOnDesktop);
    details.addEventListener('toggle', ensureOpenOnDesktop);
}

/**
 * Keep top-level checkout notices inside `#checkout-notices-slot`.
 *
 * Watches direct children of `form` and notices injected immediately preceding `form`
 * without hijacking unrelated elements inside `<main>`.
 */
export function initCheckoutNoticesSlot(): void {
    const form = document.querySelector<HTMLFormElement>('form.checkout, form#order_review');
    const slot = document.getElementById('checkout-notices-slot');
    if (!form || !slot) return;

    const noticeSelector =
        '.woocommerce-NoticeGroup, .woocommerce-notices-wrapper, .woocommerce-error, .woocommerce-message, .woocommerce-info, .woocommerce-notice, .wc-block-components-notice-banner';

    const moveIfNotice = (node: Node, requirePrecedingForm: boolean): HTMLElement | null => {
        if (!(node instanceof HTMLElement) || node === slot || !node.matches(noticeSelector)) {
            return null;
        }

        if (requirePrecedingForm && node.nextElementSibling !== form) {
            return null;
        }

        slot.appendChild(node);
        return node;
    };

    Array.from(form.children).forEach((child) => {
        moveIfNotice(child, false);
    });

    if (form.previousElementSibling) {
        moveIfNotice(form.previousElementSibling, true);
    }

    const observer = new MutationObserver((mutations) => {
        let movedNotice: HTMLElement | null = null;

        for (const mutation of mutations) {
            const isParentContainer = mutation.target === form.parentElement;
            for (const node of mutation.addedNodes) {
                const moved = moveIfNotice(node, isParentContainer);
                if (moved) {
                    movedNotice = moved;
                }
            }
        }

        if (movedNotice && typeof jQuery !== 'undefined' && typeof jQuery.scroll_to_notices === 'function') {
            const $scrollTarget = jQuery('html, body');
            if ($scrollTarget.is(':animated')) {
                $scrollTarget.stop(true);
                jQuery.scroll_to_notices(jQuery(movedNotice));
            }
        }
    });

    observer.observe(form, { childList: true });
    if (form.parentElement) {
        observer.observe(form.parentElement, { childList: true });
    }
}

/**
 * Sync each address `.checkout-fields-flow` container between `layout-brazil`
 * and `layout-international` whenever its country field changes.
 */
export function initAddressLayoutSync(): void {
    const syncAll = (): void => {
        document
            .querySelectorAll<HTMLSelectElement | HTMLInputElement>('#billing_country, #shipping_country')
            .forEach((countryField) => {
                const flow = countryField.closest<HTMLElement>('.checkout-fields-flow');
                if (!flow) return;

                const isBrazil = countryField.value === 'BR';
                flow.classList.toggle('layout-brazil', isBrazil);
                flow.classList.toggle('layout-international', !isBrazil);
            });
    };

    document
        .querySelectorAll<HTMLSelectElement | HTMLInputElement>('#billing_country, #shipping_country')
        .forEach((countryField) => {
            countryField.addEventListener('change', syncAll);
        });

    if (typeof jQuery !== 'undefined') {
        jQuery(document.body).on('country_to_state_changed updated_checkout', syncAll);
    }

    syncAll();
}

/**
 * Sync the optional `#order_comments` textarea disabled state with the `#order-notes` checkbox
 * so unchecked/hidden notes are not submitted while preserving typed text if re-checked.
 */
export function initOrderNotesToggle(): void {
    const checkbox = document.getElementById('order-notes') as HTMLInputElement | null;
    const textarea = document.getElementById('order_comments') as HTMLTextAreaElement | null;
    if (!checkbox || !textarea) return;

    const sync = (): void => {
        textarea.disabled = !checkbox.checked;
    };

    checkbox.addEventListener('change', () => {
        sync();
        if (checkbox.checked) {
            textarea.focus();
        }
    });

    window.addEventListener('pageshow', sync);
    sync();
}
