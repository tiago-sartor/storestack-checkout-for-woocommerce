<?php
/**
 * Checkout login form
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.0.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;


$registration_at_checkout   = WC_Checkout::instance()->is_registration_enabled();
$login_reminder_at_checkout = 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' );

if ( is_user_logged_in() ) {
	return;
}

if ( ! $registration_at_checkout && ! $login_reminder_at_checkout ) {
	return;
}
?>

<!-- HTML5 <dialog> — open/close managed by ui.ts -->
<dialog
	id="checkout-login-dialog"
	class="transition-all transition-discrete duration-300 ease-in-out"
	<?php echo isset( $_POST['login'] ) ? 'data-open="true"' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
	aria-labelledby="login-dialog-title"
	aria-modal="true">

	<form class="woocommerce-form woocommerce-form-login login fixed inset-x-4 top-1/2 mx-auto max-h-[90dvh] max-w-md -translate-y-1/2 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" method="post">

		<div class="flex items-center justify-between mb-6 pb-3 border-b border-neutral-100">
			<h2 id="login-dialog-title" class="text-xl font-semibold">
				<?php esc_html_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>
			</h2>
			<button
				data-close-login-dialog
				type="button"
				class="p-1.5 -mr-1.5 text-neutral-400 hover:text-neutral-700 rounded-lg transition-colors cursor-pointer"
				aria-label="<?php esc_attr_e( 'Close', 'storestack-checkout-for-woocommerce' ); ?>">
				<svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
					<path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"></path>
				</svg>
			</button>
		</div>

		<?php
		// Output notices inside the dialog when login is attempted.
		if ( isset( $_POST['login'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Missing
			?>
			<div class="mb-4">
				<?php wc_print_notices(); ?>
			</div>
		<?php endif; ?>

		<?php do_action( 'woocommerce_login_form_start' ); ?>

		<div class="checkout-fields-flow mb-8 flex flex-wrap gap-3">
			<p class="form-row form-row-wide checkout-form-field">
				<label for="username">
					<?php esc_html_e( 'Email', 'storestack-checkout-for-woocommerce' ); ?>
				</label>
				<span class="woocommerce-input-wrapper">
					<input
						id="username"
						name="username"
						class="input-text"
						type="text"
						value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['username'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>" 
						placeholder=""
						autocomplete="username"
						required
						aria-required="true" />
				</span>
			</p>

			<p class="form-row form-row-wide checkout-form-field">
				<label for="password">
					<?php esc_html_e( 'Password', 'storestack-checkout-for-woocommerce' ); ?>
				</label>
				<span class="woocommerce-input-wrapper">
					<input
						id="password"
						name="password"
						class="input-text"
						type="password"
						value=""
						placeholder=""
						autocomplete="current-password"
						required
						aria-required="true" />
				</span>
			</p>
		</div>

		<?php do_action( 'woocommerce_login_form' ); ?>

		<div class="flex items-center justify-between mb-4">
			<label class="inline-flex cursor-pointer items-center gap-2 text-xs text-neutral-700 select-none">
				<input class="size-3.5 cursor-pointer rounded-md border-neutral-300 accent-(--sscfw-accent-color)" name="rememberme" type="checkbox" id="rememberme" value="forever" />
				<span><?php esc_html_e( 'Remember me', 'storestack-checkout-for-woocommerce' ); ?></span>
			</label>

			<a class="text-xs font-medium underline transition-colors" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
				<?php esc_html_e( 'Lost your password?', 'storestack-checkout-for-woocommerce' ); ?>
			</a>
		</div>

		<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
		<input type="hidden" name="redirect" value="<?php echo esc_url( wc_get_checkout_url() ); ?>" />

		<button
			class="storestack-checkout-button-primary flex w-full cursor-pointer items-center justify-center rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) p-3 font-medium tracking-wide text-(--sscfw-primary-text-color) shadow-sm transition-colors hover:bg-(--sscfw-primary-hover-color)"
			type="submit"
			name="login"
			value="<?php esc_attr_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>">
			<?php esc_html_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>
		</button>

		<?php do_action( 'woocommerce_login_form_end' ); ?>

	</form>

</dialog>
