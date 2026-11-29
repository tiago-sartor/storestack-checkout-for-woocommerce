<?php
/**
 * Checkout template and frontend behavior.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;


/**
 * Class Checkout.
 *
 * Controls the custom WooCommerce checkout experience.
 */
class Checkout {
	/**
	 * Stylesheet handle to which dynamic CSS is attached.
	 *
	 * @var string
	 */
	public const STYLE_HANDLE = 'storestack-checkout';

	/**
	 * Register checkout filters and actions.
	 */
	public function __construct() {
		add_filter( 'the_content', array( $this, 'replace_block_checkout_content' ), 1 );
		add_filter( 'template_include', array( $this, 'override_checkout_template' ), 9999 );
		add_filter( 'woocommerce_locate_template', array( $this, 'override_checkout_template_parts' ), 9999, 3 );
		add_filter( 'woocommerce_form_field', array( $this, 'add_error_message_to_form_field' ), 10, 2 );
		add_filter( 'woocommerce_terms_is_checked_default', array( $this, 'terms_is_checked_default' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'checkout_enqueue_scripts' ), 9999 );

		add_action( 'wp', array( $this, 'remove_default_woocommerce_hooks' ) );

		// Keep an empty placeholder value so address-i18n does not fall back to the field label.
		add_filter( 'woocommerce_get_country_locale', array( $this, 'remove_placeholders_from_locales' ), 9999 );
		add_filter( 'woocommerce_get_country_locale_base', array( $this, 'remove_placeholders_from_base_locales' ), 9999 );
	}

	/**
	 * Determine whether the current request is an active checkout page.
	 *
	 * @return bool Whether the custom checkout template should be used.
	 */
	private function is_checkout_page(): bool {
		// Check if the current page is the WooCommerce checkout page or "Pay" endpoint, but not the "Order Received" (Thank You) page.
		if ( ! is_checkout() || is_order_received_page() ) {
			return false;
		}

		// Check if the custom checkout is enabled in the plugin settings.
		$settings = get_option( 'sscfw_settings', array() );
		if ( ! empty( $settings['checkout_enabled'] ) && 'no' === $settings['checkout_enabled'] ) {
			return false;
		}

		// Handle the "Pay" endpoint separately because the cart is usually empty here.
		if ( is_checkout_pay_page() ) {
			return $this->is_current_order_payable();
		}

		// Also check if the cart instance exists and is not empty (we allow an empty cart on the "Pay" endpoint).
		if ( ! is_checkout_pay_page() && ( ! WC()->cart || WC()->cart->is_empty() ) // @phpstan-ignore booleanNot.alwaysFalse (Intentional defensive check)
		) {
			return false;
		}

		return true;
	}

	/**
	 * Check whether the order on the current "order-pay" endpoint is valid and payable.
	 *
	 * @return bool
	 */
	private function is_current_order_payable(): bool {
		$order_id = absint( get_query_var( 'order-pay' ) );
		if ( ! $order_id ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce validates pay URLs with an order key.
		$order_key = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		if ( '' === $order_key || ! hash_equals( $order->get_order_key(), $order_key ) ) {
			return false;
		}

		if ( ! current_user_can( 'pay_for_order', $order_id ) ) {
			return false;
		}

		return $order->needs_payment();
	}


	/**
	 * Remove placeholders from localized checkout fields.
	 *
	 * @param array<string, mixed> $locales Country locale field definitions.
	 * @return array<string, mixed> Updated country locale field definitions.
	 */
	public function remove_placeholders_from_locales( array $locales ): array {
		if ( ! $this->is_checkout_page() ) {
			return $locales;
		}

		foreach ( $locales as &$country_fields ) {
			if ( ! is_array( $country_fields ) ) {
				continue;
			}

			foreach ( $country_fields as &$field ) {
				if ( is_array( $field ) ) {
					$field['placeholder'] = '';
				}
			}
			unset( $field );
		}
		unset( $country_fields );

		return $locales;
	}

	/**
	 * Remove placeholders from base checkout fields.
	 *
	 * @param array<string, mixed> $fields Base checkout field definitions.
	 * @return array<string, mixed> Updated checkout field definitions.
	 */
	public function remove_placeholders_from_base_locales( array $fields ): array {
		if ( ! $this->is_checkout_page() ) {
			return $fields;
		}

		foreach ( $fields as &$field ) {
			if ( is_array( $field ) ) {
				$field['placeholder'] = '';
			}
		}
		unset( $field );

		return $fields;
	}

	/**
	 * Remove default WooCommerce hooks only when the custom checkout is active.
	 */
	public function remove_default_woocommerce_hooks(): void {
		if ( ! $this->is_checkout_page() ) {
			return;
		}

		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_output_all_notices' );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form' );
	}

	/**
	 * Replace the WooCommerce Checkout Block with the classic shortcode at runtime.
	 *
	 * @param string $content Page post content.
	 * @return string Processed content.
	 */
	public function replace_block_checkout_content( string $content ): string {
		if ( ! $this->is_checkout_page() ) {
			return $content;
		}

		// Check if the checkout block is present.
		if ( has_block( 'woocommerce/checkout', $content ) ) {
			// Replace content with the classic shortcode.
			$content = '[woocommerce_checkout]';
		}

		return $content;
	}

	/**
	 * Select the custom checkout page template when checkout is active.
	 *
	 * @param string $template Original template path.
	 * @return string Selected template path.
	 */
	public function override_checkout_template( string $template ): string {
		if ( ! $this->is_checkout_page() ) {
			return $template;
		}

		/**
		 * Filters the override template for the checkout page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override_template The path to the override template.
		 * @param string $template The original template path.
		 */
		$override_template = apply_filters( 'storestack_checkout_override_template', SSCFW_PLUGIN_PATH . 'templates/main.php', $template );

		return file_exists( $override_template ) ? $override_template : $template;
	}

