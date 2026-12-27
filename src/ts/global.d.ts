/**
 * global.d.ts
 * Ambient type declarations for globals injected by WordPress/WooCommerce.
 */

// jQuery — loaded by WordPress core before our scripts run.
declare const jQuery: ((...args: unknown[]) => JQueryInstance) & {
    (selector: unknown): JQueryInstance;
    scroll_to_notices?: (scrollElement: JQueryInstance) => void;
};

interface JQueryInstance {
    on(event: string, handler: (...args: unknown[]) => void): JQueryInstance;
    one(event: string, handler: (...args: unknown[]) => void): JQueryInstance;
    off(event: string, handler?: (...args: unknown[]) => void): JQueryInstance;
    trigger(event: string, extraParameters?: unknown[]): JQueryInstance;
    is(selector: string): boolean;
    stop(clearQueue?: boolean): JQueryInstance;
    block?: (options?: Record<string, unknown>) => JQueryInstance;
    unblock?: () => JQueryInstance;
    addClass(className: string): JQueryInstance;
    removeClass(className: string): JQueryInstance;
    [key: string]: unknown;
}

// wc_checkout_params — localized by WooCommerce classic checkout.
declare const wc_checkout_params: {
    wc_ajax_url: string;
    apply_coupon_nonce?: string;
    remove_coupon_nonce?: string;
    [key: string]: string | undefined;
};

// WordPress Block Editor globals (loaded on block editor screens).
interface WpEditorGlobals {
    hooks?: {
        addFilter: (
            hookName: string,
            namespace: string,
            callback: (...args: unknown[]) => unknown,
            priority?: number
        ) => void;
    };
    element?: {
        createElement: (
            type: unknown,
            props: Record<string, unknown> | null,
            ...children: unknown[]
        ) => unknown;
    };
    blockEditor?: {
        useBlockProps: (props?: Record<string, unknown>) => Record<string, unknown>;
    };
}

interface StoreStackBrazilianValidationConfig {
    enabled?: boolean;
    validateCpf?: boolean;
    validateCnpj?: boolean;
    onlyBrazil?: boolean;
}

// storeStackCheckout / storeStackCheckoutBlockEditor — localized by class-checkout.php.
interface Window {
    wp?: WpEditorGlobals;
    storeStackCheckout?: {
        brazilianValidation?: StoreStackBrazilianValidationConfig;
        i18n?: {
            validation?: {
                required?: string;
                invalid?: string;
            };
            coupon?: {
                error?: string;
                removeError?: string;
            };
        };
    };
    storeStackCheckoutBlockEditor?: {
        title?: string;
        badge?: string;
        description?: string;
    };
}
