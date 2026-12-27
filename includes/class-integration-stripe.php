<?php
/**
 * Compatibility integration for WooCommerce Stripe Payment Gateway.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates WooCommerce Stripe Payment Gateway with StoreStack Checkout.
 *
 * Synchronizes StoreStack design tokens with Stripe Elements and Express Checkout
 * buttons, relocates wallet buttons (Apple Pay, Google Pay, Link) into the dedicated
 * Express Checkout slot above Contact Information, and ensures classic Stripe Express
 * Checkout scripts load when StoreStack replaces the WooCommerce Checkout block.
 *
 * @since 1.0.0
 */
class Integration_Stripe {

	/**
	 * Base font family stack matching StoreStack Checkout's bundled Inter typeface.
	 *
	 * @var string
	 */
	private const FONT_FAMILY = 'Inter, ui-sans-serif, system-ui, sans-serif';

	/**
	 * Neutral surface background color for Stripe Elements inputs.
	 *
	 * @var string
	 */
	private const SURFACE_BG = '#ffffff';

	/**
	 * Primary neutral text color matching Tailwind neutral-900.
	 *
	 * @var string
	 */
	private const TEXT_COLOR = '#171717';

	/**
	 * Muted neutral label color matching Tailwind neutral-600.
	 *
	 * @var string
	 */
	private const LABEL_COLOR = '#525252';

	/**
	 * Placeholder neutral text color matching Tailwind neutral-500.
	 *
	 * @var string
	 */
	private const PLACEHOLDER_COLOR = '#737373';

	/**
	 * Input border color matching Tailwind neutral-300.
	 *
	 * @var string
	 */
	private const BORDER_COLOR = '#d4d4d4';

	/**
	 * Checkbox border color matching Tailwind neutral-400 for crisp contrast on white surfaces.
	 *
	 * @var string
	 */
	private const CHECKBOX_BORDER_COLOR = '#a3a3a3';

	/**
	 * Error text color matching Tailwind red-600.
	 *
	 * @var string
	 */
	private const DANGER_COLOR = '#dc2626';

	/**
	 * Error border color matching Tailwind red-500.
	 *
	 * @var string
	 */
	private const DANGER_BORDER_COLOR = '#ef4444';

	/**
	 * Register Stripe compatibility hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp', array( $this, 'setup_checkout_integration' ), 20 );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'setup_checkout_integration' ), 20, 0 );
		add_action( 'storestack_checkout_express_checkout', array( $this, 'ensure_express_checkout_script_enqueued' ), 1 );

		add_filter( 'wc_stripe_upe_params', array( $this, 'filter_stripe_upe_params' ), 20 );
		add_filter( 'wc_stripe_express_checkout_params', array( $this, 'filter_stripe_express_checkout_params' ), 20 );
		add_filter( 'wc_stripe_elements_styling', array( $this, 'filter_stripe_legacy_elements_styling' ), 20 );
		add_filter( 'wc_stripe_show_payment_request_on_checkout', array( $this, 'filter_show_payment_request_on_checkout' ), 20 );
	}

	/**
	 * Retrieve sanitized StoreStack style tokens for Stripe configuration.
	 *
	 * @since 1.0.0
	 *
	 * @return array{
	 *     accent_color: string,
	 *     primary_color: string,
	 *     primary_hover_color: string,
	 *     primary_text_color: string,
	 *     link_color: string,
	 *     link_hover: string,
	 *     input_radius: string,
	 *     button_radius: string,
	 * }
	 */
	private function get_sanitized_style_tokens(): array {
		$defaults = Settings::get_default_settings();
		$settings = Settings::get_stored_settings();

		return array(
			'accent_color'        => Helpers::sanitize_color( (string) $settings['accent_color'], $defaults['accent_color'] ),
			'primary_color'       => Helpers::sanitize_color( (string) $settings['primary_color'], $defaults['primary_color'] ),
			'primary_hover_color' => Helpers::sanitize_color( (string) $settings['primary_hover_color'], $defaults['primary_hover_color'] ),
			'primary_text_color'  => Helpers::sanitize_color( (string) $settings['primary_text_color'], $defaults['primary_text_color'] ),
			'link_color'          => Helpers::sanitize_color( (string) $settings['link_color'], $defaults['link_color'] ),
			'link_hover'          => Helpers::sanitize_color( (string) $settings['link_hover'], $defaults['link_hover'] ),
			'input_radius'        => Helpers::sanitize_dimension( (string) $settings['input_radius'], $defaults['input_radius'] ),
			'button_radius'       => Helpers::sanitize_dimension( (string) $settings['button_radius'], $defaults['button_radius'] ),
		);
	}

