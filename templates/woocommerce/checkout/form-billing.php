<?php
/**
 * Checkout billing information form
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

$fields = $checkout->get_checkout_fields( 'billing' );
$login_reminder_at_checkout = 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' );
?>

<div class="woocommerce-billing-fields relative space-y-6">

	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

	<!-- Contact Information -->
	<div class="contact-info-section">
		<div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
			<h2 class="text-lg font-semibold tracking-tight">
				<?php esc_html_e( 'Contact information', 'storestack-checkout-for-woocommerce' ); ?>
			</h2>

			<?php if ( ! is_user_logged_in() && $login_reminder_at_checkout ) : ?>
				<?php wc_get_template( 'custom/login-cta.php' ); ?>
			<?php endif; ?>
		</div>

		<div class="checkout-fields-flow flex flex-wrap gap-3">
			<?php
			$contact_field_keys = array( 'billing_email', 'billing_first_name', 'billing_last_name' );

			foreach ( $contact_field_keys as $key ) {
				if ( ! isset( $fields[ $key ] ) ) {
					continue;
				}

				$field                = $fields[ $key ];
				$field['placeholder'] = '';
				$field['label_class'] = array();
				$field['class'][]     = 'checkout-form-field';

				woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ?? '' );

				// Unset contact fields so they are not rendered again in the billing section below.
				unset( $fields[ $key ] );
			}
			?>
		</div>
	</div>

	<!-- Billing / Address Information -->
	<?php if ( ! empty( $fields ) ) : ?>
		<div class="woocommerce-billing-fields__field-wrapper">

			<?php if ( wc_ship_to_billing_address_only() && WC()->cart->needs_shipping() ) : ?>
				<h2 class="text-lg font-semibold tracking-tight mb-4">
					<?php esc_html_e( 'Billing &amp; Shipping', 'storestack-checkout-for-woocommerce' ); ?>
				</h2>
			<?php else : ?>
				<h2 class="text-lg font-semibold tracking-tight mb-4">
					<?php esc_html_e( 'Billing address', 'storestack-checkout-for-woocommerce' ); ?>
				</h2>
			<?php endif; ?>

            <?php $layout_class = class_exists( 'Extra_Checkout_Fields_For_Brazil' ) ? 'layout-brazil' : 'layout-international'; ?>
            <div class="checkout-fields-flow flex flex-wrap gap-3 <?php echo esc_attr( $layout_class ); ?>">
                <?php
                foreach ( $fields as $key => $field ) {
                    $field['placeholder'] = '';
                    $field['label_class'] = array();
                    $field['class'][]     = 'checkout-form-field';

                    woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ?? '' );
                }
                ?>
            </div>
		</div>
	<?php endif; ?>

	<!-- Create Account -->
	<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
		<div class="woocommerce-account-fields">
			<?php if ( ! $checkout->is_registration_required() ) : ?>
				<p class="form-row form-row-wide create-account">
					<label class="inline-flex items-center gap-3 cursor-pointer select-none text-sm hover:underline transition-colors">
						<input
							id="createaccount"
							class="size-4.5 rounded-md border-neutral-300 focus:ring-(--sscfw-accent-color) cursor-pointer accent-(--sscfw-accent-color)"
							<?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?>
							type="checkbox"
							name="createaccount"
							value="1" />
						<span class="font-medium"><?php esc_html_e( 'Create an account?', 'storestack-checkout-for-woocommerce' ); ?></span>
					</label>
				</p>
			<?php endif; ?>

			<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>

			<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>
				<div class="create-account">
					<h2 class="text-lg font-semibold tracking-tight my-4">
						<?php esc_html_e( 'Create an account', 'storestack-checkout-for-woocommerce' ); ?>
					</h2>

					<div class="checkout-fields-flow flex flex-wrap gap-3 mb-6">
						<?php
						foreach ( $checkout->get_checkout_fields( 'account' ) as $key => $field ) {
							$field['placeholder'] = '';
							$field['label_class'] = array();
							$field['class'][]     = 'checkout-form-field';

							woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ?? '' );
						}
						?>
					</div>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</div>
