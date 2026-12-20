/**
 * block-checkout-editor.ts
 * Gutenberg editor placeholder for the replacement `woocommerce/checkout` block.
 * Keeps block save markup compatible with WooCommerce so deactivating StoreStack
 * restores the native WooCommerce Checkout Block seamlessly.
 */

(() => {
    const wp = window.wp;
    if (!wp?.blocks || !wp?.element || !wp?.blockEditor) {
        return;
    }

    const { registerBlockType } = wp.blocks;
    const { createElement: el } = wp.element;
    const { useBlockProps } = wp.blockEditor;
    const config = window.storeStackCheckoutBlockEditor ?? {};

    const title = config.title || 'StoreStack Checkout';
    const badge = config.badge || 'Checkout Block';
    const description =
        config.description ||
        'StoreStack Checkout replaces the native WooCommerce Checkout block and renders the classic [woocommerce_checkout] shortcode on the checkout page. For full compatibility with third-party extensions and payment gateways, we recommend switching to the classic [woocommerce_checkout] shortcode.';
    const settingsUrl = config.settingsUrl || '';
    const settingsCta = config.settingsCta || 'StoreStack Checkout Settings';

    registerBlockType('woocommerce/checkout', {
        edit: () => {
            const blockProps = useBlockProps({
                style: {
                    border: '1px solid #d4d4d4',
                    borderRadius: '12px',
                    padding: '24px',
                    backgroundColor: '#fafafa',
                    color: '#171717',
                },
            });

            return el(
                'div',
                blockProps,
                el(
                    'div',
                    {
                        style: {
                            display: 'flex',
                            alignItems: 'center',
                            gap: '8px',
                            marginBottom: '12px',
                        },
                    },
                    el('strong', { style: { fontSize: '16px' } }, title),
                    el(
                        'span',
                        {
                            style: {
                                fontSize: '11px',
                                fontWeight: 600,
                                padding: '2px 8px',
                                borderRadius: '9999px',
                                backgroundColor: '#e5e5e5',
                                color: '#404040',
                            },
                        },
                        badge
                    )
                ),
                el(
                    'p',
                    {
                        style: {
                            margin: '0 0 16px 0',
                            fontSize: '13px',
                            lineHeight: 1.6,
                            color: '#525252',
                        },
                    },
                    description
                ),
                settingsUrl
                    ? el(
                          'a',
                          {
                              href: settingsUrl,
                              className: 'components-button is-secondary',
                          },
                          settingsCta
                      )
                    : null
            );
        },
        save: () => el('div', { className: 'wp-block-woocommerce-checkout is-loading' }),
    });
})();