	/**
	 * Determine whether the StoreStack Express Checkout slot is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private function is_express_checkout_enabled(): bool {
		$settings = Settings::get_stored_settings();

		return 'no' !== ( $settings['enable_express_checkout'] ?? 'yes' );
	}

	/**
	 * Suppress Stripe Express Checkout on checkout when disabled in StoreStack settings.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $show Current visibility flag.
	 * @return bool
	 */
	public function filter_show_payment_request_on_checkout( mixed $show ): bool {
		if ( Checkout::is_checkout_page() && ! $this->is_express_checkout_enabled() ) {
			return false;
		}

		return (bool) $show;
	}

	/**
	 * Ensure Stripe's classic Express Checkout bundle is enqueued on block-replaced checkout pages.
	 *
	 * Stripe checks `has_block( 'woocommerce/checkout' )` during `wp_enqueue_scripts` before
	 * `woocommerce_before_checkout_form` has fired, which skips enqueuing `wc_stripe_express_checkout`
	 * even though the script was already registered and localized.
	 *
	 * @since 1.0.0
	 */
	public function ensure_express_checkout_script_enqueued(): void {
		if ( ! Checkout::is_checkout_page() || ! $this->is_express_checkout_enabled() ) {
			return;
		}

		if ( wp_script_is( 'wc_stripe_express_checkout', 'registered' ) && ! wp_script_is( 'wc_stripe_express_checkout', 'enqueued' ) ) {
			wp_enqueue_script( 'wc_stripe_express_checkout' );
		}
	}

	/**
	 * Configure Stripe checkout hooks when StoreStack Checkout is active.
	 *
	 * @since 1.0.0
	 */
	public function setup_checkout_integration(): void {
		if ( ! Checkout::is_checkout_page() ) {
			return;
		}

		$this->relocate_express_checkout();
	}

	/**
	 * Relocate Stripe Express Checkout and legacy Payment Request buttons.
	 *
	 * @since 1.0.0
	 */
	private function relocate_express_checkout(): void {
		$this->relocate_stripe_express_class(
			'WC_Stripe_Express_Checkout_Element',
			'display_express_checkout_button_html',
			array( 'display_express_checkout_button_separator_html' )
		);

		// Legacy fallback for older Stripe releases where WC_Stripe_Payment_Request is loaded.
		if ( class_exists( 'WC_Stripe_Payment_Request', false ) ) {
			$this->relocate_stripe_express_class(
				'WC_Stripe_Payment_Request',
				'display_payment_request_button_html',
				array( 'display_payment_request_button_separator_html' )
			);
		}
	}

