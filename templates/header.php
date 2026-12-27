<?php
/**
 * Header template.
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

$storestack_checkout_settings    = Settings::get_stored_settings();
$storestack_checkout_header_logo = ! empty( $storestack_checkout_settings['header_logo'] ) ? (int) $storestack_checkout_settings['header_logo'] : 0;
$storestack_checkout_badge_text  = ! empty( $storestack_checkout_settings['checkout_badge_text'] ) ? (string) $storestack_checkout_settings['checkout_badge_text'] : __( 'Secure Checkout', 'storestack-checkout-for-woocommerce' );
?>

<header class="storestack-checkout-header relative bg-(--sscfw-header-bg) text-(--sscfw-header-text-color)">
	<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-10 py-2 sm:py-4 flex items-center justify-between gap-2">
		<a class="storestack-checkout-logo size-fit max-h-9 overflow-clip text-sm text-(--sscfw-header-text-color)!" href="<?php echo esc_url( home_url() ); ?>" aria-label="<?php esc_attr_e( 'Return to homepage', 'storestack-checkout-for-woocommerce' ); ?>">
			<?php
			$storestack_checkout_logo_url = ! empty( $storestack_checkout_header_logo ) ? wp_get_attachment_image_url( $storestack_checkout_header_logo, 'medium' ) : false;
			if ( $storestack_checkout_logo_url ) :
				?>
				<img src="<?php echo esc_url( $storestack_checkout_logo_url ); ?>" class="h-full w-auto max-h-9 object-contain" fetchpriority="high" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
			<?php else : ?>
				<?php $storestack_checkout_header_title = ! empty( $storestack_checkout_settings['header_title'] ) ? (string) $storestack_checkout_settings['header_title'] : get_bloginfo( 'name' ); ?>
				<span><?php echo esc_html( $storestack_checkout_header_title ); ?></span>
			<?php endif; ?>
		</a>
		<span class="storestack-checkout-badge flex shrink-0 items-center justify-center gap-1 whitespace-nowrap text-[13px] font-medium sm:text-sm">
			<svg class="size-7 shrink-0 sm:size-8" viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true">
				<path d="M480-121.54q-120.54-35.77-200.27-146.04Q200-377.85 200-516v-216.31l280-104.61 280 104.61V-516q0 138.15-79.73 248.42Q600.54-157.31 480-121.54Zm0-42.46q104-33 172-132t68-220v-189l-240-89.23L240-705v189q0 121 68 220t172 132Zm0-315.23Zm-78.46 145.38h156.92q13.73 0 23.02-9.28 9.29-9.29 9.29-23.02v-116.93q0-13.73-9.29-23.02-9.29-9.28-23.02-9.28h-6.92v-40q0-29.93-20.42-50.35-20.43-20.42-50.35-20.42t-50.35 20.42Q410-585.31 410-555.38v40h-8.46q-13.73 0-23.02 9.28-9.29 9.29-9.29 23.02v116.93q0 13.73 9.29 23.02 9.29 9.28 23.02 9.28Zm39.23-181.53v-40q0-17 11.5-28.5t28.5-11.5q17 0 28.5 11.5t11.5 28.5v40h-80Z" />
			</svg>
			<?php echo esc_html( $storestack_checkout_badge_text ); ?>
		</span>
	</div>
</header>
