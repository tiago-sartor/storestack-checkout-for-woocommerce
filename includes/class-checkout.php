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
 * Controls the custom WooCommerce checkout experience, including native
 * WooCommerce Checkout Block replacement and template injection.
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
		// Replace WooCommerce Checkout Block right after WooCommerce registers blocks (priority 10).
		add_action( 'init', array( $this, 'replace_block_checkout' ), 11 );
		add_action( 'template_redirect', array( $this, 'redirect_empty_cart' ), 10 );
		add_action( 'admin_notices', array( $this, 'render_block_checkout_warning_notice' ) );

		add_filter( 'template_include', array( $this, 'override_checkout_template' ), 9999 );
		add_filter( 'woocommerce_locate_template', array( $this, 'override_checkout_template_parts' ), 9999, 3 );
		add_filter( 'woocommerce_order_shipping_to_display_shipped_via', array( $this, 'disable_pay_page_shipping_via' ), 9999 );
		add_filter( 'woocommerce_form_field', array( $this, 'add_error_message_to_form_field' ), 10, 2 );
		add_filter( 'woocommerce_terms_is_checked_default', array( $this, 'terms_is_checked_default' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'checkout_enqueue_scripts' ), 9999 );

		add_action( 'wp', array( $this, 'remove_default_woocommerce_hooks' ) );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'remove_default_woocommerce_hooks' ), 10, 0 );

		// Keep an empty placeholder value so address-i18n does not fall back to the field label.
		add_filter( 'woocommerce_get_country_locale', array( $this, 'remove_placeholders_from_locales' ), 9999 );
		add_filter( 'woocommerce_get_country_locale_base', array( $this, 'remove_placeholders_from_base_locales' ), 9999 );
	}

	/**
	 * Determine whether the custom checkout experience is enabled in plugin settings.
	 *
	 * @return bool
	 */
	private function is_checkout_enabled(): bool {
		$settings = Settings::get_stored_settings();

		return empty( $settings['checkout_enabled'] ) || 'no' !== $settings['checkout_enabled'];
	}

	/**
	 * Replace the native WooCommerce Checkout block with a classic-shortcode wrapper.
	 *
	 * Runs on `init` (priority 11), right after WooCommerce registers its blocks (priority 10).
	 * Preserves compatible editor save markup so deactivating StoreStack Checkout restores
	 * the native WooCommerce Checkout block automatically.
	 */
	public function replace_block_checkout(): void {
		if ( ! $this->is_checkout_enabled() ) {
			return;
		}

		$block_name = 'woocommerce/checkout';

		if ( \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
			unregister_block_type( $block_name );
		}

		$editor_script = 'storestack-checkout-block-editor';

		wp_register_script(
			$editor_script,
			SSCFW_PLUGIN_URL . 'assets/js/block-checkout-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor' ),
			SSCFW_PLUGIN_VERSION,
			true
		);

		wp_localize_script(
			$editor_script,
			'storeStackCheckoutBlockEditor',
			array(
				'title'       => __( 'StoreStack Checkout', 'storestack-checkout-for-woocommerce' ),
				'badge'       => __( 'Checkout Block', 'storestack-checkout-for-woocommerce' ),
				'description' => __( 'StoreStack Checkout replaces the native WooCommerce Checkout block and renders the classic [woocommerce_checkout] shortcode on the checkout page. For full compatibility with third-party extensions and payment gateways, we recommend switching to the classic [woocommerce_checkout] shortcode.', 'storestack-checkout-for-woocommerce' ),
				'settingsUrl' => current_user_can( 'manage_woocommerce' ) ? admin_url( 'admin.php?page=' . Settings::MENU_SLUG ) : '',
				'settingsCta' => __( 'StoreStack Checkout Settings', 'storestack-checkout-for-woocommerce' ),
			)
		);

		register_block_type(
			$block_name,
			array(
				'api_version'           => 3,
				'title'                 => __( 'Checkout', 'storestack-checkout-for-woocommerce' ),
				'description'           => __( 'Display a checkout form so your customers can submit orders. (Replaced for compatibility with StoreStack Checkout)', 'storestack-checkout-for-woocommerce' ),
				'category'              => 'woocommerce',
				'icon'                  => 'cart',
				'keywords'              => array( 'WooCommerce' ),
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( $editor_script ),
				'render_callback'       => array( $this, 'render_block_checkout' ),
			)
		);
	}

    /**
	 * Render the replacement WooCommerce Checkout block using the classic checkout shortcode.
	 *
	 * @return string Rendered block HTML.
	 */
    public function render_block_checkout(): string {
		$wrapper_attributes = get_block_wrapper_attributes();

		return '<div ' . wp_kses_data( $wrapper_attributes ) . '>' . do_shortcode( '[woocommerce_checkout]' ) . '</div>';
	}

	/**
	 * Redirect to the cart page when visiting checkout with an empty cart.
	 */
	public function redirect_empty_cart(): void {
		if (
			$this->is_checkout_enabled()
            && is_checkout()
            && ! is_checkout_pay_page()
            && ! is_order_received_page()
            && ! is_cart()
			&& WC()->cart->is_empty()
			&& ! is_customize_preview()			
			&& apply_filters( 'woocommerce_checkout_redirect_empty_cart', true ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce hook.
		) {
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	}

	/**
	 * Display an admin warning notice when the WooCommerce checkout page uses the Checkout block.
	 *
	 * StoreStack Checkout replaces the Checkout block automatically, but switching to the
	 * classic `[woocommerce_checkout]` shortcode is recommended for full compatibility with
	 * third-party extensions and payment gateways.
	 */
	public function render_block_checkout_warning_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! $this->is_checkout_enabled() ) {
			return;
		}

		$screen          = get_current_screen();
		$allowed_screens = array( 'plugins', 'edit-page', 'woocommerce_page_' . Settings::MENU_SLUG, 'woocommerce_page_wc-settings' );
		if ( ! $screen instanceof \WP_Screen || ! in_array( $screen->id, $allowed_screens, true ) ) {
			return;
		}

		$checkout_page_id = wc_get_page_id( 'checkout' );
		if ( $checkout_page_id <= 0 || ! has_block( 'woocommerce/checkout', $checkout_page_id ) ) {
			return;
		}

		$edit_url = current_user_can( 'edit_post', $checkout_page_id ) ? (string) get_edit_post_link( $checkout_page_id, 'raw' ) : '';
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'StoreStack Checkout for WooCommerce:', 'storestack-checkout-for-woocommerce' ); ?></strong>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: Classic WooCommerce checkout shortcode wrapped in code tags. */
						__( 'Your checkout page is currently using the WooCommerce Checkout block. For full compatibility with third-party extensions and payment gateways, we recommend switching to the classic %s shortcode.', 'storestack-checkout-for-woocommerce' ),
						'<code>[woocommerce_checkout]</code>'
					),
					array( 'code' => array() )
				);
				?>
				<?php if ( '' !== $edit_url ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit Checkout Page', 'storestack-checkout-for-woocommerce' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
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
		if ( ! $this->is_checkout_enabled() ) {
			return false;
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
	public static function is_current_order_payable(): bool {
		$order_id = absint( get_query_var( 'order-pay' ) );
		if ( ! $order_id ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce validates pay URLs with an order key.
		$order_key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		if ( '' === $order_key || ! hash_equals( $order->get_order_key(), $order_key ) ) {
			return false;
		}

		return isset( $_GET['pay_for_order'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			&& current_user_can( 'pay_for_order', $order_id )
			&& $order->needs_payment()
			&& ! $order->has_status( array( 'auto-draft', 'draft', 'checkout-draft' ) );
	}

	/**
	 * Remove placeholders from localized checkout fields.
	 *
	 * @param mixed $locales Country locale field definitions.
	 * @return mixed Updated country locale field definitions.
	 */
	public function remove_placeholders_from_locales( mixed $locales ): mixed {
		if ( ! is_array( $locales ) || ! $this->is_checkout_page() ) {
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
	 * @param mixed $fields Base checkout field definitions.
	 * @return mixed Updated checkout field definitions.
	 */
	public function remove_placeholders_from_base_locales( mixed $fields ): mixed {
		if ( ! is_array( $fields ) || ! $this->is_checkout_page() ) {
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
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form' );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_output_all_notices' );
		remove_action( 'woocommerce_before_checkout_form_cart_notices', 'woocommerce_output_all_notices' );

		// Keep notices intact on non-payable or errored order-pay states (e.g. failed login).
		if ( is_checkout_pay_page() && self::is_current_order_payable() ) {
			remove_action( 'before_woocommerce_pay', 'woocommerce_output_all_notices' );
		}
	}

	/**
	 * Disable the "(via ...)" suffix on shipping totals on the Pay for Order page.
	 *
	 * @param mixed $shipped_via The shipping method suffix.
	 * @return mixed An empty string on active Pay for Order pages, or the original value.
	 */
	public function disable_pay_page_shipping_via( mixed $shipped_via ): mixed {
		if ( ! is_checkout_pay_page() || ! $this->is_checkout_page() ) {
			return $shipped_via;
		}

		return '';
	}

	/**
	 * Select the custom checkout page template when checkout is active.
	 *
	 * @param mixed $template Original template path.
	 * @return mixed Selected template path.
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
		if ( ! $this->is_checkout_page() || WC()->template_path() !== $template_path ) {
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
			'<span id="%1$s_error" class="field-error" data-error-for="%1$s" aria-live="polite" hidden></span>',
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
	 * @param mixed $is_checked The current state of the checkbox.
	 * @return bool The updated state of the checkbox.
	 */
	public function terms_is_checked_default( mixed $is_checked ): bool {
		if ( $this->is_checkout_page() && ! wp_doing_ajax() ) {
			$settings = Settings::get_stored_settings();
			if ( isset( $settings['enable_terms_conditions'], $settings['terms_is_checked_default'] ) ) {
				return 'yes' === $settings['enable_terms_conditions'] && 'yes' === $settings['terms_is_checked_default'];
			}
		}
		return (bool) $is_checked;
	}

	/**
	 * Enqueue checkout assets and remove conflicting theme styles.
	 */
	public function checkout_enqueue_scripts(): void {
		if ( ! $this->is_checkout_page() ) {
			return;
		}

		// Remove conflicting theme styles and WooCommerce Checkout Block assets.
		Helpers::dequeue_conflicting_assets();

		// Enqueue our CSS styles.
		wp_enqueue_style( self::STYLE_HANDLE, SSCFW_PLUGIN_URL . 'assets/css/frontend.css', array(), SSCFW_PLUGIN_VERSION );

		// Enqueue core checkout JS (dialog, coupon AJAX, Enter-key guard, mobile total sync).
		wp_enqueue_script(
			'storestack-checkout-bundle',
			SSCFW_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery', 'wc-checkout' ),
			SSCFW_PLUGIN_VERSION,
			true
		);
		wp_localize_script(
			'storestack-checkout-bundle',
			'storeStackCheckout',
			array(
				'i18n' => array(
					'validation' => array(
						/* translators: %s: checkout field label. */
						'required' => __( '%s is required.', 'storestack-checkout-for-woocommerce' ),
						/* translators: %s: checkout field label. */
						'invalid'  => __( '%s is invalid.', 'storestack-checkout-for-woocommerce' ),
					),
					'coupon'     => array(
						'error' => __( 'An error occurred while applying the coupon. Please try again.', 'storestack-checkout-for-woocommerce' ),
					),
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
