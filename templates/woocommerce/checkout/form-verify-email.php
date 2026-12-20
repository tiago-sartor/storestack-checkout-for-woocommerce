<?php
/**
 * Email verification page.
 *
 * This displays instead of the thankyou page any time that the customer cannot be identified.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.9.0
 *
 * @var bool   $failed_submission Indicates if the last attempt to verify failed.
 * @var string $verify_url        The URL for the email verification form.
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<div class="mx-auto max-w-lg <?php echo is_order_received_page() ? 'py-6 sm:py-10' : 'px-4 py-10 sm:py-16'; ?>">
    
	<?php woocommerce_output_all_notices(); ?>

	<form name="checkout" method="post" class="woocommerce-form woocommerce-verify-email space-y-6 rounded-2xl border border-neutral-300 bg-white p-6 shadow-2xs sm:p-8" action="<?php echo esc_url( $verify_url ); ?>">

		<?php wp_nonce_field( 'wc_verify_email', 'check_submission' ); ?>

		<div class="flex flex-col items-center gap-3 text-center">
			<div class="flex size-12 shrink-0 items-center justify-center rounded-full border border-neutral-300 bg-neutral-100 text-neutral-700">
				<svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
					<path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
				</svg>
			</div>

			<h1 class="text-xl font-bold tracking-tight text-neutral-900 sm:text-2xl">
				<?php esc_html_e( 'Verify your email', 'storestack-checkout-for-woocommerce' ); ?>
			</h1>

			<p class="text-sm leading-relaxed text-neutral-600">
				<?php
				printf(
					/* translators: 1: opening login link 2: closing login link */
					esc_html__( 'To view this page, you must either %1$slogin%2$s or verify the email address associated with the order.', 'storestack-checkout-for-woocommerce' ),
					'<a class="font-medium underline transition-colors" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">',
					'</a>'
				);
				?>
			</p>
		</div>

		<?php
		if ( $failed_submission ) {
			wc_print_notice( esc_html__( 'We were unable to verify the email address you provided. Please try again.', 'storestack-checkout-for-woocommerce' ), 'error' );
		}
		?>

		<div class="checkout-fields-flow flex flex-wrap gap-3">
			<p class="form-row form-row-wide checkout-form-field">
				<label for="email">
					<?php esc_html_e( 'Email address', 'storestack-checkout-for-woocommerce' ); ?>&nbsp;<span class="required text-red-600" aria-hidden="true">*</span>
				</label>
				<span class="woocommerce-input-wrapper">
					<input
						type="email"
						class="input-text"
						name="email"
						id="email"
						placeholder=""
						autocomplete="email"
						required
						aria-required="true" />
				</span>
			</p>
		</div>

		<p class="form-row">
			<button
				type="submit"
				class="storestack-checkout-button-primary woocommerce-button button flex w-full cursor-pointer items-center justify-center rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-6 py-3.5 text-sm font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-colors hover:bg-(--sscfw-primary-hover-color) <?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ); ?>"
				name="verify"
				value="1">
				<?php esc_html_e( 'Verify', 'storestack-checkout-for-woocommerce' ); ?>
			</button>
		</p>
	</form>
</div>
