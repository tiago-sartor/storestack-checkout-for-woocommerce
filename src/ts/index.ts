/**
 * index.ts
 * Main entry point for assets/js/checkout.js
 * Initializes all core checkout UI modules safely even under delayed/deferred script execution.
 */

import { initCoupon } from './coupon';
import { initGatewayIntegrations } from './gateways';
import { initLoadingSpinner } from './spinner';
import {
    initAddressLayoutSync,
    initCheckoutNoticesSlot,
    initLoginDialog,
    initMobileTotalSync,
    initOrderNotesToggle,
    initOrderSummaryAccordion,
    preventEnterSubmit,
} from './ui';
import { initCheckoutValidation } from './validation';

let initialized = false;

function initStoreStackCheckout(): void {
    if (initialized) return;
    initialized = true;

    initCheckoutNoticesSlot();
    initOrderSummaryAccordion();
    initLoadingSpinner();
    initGatewayIntegrations();
    initAddressLayoutSync();
    initCheckoutValidation();
    initLoginDialog();
    initOrderNotesToggle();
    preventEnterSubmit();
    initMobileTotalSync();
    initCoupon();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStoreStackCheckout, { once: true });
} else {
    initStoreStackCheckout();
}
