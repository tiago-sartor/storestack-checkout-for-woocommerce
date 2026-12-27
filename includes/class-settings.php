<?php
/**
 * Settings page and options handler for StoreStack Checkout.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings.
 *
 * Registers the StoreStack Checkout settings page under the WooCommerce menu
 * and renders a modern tabbed layout for plugin configuration.
 */
class Settings {

	/**
	 * Menu slug for the settings page.
	 *
	 * @var string
	 */
	public const MENU_SLUG = 'storestack-checkout';

	/**
	 * Unified settings option key in wp_options.
	 *
	 * @var string
	 */
	public const SETTINGS_KEY = 'sscfw_settings';

	/**
	 * Per-request memoized settings array.
	 *
	 * @var array<string, string>|null
	 */
	private static ?array $cached_settings = null;

	/**
	 * Initialize settings hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_post_sscfw_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'wp_ajax_sscfw_enable_wc_feature', array( $this, 'handle_enable_wc_feature' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Invalidate static cache whenever the settings option changes.
		add_action( 'add_option_' . self::SETTINGS_KEY, array( self::class, 'clear_settings_cache' ), 10, 0 );
		add_action( 'update_option_' . self::SETTINGS_KEY, array( self::class, 'clear_settings_cache' ), 10, 0 );
		add_action( 'delete_option_' . self::SETTINGS_KEY, array( self::class, 'clear_settings_cache' ), 10, 0 );
	}

	/**
	 * Clear the per-request memoized settings cache.
	 */
	public static function clear_settings_cache(): void {
		self::$cached_settings = null;
	}

