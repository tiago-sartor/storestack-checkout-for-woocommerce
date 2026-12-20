<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName
/**
 * Plugin Name:          StoreStack Checkout for WooCommerce
 * Plugin URI:           https://github.com/StoreStack/storestack-checkout-for-woocommerce
 * Description:          StoreStack Checkout and Thank You Page for WooCommerce is a plugin that allows you to replace the default WooCommerce checkout with a more modern and streamlined experience.
 * Version:              1.0.0
 * Author:               StoreStack
 * Author URI:           https://github.com/StoreStack
 * License:              GPLv3 or later
 * License URI:          https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:          storestack-checkout-for-woocommerce
 * Requires at least:    6.7
 * Requires Plugins:     woocommerce
 * WC requires at least: 11.2
 * WC tested up to:      11.3
 * Requires PHP:         8.2
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Bootstraps the StoreStack Checkout plugin.
 *
 * @since 1.0.0
 */
class Loader {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Register plugin lifecycle hooks.
	 */
	public function __construct() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_support' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Create and return the plugin loader singleton.
	 *
	 * @return self Plugin loader instance.
	 */
	public static function run(): self {
		if ( empty( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Define plugin constants.
	 */
	private function define_constants(): void {
		if ( ! defined( 'SSCFW_PLUGIN_VERSION' ) ) {
			define( 'SSCFW_PLUGIN_VERSION', '1.0.0' );
		}
		if ( ! defined( 'SSCFW_PLUGIN_PATH' ) ) {
			define( 'SSCFW_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
		}
		if ( ! defined( 'SSCFW_PLUGIN_URL' ) ) {
			define( 'SSCFW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
		}
	}

	/**
	 * Retrieve the minimum required WooCommerce version from the plugin header.
	 *
	 * @return string Minimum WooCommerce version, or empty string if unset.
	 */
	private function get_min_wc_version(): string {
		static $min_wc_version = null;
		if ( null !== $min_wc_version ) {
			return $min_wc_version;
		}

		if ( ! function_exists( 'get_file_data' ) ) {
			require_once ABSPATH . 'wp-includes/functions.php';
		}

		$headers        = get_file_data( __FILE__, array( 'wc_requires' => 'WC requires at least' ) );
		$min_wc_version = trim( (string) ( $headers['wc_requires'] ?? '' ) );

		return $min_wc_version;
	}

	/**
	 * Display an admin notice when the active WooCommerce version is below the required minimum.
	 */
	public function render_wc_version_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$min_wc_version = $this->get_min_wc_version();
		$message        = sprintf(
			/* translators: %s: Minimum required WooCommerce version. */
			__( 'StoreStack Checkout for WooCommerce requires WooCommerce %s or higher to run.', 'storestack-checkout-for-woocommerce' ),
			$min_wc_version
		);
		?>
		<div class="notice notice-error">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	/**
	 * Load plugin classes and register their hooks.
	 */
	private function load_classes(): void {
		$includes_dir = SSCFW_PLUGIN_PATH . 'includes/';

		require_once $includes_dir . 'class-helpers.php';

		require_once $includes_dir . 'class-settings.php';
		new Settings();

		require_once $includes_dir . 'class-checkout.php';
		new Checkout();

		require_once $includes_dir . 'class-thankyou.php';
		new ThankYou();

		require_once $includes_dir . 'class-styles.php';
		new Styles();
	}

	/**
	 * Initialize plugin classes and update the stored plugin version.
	 */
	public function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$min_wc_version = $this->get_min_wc_version();
		if ( '' !== $min_wc_version && ( ! defined( 'WC_VERSION' ) || version_compare( \WC_VERSION, $min_wc_version, '<' ) ) ) {
			add_action( 'admin_notices', array( $this, 'render_wc_version_notice' ) );
			return;
		}

		$this->define_constants();
		$this->load_classes();

		$installed_version = get_option( 'sscfw_checkout_plugin_version' );

		if ( SSCFW_PLUGIN_VERSION !== $installed_version ) {
			update_option( 'sscfw_checkout_plugin_version', SSCFW_PLUGIN_VERSION );
		}
	}

	/**
	 * Declare compatibility with WooCommerce features.
	 */
	public function declare_wc_support(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
}

/**
 * Run the plugin.
 */
Loader::run();