	/**
	 * Select a custom WooCommerce template part during checkout.
	 *
	 * @param string $template      Original template path.
	 * @param string $template_name Template name relative to WooCommerce templates.
	 * @param string $template_path WooCommerce template directory.
	 * @return string Selected template path.
	 */
	public function override_checkout_template_parts( string $template, string $template_name, string $template_path ): string {
		if ( ! $this->is_checkout_page() || 'woocommerce/' !== $template_path ) {
			return $template;
		}

		/**
		 * Filters the override template part for the checkout page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override_template The path to the override template.
		 * @param string $template The original template path.
		 * @param string $template_name The name of the template.
		 * @param string $template_path The path to the template.
		 */
		$override_template = apply_filters(
			'storestack_checkout_override_template_part',
			SSCFW_PLUGIN_PATH . 'templates/woocommerce/' . $template_name,
			$template,
			$template_name,
			$template_path
		);

		return file_exists( $override_template ) ? $override_template : $template;
	}

	/**
	 * Append the inline validation message element to a checkout field.
	 *
	 * @param string $field Rendered form field markup.
	 * @param string $key   Checkout field key.
	 * @return string Updated form field markup.
	 */
	public function add_error_message_to_form_field( string $field, string $key ): string {
		// Only add error message for checkout form fields.
		if ( ! $this->is_checkout_page() ) {
			return $field;
		}

		// Add a <span> element for displaying error messages.
		$error_html = sprintf(
			'<span class="field-error mt-1.5 ml-0.5 block text-xs font-medium text-red-600" data-error-for="%1$s" hidden aria-hidden="true"></span>',
			esc_attr( $key )
		);

		// Insert our element before the closing </p> of the field wrapper.
		if ( str_ends_with( rtrim( $field ), '</p>' ) ) {
			return substr_replace( rtrim( $field ), $error_html . '</p>', -4 );
		}

		return $field . $error_html;
	}

	/**
	 * Set the default state of the terms and conditions checkbox.
	 *
	 * @param bool $is_checked The current state of the checkbox.
	 * @return bool The updated state of the checkbox.
	 */
	public function terms_is_checked_default( bool $is_checked ): bool {
		if ( ! $this->is_checkout_page() ) {
			return $is_checked;
		}

		$settings = get_option( 'sscfw_settings', array() );
		if ( isset( $settings['enable_terms_conditions'], $settings['terms_is_checked_default'] ) ) {
			return 'yes' === $settings['enable_terms_conditions'] && 'yes' === $settings['terms_is_checked_default'];
		}

		return $is_checked;
	}

	/**
	 * Enqueue checkout assets and remove conflicting theme styles.
	 */
	public function checkout_enqueue_scripts(): void {
		if ( ! $this->is_checkout_page() ) {
			return;
		}

		// Remove theme-related CSS styles (plugin/gateway styles are preserved).
		$wp_styles = wp_styles();

		foreach ( $wp_styles->queue as $handle ) {
			if ( ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$src = $wp_styles->registered[ $handle ]->src;

			// 1. Check if the source file is located in the themes directory (this includes both parent and child themes)
			if ( ! empty( $src ) && str_contains( $src, '/wp-content/themes/' ) ) {
				wp_dequeue_style( $handle );
			}

			// 2. Block themes: 'global-styles' is generated by WP core from theme.json / customizer
			if ( in_array( $handle, array( 'global-styles', 'wp-block-library-theme' ), true ) ) {
				wp_dequeue_style( $handle );
			}
		}

		// Dequeue WooCommerce Checkout Block styles and scripts.
		wp_dequeue_script( 'wc-checkout-block' );
		wp_dequeue_script( 'wc-checkout-block-frontend' );
		wp_dequeue_style( 'wc-blocks-checkout-style' );
		wp_dequeue_style( 'wc-blocks-packages-style' );

		// Ensure the classic checkout scripts load so AJAX cart calculation
		// and third-party payment gateways still function correctly.
		wp_enqueue_script( 'wc-checkout' );
		wp_enqueue_script( 'wc-country-select' );
		wp_enqueue_script( 'wc-address-i18n' );

		// Enqueue our CSS styles.
		wp_enqueue_style( self::STYLE_HANDLE, SSCFW_PLUGIN_URL . 'assets/css/frontend.css', array(), SSCFW_PLUGIN_VERSION );

		// Enqueue core checkout JS (dialog, coupon AJAX, Enter-key guard, mobile total sync).
		wp_enqueue_script(
			'storestack-checkout-bundle',
			SSCFW_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery' ),
			SSCFW_PLUGIN_VERSION,
			true
		);
		wp_localize_script(
			'storestack-checkout-bundle',
			'storeStackCheckoutValidation',
			array(
				'messages' => array(
					/* translators: %s: checkout field label. */
					'required' => __( '%s is required.', 'storestack-checkout-for-woocommerce' ),
					/* translators: %s: checkout field label. */
					'invalid'  => __( '%s is invalid.', 'storestack-checkout-for-woocommerce' ),
				),
			)
		);

		/**
		 * Fires after the checkout scripts are enqueued.
		 *
		 * Allows developers to enqueue additional scripts or styles for the checkout page.
		 *
		 * @since 1.0.0
		 */
		do_action( 'storestack_checkout_enqueue_scripts' );
	}
}
