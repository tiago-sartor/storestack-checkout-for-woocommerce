<?php
/**
 * Login form call-to-action
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<!-- Login Call-to-Action — triggers the dialog via data-open-login-dialog -->
<div class="woocommerce-form-login-toggle flex gap-2 text-xs sm:text-sm">
	<span class="text-neutral-600"><?php esc_html_e( 'Have an account?', 'storestack-checkout-for-woocommerce' ); ?></span>
	<button data-open-login-dialog type="button" class="cursor-pointer font-medium text-(--sscfw-link-color) underline transition-colors hover:text-(--sscfw-link-hover)">
		<?php esc_html_e( 'Log in', 'storestack-checkout-for-woocommerce' ); ?>
	</button>
</div>
