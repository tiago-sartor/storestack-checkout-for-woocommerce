<?php
/**
 * Shipping Methods Display
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

$formatted_destination    = isset( $formatted_destination ) ? $formatted_destination : WC()->countries->get_formatted_address( $package['destination'], ', ' );
$has_calculated_shipping  = ! empty( $has_calculated_shipping );
$show_shipping_calculator = ! empty( $show_shipping_calculator );

if ( empty( $chosen_method ) ) {
	$chosen_method = (string) array_key_first( (array) $available_methods );
}

$include_taxes  = WC()->cart->display_prices_including_tax();
$shipping_total = $include_taxes ? (float) WC()->cart->get_shipping_total() + (float) WC()->cart->get_shipping_tax() : (float) WC()->cart->get_shipping_total();
?>

<div class="woocommerce-shipping-totals shipping flex flex-col">

	<div class="flex items-center justify-between">
		<?php echo wp_kses_post( $package_name ); ?>
		<?php if ( 1 < count( $available_methods ) ) : /* Output only if we have 2 or more methods available */ ?>
			<span class="font-medium whitespace-nowrap">
				<?php echo wp_kses_post( 0 < $shipping_total ? wc_price( $shipping_total ) : __( 'Free', 'storestack-checkout-for-woocommerce' ) ); ?>
			</span>
		<?php endif; ?>
	</div>

	<div data-title="<?php echo esc_attr( $package_name ); ?>">

		<?php if ( ! empty( $available_methods ) && is_array( $available_methods ) ) : ?>

			<ul id="shipping_method" class="woocommerce-shipping-methods mt-3 divide-y divide-neutral-300 border border-neutral-300 rounded-md overflow-clip bg-white">

				<?php foreach ( $available_methods as $method ) : ?>
					<?php $cost = $include_taxes ? (float) $method->get_cost() + (float) $method->get_shipping_tax() : (float) $method->get_cost(); ?>

					<li class="group has-checked:bg-neutral-100">
						<label class="flex cursor-pointer items-center justify-start gap-2 p-2" for="shipping_method_<?php echo esc_attr( $index ); ?>_<?php echo esc_attr( sanitize_title( $method->id ) ); ?>">
							<input class="shipping_method size-3.5 cursor-pointer accent-(--sscfw-accent-color)" type="radio" name="shipping_method[<?php echo esc_attr( $index ); ?>]" data-index="<?php echo esc_attr( $index ); ?>" id="shipping_method_<?php echo esc_attr( $index ); ?>_<?php echo esc_attr( sanitize_title( $method->id ) ); ?>" value="<?php echo esc_attr( $method->id ); ?>" <?php checked( $method->id, $chosen_method ); ?>>
							<div class="flex flex-1 items-center justify-between text-xs">
								<span class="group-has-checked:font-medium"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_shipping_method_full_label', $method->get_label(), $method ) ); ?></span>
								<span class="font-semibold whitespace-nowrap"><?php echo wp_kses_post( 0 < $cost ? wc_price( $cost ) : esc_html__( 'Free', 'storestack-checkout-for-woocommerce' ) ); ?></span>
							</div>
						</label>

						<?php do_action( 'woocommerce_after_shipping_rate', $method, $index ); ?>

					</li>
				<?php endforeach; ?>
			</ul>
			<?php
		elseif ( ! $has_calculated_shipping || ! $formatted_destination ) :
			echo '<p class="mt-2 text-xs font-medium">';
			echo wp_kses_post( apply_filters( 'woocommerce_shipping_may_be_available_html', __( 'Enter your address to view shipping options.', 'storestack-checkout-for-woocommerce' ) ) );
			echo '</p>';
		elseif ( ! is_cart() ) :
			echo '<p class="mt-2 text-xs font-medium">';
			echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.', 'storestack-checkout-for-woocommerce' ) ) );
			echo '</p>';
		else :
			echo '<p class="mt-2 text-xs">';
			echo wp_kses_post(
				/**
				 * Provides a means of overriding the default 'no shipping available' HTML string.
				 *
				 * @since 3.0.0
				 *
				 * @param string $html                  HTML message.
				 * @param string $formatted_destination The formatted shipping destination.
				 */
				apply_filters(
					'woocommerce_cart_no_shipping_available_html',
					// Translators: $s shipping destination.
					sprintf( esc_html__( 'No shipping options were found for %s.', 'storestack-checkout-for-woocommerce' ) . ' ', '<strong>' . esc_html( $formatted_destination ) . '</strong>' ),
					$formatted_destination
				)
			);
			echo '</p>';
		endif;
		?>

		<?php if ( $show_package_details ) : ?>
			<?php echo '<p class="woocommerce-shipping-contents"><small>' . esc_html( $package_details ) . '</small></p>'; ?>
		<?php endif; ?>

		<?php if ( $show_shipping_calculator ) : ?>
			<?php woocommerce_shipping_calculator( $calculator_text ); ?>
		<?php endif; ?>
	</div>
</div>
