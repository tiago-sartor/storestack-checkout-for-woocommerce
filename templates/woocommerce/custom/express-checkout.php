<?php
/**
 * Express Checkout wallet buttons slot.
 *
 * Rendered above Contact Information on the StoreStack checkout form.
 * Starts hidden and is revealed by JavaScript only when a gateway renders
 * a visible wallet button inside `.storestack-express-checkout__buttons`.
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Settings;

defined( 'ABSPATH' ) || exit;

if ( is_checkout_pay_page() ) {
	return;
}

$storestack_checkout_settings = Settings::get_stored_settings();
if ( 'no' === ( $storestack_checkout_settings['enable_express_checkout'] ?? 'yes' ) ) {
	return;
}

ob_start();
/**
 * Fires inside the Express Checkout card above Contact Information to render wallet buttons.
 *
 * @since 1.0.0
 */
do_action( 'storestack_checkout_express_checkout' );
$storestack_checkout_express_output = trim( (string) ob_get_clean() );

if ( '' === $storestack_checkout_express_output ) {
	return;
}
?>

<section
	class="storestack-express-checkout space-y-4"
	aria-label="<?php esc_attr_e( 'Express checkout', 'storestack-checkout-for-woocommerce' ); ?>"
	data-express-empty="true"
	aria-hidden="true"
	inert>
	<div class="rounded-xl border border-neutral-300 bg-white p-4 shadow-2xs sm:p-5">
		<h2 class="mb-3 text-center text-xs font-semibold tracking-wider text-neutral-500 uppercase">
			<?php esc_html_e( 'Express checkout', 'storestack-checkout-for-woocommerce' ); ?>
		</h2>
		<div class="storestack-express-checkout__buttons space-y-2.5">
			<?php echo $storestack_checkout_express_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered directly by payment gateway express checkout action callbacks. ?>
		</div>
	</div>

	<div class="storestack-express-checkout__divider flex items-center gap-3 text-xs font-medium tracking-wider text-neutral-500 uppercase" role="separator">
		<span class="h-px flex-1 bg-neutral-200" aria-hidden="true"></span>
		<span><?php esc_html_e( 'OR', 'storestack-checkout-for-woocommerce' ); ?></span>
		<span class="h-px flex-1 bg-neutral-200" aria-hidden="true"></span>
	</div>
</section>
