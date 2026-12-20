<?php
/**
 * Checkout shipping information form
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 * @global WC_Checkout $checkout
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

$fields = $checkout->get_checkout_fields( 'shipping' );
// Sort fields by priority.
uasort(
	$fields,
	function ( array $a, array $b ): int {
		return ( $a['priority'] ?? 999 ) <=> ( $b['priority'] ?? 999 );
	}
);
?>

<div class="relative woocommerce-shipping-fields">
	<?php if ( true === WC()->cart->needs_shipping_address() ) : ?>

		<div id="ship-to-different-address">
			<label class="inline-flex items-center gap-3 cursor-pointer select-none text-sm hover:underline transition-colors">
				<input
					id="ship-to-different-address-checkbox"
					class="size-4.5 rounded-md border-neutral-300 focus:ring-(--sscfw-accent-color) cursor-pointer accent-(--sscfw-accent-color)"
					<?php checked( apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 ), 1 ); ?>
					type="checkbox"
					name="ship_to_different_address"
					value="1" />
				<span class="font-medium"><?php esc_html_e( 'Ship to a different address?', 'storestack-checkout-for-woocommerce' ); ?></span>
			</label>
		</div>

		<div class="shipping_address relative">

			<?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>

			<div class="woocommerce-shipping-fields__field-wrapper">

				<h2 class="text-lg font-semibold tracking-tight my-4">
					<?php esc_html_e( 'Shipping address', 'storestack-checkout-for-woocommerce' ); ?>
				</h2>

				<?php $layout_class = class_exists( 'Extra_Checkout_Fields_For_Brazil' ) ? 'layout-brazil' : 'layout-international'; ?>
				<div class="checkout-fields-flow flex flex-wrap gap-3 mb-6 <?php echo esc_attr( $layout_class ); ?>">
					<?php
					foreach ( $fields as $key => $field ) {
						$field['placeholder'] = '';
						$field['label_class'] = array();
						$field['class'][]     = 'checkout-form-field';

						woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ?? '' );
					}
					?>
				</div>
			</div>

			<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>

		</div>

	<?php endif; ?>

</div>
