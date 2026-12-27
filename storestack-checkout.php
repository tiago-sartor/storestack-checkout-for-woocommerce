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
 * WC tested up to:      11.4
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
	 * Minimum required WooCommerce version.
	 *
	 * Kept in sync with the "WC requires at least" plugin header.
	 *
	 * @var string
	 */
	private const MIN_WC_VERSION = '11.2';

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
	 * Display an admin notice when the active WooCommerce version is below the required minimum.
	 */
	public function render_wc_version_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = sprintf(
			/* translators: %s: Minimum required WooCommerce version. */
			__( 'StoreStack Checkout for WooCommerce requires WooCommerce %s or higher to run.', 'storestack-checkout-for-woocommerce' ),
			self::MIN_WC_VERSION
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

		require_once $includes_dir . 'class-integration-stripe.php';
		new Integration_Stripe();

		require_once $includes_dir . 'class-integration-paypal.php';
		new Integration_PayPal();
	}

	/**
	 * Initialize plugin classes and update the stored plugin version.
	 */
	public function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		if ( ! defined( 'WC_VERSION' ) || version_compare( \WC_VERSION, self::MIN_WC_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'render_wc_version_notice' ) );
			return;
		}

		$this->define_constants();
		$this->load_classes();

		if ( is_admin() ) {
			$installed_version = get_option( 'sscfw_checkout_plugin_version' );

			if ( SSCFW_PLUGIN_VERSION !== $installed_version ) {
				update_option( 'sscfw_checkout_plugin_version', SSCFW_PLUGIN_VERSION );
			}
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
