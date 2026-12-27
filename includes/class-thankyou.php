<?php
/**
 * Custom WooCommerce thank-you template integration.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;


/**
 * Class ThankYou.
 *
 * Loads the custom order confirmation template.
 */
class ThankYou {

	/**
	 * Register 'Thank You' page filters and action hooks.
	 */
	public function __construct() {
		add_filter( 'template_include', array( $this, 'override_thankyou_template' ), 9999 );
		add_filter( 'woocommerce_locate_template', array( $this, 'override_thankyou_template_parts' ), 9999, 3 );
		add_filter( 'woocommerce_order_shipping_to_display_shipped_via', array( $this, 'disable_thankyou_shipping_via' ), 9999 );
		add_action( 'wp_enqueue_scripts', array( $this, 'thankyou_enqueue_scripts' ), 9999 );
	}

	/**
	 * Determine whether the current request is an active 'thank you' page.
	 *
	 * @return bool Whether the custom 'thank you' template should be used.
	 */
	private function is_thankyou_page(): bool {
		if ( ! is_order_received_page() ) {
			return false;
		}

		$settings = Settings::get_stored_settings();
		if ( ! empty( $settings['thankyou_enabled'] ) && 'no' === $settings['thankyou_enabled'] ) {
			return false;
		}

		return true;
	}

	/**
	 * Select a custom 'Thank You' page template when viewing the order received page.
	 *
	 * @param mixed $template Original template path.
	 * @return mixed Selected template path.
	 */
	public function override_thankyou_template( mixed $template ): mixed {
		if ( ! is_string( $template ) || ! $this->is_thankyou_page() ) {
			return $template;
		}

		/**
		 * Filters the override template for the 'Thank You' page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override_template The path to the override template.
		 * @param string $template The original template path.
		 */
		$override_template = apply_filters( 'storestack_thankyou_override_template', SSCFW_PLUGIN_PATH . 'templates/main.php', $template );

		return file_exists( $override_template ) ? $override_template : $template;
	}

	/**
	 * Select a custom WooCommerce template part for the 'Thank You' page.
	 *
	 * @param mixed $template      Original template path.
	 * @param mixed $template_name Template name relative to WooCommerce templates.
	 * @param mixed $template_path WooCommerce template directory.
	 * @return mixed Selected template path.
	 */
	public function override_thankyou_template_parts( mixed $template, mixed $template_name, mixed $template_path ): mixed {
		if ( ! is_string( $template ) || ! is_string( $template_name ) || ! is_string( $template_path ) ) {
			return $template;
		}

		if ( ! $this->is_thankyou_page() || WC()->template_path() !== $template_path ) {
			return $template;
		}

		/**
		 * Filters the override template part for the 'Thank You' page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override_template The path to the override template.
		 * @param string $template The original template path.
		 * @param string $template_name The name of the template.
		 * @param string $template_path The path to the template.
		 */
		$override_template = apply_filters(
			'storestack_thankyou_override_template_part',
			SSCFW_PLUGIN_PATH . 'templates/woocommerce/' . $template_name,
			$template,
			$template_name,
			$template_path
		);

		return file_exists( $override_template ) ? $override_template : $template;
	}

	/**
	 * Disable the "(via ...)" suffix on shipping totals on the Thank You page.
	 *
	 * @param mixed $shipped_via The shipping method suffix.
	 * @return mixed An empty string on active Thank You pages, or the original value.
	 */
	public function disable_thankyou_shipping_via( mixed $shipped_via ): mixed {
		if ( ! $this->is_thankyou_page() || doing_action( 'woocommerce_email_order_details' ) ) {
			return $shipped_via;
		}

		return '';
	}

	/**
	 * Generate the main greeting for the 'Thank You' page.
	 *
	 * @param \WC_Order $order Order object.
	 * @return string Formatted greeting.
	 */
	public static function main_greeting( \WC_Order $order ): string {
		$settings           = Settings::get_stored_settings();
		$custom_title       = ! empty( $settings['thankyou_title'] ) ? trim( (string) $settings['thankyou_title'] ) : '';
		$billing_first_name = trim( $order->get_billing_first_name() );

		if ( '' === $custom_title && '' === $billing_first_name ) {
			return __( 'Thank you for your order!', 'storestack-checkout-for-woocommerce' );
		}

		$greeting = '' !== $custom_title
			? $custom_title
			: __( 'Thank you, {billing_first_name}!', 'storestack-checkout-for-woocommerce' );

		$placeholders = array(
			'{billing_first_name}'  => $billing_first_name,
			'{billing_last_name}'   => trim( $order->get_billing_last_name() ),
			'{billing_email}'       => trim( $order->get_billing_email() ),
			'{shipping_first_name}' => trim( $order->get_shipping_first_name() ),
			'{shipping_last_name}'  => trim( $order->get_shipping_last_name() ),
		);

		$parsed_greeting = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $greeting );

		return (string) $parsed_greeting;
	}

	/**
	 * Enqueue assets and remove conflicting theme styles for the 'Thank You' page.
	 */
	public function thankyou_enqueue_scripts(): void {
		if ( ! $this->is_thankyou_page() ) {
			return;
		}

		// Remove conflicting theme styles and WooCommerce Checkout Block assets.
		Helpers::dequeue_conflicting_assets();

		// Enqueue our CSS styles.
		wp_enqueue_style( Checkout::STYLE_HANDLE, SSCFW_PLUGIN_URL . 'assets/css/frontend.css', array(), SSCFW_PLUGIN_VERSION );

		/**
		 * Fires after 'Thank You' scripts are enqueued.
		 *
		 * Allows developers to enqueue additional scripts or styles for the 'Thank You' page.
		 *
		 * @since 1.0.0
		 */
		do_action( 'storestack_thankyou_enqueue_scripts' );
	}
}
