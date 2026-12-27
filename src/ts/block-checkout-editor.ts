/**
 * block-checkout-editor.ts
 * Replaces the Gutenberg editor rendering of `woocommerce/checkout` via `editor.BlockEdit`.
 *
 * Using `editor.BlockEdit` rather than re-registering the block leaves WooCommerce's native
 * `save()` implementation and `<InnerBlocks.Content />` completely untouched, preventing
 * block-validation errors and guaranteeing lossless fallback when StoreStack is deactivated.
 */

(() => {
    const wp = window.wp;
    if (!wp?.hooks || !wp?.element || !wp?.blockEditor) {
        return;
    }

    const { addFilter } = wp.hooks;
    const { createElement: el } = wp.element;
    const { useBlockProps } = wp.blockEditor;
    const config = window.storeStackCheckoutBlockEditor ?? {};

    const title = config.title || 'StoreStack Checkout';
    const badge = config.badge || 'Checkout Block';
    const description =
        config.description ||
        'StoreStack Checkout replaces the native WooCommerce Checkout block and renders the classic [woocommerce_checkout] shortcode on the checkout page. For full compatibility with third-party extensions and payment gateways, we recommend switching to the classic [woocommerce_checkout] shortcode.';

    function StoreStackCheckoutPlaceholder(): unknown {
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
                        margin: '0',
                        fontSize: '13px',
                        lineHeight: 1.6,
                        color: '#525252',
                    },
                },
                description
            )
        );
    }

    type BlockEditComponent = (props: Record<string, unknown>) => unknown;

    addFilter(
        'editor.BlockEdit',
        'storestack-checkout/replace-checkout-block-edit',
        (BlockEdit: unknown) => (props: Record<string, unknown>) => {
            if (props.name !== 'woocommerce/checkout') {
                return el(BlockEdit as BlockEditComponent, props);
            }

            return el(StoreStackCheckoutPlaceholder, null);
        }
    );
})();