	/**
	 * Relocate express checkout button callbacks for a Stripe singleton class.
	 *
	 * Uses runtime checks so static analysis does not depend on third-party stubs.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class_name        Stripe express checkout class name.
	 * @param string $button_method     Method rendering the wallet button container.
	 * @param array  $separator_methods Methods rendering Stripe's native OR separator.
	 *
	 * @phpstan-param list<string> $separator_methods
	 */
	private function relocate_stripe_express_class( string $class_name, string $button_method, array $separator_methods ): void {
		$instance_callable = array( $class_name, 'instance' );
		if ( ! class_exists( $class_name ) || ! is_callable( $instance_callable ) ) {
			return;
		}

		$instance = call_user_func( $instance_callable );
		if ( ! is_object( $instance ) ) {
			return;
		}

		$source_hooks      = array( 'woocommerce_checkout_before_customer_details', 'woocommerce_before_checkout_form' );
		$button_callback   = array( $instance, $button_method );
		$button_callable   = is_callable( $button_callback );
		$remove_priorities = array( 1, 2, 10 );

		foreach ( $source_hooks as $source_hook ) {
			if ( $button_callable ) {
				remove_action( $source_hook, $button_callback, 1 );
				remove_action( $source_hook, $button_callback, 10 );
			}

			foreach ( $separator_methods as $separator_method ) {
				$separator_callback = array( $instance, $separator_method );
				if ( ! is_callable( $separator_callback ) ) {
					continue;
				}

				foreach ( $remove_priorities as $priority ) {
					remove_action( $source_hook, $separator_callback, $priority );
				}
			}
		}

		if (
			$this->is_express_checkout_enabled()
			&& $button_callable
			&& false === has_action( 'storestack_checkout_express_checkout', $button_callback )
		) {
			add_action( 'storestack_checkout_express_checkout', $button_callback, 10 );
		}
	}

	/**
	 * Synchronize StoreStack design tokens with Stripe UPE Appearance API parameters.
	 *
	 * Merges StoreStack tokens with any existing upstream or merchant appearance rules.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $stripe_params Localized Stripe UPE parameters array.
	 * @return mixed
	 */
	public function filter_stripe_upe_params( mixed $stripe_params ): mixed {
		if ( ! is_array( $stripe_params ) || ! Checkout::is_checkout_page() ) {
			return $stripe_params;
		}

		$settings = Settings::get_stored_settings();
		$tokens   = $this->get_sanitized_style_tokens();

		$existing_appearance = array();
		if ( isset( $stripe_params['appearance'] ) ) {
			if ( is_array( $stripe_params['appearance'] ) ) {
				$existing_appearance = $stripe_params['appearance'];
			} elseif ( is_object( $stripe_params['appearance'] ) ) {
				$existing_appearance = get_object_vars( $stripe_params['appearance'] );
			}
		}

		$existing_variables = isset( $existing_appearance['variables'] ) && is_array( $existing_appearance['variables'] )
			? $existing_appearance['variables']
			: array();
		$existing_rules     = isset( $existing_appearance['rules'] ) && is_array( $existing_appearance['rules'] )
			? $existing_appearance['rules']
			: array();

		$appearance = array_merge(
			$existing_appearance,
			array(
				'theme'     => 'stripe',
				'variables' => array_merge(
					$existing_variables,
					array(
						'colorPrimary'    => $tokens['accent_color'],
						'colorBackground' => self::SURFACE_BG,
						'colorText'       => self::TEXT_COLOR,
						'colorDanger'     => self::DANGER_COLOR,
						'fontFamily'      => self::FONT_FAMILY,
						'fontSizeBase'    => '14px',
						'borderRadius'    => $tokens['input_radius'],
						'spacingUnit'     => '4px',
					)
				),
				'rules'     => array_merge(
					$existing_rules,
					array(
						'.Input'                  => array(
							'border'    => '1px solid ' . self::BORDER_COLOR,
							'boxShadow' => 'none',
							'padding'   => '12px 14px',
						),
						'.Input:focus'            => array(
							'border'    => '1px solid ' . $tokens['accent_color'],
							'boxShadow' => '0 0 0 1px ' . $tokens['accent_color'],
						),
						'.Input--invalid'         => array(
							'border'    => '1px solid ' . self::DANGER_BORDER_COLOR,
							'boxShadow' => 'none',
						),
						'.Label'                  => array(
							'color'      => self::LABEL_COLOR,
							'fontSize'   => '13px',
							'fontWeight' => '500',
						),
						'.Tab'                    => array(
							'border'    => '1px solid ' . self::BORDER_COLOR,
							'boxShadow' => 'none',
						),
						'.Tab--selected'          => array(
							'borderColor' => $tokens['accent_color'],
							'boxShadow'   => '0 0 0 1px ' . $tokens['accent_color'],
						),
						'.CheckboxInput'          => array(
							'border'          => '1px solid ' . self::CHECKBOX_BORDER_COLOR,
							'backgroundColor' => self::SURFACE_BG,
						),
						'.CheckboxInput--checked' => array(
							'borderColor'     => $tokens['accent_color'],
							'backgroundColor' => $tokens['accent_color'],
						),
						'.RedirectText a'         => array(
							'color' => $tokens['link_color'],
						),
						'.RedirectText a:hover'   => array(
							'color' => $tokens['link_hover'],
						),
					)
				),
			)
		);

		/**
		 * Filter the Stripe Elements Appearance API configuration synced with StoreStack design tokens.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed>  $appearance Appearance API configuration array.
		 * @param array<string, string> $settings   Merged StoreStack Checkout settings.
		 */
		$filtered_appearance = apply_filters( 'storestack_checkout_stripe_appearance', $appearance, $settings );

		if ( is_array( $filtered_appearance ) || is_object( $filtered_appearance ) ) {
			$stripe_params['appearance']       = (object) $filtered_appearance;
			$stripe_params['blocksAppearance'] = (object) $filtered_appearance;
		}

		return $stripe_params;
	}

