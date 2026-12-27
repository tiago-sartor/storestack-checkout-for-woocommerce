<?php
/**
 * Shared helper utilities for StoreStack Checkout templates and classes.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Class Helpers.
 *
 * Provides reusable static helper methods across the plugin.
 */
class Helpers {

	/**
	 * Core theme and block-support stylesheet handles to dequeue on custom plugin templates.
	 *
	 * @var list<string>
	 */
	private const CORE_THEME_STYLE_HANDLES = array(
		'global-styles',
		'wp-block-library-theme',
		'classic-theme-styles',
		'core-block-supports',
	);

	/**
	 * Dequeue conflicting theme stylesheets and WooCommerce Checkout Block assets
	 * while preserving plugin, payment gateway, and analytics handles.
	 *
	 * @since 1.0.0
	 */
	public static function dequeue_conflicting_assets(): void {
		// Remove theme-related CSS styles (plugin, payment gateway, and analytics styles are preserved).
		$wp_styles      = wp_styles();
		$theme_prefixes = self::get_theme_style_prefixes();

		foreach ( $wp_styles->queue as $handle ) {
			if ( ! isset( $wp_styles->registered[ $handle ] ) ) {
				continue;
			}

			$src = $wp_styles->registered[ $handle ]->src;
			if ( is_string( $src ) && self::is_theme_stylesheet( $src, $theme_prefixes ) ) {
				wp_dequeue_style( $handle );
			}
		}

		// Dequeue core theme and block-support stylesheets.
		foreach ( self::CORE_THEME_STYLE_HANDLES as $handle ) {
			wp_dequeue_style( $handle );
		}

		// Dequeue WooCommerce Checkout Block styles and scripts.
		wp_dequeue_script( 'wc-checkout-block' );
		wp_dequeue_script( 'wc-checkout-block-frontend' );
		wp_dequeue_style( 'wc-blocks-style' );
		wp_dequeue_style( 'wc-blocks-style-checkout' );
		wp_dequeue_style( 'wc-blocks-checkout-style' );
		wp_dequeue_style( 'wc-blocks-packages-style' );
	}

	/**
	 * Build normalized theme URI and root-relative path prefixes from the theme root,
	 * parent theme, and active child theme directories.
	 *
	 * @return array{uris: list<string>, paths: list<string>} Normalized theme URI and path prefixes.
	 */
	private static function get_theme_style_prefixes(): array {
		$raw_uris = array_unique(
			array_filter(
				array(
					get_theme_root_uri(),
					get_template_directory_uri(),
					get_stylesheet_directory_uri(),
				)
			)
		);

		$uris  = array();
		$paths = array();

		foreach ( $raw_uris as $uri ) {
			$normalized_uri = self::normalize_style_url( trailingslashit( $uri ) );
			if ( '' !== $normalized_uri ) {
				$uris[] = $normalized_uri;
			}

			$path = wp_parse_url( $uri, PHP_URL_PATH );
			if ( is_string( $path ) && '' !== $path && '/' !== $path ) {
				$paths[] = trailingslashit( $path );
			}
		}

		return array(
			'uris'  => array_values( array_unique( $uris ) ),
			'paths' => array_values( array_unique( $paths ) ),
		);
	}

	/**
	 * Normalize a URL into a scheme-agnostic form for prefix comparison.
	 *
	 * @param string $url Raw stylesheet or theme directory URL.
	 * @return string Scheme-agnostic URL (e.g. '//example.com/wp-content/themes/').
	 */
	private static function normalize_style_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		$normalized = preg_replace( '#^https?://#i', '//', $url );

