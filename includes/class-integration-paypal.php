<?php
/**
 * Compatibility integration for WooCommerce PayPal Payments.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates WooCommerce PayPal Payments with StoreStack Checkout.
 *
 * Ensures PayPal Payments recognizes StoreStack's classic-rendered checkout
 * even when the page content contains the WooCommerce Checkout block, and
 * synchronizes StoreStack design tokens with PayPal SDK v6 hosted card fields
 * and wallet buttons while keeping PayPal's native bottom renderer hooks intact.
 *
 * @since 1.0.0
 */
class Integration_PayPal {

	/**
	 * Base font family stack matching StoreStack Checkout's bundled Inter typeface.
	 *
	 * @var string
	 */
	private const FONT_FAMILY = 'Inter, ui-sans-serif, system-ui, sans-serif';

	/**
	 * Primary neutral text color matching Tailwind neutral-900.
	 *
	 * @var string
	 */
	private const TEXT_COLOR = '#171717';

	/**
	 * Register PayPal Payments compatibility hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_paypal_payments_context', array( $this, 'filter_paypal_payments_context' ), 999 );
		add_filter( 'woocommerce_paypal_payments_card_fields_styles', array( $this, 'filter_card_fields_styles' ), 20 );
		add_filter( 'woocommerce_paypal_payments_applepay_button_styles', array( $this, 'filter_wallet_button_styles' ), 20 );
		add_filter( 'woocommerce_paypal_payments_googlepay_button_styles', array( $this, 'filter_wallet_button_styles' ), 20 );
	}

	/**
	 * Normalize PayPal's checkout context when StoreStack replaces the Checkout block.
	 *
	 * Without this, PayPal Payments detects `has_block( 'woocommerce/checkout' )`
	 * in post_content and skips loading its classic Smart Buttons and ACDC Card Fields.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $context Current PayPal Payments context identifier.
	 * @return mixed
	 */
	public function filter_paypal_payments_context( mixed $context ): mixed {
		if ( 'checkout-block' === $context && Checkout::is_checkout_page() ) {
			return 'checkout';
		}

		return $context;
	}

	/**
	 * Synchronize StoreStack typography with PayPal SDK v6 hosted card field iframes.
	 *
	 * PayPal expects camelCase CSS property keys (`fontFamily`, `fontSize`, `color`)
	 * without vendor prefixes. Preserves any overrides already set by merchant filters.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $styles Existing card field style map.
	 * @return mixed
	 */
	public function filter_card_fields_styles( mixed $styles ): mixed {
		if ( ! Checkout::is_checkout_page() ) {
			return $styles;
		}

		$existing = is_array( $styles ) ? $styles : array();

		return array_merge(
			array(
				'fontFamily' => self::FONT_FAMILY,
				'fontSize'   => '14px',
				'color'      => self::TEXT_COLOR,
			),
			$existing
		);
	}

	/**
	 * Synchronize PayPal Apple Pay / Google Pay button shape with StoreStack's button radius.
	 *
	 * Maps pill-like button radii (>= 18px) to `pill` and standard radii to `rect`.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $styling PayPal LocationStylingDTO object.
	 * @return mixed
	 */
	public function filter_wallet_button_styles( mixed $styling ): mixed {
		if ( ! Checkout::is_checkout_page() || ! is_object( $styling ) || ! property_exists( $styling, 'shape' ) ) {
			return $styling;
		}

		$defaults      = Settings::get_default_settings();
		$settings      = Settings::get_stored_settings();
		$button_radius = Helpers::sanitize_dimension( (string) $settings['button_radius'], $defaults['button_radius'] );
		$radius_px     = Helpers::parse_radius_px( $button_radius, 8 );

		$styling->shape = $radius_px >= 18 ? 'pill' : 'rect';

		return $styling;
	}
}