	/**
	 * Synchronize StoreStack button radius and classic-mode flag with Stripe Express Checkout params.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $params Localized Stripe Express Checkout parameters array.
	 * @return mixed
	 */
	public function filter_stripe_express_checkout_params( mixed $params ): mixed {
		if ( ! is_array( $params ) || ! Checkout::is_checkout_page() ) {
			return $params;
		}

		$tokens    = $this->get_sanitized_style_tokens();
		$radius_px = min( 100, Helpers::parse_radius_px( $tokens['button_radius'], 8 ) );

		if ( isset( $params['button'] ) && is_array( $params['button'] ) ) {
			$params['button']['radius'] = (string) $radius_px;
		}

		// StoreStack renders the classic checkout shortcode even when the page holds the Checkout block.
		$params['has_block'] = false;

		return $params;
	}

	/**
	 * Synchronize StoreStack typography and accent color with legacy Stripe Elements fields.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $styles Existing legacy Stripe Elements styles.
	 * @return mixed
	 */
	public function filter_stripe_legacy_elements_styling( mixed $styles ): mixed {
		if ( ! Checkout::is_checkout_page() ) {
			return $styles;
		}

		$tokens          = $this->get_sanitized_style_tokens();
		$existing_styles = is_array( $styles ) ? $styles : array();
		$existing_base   = isset( $existing_styles['base'] ) && is_array( $existing_styles['base'] ) ? $existing_styles['base'] : array();
		$existing_inv    = isset( $existing_styles['invalid'] ) && is_array( $existing_styles['invalid'] ) ? $existing_styles['invalid'] : array();

		return array_merge(
			$existing_styles,
			array(
				'base'    => array_merge(
					$existing_base,
					array(
						'iconColor'     => $tokens['accent_color'],
						'color'         => self::TEXT_COLOR,
						'fontFamily'    => self::FONT_FAMILY,
						'fontSize'      => '16px',
						'lineHeight'    => '1.5',
						'::placeholder' => array(
							'color' => self::PLACEHOLDER_COLOR,
						),
					)
				),
				'invalid' => array_merge(
					$existing_inv,
					array(
						'iconColor' => self::DANGER_COLOR,
						'color'     => self::DANGER_COLOR,
					)
				),
			)
		);
	}
}
