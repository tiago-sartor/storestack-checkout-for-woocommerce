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
	 * Initialize settings hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_post_sscfw_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_sscfw_reset_settings', array( $this, 'handle_reset_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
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
		if ( 'woocommerce_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}

	/**
	 * Retrieve default settings array.
	 *
	 * @return array<string, string>
	 */
	public function get_default_settings(): array {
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
	 * @return array<string, string>
	 */
	public function get_settings(): array {
		$defaults        = $this->get_default_settings();
		$stored_settings = get_option( self::SETTINGS_KEY, array() );

		if ( ! is_array( $stored_settings ) ) {
			$stored_settings = array();
		}

		$settings = array();
		foreach ( $defaults as $key => $default_value ) {
			if ( isset( $stored_settings[ $key ] ) && '' !== $stored_settings[ $key ] ) {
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
		return apply_filters( 'storestack_checkout_all_settings', $settings );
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
		return apply_filters( 'storestack_checkout_settings_tabs', $tabs );
	}

	/**
	 * Handle settings form submission.
	 */
	public function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to modify these settings.', 'storestack-checkout-for-woocommerce' ) );
		}

		check_admin_referer( 'sscfw_save_settings_action', 'sscfw_settings_nonce' );

		$active_tab = isset( $_POST['active_tab'] ) ? sanitize_key( (string) $_POST['active_tab'] ) : 'general';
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

		$existing = $this->get_settings();
		$raw      = isset( $_POST['sscfw_settings'] ) && is_array( $_POST['sscfw_settings'] ) ? $_POST['sscfw_settings'] : array();

		$sanitized = array();

		// General fields.
		$sanitized['checkout_enabled']    = isset( $raw['checkout_enabled'] ) && 'yes' === $raw['checkout_enabled'] ? 'yes' : 'no';
		$sanitized['thankyou_enabled']    = isset( $raw['thankyou_enabled'] ) && 'yes' === $raw['thankyou_enabled'] ? 'yes' : 'no';
		$sanitized['header_logo']         = ( isset( $raw['header_logo'] ) && absint( $raw['header_logo'] ) > 0 ) ? absint( $raw['header_logo'] ) : '';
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
			if ( isset( $raw[ $ck ] ) && '' !== trim( (string) $raw[ $ck ] ) ) {
				$val              = sanitize_hex_color( (string) $raw[ $ck ] );
				$sanitized[ $ck ] = $val ? $val : $existing[ $ck ];
			} else {
				$sanitized[ $ck ] = $existing[ $ck ];
			}
		}

		// Radii.
		$dimension_keys = array( 'button_radius', 'input_radius' );
		foreach ( $dimension_keys as $dk ) {
			if ( isset( $raw[ $dk ] ) && '' !== trim( (string) $raw[ $dk ] ) ) {
				$sanitized[ $dk ] = sanitize_text_field( (string) $raw[ $dk ] );
			} else {
				$sanitized[ $dk ] = $existing[ $dk ];
			}
		}

		// Custom CSS.
		if ( isset( $raw['custom_css'] ) ) {
			$sanitized['custom_css'] = wp_strip_all_tags( (string) $raw['custom_css'] );
		} else {
			$sanitized['custom_css'] = $existing['custom_css'];
		}

		// Checkout experience fields.
		$sanitized['enable_coupons']           = isset( $raw['enable_coupons'] ) && 'yes' === $raw['enable_coupons'] ? 'yes' : 'no';
		$sanitized['enable_order_notes']       = isset( $raw['enable_order_notes'] ) && 'yes' === $raw['enable_order_notes'] ? 'yes' : 'no';
		$sanitized['enable_privacy_policy']    = isset( $raw['enable_privacy_policy'] ) && 'yes' === $raw['enable_privacy_policy'] ? 'yes' : 'no';
		$sanitized['enable_terms_conditions']  = isset( $raw['enable_terms_conditions'] ) && 'yes' === $raw['enable_terms_conditions'] ? 'yes' : 'no';
		$sanitized['terms_is_checked_default'] = isset( $raw['terms_is_checked_default'] ) && 'yes' === $raw['terms_is_checked_default'] ? 'yes' : 'no';

		// Thank You page fields.
		$sanitized['thankyou_title']            = isset( $raw['thankyou_title'] ) ? sanitize_text_field( (string) $raw['thankyou_title'] ) : $existing['thankyou_title'];
		$sanitized['thankyou_message']          = isset( $raw['thankyou_message'] ) ? sanitize_textarea_field( (string) $raw['thankyou_message'] ) : $existing['thankyou_message'];
		$sanitized['enable_thankyou_message']   = isset( $raw['enable_thankyou_message'] ) && 'yes' === $raw['enable_thankyou_message'] ? 'yes' : 'no';
		$sanitized['order_info_message']        = isset( $raw['order_info_message'] ) ? sanitize_textarea_field( (string) $raw['order_info_message'] ) : $existing['order_info_message'];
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
		$final = apply_filters( 'storestack_checkout_pre_save_settings', $final, $raw );

		update_option( self::SETTINGS_KEY, $final );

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
	 * Handle reset settings action.
	 */
	public function handle_reset_settings(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to modify these settings.', 'storestack-checkout-for-woocommerce' ) );
		}

		check_admin_referer( 'sscfw_save_settings_action', 'sscfw_settings_nonce' );

		$this->reset_settings_to_defaults();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::MENU_SLUG,
					'tab'    => 'general',
					'status' => 'reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Reset settings to defaults while preserving specified keys (e.g. custom CSS or text inputs).
	 */
	private function reset_settings_to_defaults(): void {
		$existing = get_option( self::SETTINGS_KEY, array() );
		$defaults = $this->get_default_settings();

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

		if ( is_array( $existing ) && is_array( $preserved_keys ) ) {
			foreach ( $preserved_keys as $key ) {
				if ( isset( $existing[ $key ] ) ) {
					$defaults[ $key ] = $existing[ $key ];
				}
			}
		}

		update_option( self::SETTINGS_KEY, $defaults );
	}

	/**
	 * Render the main settings page.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings   = $this->get_settings();
		$tabs       = $this->get_tabs();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) $_GET['tab'] ) : 'general';

		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		$status = isset( $_GET['status'] ) ? sanitize_key( (string) $_GET['status'] ) : '';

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
							<span class="sscfw-status-pill">
								<span class="sscfw-status-dot"></span>
								<?php esc_html_e( 'Active', 'storestack-checkout-for-woocommerce' ); ?>
							</span>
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
						<button type="submit" name="sscfw_reset_defaults" value="1" class="sscfw-btn sscfw-btn-outline-danger" id="sscfw-reset-btn">
							<?php esc_html_e( 'Reset to Defaults', 'storestack-checkout-for-woocommerce' ); ?>
						</button>
						<button type="submit" class="sscfw-btn sscfw-btn-primary sscfw-btn-lg">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
							</svg>
							<span><?php esc_html_e( 'Save Changes', 'storestack-checkout-for-woocommerce' ); ?></span>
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
						$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : false;
						$has_logo = ( ! empty( $logo_id ) && ! empty( $logo_url ) );
						?>
						<div class="sscfw-media-upload-wrap">
							<!-- Upload Button (shown only when no logo id is stored) -->
							<button type="button" class="sscfw-btn sscfw-btn-secondary sscfw-upload-media-btn" data-target="sscfw_header_logo" <?php echo $has_logo ? 'style="display:none;"' : ''; ?>>
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
									<polyline points="17 8 12 3 7 8"></polyline>
									<line x1="12" y1="3" x2="12" y2="15"></line>
								</svg>
								<span><?php esc_html_e( 'Upload Logo', 'storestack-checkout-for-woocommerce' ); ?></span>
							</button>

							<!-- Logo Preview with Absolute Positioned Edit & Remove Icons -->
							<div class="sscfw-logo-preview-card" <?php echo ! $has_logo ? 'style="display:none;"' : ''; ?>>
								<div class="sscfw-logo-preview-img-wrap">
									<img class="sscfw-logo-preview-img" data-target="sscfw_header_logo" src="<?php echo esc_url( $has_logo && $logo_url ? $logo_url : '' ); ?>" alt="<?php esc_attr_e( 'Header Logo Preview', 'storestack-checkout-for-woocommerce' ); ?>" />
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

							<input type="hidden" id="sscfw_header_logo" name="sscfw_settings[header_logo]" value="<?php echo $has_logo ? esc_attr( (string) $logo_id ) : ''; ?>">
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
		$defaults = $this->get_default_settings();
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
		?>
		<div class="sscfw-card">
			<div class="sscfw-card-header">
				<div>
					<h2 class="sscfw-card-title"><?php esc_html_e( 'Checkout Experience Options', 'storestack-checkout-for-woocommerce' ); ?></h2>
					<p class="sscfw-card-desc"><?php esc_html_e( 'Fine-tune checkout sections, fields, and customer purchasing flow.', 'storestack-checkout-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="sscfw-card-body">
				<!-- Coupons Section -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_coupons" class="sscfw-label"><?php esc_html_e( 'Enable Coupons', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Allow customers to apply discount promo codes inside the order summary sidebar.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_coupons" name="sscfw_settings[enable_coupons]" value="yes" <?php checked( $settings['enable_coupons'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Order Notes -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_order_notes" class="sscfw-label"><?php esc_html_e( 'Enable Order Notes', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php esc_html_e( 'Allow buyers to add optional delivery instructions or special order notes.', 'storestack-checkout-for-woocommerce' ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_order_notes" name="sscfw_settings[enable_order_notes]" value="yes" <?php checked( $settings['enable_order_notes'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Privacy Policy Message -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_privacy_policy" class="sscfw-label"><?php esc_html_e( 'Show Privacy Policy Message', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php echo wp_kses_post( __( 'Display the privacy policy disclaimer to the customers. You can edit it in WooCommerce → Settings → Accounts & Privacy (or <a href="/wp-admin/admin.php?page=wc-settings&tab=account">click here</a>).', 'storestack-checkout-for-woocommerce' ) ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_privacy_policy" name="sscfw_settings[enable_privacy_policy]" value="yes" <?php checked( $settings['enable_privacy_policy'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
				</div>

				<!-- Terms and Conditions Checkbox -->
				<div class="sscfw-field-row">
					<div class="sscfw-field-label-col">
						<label for="sscfw_enable_terms_conditions" class="sscfw-label"><?php esc_html_e( 'Show Terms and Conditions Checkbox', 'storestack-checkout-for-woocommerce' ); ?></label>
						<p class="sscfw-desc"><?php echo wp_kses_post( __( 'Customers will be required to accept the terms and conditions before completing their purchase. You must create and assign a "Terms and Conditions" page in WooCommerce → Settings → Advanced (or <a href="/wp-admin/admin.php?page=wc-settings&tab=advanced">click here</a>).', 'storestack-checkout-for-woocommerce' ) ); ?></p>
					</div>
					<div class="sscfw-field-control-col">
						<label class="sscfw-switch">
							<input type="checkbox" id="sscfw_enable_terms_conditions" name="sscfw_settings[enable_terms_conditions]" value="yes" class="sscfw-toggle-switch" data-target="#sscfw_terms_is_checked_default" <?php checked( $settings['enable_terms_conditions'], 'yes' ); ?>>
							<span class="sscfw-slider"></span>
						</label>
					</div>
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
	 * Render Custom CSS tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_custom_css( array $settings ): void {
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
					</div>
					<div class="sscfw-field-control-col">
						<textarea id="sscfw_custom_css" name="sscfw_settings[custom_css]" rows="10" class="sscfw-code-editor" placeholder="/* Custom CSS */&#10;.storestack-checkout-header {&#10;    /* custom rules */&#10;}"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
					</div>
				</div>

				<!-- Quick Reference Selectors -->
				<div class="sscfw-info-box">
					<h4 class="sscfw-info-box-title"><?php esc_html_e( 'Helpful CSS Selectors Quick Reference', 'storestack-checkout-for-woocommerce' ); ?></h4>
					<div class="sscfw-selectors-grid">
						<code>.storestack-checkout-header</code>
						<code>.storestack-checkout-footer</code>
						<code>.checkout-order-summary-details</code>
						<code>#coupon_code</code>
						<code>.wc_payment_method</code>
						<code>#place_order</code>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Advanced tab content.
	 *
	 * @param array<string, string> $settings Current settings.
	 */
	private function render_tab_advanced( array $settings ): void {
		global $wp_version;
		$wc_version = defined( 'WC_VERSION' ) ? \WC_VERSION : __( 'Not detected', 'storestack-checkout-for-woocommerce' );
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
						<span class="sscfw-diag-label"><?php esc_html_e( 'HPOS Compatibility', 'storestack-checkout-for-woocommerce' ); ?></span>
						<span class="sscfw-diag-value sscfw-diag-badge-yes"><?php esc_html_e( 'Yes (Declared)', 'storestack-checkout-for-woocommerce' ); ?></span>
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
					<p class="sscfw-card-desc"><?php esc_html_e( 'StoreStack Checkout provides modern filters for easy customization and code expansion.', 'storestack-checkout-for-woocommerce' ); ?></p>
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
							<tr>
								<td><code>storestack_checkout_settings_tabs</code></td>
								<td><span class="sscfw-pill sscfw-pill-filter">Filter</span></td>
								<td><?php esc_html_e( 'Add or modify settings tabs in this settings page.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_style_settings</code></td>
								<td><span class="sscfw-pill sscfw-pill-filter">Filter</span></td>
								<td><?php esc_html_e( 'Filter style settings before dynamic CSS variable generation.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_override_template</code></td>
								<td><span class="sscfw-pill sscfw-pill-filter">Filter</span></td>
								<td><?php esc_html_e( 'Customize the main checkout template file path.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_settings_general_extra</code></td>
								<td><span class="sscfw-pill sscfw-pill-action">Action</span></td>
								<td><?php esc_html_e( 'Hook to output additional fields inside the General settings tab.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_settings_checkout_extra</code></td>
								<td><span class="sscfw-pill sscfw-pill-action">Action</span></td>
								<td><?php esc_html_e( 'Hook to output additional fields inside the Checkout Experience tab.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_settings_thankyou_extra</code></td>
								<td><span class="sscfw-pill sscfw-pill-action">Action</span></td>
								<td><?php esc_html_e( 'Hook to output additional fields inside the Thank You Page tab.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
							<tr>
								<td><code>storestack_checkout_after_save_settings</code></td>
								<td><span class="sscfw-pill sscfw-pill-action">Action</span></td>
								<td><?php esc_html_e( 'Fires immediately after settings are saved to database.', 'storestack-checkout-for-woocommerce' ); ?></td>
							</tr>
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
