<?php
/**
 * Checkout Form
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	wc_get_template( 'custom/login-required.php' );
	return;
}

$default_footer_template = SSCFW_PLUGIN_PATH . 'templates/footer.php';

/**
 * Filters the path used to render the checkout footer template.
 *
 * @since 1.0.0
 *
 * @param string $template_path Path to the template file.
 */
$filtered_footer_template = apply_filters( 'storestack_checkout_footer_template', $default_footer_template );
?>

<form class="checkout woocommerce-checkout" name="checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" method="post" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'storestack-checkout-for-woocommerce' ); ?>" novalidate="novalidate">

	<h1 class="sr-only"><?php esc_html_e( 'Checkout', 'storestack-checkout-for-woocommerce' ); ?></h1>

	<div class="storestack-checkout-layout relative grid grid-cols-1 lg:grid-cols-2 lg:items-start">

		<!-- Order Summary (Mobile Accordion via <details> + Desktop Sidebar) -->
		<div class="storestack-checkout-summary-column order-first w-full mx-auto max-w-xl p-4 lg:order-last lg:mx-0 lg:p-10">

			<details class="checkout-order-summary-details" open>

				<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

				<!-- Summary Bar (togglable on mobile) -->
				<summary class="relative list-none mb-4 lg:mb-6 flex items-center justify-between gap-3 rounded-xl border border-neutral-300 bg-neutral-50 p-4 lg:border-none lg:bg-transparent lg:p-0 lg:pointer-events-none">
					<div class="flex items-center justify-start gap-2">
						<svg class="shrink-0 mb-0.75 size-5 lg:size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
							<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
						</svg>
						<h2 class="summary-label text-sm lg:text-lg font-semibold tracking-tight" id="order_review_heading"><?php esc_html_e( 'Order summary', 'storestack-checkout-for-woocommerce' ); ?></h2>
						<span class="summary-chevron transition-transform duration-200 lg:hidden!" aria-hidden="true">
							<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
								<path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
							</svg>
						</span>
					</div>
					<span id="checkout-mobile-total" class="flex-1 text-right text-base font-semibold tracking-tight whitespace-nowrap lg:hidden!" aria-live="polite">
						<?php echo WC()->cart instanceof \WC_Cart ? wp_kses_post( WC()->cart->get_total() ) : ''; ?>
					</span>
				</summary>

				<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

				<!-- Collapsible content on mobile / Static on desktop -->
				<div id="order_review" class="woocommerce-checkout-review-order order-review-panel rounded-xl border border-neutral-300 bg-neutral-50 p-5 sm:p-7 lg:border-none lg:bg-transparent lg:p-0">
					<?php do_action( 'woocommerce_checkout_order_review' ); ?>
				</div>

				<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

			</details>

		</div>

		<!-- Customer Details & Payment (Left Column) -->
		<div class="storestack-checkout-form-column bg-neutral-50 lg:flex lg:justify-end">
			<div class="relative mx-auto w-full max-w-xl space-y-4 p-4 lg:mx-0 lg:p-10">

				<div id="checkout-notices-slot" class="hidden has-[.woocommerce-error,.woocommerce-info,.woocommerce-message,.woocommerce-notice,.wc-block-components-notice-banner]:block">
					<?php woocommerce_output_all_notices(); ?>
				</div>

				<?php wc_get_template( 'custom/express-checkout.php' ); ?>

				<?php if ( $checkout->get_checkout_fields() ) : ?>

					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

					<div id="customer_details" class="space-y-4">
						<div id="billing_details" class="col-1">
							<?php do_action( 'woocommerce_checkout_billing' ); ?>
						</div>

						<div id="shipping_details" class="col-2">
							<?php do_action( 'woocommerce_checkout_shipping' ); ?>
						</div>

						<div class="woocommerce-additional-fields">
							<?php wc_get_template( 'custom/additional-fields.php', array( 'checkout' => WC()->checkout() ) ); ?>
						</div>
					</div>

					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

				<?php endif; ?>

				<?php woocommerce_checkout_payment(); ?>

				<?php require_once file_exists( $filtered_footer_template ) ? $filtered_footer_template : $default_footer_template; ?>
			</div>
		</div>

	</div>

</form>

<?php
do_action( 'woocommerce_after_checkout_form', $checkout );
