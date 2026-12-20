/**
 * ui.ts
 * UI coordinator:
 *  - Opens / closes the native HTML5 <dialog id="checkout-login-dialog">
 *  - Prevents accidental form submissions on Enter (coupon input excluded)
 *  - Syncs the real-time order total shown in the mobile summary bar
 *    whenever WooCommerce fires the `updated_checkout` event
 *  - Relocates top-level checkout notices into `#checkout-notices-slot`
 *  - Switches address containers between `layout-brazil` and
 *    `layout-international` when the selected country changes.
 */

/**
 * Initialize the native <dialog> login modal.
 * Handles open triggers, close button, backdrop click, and ESC key
 * (ESC is natively handled by <dialog>, so we don't need to re-implement it).
 */
export function initLoginDialog(): void {
    const dialog = document.getElementById('checkout-login-dialog') as HTMLDialogElement | null;
    if (!dialog) return;

    if (dialog.dataset.open === 'true') {
        dialog.showModal();
    }

    // Open triggers: any element with [data-open-login-dialog].
    document.querySelectorAll<HTMLElement>('[data-open-login-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            dialog.showModal();
        });
    });

    // Close button inside the dialog.
    dialog.querySelectorAll<HTMLElement>('[data-close-login-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => dialog.close());
    });

    // Close on backdrop click (click outside the dialog box).
    dialog.addEventListener('click', (e) => {
        // The dialog element itself fills the viewport; the inner box is a child.
        // If the click target is the <dialog> element (i.e., the backdrop area), close it.
        if (e.target === dialog) {
            dialog.close();
        }
    });

    // ==== Open dialog when clicking elements with the 'showlogin' class. ====
    // An unsuccessful registration with an already existing email triggers an error notice
    // with a 'click here to login' link, so we need to handle that case as well.
    document.addEventListener('click', (e) => {
        const showLogin = e.target instanceof Element && e.target.closest('a.showlogin');
        if (showLogin) {
            e.preventDefault();
            e.stopPropagation();
            if (!dialog.open) dialog.showModal();
        }
    }, true);
}

/**
 * Prevent unintentional form submission when the user presses Enter
 * anywhere in the checkout form, except on the coupon input (which is
 * handled by coupon.ts) and submit buttons.
 */
export function preventEnterSubmit(): void {
    const form = document.querySelector<HTMLFormElement>('form.woocommerce-checkout');
    if (!form) return;

    form.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;

        const target = e.target as HTMLElement;
        const tag = target.tagName.toLowerCase();
        const type = (target as HTMLInputElement).type?.toLowerCase();

        const isTextInput =
            tag === 'input'            
            && target.id !== 'coupon_code' // Allow Enter on the coupon code input — handled by coupon.ts.
            && !['submit', 'button', 'image', 'reset', 'checkbox', 'radio'].includes(type)
            && !target.classList.contains('select2-search__field');

        if (!isTextInput) return;
        e.preventDefault();
    });
}

/**
 * Sync the mobile order summary total badge whenever WooCommerce updates
 * the checkout (e.g., after a coupon is applied or shipping is selected).
 *
 * WooCommerce fires the jQuery-based `updated_checkout` event on document.body
 * after every AJAX refresh of the order review table.
 */
export function initMobileTotalSync(): void {
    const mobileTotalEl = document.getElementById('checkout-mobile-total');
    if (!mobileTotalEl) return;

    const syncTotal = (): void => {
        // The order total is rendered inside .order-total .woocommerce-Price-amount
        const totalEl = document.querySelector<HTMLElement>(
            '.order-total .woocommerce-Price-amount'
        );
        if (totalEl) {
            mobileTotalEl.innerHTML = totalEl.outerHTML;
        }
    };

    // Listen via jQuery (WooCommerce classic checkout uses jQuery events).
    if (typeof jQuery !== 'undefined') {
        (jQuery as any)(document.body).on('updated_checkout', syncTotal);
    }

    // Also run once on load to populate the badge immediately.
    syncTotal();
}

/**
 * Keep top-level checkout notices inside `#checkout-notices-slot`.
 *
 * WooCommerce classic `checkout.js` prepends AJAX notices directly onto
 * `form.checkout`. Watching only direct children (`childList: true`, no
 * `subtree`) relocates those top-level notices into the slot while leaving
 * gateway notices rendered inside `#payment` untouched.
 */
export function initCheckoutNoticesSlot(): void {
    const form = document.querySelector<HTMLFormElement>('form.checkout, form#order_review');
    const slot = document.getElementById('checkout-notices-slot');
    if (!form || !slot) return;

    const noticeSelector =
        '.woocommerce-NoticeGroup, .woocommerce-notices-wrapper, .woocommerce-error, .woocommerce-message, .woocommerce-info, .wc-block-components-notice-banner';

    const moveIfNotice = (node: Node): HTMLElement | null => {
        if (node instanceof HTMLElement && node !== slot && node.matches(noticeSelector)) {
            slot.appendChild(node);
            return node;
        }
        return null;
    };

    // Relocate any notices already inserted as direct children of form.checkout
    // or as siblings right next to form.checkout (e.g. WC remove_coupon uses .before()).
    const observedContainers: HTMLElement[] = [form];
    if (form.parentElement) {
        observedContainers.push(form.parentElement);
    }

    observedContainers.forEach((container) => {
        Array.from(container.children).forEach((child) => {
            moveIfNotice(child);
        });
    });

    const observer = new MutationObserver((mutations) => {
        let movedNotice: HTMLElement | null = null;

        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                const moved = moveIfNotice(node);
                if (moved) {
                    movedNotice = moved;
                }
            }
        }

        // If WooCommerce started scrolling to the old top-of-form position,
        // redirect the scroll animation to the relocated notice inside the slot.
        if (movedNotice && typeof jQuery !== 'undefined' && typeof jQuery.scroll_to_notices === 'function') {
            const $scrollTarget = jQuery('html, body');
            if ($scrollTarget.is(':animated')) {
                $scrollTarget.stop(true);
                jQuery.scroll_to_notices(jQuery(movedNotice));
            }
        }
    });

    observedContainers.forEach((container) => {
        observer.observe(container, { childList: true });
    });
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
 * Sync the `#order_comments` textarea disabled state with the `#order-notes` checkbox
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