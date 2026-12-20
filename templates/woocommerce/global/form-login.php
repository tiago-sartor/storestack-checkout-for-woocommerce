<?php
/**
 * Login form
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     9.2.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
	return;
}

?>

<form class="woocommerce-form woocommerce-form-login login mx-auto my-8 max-w-lg space-y-6 rounded-2xl border border-neutral-300 bg-white p-6 shadow-2xs sm:my-12 sm:p-8" method="post" <?php echo $hidden ? 'style="display:none;"' : ''; ?>>

	<div class="flex flex-col items-center gap-3 text-center">
		<div class="flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-neutral-800 text-neutral-800">
			<svg class="size-6.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
				<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
			</svg>
		</div>

		<h2 class="text-xl font-bold tracking-tight text-neutral-900 sm:text-2xl">
			<?php esc_html_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>
		</h2>

		<?php if ( ! empty( $message ) ) : ?>
			<div class="text-sm leading-relaxed text-neutral-600">
				<?php echo wpautop( wptexturize( $message ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php endif; ?>
	</div>

	<?php do_action( 'woocommerce_login_form_start' ); ?>

	<div class="checkout-fields-flow flex flex-wrap gap-3">
		<p class="form-row form-row-wide checkout-form-field">
			<label for="username">
				<?php esc_html_e( 'Username or email', 'storestack-checkout-for-woocommerce' ); ?>&nbsp;<span class="required text-red-600" aria-hidden="true">*</span><span class="screen-reader-text sr-only"><?php esc_html_e( 'Required', 'storestack-checkout-for-woocommerce' ); ?></span>
			</label>
			<span class="woocommerce-input-wrapper">
				<input
					type="text"
					class="input-text"
					name="username"
					id="username"
					placeholder=""
					autocomplete="username"
					required
					aria-required="true" />
			</span>
		</p>

		<p class="form-row form-row-wide checkout-form-field">
			<label for="password">
				<?php esc_html_e( 'Password', 'storestack-checkout-for-woocommerce' ); ?>&nbsp;<span class="required text-red-600" aria-hidden="true">*</span><span class="screen-reader-text sr-only"><?php esc_html_e( 'Required', 'storestack-checkout-for-woocommerce' ); ?></span>
			</label>
			<span class="woocommerce-input-wrapper">
				<input
					class="input-text woocommerce-Input"
					type="password"
					name="password"
					id="password"
					placeholder=""
					autocomplete="current-password"
					required
					aria-required="true" />
			</span>
		</p>
	</div>

	<?php do_action( 'woocommerce_login_form' ); ?>

	<div class="flex items-center justify-between gap-4">
		<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme inline-flex cursor-pointer items-center gap-2 text-xs text-neutral-700 select-none">
			<input class="woocommerce-form__input woocommerce-form__input-checkbox size-3.5 cursor-pointer rounded-md border-neutral-300 accent-(--sscfw-accent-color)" name="rememberme" type="checkbox" id="rememberme" value="forever" />
			<span><?php esc_html_e( 'Remember me', 'storestack-checkout-for-woocommerce' ); ?></span>
		</label>

		<p class="lost_password">
			<a class="text-xs font-medium underline transition-colors" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
				<?php esc_html_e( 'Lost your password?', 'storestack-checkout-for-woocommerce' ); ?>
			</a>
		</p>
	</div>

	<p class="form-row">
		<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
		<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect ); ?>" />
		<button
			type="submit"
			class="storestack-checkout-button-primary woocommerce-button button woocommerce-form-login__submit flex w-full cursor-pointer items-center justify-center rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-6 py-3.5 text-sm font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-colors hover:bg-(--sscfw-primary-hover-color)<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>"
			name="login"
			value="<?php esc_attr_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>">
			<?php esc_html_e( 'Login', 'storestack-checkout-for-woocommerce' ); ?>
		</button>
	</p>

	<?php do_action( 'woocommerce_login_form_end' ); ?>

</form>