		return is_string( $normalized ) ? $normalized : $url;
	}

	/**
	 * Determine whether a stylesheet source URL belongs to a theme directory.
	 *
	 * Only matches URLs under the configured theme root, parent theme, or active child theme
	 * so plugin, payment gateway, anti-fraud, and analytics handles are preserved.
	 *
	 * @param string                                         $src      Registered stylesheet source URL.
	 * @param array{uris: list<string>, paths: list<string>} $prefixes Normalized theme URI and path prefixes.
	 * @return bool Whether the stylesheet originates from a theme directory.
	 */
	private static function is_theme_stylesheet( string $src, array $prefixes ): bool {
		$src = trim( $src );
		if ( '' === $src ) {
			return false;
		}

		// Match root-relative paths (e.g. '/wp-content/themes/...') against theme path prefixes.
		if ( str_starts_with( $src, '/' ) && ! str_starts_with( $src, '//' ) ) {
			foreach ( $prefixes['paths'] as $path_prefix ) {
				if ( str_starts_with( $src, $path_prefix ) ) {
					return true;
				}
			}

			return false;
		}

		// Match absolute and protocol-relative URLs against scheme-agnostic theme URI prefixes.
		$normalized_src = self::normalize_style_url( $src );
		foreach ( $prefixes['uris'] as $uri_prefix ) {
			if ( str_starts_with( $normalized_src, $uri_prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Render a WooCommerce action hook, wrapping table-row output in a semantic table
	 * so extensions that echo <tr> elements remain valid HTML inside non-table layouts.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_name    WooCommerce action hook name.
	 * @param bool   $as_list_item Whether to wrap generated table output inside an <li> element.
	 * @param mixed  ...$args      Optional arguments passed through to do_action().
	 */
	public static function render_table_safe_hook( string $hook_name, bool $as_list_item = false, mixed ...$args ): void {
		if ( '' === $hook_name ) {
			return;
		}

		ob_start();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Fires dynamic WooCommerce core template hooks passed by callers.
		do_action( $hook_name, ...array_values( $args ) );
		$output = trim( (string) ob_get_clean() );

		if ( '' === $output ) {
			return;
		}

		if ( preg_match( '/<tr\b/i', $output ) ) {
			$table = '<table class="sscfw-extension-rows w-full border-collapse text-[0.925rem] [&_th]:py-1.5 [&_th]:pr-4 [&_th]:text-left [&_th]:font-normal [&_td]:py-1.5 [&_td]:text-right [&_td]:font-medium [&_td]:whitespace-nowrap"><tbody>' . $output . '</tbody></table>';

			if ( $as_list_item ) {
				echo '<li class="list-none">' . $table . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output comes directly from WooCommerce action hooks.
				return;
			}

			echo $table; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output comes directly from WooCommerce action hooks.
			return;
		}

		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output comes directly from WooCommerce action hooks.
	}

	/**
	 * Retrieve Brazilian Market client-side validation flags when the companion plugin is active.
	 *
	 * Respects merchant settings (`validate_cpf`, `validate_cnpj`, `only_brazil`) and the
	 * `wcbcf_disable_checkout_validation` filter so client validation stays aligned with server rules.
	 *
	 * @since 1.0.0
	 *
	 * @return array{enabled: bool, validateCpf: bool, validateCnpj: bool, onlyBrazil: bool}
	 */
	public static function get_brazilian_validation_config(): array {
		if ( ! class_exists( 'Extra_Checkout_Fields_For_Brazil' ) ) {
			return array(
				'enabled'      => false,
				'validateCpf'  => false,
				'validateCnpj' => false,
				'onlyBrazil'   => true,
			);
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party Brazilian Market hook.
		$disabled = (bool) apply_filters( 'wcbcf_disable_checkout_validation', false );
		$settings = get_option( 'wcbcf_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		return array(
			'enabled'      => ! $disabled,
			'validateCpf'  => ! $disabled && isset( $settings['validate_cpf'] ),
			'validateCnpj' => ! $disabled && isset( $settings['validate_cnpj'] ),
			'onlyBrazil'   => isset( $settings['only_brazil'] ),
		);
	}

	/**
	 * Retrieve Brazilian Market customer document fields (CPF, RG, CNPJ, IE, Birthdate, Gender)
	 * for display inside StoreStack's unified customer details table.
	 *
	 * Excludes Cell Phone because StoreStack renders mobile and landline phones in dedicated rows.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Order $order WooCommerce order instance.
	 * @return list<array{label: string, value: string}> Label/value pairs for non-empty Brazilian fields.
	 */
	public static function get_order_brazilian_customer_fields( \WC_Order $order ): array {
		$callback = array( 'Extra_Checkout_Fields_For_Brazil_Order_Details', 'get_fields' );
		if ( ! is_callable( $callback ) ) {
			return array();
		}

		$raw_fields = call_user_func( $callback, $order );
		if ( ! is_array( $raw_fields ) ) {
			return array();
		}

		$fields = array();

		foreach ( $raw_fields as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['label'], $item['value'] ) || ! is_scalar( $item['label'] ) || ! is_scalar( $item['value'] ) ) {
				continue;
			}

			$label = trim( (string) $item['label'] );
			$value = trim( (string) $item['value'] );

			if ( '' === $label || '' === $value ) {
				continue;
			}

			$fields[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $fields;
	}

	/**
	 * Sanitize a hex color value, falling back to a default when empty or invalid.
	 *
	 * @param string $color         Raw color string.
	 * @param string $default_value Default fallback hex color.
	 * @return string
	 */
	public static function sanitize_color( string $color, string $default_value ): string {
		$sanitized = (string) sanitize_hex_color( trim( $color ) );

		return ( '' !== $sanitized ) ? $sanitized : $default_value;
	}

	/**
	 * Sanitize a CSS dimension value (e.g. '0', '8px', '0.5rem', '50%').
	 *
	 * @param string $dimension      Raw dimension string.
	 * @param string $default_value  Default fallback dimension.
	 * @return string
	 */
	public static function sanitize_dimension( string $dimension, string $default_value ): string {
		$dimension = trim( $dimension );

		if ( '' === $dimension ) {
			return $default_value;
		}

		// Validate dimension with common CSS units.
		if ( 1 === preg_match( '/^[0-9]+(\.[0-9]+)?(px|em|rem|%|vh|vw)$/i', $dimension ) ) {
			return $dimension;
		}

		// If integer or float, treat as pixels.
		if ( is_numeric( $dimension ) ) {
			return abs( (float) $dimension ) . 'px';
		}

		return $default_value;
	}

	/**
	 * Convert a CSS radius dimension string (e.g. '8px', '0.5rem', '9999px') into an integer pixel value.
	 *
	 * @since 1.0.0
	 *
	 * @param string $dimension  Sanitized CSS dimension string.
	 * @param int    $default_px Fallback pixel value when the dimension cannot be converted.
	 * @return int Non-negative integer pixel value.
	 */
	public static function parse_radius_px( string $dimension, int $default_px = 8 ): int {
		$dimension = strtolower( trim( $dimension ) );
		if ( '' === $dimension ) {
			return max( 0, $default_px );
		}

		if ( 1 === preg_match( '/^([0-9]+(?:\.[0-9]+)?)(px|rem|em)?$/', $dimension, $matches ) ) {
			$value = (float) $matches[1];
			$unit  = $matches[2] ?? 'px';

			if ( 'rem' === $unit || 'em' === $unit ) {
				$value *= 16.0;
			}

			return max( 0, (int) round( $value ) );
		}

		return max( 0, $default_px );
	}

	/**
	 * Sanitize custom CSS by removing \<script> and \<style> tags, while preserving valid CSS.
	 *
	 * @param string $css Raw CSS string.
	 * @return string Sanitized CSS string.
	 */
	public static function sanitize_custom_css( string $css ): string {
		do {
			$previous = $css;
			$css      = preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $css ) ?? $css;
			$css      = preg_replace( '#</?(?:style|script)\b[^>]*>?#i', '', $css ) ?? $css;
		} while ( $css !== $previous );

		return preg_replace( '#</(?=\s*[a-z])#i', '<\/', $css ) ?? $css;
	}
}
