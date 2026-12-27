<?php
/**
 * Footer template.
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

$storestack_checkout_settings            = Settings::get_stored_settings();
$storestack_checkout_footer_text_enabled = ! empty( $storestack_checkout_settings['enable_footer_text'] ) ? (string) $storestack_checkout_settings['enable_footer_text'] : 'yes';
?>

<footer class="storestack-checkout-footer mt-6 border-t border-neutral-200 pt-4 text-(--sscfw-footer-text-color) lg:mt-10">

	<ul class="flex flex-col items-center justify-center gap-3 text-xs lg:flex-row lg:justify-start lg:gap-4">
		<?php $storestack_checkout_terms_page_id = wc_terms_and_conditions_page_id(); ?>
		<?php if ( 0 < $storestack_checkout_terms_page_id && get_permalink( $storestack_checkout_terms_page_id ) ) : ?>
			<li class="inline-flex">
				<a class="underline transition-colors" href="<?php echo esc_url( get_permalink( $storestack_checkout_terms_page_id ) ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Terms and Conditions', 'storestack-checkout-for-woocommerce' ); ?>
					<span class="sr-only"><?php esc_html_e( '(opens in a new tab)', 'storestack-checkout-for-woocommerce' ); ?></span>
				</a>
			</li>
		<?php endif; ?>
		
		<?php if ( get_privacy_policy_url() ) : ?>
			<li class="inline-flex">
				<a class="underline transition-colors" href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Privacy Policy', 'storestack-checkout-for-woocommerce' ); ?>
					<span class="sr-only"><?php esc_html_e( '(opens in a new tab)', 'storestack-checkout-for-woocommerce' ); ?></span>
				</a>
			</li>
		<?php endif; ?>
	</ul>

	<?php if ( 'yes' === $storestack_checkout_footer_text_enabled ) : ?>
		<div class="flex flex-col items-center justify-center mt-6 text-xs font-light text-center lg:items-start lg:text-left">
			<?php
			$storestack_checkout_footer_text = ! empty( $storestack_checkout_settings['footer_text'] )
				? (string) $storestack_checkout_settings['footer_text']
				: sprintf( '&copy; %s %s. %s', gmdate( 'Y' ), get_bloginfo( 'name' ), __( 'All rights reserved.', 'storestack-checkout-for-woocommerce' ) );

			echo wp_kses_post( $storestack_checkout_footer_text );
			?>
		</div>
	<?php endif; ?>

</footer>
