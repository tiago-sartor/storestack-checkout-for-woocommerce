<?php
/**
 * Review order table
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.4.0
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Helpers;
use StoreStackCheckoutForWooCommerce\Settings;

defined( 'ABSPATH' ) || exit;

$storestack_checkout_settings        = Settings::get_stored_settings();
$storestack_checkout_coupons_enabled = ! empty( $storestack_checkout_settings['enable_coupons'] ) ? (string) $storestack_checkout_settings['enable_coupons'] : 'yes';

$include_taxes = WC()->cart->display_prices_including_tax();
?>

<div class="shop_table woocommerce-checkout-review-order-table">

	<!-- Product Line Items -->
	<ul role="list" class="pb-4">

		<?php
		Helpers::render_table_safe_hook( 'woocommerce_review_order_before_cart_contents', true );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( $_product instanceof \WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				/**
				 * Filter the product name for the cart item.
				 *
				 * We use get_title() instead of get_name() to fetch the product title without attributes.
				 *
				 * @package StoreStackCheckoutForWooCommerce
				 * @since 1.0.0
				 */
				$product_name      = apply_filters( 'woocommerce_cart_item_name', $_product->get_title(), $cart_item, $cart_item_key );
				$product_thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key );
				$product_quantity  = apply_filters( 'woocommerce_checkout_cart_item_quantity', (string) $cart_item['quantity'], $cart_item, $cart_item_key );
				$product_subtotal  = apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key );
				?>
				<li class="cart_item flex py-3.5 text-sm gap-6">

					<!-- Thumbnail with Quantity Badge -->
					<div class="relative flex size-16 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white p-0.5 shadow-xs lg:size-20">
						<div class="flex size-full items-center justify-center overflow-clip rounded-md [&_img]:size-full [&_img]:object-cover">
							<?php echo wp_kses_post( $product_thumbnail ); ?>
						</div>
						<span class="absolute top-0 right-0 z-10 flex min-w-5.5 h-5.5 translate-x-11/25 -translate-y-11/25 items-center justify-center rounded-full bg-(--sscfw-accent-color) px-1 text-xs font-semibold text-(--sscfw-primary-text-color)">
							<?php echo wp_kses_post( $product_quantity ); ?>
						</span>
					</div>

					<!-- Details & Price -->
					<div class="flex min-w-0 flex-1 flex-nowrap items-start justify-between gap-4">
						<div class="flex min-w-0 flex-col">
							<h3 class="font-medium text-wrap wrap-break-word">
								<?php echo wp_kses_post( $product_name ); ?>
							</h3>

							<?php echo wc_get_formatted_cart_item_data( $cart_item, false, $_product->get_title() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php do_action( 'woocommerce_checkout_after_cart_item_meta', $cart_item, $cart_item_key ); ?>
						</div>

						<span class="font-medium whitespace-nowrap shrink-0">
							<?php echo wp_kses_post( $product_subtotal ); ?>
						</span>
					</div>
				</li>
				<?php
			}
		}

		Helpers::render_table_safe_hook( 'woocommerce_review_order_after_cart_contents', true );
		?>

	</ul>

	<!-- Coupon Input Section -->
	<?php
	$show_coupon_input = wc_coupons_enabled() && 'yes' === $storestack_checkout_coupons_enabled;
	$coupons           = WC()->cart->get_coupons();
	?>
	<?php if ( $show_coupon_input || ! empty( $coupons ) ) : ?>
		<div class="py-4">
			<?php if ( $show_coupon_input ) : ?>
				<div id="checkout-coupon-notices" class="empty:hidden" aria-live="polite"></div>

				<div class="flex gap-2.5">
					<div class="relative flex-1">
						<label class="sr-only" for="coupon_code">
							<?php esc_html_e( 'Discount code or coupon', 'storestack-checkout-for-woocommerce' ); ?>
						</label>
						<input
							type="text"
							name="coupon_code"
							id="coupon_code"
							placeholder="<?php esc_attr_e( 'Discount code or coupon', 'storestack-checkout-for-woocommerce' ); ?>"
							autocomplete="off"
							class="h-11 w-full rounded-(--sscfw-input-radius) border border-neutral-300 bg-white px-3.5 text-base sm:text-sm transition-colors placeholder:text-neutral-500 focus:border-(--sscfw-accent-color) focus:ring-1 focus:ring-(--sscfw-accent-color) focus:outline-none"
							value="" />
					</div>
					<button
						id="apply_coupon"
						type="button"
						class="h-11 shrink-0 cursor-pointer rounded-(--sscfw-button-radius) border border-neutral-200 bg-neutral-50 px-5 text-sm font-medium text-neutral-600 hover:text-neutral-800 hover:bg-neutral-200 active:bg-neutral-200"
						name="apply_coupon"
						value="<?php esc_attr_e( 'Apply', 'storestack-checkout-for-woocommerce' ); ?>">
						<?php esc_html_e( 'Apply', 'storestack-checkout-for-woocommerce' ); ?>
					</button>
				</div>
			<?php endif; ?>

			<!-- Applied Coupon Tags -->
			<?php if ( ! empty( $coupons ) ) : ?>
				<div class="flex flex-wrap gap-2 mt-3">
					<?php foreach ( $coupons as $code => $coupon ) : ?>
						<?php
						$remove_label = sprintf(
							/* translators: %s: Coupon code. */
							__( 'Remove coupon %s', 'storestack-checkout-for-woocommerce' ),
							(string) $code
						);
						?>
						<span class="relative inline-flex flex-nowrap items-center justify-center gap-1.5 rounded-md border border-dashed border-neutral-400 bg-neutral-100 px-2 py-1 text-xs font-semibold tracking-wide uppercase">
							<svg class="size-3.5 text-neutral-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
								<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
								<path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
							</svg>
							<?php echo esc_html( strtoupper( (string) $code ) ); ?>
							<a
								href="<?php echo esc_url( add_query_arg( 'remove_coupon', rawurlencode( (string) $code ), wc_get_checkout_url() ) ); ?>"
								class="woocommerce-remove-coupon group relative -mr-0.5 size-4 rounded-xs hover:bg-neutral-100"
								data-coupon="<?php echo esc_attr( (string) $code ); ?>"
								role="button"
								aria-label="<?php echo esc_attr( $remove_label ); ?>">
								<svg class="size-4 stroke-neutral-500 group-hover:stroke-neutral-900 transition-colors" viewBox="0 0 14 14" stroke-width="1" aria-hidden="true">
									<path d="M4 4l6 6m0-6l-6 6"></path>
								</svg>
							</a>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- Order Totals Breakdown -->
	<div class="py-4 space-y-3 text-[0.925rem]">
		<div class="cart-subtotal flex justify-between items-center">
			<span><?php esc_html_e( 'Subtotal', 'storestack-checkout-for-woocommerce' ); ?></span>
			<span class="font-medium text-right [&_small]:hidden"><?php wc_cart_totals_subtotal_html(); ?></span>
		</div>

		<?php
		$discount_total = $include_taxes
			? (float) WC()->cart->get_discount_total() + (float) WC()->cart->get_discount_tax()
			: (float) WC()->cart->get_discount_total();
		?>
		<?php if ( $discount_total > 0 ) : ?>
			<div class="cart-discount flex justify-between items-center">
				<span><?php esc_html_e( 'Discount', 'storestack-checkout-for-woocommerce' ); ?></span>
				<span class="font-semibold text-emerald-600 whitespace-nowrap"><?php echo wp_kses_post( '-' . wc_price( $discount_total ) ); ?></span>
			</div>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<div class="fee flex justify-between items-center">
				<span><?php echo esc_html( $fee->name ); ?></span>
				<span class="font-medium whitespace-nowrap"><?php wc_cart_totals_fee_html( $fee ); ?></span>
			</div>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<?php Helpers::render_table_safe_hook( 'woocommerce_review_order_before_shipping' ); ?>

			<div class="shipping-totals">
				<?php wc_cart_totals_shipping_html(); ?>
			</div>

			<?php Helpers::render_table_safe_hook( 'woocommerce_review_order_after_shipping' ); ?>
		<?php endif; ?>

		<?php if ( wc_tax_enabled() && ! $include_taxes ) : ?>
			<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
				<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited ?>
					<div class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?> flex justify-between items-center">
						<span><?php echo esc_html( $tax->label ); ?></span>
						<span class="font-medium whitespace-nowrap"><?php echo wp_kses_post( $tax->formatted_amount ); ?></span>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="tax-total flex justify-between items-center">
					<span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
					<span class="font-medium whitespace-nowrap"><?php wc_cart_totals_taxes_total_html(); ?></span>
				</div>
			<?php endif; ?>
		<?php endif; ?>

	</div>

	<?php Helpers::render_table_safe_hook( 'woocommerce_review_order_before_order_total' ); ?>

	<!-- Total Line -->
	<div class="order-total flex items-baseline justify-between mt-2 pt-4 border-t border-neutral-100">
		<span class="text-lg font-bold"><?php esc_html_e( 'Total', 'storestack-checkout-for-woocommerce' ); ?></span>
		
		<div class="flex items-baseline gap-2">
			<span class="text-xs font-semibold text-neutral-500 uppercase tracking-wider">
				<?php echo esc_html( get_woocommerce_currency() ); ?>
			</span>
			<span class="text-right text-xl font-bold [&_strong]:font-bold tracking-tight [&_small]:block [&_small]:text-xs [&_small]:font-normal [&_small]:text-neutral-500">
				<?php wc_cart_totals_order_total_html(); ?>
			</span>
		</div>
	</div>

	<?php Helpers::render_table_safe_hook( 'woocommerce_review_order_after_order_total' ); ?>

</div>
