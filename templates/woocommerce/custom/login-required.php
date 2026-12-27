<?php
/**
 * Login required notice template
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-checkout-login-required mx-auto max-w-lg px-4 py-10 sm:py-16">

	<?php woocommerce_output_all_notices(); ?>

	<div class="flex flex-col items-center gap-6 rounded-2xl border border-neutral-300 bg-white p-6 text-center shadow-2xs sm:p-8">

		<div class="flex flex-col items-center gap-2">
			<div class="flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-neutral-800 text-neutral-800">
				<svg class="size-6.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
					<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
				</svg>
			</div>
			<h1 class="text-xl font-bold tracking-tight text-neutral-900 sm:text-2xl">
				<?php esc_html_e( 'Login required', 'storestack-checkout-for-woocommerce' ); ?>
			</h1>
			<p class="text-sm leading-relaxed text-neutral-600">
				<?php echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'storestack-checkout-for-woocommerce' ) ) ); ?>
			</p>
		</div>

		<?php if ( 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' ) ) : ?>
			<?php wc_get_template( 'custom/login-cta.php' ); ?>
		<?php endif; ?>

		<a
			class="inline-flex items-center justify-center gap-1.5 text-xs font-medium transition-colors"
			href="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<svg class="size-3.5 text-neutral-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
				<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
			</svg>
			<span><?php esc_html_e( 'Return to cart', 'storestack-checkout-for-woocommerce' ); ?></span>
		</a>
	</div>
</div>