	/**
	 * Register the submenu page inside the WooCommerce admin menu.
	 */
	public function register_admin_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'StoreStack Checkout', 'storestack-checkout-for-woocommerce' ),
			__( 'StoreStack Checkout', 'storestack-checkout-for-woocommerce' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue assets required on the StoreStack Checkout settings page.
	 *
	 * @param string $hook Page hook suffix.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( ! is_admin() || wp_doing_ajax() || 'woocommerce_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}

		$style_deps  = array( 'wp-color-picker' );
		$script_deps = array( 'jquery', 'wp-color-picker' );

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style( 'storestack-checkout-for-woocommerce-admin', SSCFW_PLUGIN_URL . 'assets/css/admin.css', $style_deps, SSCFW_PLUGIN_VERSION );
		wp_enqueue_script( 'storestack-checkout-for-woocommerce-admin', SSCFW_PLUGIN_URL . 'assets/js/admin.js', $script_deps, SSCFW_PLUGIN_VERSION, true );
		wp_localize_script(
			'storestack-checkout-for-woocommerce-admin',
			'storeStackCheckoutAdmin',
			array(
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'enableWcFeatureNonce' => wp_create_nonce( 'sscfw_enable_wc_feature_action' ),
				'i18n'                 => array(
					'mediaTitle'   => __( 'Select or Upload Logo', 'storestack-checkout-for-woocommerce' ),
					'mediaButton'  => __( 'Use this logo', 'storestack-checkout-for-woocommerce' ),
					'resetConfirm' => __( 'Are you sure you want to reset all StoreStack Checkout settings to their defaults? Custom CSS will be preserved.', 'storestack-checkout-for-woocommerce' ),
					'saving'       => __( 'Saving...', 'storestack-checkout-for-woocommerce' ),
					'enabling'     => __( 'Enabling...', 'storestack-checkout-for-woocommerce' ),
					'enableError'  => __( 'Could not update WooCommerce settings. Please try again.', 'storestack-checkout-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Retrieve default settings array.
	 *
	 * @return array<string, string>
	 */
	public static function get_default_settings(): array {
		return array(
			// General.
			'checkout_enabled'          => 'yes',
			'thankyou_enabled'          => 'yes',
			'header_logo'               => '',
			'header_title'              => '',
			'checkout_badge_text'       => '',
			'footer_text'               => '',
			'enable_footer_text'        => 'yes',

			// Design & Colors.
			'primary_color'             => '#171717',
			'primary_hover_color'       => '#404040',
			'primary_text_color'        => '#ffffff',
			'accent_color'              => '#262626',
			'link_color'                => '#0084d1',
			'link_hover'                => '#005289',
			'header_bg_color'           => '#171717',
			'header_text_color'         => '#ffffff',
			'footer_text_color'         => '#737373',
			'button_radius'             => '6px',
			'input_radius'              => '6px',
			'custom_css'                => '',

			// Checkout Experience.
			'enable_express_checkout'   => 'yes',
			'enable_coupons'            => 'yes',
			'enable_order_notes'        => 'yes',
			'enable_privacy_policy'     => 'yes',
			'enable_terms_conditions'   => 'yes',
			'terms_is_checked_default'  => 'no',

			// Thank You Page.
			'thankyou_title'            => '',
			'thankyou_message'          => '',
			'enable_thankyou_message'   => 'no',
			'order_info_message'        => '',
			'enable_order_info_message' => 'yes',
		);
	}

	/**
	 * Retrieve all stored settings merged with defaults.
	 *
	 * @param bool $bypass_cache Whether to bypass the per-request static cache.
	 * @return array<string, string>
	 */
	public static function get_stored_settings( bool $bypass_cache = false ): array {
		if ( ! $bypass_cache && null !== self::$cached_settings ) {
			return self::$cached_settings;
		}

		$defaults        = self::get_default_settings();
		$stored_settings = get_option( self::SETTINGS_KEY, array() );

		if ( ! is_array( $stored_settings ) ) {
			$stored_settings = array();
		}

		$settings = array();
		foreach ( $defaults as $key => $default_value ) {
			if ( isset( $stored_settings[ $key ] ) && is_scalar( $stored_settings[ $key ] ) && '' !== trim( (string) $stored_settings[ $key ] ) ) {
				$settings[ $key ] = (string) $stored_settings[ $key ];
			} else {
				$settings[ $key ] = $default_value;
			}
		}

		/**
		 * Filter retrieved settings array.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $settings Merged settings array.
		 */
		$filtered_settings = apply_filters( 'storestack_checkout_settings', $settings );
		$settings          = is_array( $filtered_settings ) ? $filtered_settings : $settings;

		if ( ! $bypass_cache ) {
			self::$cached_settings = $settings;
		}

		return $settings;
	}

	/**
	 * Retrieve registered settings tabs definition.
	 *
	 * @return array<string, array{id: string, label: string, icon: string, description: string}>
	 */
	public function get_tabs(): array {
		$tabs = array(
			'general'    => array(
				'id'          => 'general',
				'label'       => __( 'General', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'general',
				'description' => __( 'Configure core checkout status, branding, and footer settings.', 'storestack-checkout-for-woocommerce' ),
			),
			'design'     => array(
				'id'          => 'design',
				'label'       => __( 'Design & Colors', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'design',
				'description' => __( 'Customize theme colors, header, footer, and corner radiuses.', 'storestack-checkout-for-woocommerce' ),
			),
			'checkout'   => array(
				'id'          => 'checkout',
				'label'       => __( 'Checkout Experience', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'checkout',
				'description' => __( 'Configure checkout options, express features, and customer fields.', 'storestack-checkout-for-woocommerce' ),
			),
			'thankyou'   => array(
				'id'          => 'thankyou',
				'label'       => __( 'Thank You Page', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'thankyou',
				'description' => __( 'Customize post-purchase confirmation and thank you page details.', 'storestack-checkout-for-woocommerce' ),
			),
			'custom_css' => array(
				'id'          => 'custom_css',
				'label'       => __( 'Custom CSS', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'code',
				'description' => __( 'Add custom CSS overrides automatically loaded on checkout pages.', 'storestack-checkout-for-woocommerce' ),
			),
			'advanced'   => array(
				'id'          => 'advanced',
				'label'       => __( 'Advanced', 'storestack-checkout-for-woocommerce' ),
				'icon'        => 'advanced',
				'description' => __( 'Diagnostic information, developer hooks, and maintenance tools.', 'storestack-checkout-for-woocommerce' ),
			),
		);

		/**
		 * Filter registered settings tabs for StoreStack Checkout.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, array{id: string, label: string, icon: string, description: string}> $tabs Associative array of tabs.
		 */
		$filtered_tabs = apply_filters( 'storestack_checkout_settings_tabs', $tabs );

		return is_array( $filtered_tabs ) ? $filtered_tabs : $tabs;
	}

	/**
	 * Handle settings form submission.
	 */
	public function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to modify these settings.', 'storestack-checkout-for-woocommerce' ) );
		}

		check_admin_referer( 'sscfw_save_settings_action', 'sscfw_settings_nonce' );

		$active_tab = isset( $_POST['active_tab'] ) && is_string( $_POST['active_tab'] )
			? sanitize_key( wp_unslash( $_POST['active_tab'] ) )
			: 'general';
		$tabs       = $this->get_tabs();
		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		// Handle Reset action if requested.
		if ( isset( $_POST['sscfw_reset_defaults'] ) ) {

			$this->reset_settings_to_defaults();

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => self::MENU_SLUG,
						'tab'    => $active_tab,
						'status' => 'reset',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		$defaults = self::get_default_settings();
		$existing = self::get_stored_settings();
		$raw      = isset( $_POST[ self::SETTINGS_KEY ] ) && is_array( $_POST[ self::SETTINGS_KEY ] ) ? wp_unslash( $_POST[ self::SETTINGS_KEY ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitization is handled below.

		$sanitized = array();

		// General fields.
		$sanitized['checkout_enabled']    = isset( $raw['checkout_enabled'] ) && 'yes' === $raw['checkout_enabled'] ? 'yes' : 'no';
		$sanitized['thankyou_enabled']    = isset( $raw['thankyou_enabled'] ) && 'yes' === $raw['thankyou_enabled'] ? 'yes' : 'no';
		$sanitized['header_logo']         = ( isset( $raw['header_logo'] ) && absint( $raw['header_logo'] ) > 0 ) ? (string) absint( $raw['header_logo'] ) : '';
		$sanitized['header_title']        = isset( $raw['header_title'] ) ? sanitize_text_field( (string) $raw['header_title'] ) : $existing['header_title'];
		$sanitized['checkout_badge_text'] = isset( $raw['checkout_badge_text'] ) ? sanitize_text_field( (string) $raw['checkout_badge_text'] ) : $existing['checkout_badge_text'];
		$sanitized['footer_text']         = isset( $raw['footer_text'] ) ? wp_kses_post( (string) $raw['footer_text'] ) : $existing['footer_text'];
		$sanitized['enable_footer_text']  = isset( $raw['enable_footer_text'] ) && 'yes' === $raw['enable_footer_text'] ? 'yes' : 'no';

		// Design color fields.
		$color_keys = array(
			'primary_color',
			'primary_hover_color',
			'primary_text_color',
			'accent_color',
			'link_color',
			'link_hover',
			'header_bg_color',
			'header_text_color',
			'footer_text_color',
		);
		foreach ( $color_keys as $ck ) {
			$candidate        = isset( $raw[ $ck ] ) ? (string) $raw[ $ck ] : (string) $existing[ $ck ];
			$sanitized[ $ck ] = Helpers::sanitize_color( $candidate, $defaults[ $ck ] );
		}

		// Radii.
		$dimension_keys = array( 'button_radius', 'input_radius' );
		foreach ( $dimension_keys as $dk ) {
			$candidate        = isset( $raw[ $dk ] ) ? (string) $raw[ $dk ] : (string) $existing[ $dk ];
			$sanitized[ $dk ] = Helpers::sanitize_dimension( $candidate, $defaults[ $dk ] );
		}

		// Custom CSS (only for users with 'edit_css' capability).
		if ( isset( $raw['custom_css'] ) && current_user_can( 'edit_css' ) ) {
			$sanitized['custom_css'] = Helpers::sanitize_custom_css( (string) $raw['custom_css'] );
		} else {
			$sanitized['custom_css'] = $existing['custom_css'];
		}

		// Checkout experience fields.
		$sanitized['enable_express_checkout']  = isset( $raw['enable_express_checkout'] ) && 'yes' === $raw['enable_express_checkout'] ? 'yes' : 'no';
		$sanitized['enable_coupons']           = isset( $raw['enable_coupons'] ) && 'yes' === $raw['enable_coupons'] ? 'yes' : 'no';
		$sanitized['enable_order_notes']       = isset( $raw['enable_order_notes'] ) && 'yes' === $raw['enable_order_notes'] ? 'yes' : 'no';
		$sanitized['enable_privacy_policy']    = isset( $raw['enable_privacy_policy'] ) && 'yes' === $raw['enable_privacy_policy'] ? 'yes' : 'no';
		$sanitized['enable_terms_conditions']  = isset( $raw['enable_terms_conditions'] ) && 'yes' === $raw['enable_terms_conditions'] ? 'yes' : 'no';
		$sanitized['terms_is_checked_default'] = isset( $raw['terms_is_checked_default'] ) && 'yes' === $raw['terms_is_checked_default'] ? 'yes' : 'no';

		// Thank You page fields.
		$sanitized['thankyou_title']            = isset( $raw['thankyou_title'] ) ? sanitize_text_field( (string) $raw['thankyou_title'] ) : $existing['thankyou_title'];
		$sanitized['thankyou_message']          = isset( $raw['thankyou_message'] ) ? wp_kses_post( (string) $raw['thankyou_message'] ) : $existing['thankyou_message'];
		$sanitized['enable_thankyou_message']   = isset( $raw['enable_thankyou_message'] ) && 'yes' === $raw['enable_thankyou_message'] ? 'yes' : 'no';
		$sanitized['order_info_message']        = isset( $raw['order_info_message'] ) ? wp_kses_post( (string) $raw['order_info_message'] ) : $existing['order_info_message'];
		$sanitized['enable_order_info_message'] = isset( $raw['enable_order_info_message'] ) && 'yes' === $raw['enable_order_info_message'] ? 'yes' : 'no';

		// Merge with existing for any keys.
		$final = array_merge( $existing, $sanitized );

		/**
		 * Filter settings prior to saving.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $final Final sanitized settings array.
		 * @param array<string, mixed>  $raw   Raw submitted POST values.
		 */
		$filtered_final = apply_filters( 'storestack_checkout_pre_save_settings', $final, $raw );
		if ( is_array( $filtered_final ) ) {
			$final = $filtered_final;
		}

		update_option( self::SETTINGS_KEY, $final );
		self::clear_settings_cache();

		/**
		 * Fires after settings have been updated.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $final Saved settings array.
		 */
		do_action( 'storestack_checkout_after_save_settings', $final );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::MENU_SLUG,
					'tab'    => $active_tab,
					'status' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle AJAX request to enable a required WooCommerce feature setting.
	 */
	public function handle_enable_wc_feature(): void {
		check_ajax_referer( 'sscfw_enable_wc_feature_action', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to modify these settings.', 'storestack-checkout-for-woocommerce' ),
				),
				403
			);
		}

		$feature = isset( $_POST['feature'] ) && is_string( $_POST['feature'] )
			? sanitize_key( wp_unslash( $_POST['feature'] ) )
			: '';

		$feature_map = array(
			'coupons'     => array(
				'option'  => 'woocommerce_enable_coupons',
				'message' => __( 'Coupons have been enabled in WooCommerce settings.', 'storestack-checkout-for-woocommerce' ),
			),
			'order_notes' => array(
				'option'  => 'woocommerce_enable_order_comments',
				'message' => __( 'Order notes have been enabled in WooCommerce settings.', 'storestack-checkout-for-woocommerce' ),
			),
		);

		if ( ! isset( $feature_map[ $feature ] ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid WooCommerce setting requested.', 'storestack-checkout-for-woocommerce' ),
				),
				400
			);
		}

		$option_name = $feature_map[ $feature ]['option'];
		update_option( $option_name, 'yes' );

		if ( 'yes' !== get_option( $option_name ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not update WooCommerce settings. Please try again.', 'storestack-checkout-for-woocommerce' ),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' => $feature_map[ $feature ]['message'],
			)
		);
	}

	/**
	 * Reset settings to defaults while preserving specified keys (e.g. custom CSS or text inputs).
	 */
	private function reset_settings_to_defaults(): void {
		$existing = get_option( self::SETTINGS_KEY, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		$defaults = self::get_default_settings();

		/**
		 * Filter the list of setting keys preserved when resetting settings.
		 *
		 * By default, only 'custom_css' is preserved. You can add more keys (such as
		 * 'footer_text', 'header_title', 'header_logo', etc.) to keep them intact during a reset.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string> $preserved_keys Setting keys to keep during a reset.
		 * @param array<string, mixed> $existing Current stored settings.
		 */
		$preserved_keys = apply_filters(
			'storestack_checkout_reset_preserved_keys',
			array(
				'custom_css',
			),
			$existing
		);

		if ( is_array( $preserved_keys ) ) {
			foreach ( $preserved_keys as $key ) {
				if ( is_string( $key ) && isset( $existing[ $key ] ) && is_scalar( $existing[ $key ] ) ) {
					$defaults[ $key ] = (string) $existing[ $key ];
				}
			}
		}

		update_option( self::SETTINGS_KEY, $defaults );
		self::clear_settings_cache();
	}

	/**
	 * Render the main settings page.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings   = self::get_stored_settings();
		$tabs       = $this->get_tabs();
		$active_tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		$status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url();
		?>
		<div class="wrap sscfw-settings-wrap">
			<!-- Header Banner -->
			<header class="sscfw-header">
				<div class="sscfw-header-left">
					<div class="sscfw-logo-mark" aria-hidden="true">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
						</svg>
					</div>
					<div>
						<div class="sscfw-header-title-row">
							<h1 class="sscfw-header-title"><?php esc_html_e( 'StoreStack Checkout', 'storestack-checkout-for-woocommerce' ); ?></h1>
							<span class="sscfw-version-badge"><?php echo esc_html( 'v' . SSCFW_PLUGIN_VERSION ); ?></span>
						</div>
						<p class="sscfw-header-desc"><?php esc_html_e( 'Modern, streamlined checkout and order confirmation experience for WooCommerce.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
				</div>

				<div class="sscfw-header-actions">
					<a href="<?php echo esc_url( $checkout_url ); ?>" target="_blank" rel="noopener noreferrer" class="sscfw-btn sscfw-btn-secondary">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
						</svg>
						<span><?php esc_html_e( 'Preview Checkout', 'storestack-checkout-for-woocommerce' ); ?></span>
					</a>
					<button type="submit" form="sscfw-settings-form" class="sscfw-btn sscfw-btn-primary">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
						</svg>
						<span><?php esc_html_e( 'Save Changes', 'storestack-checkout-for-woocommerce' ); ?></span>
					</button>
				</div>
			</header>

			<!-- Alerts / Status Notices -->
			<?php if ( 'saved' === $status ) : ?>
				<div class="sscfw-notice sscfw-notice-success" role="alert">
					<div class="sscfw-notice-icon">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
						</svg>
					</div>
					<div class="sscfw-notice-content">
						<strong><?php esc_html_e( 'Success!', 'storestack-checkout-for-woocommerce' ); ?></strong>
						<span><?php esc_html_e( 'Settings have been saved successfully.', 'storestack-checkout-for-woocommerce' ); ?></span>
					</div>
					<button type="button" class="sscfw-notice-dismiss" aria-label="<?php esc_attr_e( 'Dismiss notice', 'storestack-checkout-for-woocommerce' ); ?>">&times;</button>
				</div>
			<?php elseif ( 'reset' === $status ) : ?>
				<div class="sscfw-notice sscfw-notice-info" role="alert">
					<div class="sscfw-notice-icon">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
						</svg>
					</div>
					<div class="sscfw-notice-content">
						<strong><?php esc_html_e( 'Defaults Restored', 'storestack-checkout-for-woocommerce' ); ?></strong>
						<span><?php esc_html_e( 'All settings have been reset to their default values.', 'storestack-checkout-for-woocommerce' ); ?></span>
					</div>
					<button type="button" class="sscfw-notice-dismiss" aria-label="<?php esc_attr_e( 'Dismiss notice', 'storestack-checkout-for-woocommerce' ); ?>">&times;</button>
				</div>
			<?php endif; ?>

			<!-- Modern Tab Navigation -->
			<nav class="sscfw-nav-tabs" aria-label="<?php esc_attr_e( 'Settings tabs', 'storestack-checkout-for-woocommerce' ); ?>">
				<?php foreach ( $tabs as $tab_id => $tab ) : ?>
					<?php
					$is_active = ( $tab_id === $active_tab );
					$tab_url   = add_query_arg(
						array(
							'page' => self::MENU_SLUG,
							'tab'  => $tab_id,
						),
						admin_url( 'admin.php' )
					);
					?>
					<a href="<?php echo esc_url( $tab_url ); ?>"
						class="sscfw-tab-link <?php echo $is_active ? 'active' : ''; ?>"
						data-tab="<?php echo esc_attr( $tab_id ); ?>">
						<span class="sscfw-tab-icon"><?php $this->render_tab_icon( $tab['icon'] ); ?></span>
						<span class="sscfw-tab-label"><?php echo esc_html( $tab['label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<!-- Settings Form -->
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" id="sscfw-settings-form">
				<?php wp_nonce_field( 'sscfw_save_settings_action', 'sscfw_settings_nonce' ); ?>
				<input type="hidden" name="action" value="sscfw_save_settings">
				<input type="hidden" name="active_tab" id="sscfw-active-tab" value="<?php echo esc_attr( $active_tab ); ?>">

				<div class="sscfw-tab-panels">
					<!-- General Tab -->
					<div class="sscfw-tab-panel <?php echo 'general' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-general">
						<?php $this->render_tab_general( $settings ); ?>
					</div>

					<!-- Design Tab -->
					<div class="sscfw-tab-panel <?php echo 'design' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-design">
						<?php $this->render_tab_design( $settings ); ?>
					</div>

					<!-- Checkout Experience Tab -->
					<div class="sscfw-tab-panel <?php echo 'checkout' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-checkout">
						<?php $this->render_tab_checkout( $settings ); ?>
					</div>

					<!-- Thank You Page Tab -->
					<div class="sscfw-tab-panel <?php echo 'thankyou' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-thankyou">
						<?php $this->render_tab_thankyou( $settings ); ?>
					</div>

					<!-- Custom CSS Tab -->
					<div class="sscfw-tab-panel <?php echo 'custom_css' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-custom_css">
						<?php $this->render_tab_custom_css( $settings ); ?>
					</div>

					<!-- Advanced Tab -->
					<div class="sscfw-tab-panel <?php echo 'advanced' === $active_tab ? 'active' : ''; ?>" id="sscfw-tab-advanced">
						<?php $this->render_tab_advanced( $settings ); ?>
					</div>

					<?php
					/**
					 * Action for custom tab panels.
					 *
					 * @since 1.0.0
					 *
					 * @param string                $active_tab Current active tab identifier.
					 * @param array<string, string> $settings   Merged settings array.
					 */
					do_action( 'storestack_checkout_settings_tab_content', $active_tab, $settings );
					?>
				</div>

				<!-- Sticky Footer Action Bar -->
				<div class="sscfw-footer-bar">
					<div class="sscfw-footer-bar-left">
						<span class="sscfw-footer-hint"><?php esc_html_e( 'Remember to save changes after editing any tab.', 'storestack-checkout-for-woocommerce' ); ?></span>
					</div>
					<div class="sscfw-footer-bar-right">
						<button type="submit" class="sscfw-btn sscfw-btn-primary sscfw-btn-lg">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
							</svg>
							<span><?php esc_html_e( 'Save Changes', 'storestack-checkout-for-woocommerce' ); ?></span>
						</button>
						<button type="submit" name="sscfw_reset_defaults" value="1" class="sscfw-btn sscfw-btn-outline-danger" id="sscfw-reset-btn">
							<?php esc_html_e( 'Reset to Defaults', 'storestack-checkout-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Render General tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_general( array $settings ): void {
		?>
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Main Settings', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Manage general activation status, header elements, and basic checkout behavior.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<!-- Enable Checkout -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_checkout_enabled" class="sscfw-label"><?php esc_html_e( 'Enable Checkout Experience', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Activate the StoreStack template layout for the WooCommerce checkout.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_checkout_enabled" name="sscfw_settings[checkout_enabled]" value="yes" <?php checked( $settings['checkout_enabled'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Enable Thank You Page -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_thankyou_enabled" class="sscfw-label"><?php esc_html_e( 'Enable Thank You Page', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Activate the StoreStack template layout for the WooCommerce thank you page.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_thankyou_enabled" name="sscfw_settings[thankyou_enabled]" value="yes" <?php checked( $settings['thankyou_enabled'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Header Logo -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_header_logo" class="sscfw-label"><?php esc_html_e( 'Header Logo', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Upload a custom logo for the checkout header. If no logo is set, the store title will be displayed.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<?php
						$logo_id  = ! empty( $settings['header_logo'] ) ? absint( $settings['header_logo'] ) : 0;
						$logo_url = 0 < $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
						?>
						<div class="sscfw-media-upload-wrap">
							<!-- Upload Button (shown only when no logo id is stored) -->
							<button type="button" class="sscfw-btn sscfw-btn-secondary sscfw-upload-media-btn" data-target="sscfw_header_logo" <?php echo $logo_url ? 'style="display:none;"' : ''; ?>>
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
									<polyline points="17 8 12 3 7 8"></polyline>
									<line x1="12" y1="3" x2="12" y2="15"></line>
								</svg>
								<span><?php esc_html_e( 'Upload Logo', 'storestack-checkout-for-woocommerce' ); ?></span>
							</button>

							<!-- Logo Preview with Absolute Positioned Edit & Remove Icons -->
							<div class="sscfw-logo-preview-card" <?php echo $logo_url ? '' : 'style="display:none;"'; ?>>
								<div class="sscfw-logo-preview-img-wrap">
									<img class="sscfw-logo-preview-img" data-target="sscfw_header_logo" src="<?php echo esc_url( (string) $logo_url ); ?>" alt="<?php esc_attr_e( 'Header Logo Preview', 'storestack-checkout-for-woocommerce' ); ?>" />
								</div>                                
								<div class="sscfw-logo-action-overlay">
									<button type="button" class="sscfw-media-action-btn sscfw-media-edit-btn" data-target="sscfw_header_logo" title="<?php esc_attr_e( 'Change Logo', 'storestack-checkout-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Change Logo', 'storestack-checkout-for-woocommerce' ); ?>">
										<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
											<path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path>
										</svg>
									</button>
									<button type="button" class="sscfw-media-action-btn sscfw-media-remove-btn" data-target="sscfw_header_logo" title="<?php esc_attr_e( 'Remove Logo', 'storestack-checkout-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Remove Logo', 'storestack-checkout-for-woocommerce' ); ?>">
										<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
											<line x1="18" y1="6" x2="6" y2="18"></line>
											<line x1="6" y1="6" x2="18" y2="18"></line>
										</svg>
									</button>
								</div>
							</div>

							<input type="hidden" id="sscfw_header_logo" name="sscfw_settings[header_logo]" value="<?php echo $logo_url ? esc_attr( (string) $logo_id ) : ''; ?>">
						</div>
					</div>
				</div>

				<!-- Header Title -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_header_title" class="sscfw-label"><?php esc_html_e( 'Header Title', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Optional override for the store title shown in the checkout header if no custom logo is uploaded.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<input type="text" id="sscfw_header_title" name="sscfw_settings[header_title]" value="<?php echo esc_attr( $settings['header_title'] ); ?>" class="sscfw-input-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					</div>
				</div>

				<!-- Header Security Badge Text -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_checkout_badge_text" class="sscfw-label"><?php esc_html_e( 'Security Badge Text', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Text displayed next to the shield icon in the top header.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<input type="text" id="sscfw_checkout_badge_text" name="sscfw_settings[checkout_badge_text]" value="<?php echo esc_attr( $settings['checkout_badge_text'] ); ?>" class="sscfw-input-text" placeholder="<?php esc_attr_e( 'Secure Checkout', 'storestack-checkout-for-woocommerce' ); ?>">
					</div>
				</div>				
			</div>
		</div>

		<!-- Footer Settings Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Checkout Footer Text', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Customize the copyright text or legal disclaimer appearing at the bottom of the checkout page.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_footer_text" class="sscfw-label"><?php esc_html_e( 'Custom Footer Content', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Display custom text or copyright disclaimer at the bottom of the checkout form.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input type="checkbox" id="sscfw_enable_footer_text" name="sscfw_settings[enable_footer_text]" value="yes" class="sscfw-toggle-switch" data-target="#sscfw_footer_text" <?php checked( $settings['enable_footer_text'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<div class="sscfw-toggle-field-body sscfw-toggleable-field" <?php echo 'yes' === $settings['enable_footer_text'] ? '' : 'style="display: none;"'; ?>>
						<textarea id="sscfw_footer_text" name="sscfw_settings[footer_text]" rows="3" class="sscfw-textarea" placeholder="<?php echo esc_attr( sprintf( '&copy; %s %s. %s', gmdate( 'Y' ), get_bloginfo( 'name' ), __( 'All rights reserved.', 'storestack-checkout-for-woocommerce' ) ) ); ?>"><?php echo esc_textarea( $settings['footer_text'] ); ?></textarea>
						<p class="sscfw-desc"><?php esc_html_e( 'Leave empty to display the default copyright notice. Basic HTML tags such as <a>, <span>, <p>, <strong>, <em> are permitted.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Design tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_design( array $settings ): void {
		$defaults = self::get_default_settings();
		?>
		<!-- Primary Colors Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Brand & Accent Colors', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Control buttons, links, highlights, and primary brand accents across the checkout interface.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-color-grid">
					<!-- Primary Color -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['primary_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_primary_color" class="sscfw-color-label"><?php esc_html_e( 'Primary Color', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Buttons & main accents', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_primary_color" name="sscfw_settings[primary_color]" value="<?php echo esc_attr( $settings['primary_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['primary_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Primary Hover Color -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['primary_hover_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_primary_hover_color" class="sscfw-color-label"><?php esc_html_e( 'Primary Hover', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Button hover state', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_primary_hover_color" name="sscfw_settings[primary_hover_color]" value="<?php echo esc_attr( $settings['primary_hover_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['primary_hover_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Primary Text Color -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['primary_text_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_primary_text_color" class="sscfw-color-label"><?php esc_html_e( 'Primary Text Color', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Button text color', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_primary_text_color" name="sscfw_settings[primary_text_color]" value="<?php echo esc_attr( $settings['primary_text_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['primary_text_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Accent Color -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['accent_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_accent_color" class="sscfw-color-label"><?php esc_html_e( 'Accent Color', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Secondary highlights & badges', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_accent_color" name="sscfw_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['accent_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Link Color -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['link_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_link_color" class="sscfw-color-label"><?php esc_html_e( 'Link Color', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Text hyperlinks', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_link_color" name="sscfw_settings[link_color]" value="<?php echo esc_attr( $settings['link_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['link_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Link Hover -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['link_hover'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_link_hover" class="sscfw-color-label"><?php esc_html_e( 'Link Hover', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Text hyperlinks hover state', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_link_hover" name="sscfw_settings[link_hover]" value="<?php echo esc_attr( $settings['link_hover'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['link_hover'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Header & Footer Colors Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Header & Footer Styles', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Customize the top checkout header banner and bottom footer colors.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-color-grid">
					<!-- Header BG -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['header_bg_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_header_bg_color" class="sscfw-color-label"><?php esc_html_e( 'Header Background', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Top bar background', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_header_bg_color" name="sscfw_settings[header_bg_color]" value="<?php echo esc_attr( $settings['header_bg_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['header_bg_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Header Text -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['header_text_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_header_text_color" class="sscfw-color-label"><?php esc_html_e( 'Header Text / Icons', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Header links and icon tint', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_header_text_color" name="sscfw_settings[header_text_color]" value="<?php echo esc_attr( $settings['header_text_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['header_text_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>

					<!-- Footer Text -->
					<div class="sscfw-color-card">
						<div class="sscfw-color-preview-chip" style="background-color: <?php echo esc_attr( $settings['footer_text_color'] ); ?>;"></div>
						<div class="sscfw-color-card-info">
							<label for="sscfw_footer_text_color" class="sscfw-color-label"><?php esc_html_e( 'Footer Text', 'storestack-checkout-for-woocommerce' ); ?></label>
							<span class="sscfw-color-desc"><?php esc_html_e( 'Footer text color', 'storestack-checkout-for-woocommerce' ); ?></span>
							<input type="text" id="sscfw_footer_text_color" name="sscfw_settings[footer_text_color]" value="<?php echo esc_attr( $settings['footer_text_color'] ); ?>" data-default-color="<?php echo esc_attr( $defaults['footer_text_color'] ); ?>" class="sscfw-color-picker">
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Corner Radiuses Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Border Radius & Geometry', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Adjust corner curvature for inputs and buttons (e.g. 0px, 4px, 6px, 8px, 12px, 9999px).', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<!-- Button Radius -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_button_radius" class="sscfw-label"><?php esc_html_e( 'Button Border Radius', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Corner radius applied to primary submit and coupon buttons.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col sscfw-field-control-inline">
						<input type="text" id="sscfw_button_radius" name="sscfw_settings[button_radius]" value="<?php echo esc_attr( $settings['button_radius'] ); ?>" class="sscfw-input-text sscfw-input-sm" placeholder="6px">
						<div class="sscfw-radius-preview" style="border-radius: <?php echo esc_attr( $settings['button_radius'] ); ?>;">
							<span><?php esc_html_e( 'Button Preview', 'storestack-checkout-for-woocommerce' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Input Radius -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_input_radius" class="sscfw-label"><?php esc_html_e( 'Input Field Border Radius', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Corner radius applied to text fields, dropdowns, and textareas.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col sscfw-field-control-inline">
						<input type="text" id="sscfw_input_radius" name="sscfw_settings[input_radius]" value="<?php echo esc_attr( $settings['input_radius'] ); ?>" class="sscfw-input-text sscfw-input-sm" placeholder="6px">
						<div class="sscfw-input-preview" style="border-radius: <?php echo esc_attr( $settings['input_radius'] ); ?>;">
							<span><?php esc_html_e( 'Input Field', 'storestack-checkout-for-woocommerce' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Checkout Experience tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_checkout( array $settings ): void {
		$wc_coupons_option_enabled     = 'yes' === get_option( 'woocommerce_enable_coupons', 'no' );
		$wc_coupons_enabled            = function_exists( 'wc_coupons_enabled' ) ? wc_coupons_enabled() : $wc_coupons_option_enabled;
		$wc_order_notes_option_enabled = 'yes' === get_option( 'woocommerce_enable_order_comments', 'yes' );
		$wc_order_notes_enabled        = (bool) apply_filters( 'woocommerce_enable_order_notes_field', $wc_order_notes_option_enabled ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce hook.
		$wc_terms_enabled              = function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) && wc_terms_and_conditions_checkbox_enabled();
		?>
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Checkout Experience Options', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Fine-tune checkout sections, fields, and customer purchasing flow.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<!-- Express Checkout -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_express_checkout" class="sscfw-label"><?php esc_html_e( 'Enable Express Checkout', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Display express wallet buttons (such as Apple Pay, Google Pay, Link, and PayPal) above the contact form when enabled in your payment gateways.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_express_checkout" name="sscfw_settings[enable_express_checkout]" value="yes" <?php checked( $settings['enable_express_checkout'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Coupons Section -->
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_coupons" class="sscfw-label"><?php esc_html_e( 'Enable Coupons', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Allow customers to apply discount promo codes inside the order summary sidebar.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input
									type="checkbox"
									id="sscfw_enable_coupons"
									name="sscfw_settings[enable_coupons]"
									value="yes"
									<?php echo ! $wc_coupons_enabled ? 'class="sscfw-toggle-switch" data-target="#sscfw_wc_coupons_warning"' : ''; ?>
									<?php checked( $settings['enable_coupons'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<?php if ( ! $wc_coupons_enabled ) : ?>
						<div
							id="sscfw_wc_coupons_warning"
							class="sscfw-inline-warning sscfw-toggleable-field"
							role="alert"
							<?php echo 'yes' === $settings['enable_coupons'] ? '' : 'style="display: none;"'; ?>>
							<div class="sscfw-inline-warning-icon" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
									<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
								</svg>
							</div>
							<div class="sscfw-inline-warning-body">
								<p class="sscfw-inline-warning-text">
									<?php if ( ! $wc_coupons_option_enabled ) : ?>
										<?php esc_html_e( 'Coupons are currently disabled in WooCommerce settings, so the coupon field will not appear at checkout. Click the button to enable coupons in WooCommerce.', 'storestack-checkout-for-woocommerce' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'Coupons are currently disabled by a filter (woocommerce_coupons_enabled), so the coupon field will not appear at checkout.', 'storestack-checkout-for-woocommerce' ); ?>
									<?php endif; ?>
								</p>
								<p class="sscfw-inline-warning-error" style="display: none;"></p>
							</div>
							<?php if ( ! $wc_coupons_option_enabled ) : ?>
								<div class="sscfw-inline-warning-actions">
									<button
										type="button"
										class="sscfw-btn sscfw-btn-warning sscfw-enable-wc-feature-btn"
										data-feature="coupons">
										<span><?php esc_html_e( 'Enable in WooCommerce', 'storestack-checkout-for-woocommerce' ); ?></span>
									</button>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<!-- Order Notes -->
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_order_notes" class="sscfw-label"><?php esc_html_e( 'Enable Order Notes', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Allow buyers to add optional delivery instructions or special order notes.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input
									type="checkbox"
									id="sscfw_enable_order_notes"
									name="sscfw_settings[enable_order_notes]"
									value="yes"
									<?php echo ! $wc_order_notes_enabled ? 'class="sscfw-toggle-switch" data-target="#sscfw_wc_order_notes_warning"' : ''; ?>
									<?php checked( $settings['enable_order_notes'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<?php if ( ! $wc_order_notes_enabled ) : ?>
						<div
							id="sscfw_wc_order_notes_warning"
							class="sscfw-inline-warning sscfw-toggleable-field"
							role="alert"
							<?php echo 'yes' === $settings['enable_order_notes'] ? '' : 'style="display: none;"'; ?>>
							<div class="sscfw-inline-warning-icon" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
									<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
								</svg>
							</div>
							<div class="sscfw-inline-warning-body">
								<p class="sscfw-inline-warning-text">
									<?php if ( ! $wc_order_notes_option_enabled ) : ?>
										<?php esc_html_e( 'Order notes are currently disabled in WooCommerce settings, so the order notes field will not appear at checkout. Click the button to enable order notes in WooCommerce.', 'storestack-checkout-for-woocommerce' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'Order notes are currently disabled by a filter (woocommerce_enable_order_notes_field), so the order notes field will not appear at checkout.', 'storestack-checkout-for-woocommerce' ); ?>
									<?php endif; ?>
								</p>
								<p class="sscfw-inline-warning-error" style="display: none;"></p>
							</div>
							<?php if ( ! $wc_order_notes_option_enabled ) : ?>
								<div class="sscfw-inline-warning-actions">
									<button
										type="button"
										class="sscfw-btn sscfw-btn-warning sscfw-enable-wc-feature-btn"
										data-feature="order_notes">
										<span><?php esc_html_e( 'Enable in WooCommerce', 'storestack-checkout-for-woocommerce' ); ?></span>
									</button>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<!-- Privacy Policy Message -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_privacy_policy" class="sscfw-label"><?php esc_html_e( 'Show Privacy Policy Message', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc">
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %1$s: URL to the WooCommerce Accounts & Privacy settings page. */
									__( 'Display the privacy policy disclaimer to the customers. You can edit it in WooCommerce → Settings → Accounts & Privacy (or <a href="%1$s">click here</a>).', 'storestack-checkout-for-woocommerce' ),
									esc_url( admin_url( 'admin.php?page=wc-settings&tab=account' ) )
								)
							);
							?>
						</p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_privacy_policy" name="sscfw_settings[enable_privacy_policy]" value="yes" <?php checked( $settings['enable_privacy_policy'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Terms and Conditions Checkbox -->
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_terms_conditions" class="sscfw-label"><?php esc_html_e( 'Show Terms and Conditions Checkbox', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Customers will be required to accept the terms and conditions before completing their purchase.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input type="checkbox" id="sscfw_enable_terms_conditions" name="sscfw_settings[enable_terms_conditions]" value="yes" class="sscfw-toggle-switch" data-target="#sscfw_terms_is_checked_default, #sscfw_wc_terms_warning" <?php checked( $settings['enable_terms_conditions'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<?php if ( ! $wc_terms_enabled ) : ?>
						<div
							id="sscfw_wc_terms_warning"
							class="sscfw-inline-warning sscfw-toggleable-field"
							role="alert"
							<?php echo 'yes' === $settings['enable_terms_conditions'] ? '' : 'style="display: none;"'; ?>>
							<div class="sscfw-inline-warning-icon" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
									<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
								</svg>
							</div>
							<div class="sscfw-inline-warning-body">
								<p class="sscfw-inline-warning-text">
									<?php esc_html_e( 'No Terms and Conditions page is assigned in WooCommerce settings, so the terms checkbox will not appear at checkout. Assign a page in WooCommerce → Settings → Advanced.', 'storestack-checkout-for-woocommerce' ); ?>
								</p>
							</div>
							<div class="sscfw-inline-warning-actions">
								<a
									href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=advanced' ) ); ?>"
									class="sscfw-btn sscfw-btn-warning">
									<span><?php esc_html_e( 'Configure in WooCommerce', 'storestack-checkout-for-woocommerce' ); ?></span>
								</a>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<!-- Check Terms and Conditions by Default -->
				<div class="sscfw-field-row sscfw-field-row-indented sscfw-toggleable-field" <?php echo 'yes' === $settings['enable_terms_conditions'] ? '' : 'style="display: none;"'; ?>>
					<div class="sscfw-field-label-col">
						<label for="sscfw_terms_is_checked_default" class="sscfw-label"><?php esc_html_e( 'Check Terms and Conditions by Default', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php echo wp_kses_post( __( 'The terms and conditions checkbox will be pre-checked when the customer reaches the checkout page.', 'storestack-checkout-for-woocommerce' ) ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_terms_is_checked_default" name="sscfw_settings[terms_is_checked_default]" value="yes" <?php checked( $settings['terms_is_checked_default'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Thank You Page tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_thankyou( array $settings ): void {
		?>
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Order Received / Thank You Page', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Manage customer messaging and sections displayed immediately following a successful purchase.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<!-- Heading -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_thankyou_title" class="sscfw-label"><?php esc_html_e( 'Page Heading', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Main greeting shown to the buyer at the top of the confirmation screen.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">

						<span class="sscfw-field-hint">
							<span class="sscfw-hint-icon" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'Available placeholders', 'storestack-checkout-for-woocommerce' ); ?>">
								<svg stroke-width="1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
									<path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
								</svg>
							</span>
							<span role="tooltip" class="sscfw-tooltip">
								<span class="sscfw-tooltip-title"><?php esc_html_e( 'Available placeholders:', 'storestack-checkout-for-woocommerce' ); ?></span>
								<code>{billing_first_name}</code> <code>{billing_last_name}</code> <code>{billing_email}</code> <code>{shipping_first_name}</code> <code>{shipping_last_name}</code>
							</span>
						</span>

						<input type="text" id="sscfw_thankyou_title" name="sscfw_settings[thankyou_title]" value="<?php echo esc_attr( $settings['thankyou_title'] ); ?>" class="sscfw-input-text" placeholder="<?php esc_attr_e( 'Thank you, {billing_first_name}!', 'storestack-checkout-for-woocommerce' ); ?>">
					</div>
				</div>

				<!-- Instructions / Subtitle -->
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_thankyou_message" class="sscfw-label"><?php esc_html_e( 'Customer Instructions / Message', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Subheading guidance explaining order confirmation emails, fulfillment steps, or next actions.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input type="checkbox" id="sscfw_enable_thankyou_message" name="sscfw_settings[enable_thankyou_message]" value="yes" class="sscfw-toggle-switch" data-target="#sscfw_thankyou_message" <?php checked( $settings['enable_thankyou_message'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<div class="sscfw-toggle-field-body sscfw-toggleable-field" <?php echo 'yes' === $settings['enable_thankyou_message'] ? '' : 'style="display: none;"'; ?>>
						<textarea id="sscfw_thankyou_message" name="sscfw_settings[thankyou_message]" rows="3" class="sscfw-textarea" placeholder="<?php esc_attr_e( 'Your order has been received and is being processed.', 'storestack-checkout-for-woocommerce' ); ?>"><?php echo esc_textarea( $settings['thankyou_message'] ); ?></textarea>
						<p class="sscfw-desc"><?php esc_html_e( 'Basic HTML tags such as <a>, <span>, <p>, <strong>, <em> are permitted.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
				</div>

				<!-- Order Info Notice -->
				<div class="sscfw-toggle-field">
					<div class="sscfw-toggle-field-header">
						<div class="sscfw-field-label-col">
							<label for="sscfw_enable_order_info_message" class="sscfw-label"><?php esc_html_e( 'Order Info Notice', 'storestack-checkout-for-woocommerce' ); ?></label>
							<p class="sscfw-desc"><?php esc_html_e( 'Instructions or message to display to customers regarding their order information.', 'storestack-checkout-for-woocommerce' ); ?></p>
						</div>
						<div class="sscfw-field-control-col">
							<label class="sscfw-switch">
								<input type="checkbox" id="sscfw_enable_order_info_message" name="sscfw_settings[enable_order_info_message]" value="yes" class="sscfw-toggle-switch" data-target="#sscfw_order_info_message" <?php checked( $settings['enable_order_info_message'], 'yes' ); ?>>
								<span class="sscfw-slider"></span>
							</label>
						</div>
					</div>
					<div class="sscfw-toggle-field-body sscfw-toggleable-field" <?php echo 'yes' === $settings['enable_order_info_message'] ? '' : 'style="display: none;"'; ?>>
						<textarea id="sscfw_order_info_message" name="sscfw_settings[order_info_message]" rows="3" class="sscfw-textarea" placeholder="<?php esc_html_e( 'Review the information below carefully. If you need to correct any details, please contact us as soon as possible.', 'storestack-checkout-for-woocommerce' ); ?>"><?php echo esc_textarea( $settings['order_info_message'] ); ?></textarea>
						<p class="sscfw-desc"><?php esc_html_e( 'Basic HTML tags such as <a>, <span>, <p>, <strong>, <em> are permitted.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get grouped CSS selectors and contextual hints for the Custom CSS quick reference.
	 *
	 * @return array<int, array{
	 *     title: string,
	 *     selectors: array<int, array{
	 *         selector: string,
	 *         description: string,
	 *         related?: array<int, string>
	 *     }>
	 * }>
	 */
	private function get_css_selector_reference(): array {
		return array(
			array(
				'title'     => __( 'Layout, Header & Footer', 'storestack-checkout-for-woocommerce' ),
				'selectors' => array(
					array(
						'selector'    => '.storestack-checkout-header',
						'description' => __( 'Top header bar rendered across checkout, pay-for-order, and thank-you screens.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-logo',
						'description' => __( 'Brand logo link (or fallback site title) on the left side of the header. Target nested img to resize the logo.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.storestack-checkout-logo img' ),
					),
					array(
						'selector'    => '.storestack-checkout-badge',
						'description' => __( 'Security badge icon and label on the right side of the header.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-layout',
						'description' => __( 'Main two-column split grid wrapping the customer form column and order summary sidebar.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-form-column',
						'description' => __( 'Left column containing customer details, payment methods, and footer on checkout and pay-for-order screens.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-summary-column',
						'description' => __( 'Right sidebar column (top collapsible section on mobile) holding the order summary.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-footer',
						'description' => __( 'Footer section containing legal links (Terms, Privacy Policy) and custom copyright text.', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
			array(
				'title'     => __( 'Customer Form & Fields', 'storestack-checkout-for-woocommerce' ),
				'selectors' => array(
					array(
						'selector'    => '#checkout-notices-slot',
						'description' => __( 'Dedicated container above the checkout form where WooCommerce error, info, and success notices appear.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-error', '.woocommerce-message', '.woocommerce-info' ),
					),
					array(
						'selector'    => '#customer_details',
						'description' => __( 'Main container for contact info, billing address, shipping address, account creation, and order notes.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-billing-fields', '.woocommerce-shipping-fields', '.woocommerce-additional-fields' ),
					),
					array(
						'selector'    => '.contact-info-section',
						'description' => __( 'Contact section at the top of the form containing email, name fields, and the returning-customer login trigger.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-form-login-toggle' ),
					),
					array(
						'selector'    => '.checkout-form-field',
						'description' => __( 'Individual floating-label field wrapper used for text inputs, selects, textareas, checkboxes, and radios.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.checkout-fields-flow', '.woocommerce-input-wrapper' ),
					),
					array(
						'selector'    => '.field-error',
						'description' => __( 'Inline validation message shown directly beneath an invalid or missing checkout field.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '#checkout-login-dialog',
						'description' => __( 'Native modal dialog opened when returning customers click "Log in" at checkout.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-form-login' ),
					),
				),
			),
			array(
				'title'     => __( 'Order Summary, Shipping & Coupons', 'storestack-checkout-for-woocommerce' ),
				'selectors' => array(
					array(
						'selector'    => '.checkout-order-summary-details',
						'description' => __( 'Order summary <details> container (collapsible accordion on mobile, always open on desktop).', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '#order_review_heading', '#checkout-mobile-total' ),
					),
					array(
						'selector'    => '#order_review',
						'description' => __( 'Order review panel containing cart items, coupon form, shipping methods, and totals breakdown.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-checkout-review-order-table' ),
					),
					array(
						'selector'    => '.cart_item',
						'description' => __( 'Individual product line item row inside the checkout order summary.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '#coupon_code',
						'description' => __( 'Discount or coupon code text input inside the order summary.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '#apply_coupon',
						'description' => __( '"Apply" button paired with the coupon code input.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-remove-coupon' ),
					),
					array(
						'selector'    => '.woocommerce-shipping-methods',
						'description' => __( 'Bordered list of selectable shipping methods displayed inside the order summary.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '#shipping_method', '.shipping-totals' ),
					),
					array(
						'selector'    => '.order-total',
						'description' => __( 'Final order total row at the bottom of the checkout summary and order details cards.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.cart-subtotal', '.cart-discount' ),
					),
				),
			),
			array(
				'title'     => __( 'Payment & Actions', 'storestack-checkout-for-woocommerce' ),
				'selectors' => array(
					array(
						'selector'    => '.storestack-express-checkout',
						'description' => __( 'Express Checkout wallet card and OR divider rendered above Contact Information when supported wallet buttons load.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.storestack-express-checkout__buttons', '.storestack-express-checkout__divider' ),
					),
					array(
						'selector'    => '#payment',
						'description' => __( 'Payment section wrapper containing available payment gateways, terms, and submit actions.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.wc_payment_methods' ),
					),
					array(
						'selector'    => '.wc_payment_method',
						'description' => __( 'Single payment gateway row. Combine with a gateway-specific class to target one payment method.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.payment_method_{id}' ),
					),
					array(
						'selector'    => '.payment_box',
						'description' => __( 'Expandable description or payment fields panel rendered inside the selected gateway.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.woocommerce-SavedPaymentMethods',
						'description' => __( 'Saved cards and payment tokens list rendered by gateways supporting tokenization or vaulting.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-SavedPaymentMethods-saveNew' ),
					),
					array(
						'selector'    => '.ppc-button-wrapper',
						'description' => __( 'Full-width PayPal Smart Buttons container rendered directly beneath the payment section.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.ppcp-dcc-order-button' ),
					),
					array(
						'selector'    => '.woocommerce-terms-and-conditions-wrapper',
						'description' => __( 'Container for the checkout privacy policy disclaimer and required Terms & Conditions checkbox.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '#terms' ),
					),
					array(
						'selector'    => '#place_order',
						'description' => __( 'Checkout submission button ("Place order" or "Pay for order").', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-button-primary',
						'description' => __( 'Shared class applied to all primary CTA buttons across checkout, login, pay-for-order, downloads, and thank-you pages.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.storestack-checkout-return-to-cart',
						'description' => __( '"Return to cart" link beside the Place Order button (useful to restyle or hide).', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
			array(
				'title'     => __( 'Thank You & Order Pages', 'storestack-checkout-for-woocommerce' ),
				'selectors' => array(
					array(
						'selector'    => '.woocommerce-order',
						'description' => __( 'Root container for the Order Received (Thank You) confirmation page.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.thankyou-header',
						'description' => __( 'Confirmation header displaying the checkmark icon, order number, and customer greeting.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.thankyou-header__checkmark', '.thankyou-header__order-number', '.thankyou-header__thankyou' ),
					),
					array(
						'selector'    => '.thankyou-message',
						'description' => __( 'Optional customer instructions box rendered below the Thank You heading.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.thankyou-order-failed',
						'description' => __( 'Alert card displayed on the Thank You page when payment has failed.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.thankyou-payment-instructions',
						'description' => __( 'Wrapper for gateway-specific post-purchase instructions (such as Pix, Boleto, or bank transfer details).', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'selector'    => '.woocommerce-order-details',
						'description' => __( 'Order items and totals breakdown shown on the Thank You and Pay for Order screens.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.woocommerce-table--order-details' ),
					),
					array(
						'selector'    => '.woocommerce-customer-details',
						'description' => __( 'Customer contact, address, and payment method summary section on order pages.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.order-info-message', '.order-info-table' ),
					),
					array(
						'selector'    => '.woocommerce-order-downloads',
						'description' => __( 'Downloadable files section displayed for orders containing permitted digital products.', 'storestack-checkout-for-woocommerce' ),
						'related'     => array( '.order-downloads-table' ),
					),
				),
			),
		);
	}

	/**
	 * Render Custom CSS tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_custom_css( array $settings ): void {
		$selector_groups = $this->get_css_selector_reference();
		$can_edit_css    = current_user_can( 'edit_css' );
		?>
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Custom CSS Overrides', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Inject custom styling rules specifically on checkout and order confirmation pages.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-field-row sscfw-field-row-full">
					<div class="sscfw-field-label-col">
						<label for="sscfw_custom_css" class="sscfw-label"><?php esc_html_e( 'Custom CSS Rules', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Do not include &lt;style&gt; tags. These rules will be automatically scoped and output into the dynamic checkout stylesheet.', 'storestack-checkout-for-woocommerce' ); ?></p>
						<?php if ( ! $can_edit_css ) : ?>
							<p class="sscfw-desc"><strong><?php esc_html_e( 'Your user role does not have permission to edit custom CSS. Existing rules are shown read-only.', 'storestack-checkout-for-woocommerce' ); ?></strong></p>
						<?php endif; ?>
					</div>
					<div class="sscfw-field-control-col">
						<textarea id="sscfw_custom_css" name="sscfw_settings[custom_css]" rows="10" class="sscfw-code-editor" <?php echo ! $can_edit_css ? 'readonly disabled' : ''; ?> placeholder="/* Custom CSS */&#10;.storestack-checkout-header {&#10;    /* custom rules */&#10;}"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
					</div>
				</div>

				<!-- Quick Reference Selectors -->
				<div class="sscfw-info-box">
					<h4 class="sscfw-info-box-title"><?php esc_html_e( 'Helpful CSS Selectors Quick Reference', 'storestack-checkout-for-woocommerce' ); ?></h4>
					<p class="sscfw-info-box-desc"><?php esc_html_e( 'Hover or focus the help icon beside any selector to see what it targets.', 'storestack-checkout-for-woocommerce' ); ?></p>

					<div class="sscfw-selector-groups">
						<?php foreach ( $selector_groups as $group_index => $group ) : ?>
							<div class="sscfw-selector-group">
								<h5 class="sscfw-selector-group-title"><?php echo esc_html( $group['title'] ); ?></h5>
								<div class="sscfw-selectors-grid">
									<?php foreach ( $group['selectors'] as $item_index => $item ) : ?>
										<?php $tooltip_id = 'sscfw-selector-tip-' . $group_index . '-' . $item_index; ?>
										<div class="sscfw-selector-item">
											<code><?php echo esc_html( $item['selector'] ); ?></code>
											<span class="sscfw-field-hint">
												<span
													class="sscfw-hint-icon"
													tabindex="0"
													role="button"
													aria-describedby="<?php echo esc_attr( $tooltip_id ); ?>"
													aria-label="<?php echo esc_attr( sprintf( /* translators: %s: CSS selector name. */ __( 'Details for %s', 'storestack-checkout-for-woocommerce' ), $item['selector'] ) ); ?>">
													<svg stroke-width="1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
														<path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
													</svg>
												</span>
												<span role="tooltip" id="<?php echo esc_attr( $tooltip_id ); ?>" class="sscfw-tooltip">
													<span class="sscfw-tooltip-title"><?php echo esc_html( $item['selector'] ); ?></span>
													<span class="sscfw-tooltip-desc"><?php echo esc_html( $item['description'] ); ?></span>
													<?php if ( ! empty( $item['related'] ) ) : ?>
														<span class="sscfw-tooltip-related">
															<span class="sscfw-tooltip-related-label"><?php esc_html_e( 'Related:', 'storestack-checkout-for-woocommerce' ); ?></span>
															<?php foreach ( $item['related'] as $related_selector ) : ?>
																<code><?php echo esc_html( $related_selector ); ?></code>
															<?php endforeach; ?>
														</span>
													<?php endif; ?>
												</span>
											</span>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get grouped plugin filters and action hooks for the Advanced tab reference table.
	 *
	 * @return array<int, array{
	 *     title: string,
	 *     hooks: array<int, array{
	 *         name: string,
	 *         type: 'filter'|'action',
	 *         params: string,
	 *         description: string
	 *     }>
	 * }>
	 */
	private function get_developer_hooks_reference(): array {
		return array(
			array(
				'title' => __( 'Templates & Layout', 'storestack-checkout-for-woocommerce' ),
				'hooks' => array(
					array(
						'name'        => 'storestack_checkout_override_template',
						'type'        => 'filter',
						'params'      => '$override_template, $template',
						'description' => __( 'Customize the main checkout shell template file path.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_override_template_part',
						'type'        => 'filter',
						'params'      => '$override_template, $template, $template_name, $template_path',
						'description' => __( 'Override an individual WooCommerce template part resolved on checkout pages.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_thankyou_override_template',
						'type'        => 'filter',
						'params'      => '$override_template, $template',
						'description' => __( 'Customize the main Order Received (Thank You) shell template file path.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_thankyou_override_template_part',
						'type'        => 'filter',
						'params'      => '$override_template, $template, $template_name, $template_path',
						'description' => __( 'Override an individual WooCommerce template part resolved on the Thank You page.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_header_template',
						'type'        => 'filter',
						'params'      => '$template_path',
						'description' => __( 'Replace the header template file rendered at the top of checkout and thank-you screens.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_footer_template',
						'type'        => 'filter',
						'params'      => '$template_path',
						'description' => __( 'Replace the footer template file rendered on checkout and pay-for-order screens.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_express_checkout',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires inside the Express Checkout card above Contact Information to render wallet buttons.', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
			array(
				'title' => __( 'Assets & Styling', 'storestack-checkout-for-woocommerce' ),
				'hooks' => array(
					array(
						'name'        => 'storestack_checkout_custom_styles',
						'type'        => 'filter',
						'params'      => '$css, $settings',
						'description' => __( 'Filter or append to the generated inline CSS output on checkout and thank-you pages.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_stripe_appearance',
						'type'        => 'filter',
						'params'      => '$appearance, $settings',
						'description' => __( 'Filter the Stripe Elements Appearance API configuration synced with StoreStack design tokens.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_enqueue_scripts',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires after StoreStack Checkout scripts and styles are enqueued on checkout pages.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_thankyou_enqueue_scripts',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires after StoreStack Checkout styles are enqueued on the Thank You page.', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
			array(
				'title' => __( 'Thank You & Order Sections', 'storestack-checkout-for-woocommerce' ),
				'hooks' => array(
					array(
						'name'        => 'storestack_checkout_before_payment_info',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires before the payment gateway instructions section on the Thank You page.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_after_payment_info',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires after the payment gateway instructions section on the Thank You page.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_before_order_info',
						'type'        => 'action',
						'params'      => '',
						'description' => __( 'Fires immediately before the customer details summary table on order screens.', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
			array(
				'title' => __( 'Settings & Admin', 'storestack-checkout-for-woocommerce' ),
				'hooks' => array(
					array(
						'name'        => 'storestack_checkout_settings',
						'type'        => 'filter',
						'params'      => '$settings',
						'description' => __( 'Filter the plugin settings array after merging stored values with defaults.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_settings_tabs',
						'type'        => 'filter',
						'params'      => '$tabs',
						'description' => __( 'Add, reorder, or modify tabs registered on this settings page.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_settings_tab_content',
						'type'        => 'action',
						'params'      => '$active_tab, $settings',
						'description' => __( 'Render custom content for tabs added via storestack_checkout_settings_tabs.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_pre_save_settings',
						'type'        => 'filter',
						'params'      => '$final, $raw',
						'description' => __( 'Filter the sanitized settings array right before it is saved to the database.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_after_save_settings',
						'type'        => 'action',
						'params'      => '$final',
						'description' => __( 'Fires immediately after settings are saved to the database.', 'storestack-checkout-for-woocommerce' ),
					),
					array(
						'name'        => 'storestack_checkout_reset_preserved_keys',
						'type'        => 'filter',
						'params'      => '$preserved_keys, $existing',
						'description' => __( 'Filter which setting keys (default: custom_css) are kept when resetting to defaults.', 'storestack-checkout-for-woocommerce' ),
					),
				),
			),
		);
	}

	/**
	 * Render Advanced tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_advanced( array $settings ): void {
		global $wp_version;
		$wc_version  = defined( 'WC_VERSION' ) ? \WC_VERSION : __( 'Not detected', 'storestack-checkout-for-woocommerce' );
		$hook_groups = $this->get_developer_hooks_reference();
		?>
		<!-- System Diagnostics Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'System Environment & Diagnostics', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'System specifications and plugin environment details.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-diagnostics-grid">
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'StoreStack Checkout Version', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value"><?php echo esc_html( SSCFW_PLUGIN_VERSION ); ?></span>
					</div>
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'WooCommerce Version', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value"><?php echo esc_html( $wc_version ); ?></span>
					</div>
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'WordPress Version', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value"><?php echo esc_html( $wp_version ); ?></span>
					</div>
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'PHP Version', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value"><?php echo esc_html( PHP_VERSION ); ?></span>
					</div>
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'Checkout Template Status', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value <?php echo 'yes' === $settings['checkout_enabled'] ? 'sscfw-diag-badge-yes' : 'sscfw-diag-badge-no'; ?>"><?php echo 'yes' === $settings['checkout_enabled'] ? esc_html__( 'Enabled', 'storestack-checkout-for-woocommerce' ) : esc_html__( 'Disabled', 'storestack-checkout-for-woocommerce' ); ?></span>
					</div>
					<div class="sscfw-diag-item">
						<span class="sscfw-diag-label"><?php esc_html_e( 'Thank You Template Status', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value <?php echo 'yes' === $settings['thankyou_enabled'] ? 'sscfw-diag-badge-yes' : 'sscfw-diag-badge-no'; ?>"><?php echo 'yes' === $settings['thankyou_enabled'] ? esc_html__( 'Enabled', 'storestack-checkout-for-woocommerce' ) : esc_html__( 'Disabled', 'storestack-checkout-for-woocommerce' ); ?></span>
					</div>
				</div>
			</div>
		</div>

		<!-- Developer Hooks Reference Card -->
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Developer Filters & Action Hooks', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Dedicated plugin filters and actions for customizing templates, styles, settings, and order sections.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<div class="sscfw-hooks-table-wrap">
					<table class="sscfw-hooks-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Hook Name', 'storestack-checkout-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Type', 'storestack-checkout-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Description', 'storestack-checkout-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $hook_groups as $group ) : ?>
								<tr class="sscfw-hooks-group-row">
									<td colspan="3"><?php echo esc_html( $group['title'] ); ?></td>
								</tr>
								<?php foreach ( $group['hooks'] as $hook ) : ?>
									<?php $is_filter = 'filter' === $hook['type']; ?>
									<tr>
										<td class="sscfw-hook-name-cell">
											<code><?php echo esc_html( $hook['name'] ); ?></code>
											<?php if ( '' !== $hook['params'] ) : ?>
												<span class="sscfw-hook-params"><?php echo esc_html( $hook['params'] ); ?></span>
											<?php endif; ?>
										</td>
										<td>
											<span class="sscfw-pill <?php echo $is_filter ? 'sscfw-pill-filter' : 'sscfw-pill-action'; ?>">
												<?php echo $is_filter ? esc_html__( 'Filter', 'storestack-checkout-for-woocommerce' ) : esc_html__( 'Action', 'storestack-checkout-for-woocommerce' ); ?>
											</span>
										</td>
										<td><?php echo esc_html( $hook['description'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render inline SVG icon for tab navigation.
	 *
	 * @param string $icon_id Icon identifier.
	 */
	private function render_tab_icon( string $icon_id ): void {
		switch ( $icon_id ) {
			case 'general':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
					<circle cx="12" cy="12" r="3"/>
				</svg>
				<?php
				break;

			case 'design':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
					<circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
					<circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>
					<circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/>
					<path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.563-2.512 5.563-5.563C21.992 6.5 17.5 2 12 2z"/>
				</svg>
				<?php
				break;

			case 'checkout':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
					<path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
				</svg>
				<?php
				break;

			case 'thankyou':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/>
					<path d="m9 12 2 2 4-4"/>
				</svg>
				<?php
				break;

			case 'code':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
				</svg>
				<?php
				break;

			case 'advanced':
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/>
					<line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/>
					<line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/>
					<line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>
				</svg>
				<?php
				break;

			default:
				?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/>
				</svg>
				<?php
				break;
		}
	}
}
