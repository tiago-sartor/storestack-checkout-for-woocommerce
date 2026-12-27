<?php
/**
 * Checkout Payment Section
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.4.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
?>

<div id="payment" class="woocommerce-checkout-payment">
	<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>

		<h2 class="text-lg mb-4 font-semibold tracking-tight">
			<?php esc_html_e( 'Payment', 'storestack-checkout-for-woocommerce' ); ?>
		</h2>

		<!-- Unified Payment Methods Container -->
		<ul
			class="wc_payment_methods payment_methods methods overflow-clip rounded-xl border border-neutral-300 divide-y divide-neutral-200 bg-white shadow-2xs"
			aria-label="<?php esc_attr_e( 'Payment methods', 'storestack-checkout-for-woocommerce' ); ?>"
			data-preselected="<?php echo esc_attr( ( $has_chosen_gateway ?? true ) ? 'yes' : 'no' ); ?>">
			<?php
			if ( ! empty( $available_gateways ) ) {
				foreach ( $available_gateways as $gateway ) {
					wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
				}
			} else {
				echo '<li class="flex items-center justify-center p-6 text-sm text-neutral-500 bg-neutral-50">';
				wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', WC()->customer->get_billing_country() ? esc_html__( 'Sorry, it seems that there are no available payment methods. Please contact us if you require assistance or wish to make alternate arrangements.', 'storestack-checkout-for-woocommerce' ) : esc_html__( 'Please fill in your details above to see available payment methods.', 'storestack-checkout-for-woocommerce' ) ), 'notice' );
				echo '</li>';
			}
			?>
		</ul>
	<?php endif; ?>

	<div class="form-row place-order mt-6">
		<noscript>
			<p>
				<?php
				/* translators: 1: opening emphasis tag, 2: closing emphasis tag. */
				printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'storestack-checkout-for-woocommerce' ), '<em>', '</em>' );
				?>
			</p>
			<button type="submit" class="storestack-checkout-button-primary button alt rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) text-(--sscfw-primary-text-color) hover:bg-(--sscfw-primary-hover-color)" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'storestack-checkout-for-woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'storestack-checkout-for-woocommerce' ); ?></button>
		</noscript>

		<?php wc_get_template( 'checkout/terms.php' ); ?>

		<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

		<!-- Action Row (Return to Cart & Pay Now) -->
		<div class="mt-8 flex flex-col-reverse items-center justify-between gap-4 sm:flex-row">
			<a
				class="storestack-checkout-return-to-cart mr-1.5 flex w-full items-center justify-center gap-1.5 py-2.5 text-center text-[13px] font-medium transition-colors sm:w-auto sm:justify-start sm:text-left"
				href="<?php echo esc_url( wc_get_cart_url() ); ?>"
				role="button">
				<svg class="size-4 text-neutral-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
					<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
				</svg>
				<span><?php esc_html_e( 'Return to cart', 'storestack-checkout-for-woocommerce' ); ?></span>
			</a>

			<?php ob_start(); ?>
				<button
					class="storestack-checkout-button-primary flex w-full min-w-56 cursor-pointer items-center justify-center gap-2 rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-8 py-4 text-base font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-all hover:bg-(--sscfw-primary-hover-color) sm:w-auto"
					type="submit"
					name="woocommerce_checkout_place_order"
					id="place_order"
					value="<?php echo esc_attr( $order_button_text ); ?>"
					data-value="<?php echo esc_attr( $order_button_text ); ?>">
					<span><?php echo esc_html( $order_button_text ); ?></span>
				</button>
			<?php
			$place_order_btn = ob_get_clean();
			echo apply_filters( 'woocommerce_order_button_html', $place_order_btn ); // @codingStandardsIgnoreLine
			?>
		</div>
		

		<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

		<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
	</div>

</div>

<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
