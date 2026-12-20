<?php
/**
 * Fired when StoreStack Checkout for WooCommerce is uninstalled.
 *
 * Removes plugin options from single-site and multisite installations.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete plugin options for the current site.
 */
$sscfw_delete_site_options = static function (): void {
	delete_option( 'sscfw_settings' );
	delete_option( 'sscfw_checkout_plugin_version' );
};

if ( is_multisite() ) {
	$sscfw_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $sscfw_site_ids as $sscfw_site_id ) {
		switch_to_blog( (int) $sscfw_site_id );
		$sscfw_delete_site_options();
		restore_current_blog();
	}
} else {
	$sscfw_delete_site_options();
}
