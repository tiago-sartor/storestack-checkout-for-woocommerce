<?php
/**
 * Checkout terms and conditions area.
 *
 * @package WooCommerce\Templates
 * @version 3.4.0
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Settings;

defined( 'ABSPATH' ) || exit;


if ( apply_filters( 'woocommerce_checkout_show_terms', true ) && function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) ) {
	do_action( 'woocommerce_checkout_before_terms_and_conditions' );

	$storestack_checkout_settings = Settings::get_stored_settings();
	$show_privacy_policy          = $storestack_checkout_settings['enable_privacy_policy'] ?? 'yes';
	$show_terms_and_conditions    = $storestack_checkout_settings['enable_terms_conditions'] ?? 'yes';
	?>

	<div class="woocommerce-terms-and-conditions-wrapper my-5 space-y-3 text-xs text-neutral-700 leading-relaxed">
		<?php
		if ( 'no' === $show_privacy_policy ) {
			remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20 );
		}

		// Prevent loading the terms and conditions page HTML if the setting is disabled.
		if ( 'no' === $show_terms_and_conditions ) {
			remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );
		}

		/**
		 * Terms and conditions hook used to inject content.
		 *
		 * @since 3.4.0.
		 * @hooked wc_checkout_privacy_policy_text() Shows custom privacy policy text. Priority 20.
		 * @hooked wc_terms_and_conditions_page_content() Shows t&c page content. Priority 30.
		 */
		do_action( 'woocommerce_checkout_terms_and_conditions' );
		?>

		<?php if ( wc_terms_and_conditions_checkbox_enabled() && 'yes' === $show_terms_and_conditions ) : ?>
			<p class="form-row validate-required mt-3">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox inline-flex cursor-pointer items-center gap-2 font-medium leading-normal select-none hover:text-neutral-900">
					<input
						id="terms"
						name="terms"
						type="checkbox"
						class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox size-3.5 border-neutral-300 accent-(--sscfw-accent-color) cursor-pointer"
						<?php checked( apply_filters( 'woocommerce_terms_is_checked_default', isset( $_POST['terms'] ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
                        aria-required="true" />
					<span class="woocommerce-terms-and-conditions-checkbox-text">
						<?php wc_terms_and_conditions_checkbox_text(); ?>
						<abbr class="required text-red-600 no-underline" title="<?php esc_attr_e( 'required', 'storestack-checkout-for-woocommerce' ); ?>">*</abbr>
					</span>
				</label>
				<input type="hidden" name="terms-field" value="1" />
			</p>
		<?php endif; ?>
	</div>

	<?php
	do_action( 'woocommerce_checkout_after_terms_and_conditions' );
}
