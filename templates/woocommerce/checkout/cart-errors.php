<?php
/**
 * Cart errors page
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-cart-errors mx-auto max-w-xl px-4 py-10 sm:py-16">
	
	<?php woocommerce_output_all_notices(); ?>
	
	<div class="flex flex-col items-center justify-center gap-4 rounded-2xl border border-red-200 bg-red-50 p-6 text-center sm:p-8">
		<div class="flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-red-700 text-red-700">
			<svg class="size-6.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
				<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
			</svg>
		</div>

		<h1 class="text-xl font-bold tracking-tight text-red-800 sm:text-2xl">
			<?php esc_html_e( 'Cart issues', 'storestack-checkout-for-woocommerce' ); ?>
		</h1>

		<p class="text-sm leading-relaxed text-red-700">
			<?php esc_html_e( 'There are some issues with the items in your cart. Please go back to the cart page and resolve these issues before checking out.', 'storestack-checkout-for-woocommerce' ); ?>
		</p>

		<?php do_action( 'woocommerce_cart_has_errors' ); ?>

		<div class="w-full pt-2">
			<a
				class="button wc-backward inline-flex w-full items-center justify-center gap-2 rounded-(--sscfw-button-radius) bg-red-800 px-6 py-3 text-sm font-semibold text-white! shadow-sm transition-colors hover:bg-red-900 active:bg-red-950 sm:w-auto"
				href="<?php echo esc_url( wc_get_cart_url() ); ?>"
				role="button">
				<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
					<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
				</svg>
				<span><?php esc_html_e( 'Return to cart', 'storestack-checkout-for-woocommerce' ); ?></span>
			</a>
		</div>
	</div>
</div>
