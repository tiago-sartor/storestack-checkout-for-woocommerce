<?php
/**
 * Pay for order form
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.4.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<form id="order_review" method="post" class="">

	<div class="storestack-checkout-layout relative grid grid-cols-1 lg:grid-cols-2 lg:items-start">

		<!-- Payment & Customer (Left Column) -->
		<div class="storestack-checkout-form-column bg-neutral-50 lg:flex lg:justify-end">
			<div class="mx-auto w-full max-w-xl space-y-4 p-4 lg:mx-0 lg:p-10">

				<div id="checkout-notices-slot" class="hidden has-[.woocommerce-error,.woocommerce-info,.woocommerce-message,.woocommerce-notice,.wc-block-components-notice-banner]:block">
					<?php woocommerce_output_all_notices(); ?>
				</div>

				<h1 class="pb-3 text-2xl font-semibold tracking-tight border-b border-neutral-200">
					<?php esc_html_e( 'Pay for order', 'storestack-checkout-for-woocommerce' ); ?>
				</h1>

				<?php
				// Prevent customer details from being displayed for unauthorized users.
				if ( is_user_logged_in() && $order->get_user_id() === get_current_user_id() ) :
					?>
					<?php wc_get_template( 'order/order-details-customer.php', array( 'order' => $order ) ); ?>
				<?php endif; ?>

				<?php
				/**
				 * Triggered from within the checkout/form-pay.php template, immediately before the payment section.
				 *
				 * @since 8.2.0
				 */
				do_action( 'woocommerce_pay_order_before_payment' );
				?>

				<div id="payment" class="woocommerce-checkout-payment pt-2">
					<?php if ( $order->needs_payment() ) : ?>

						<h2 class="mb-4 text-lg font-semibold tracking-tight">
							<?php esc_html_e( 'Payment', 'storestack-checkout-for-woocommerce' ); ?>
						</h2>

						<ul
							class="wc_payment_methods payment_methods methods overflow-clip rounded-xl border border-neutral-300 divide-y divide-neutral-200 bg-white shadow-2xs mb-6"
							aria-label="<?php esc_attr_e( 'Payment methods', 'storestack-checkout-for-woocommerce' ); ?>"
							data-preselected="<?php echo esc_attr( ( $has_chosen_gateway ?? true ) ? 'yes' : 'no' ); ?>">
							<?php
							if ( ! empty( $available_gateways ) ) {
								foreach ( $available_gateways as $gateway ) {
									wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
								}
							} else {
								echo '<li class="p-6 text-sm text-neutral-500 bg-neutral-50">';
								wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', esc_html__( 'Sorry, it seems that there are no available payment methods for your location. Please contact us if you require assistance or wish to make alternate arrangements.', 'storestack-checkout-for-woocommerce' ) ), 'notice' );
								echo '</li>';
							}
							?>
						</ul>
					<?php endif; ?>

					<div class="form-row">
						<input type="hidden" name="woocommerce_pay" value="1" />

						<?php wc_get_template( 'checkout/terms.php' ); ?>

						<?php do_action( 'woocommerce_pay_order_before_submit' ); ?>

						<?php ob_start(); ?>
						<button
							class="storestack-checkout-button-primary mt-8 flex w-full min-w-56 cursor-pointer items-center justify-center gap-2 rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-8 py-4 text-base font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-all hover:bg-(--sscfw-primary-hover-color)"
							type="submit"
							id="place_order"
							value="<?php echo esc_attr( $order_button_text ); ?>"
							data-value="<?php echo esc_attr( $order_button_text ); ?>">
							<span><?php echo esc_html( $order_button_text ); ?></span>
						</button>
						<?php
						$place_order_btn = ob_get_clean();
						echo apply_filters( 'woocommerce_pay_order_button_html', $place_order_btn ); // @codingStandardsIgnoreLine
						?>

						<?php do_action( 'woocommerce_pay_order_after_submit' ); ?>

						<?php wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce' ); ?>
					</div>
				</div>

				<?php
				$default_footer_template = SSCFW_PLUGIN_PATH . 'templates/footer.php';

				/**
				 * Filters the path used to render the checkout footer template.
				 *
				 * @since 1.0.0
				 *
				 * @param string $template_path Path to the template file.
				 */
				$filtered_footer_template = apply_filters( 'storestack_checkout_footer_template', $default_footer_template );

				require_once file_exists( $filtered_footer_template ) ? $filtered_footer_template : $default_footer_template;
				?>

			</div>
		</div>

		<!-- Order Summary (Right Column) -->
		<div class="storestack-checkout-summary-column order-first mx-auto w-full max-w-xl p-4 lg:order-last lg:mx-0 lg:p-10">
			<?php wc_get_template( 'order/order-details.php', array( 'order_id' => $order->get_id() ) ); ?>
		</div>

	</div>
</form>
