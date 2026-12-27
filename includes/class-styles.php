<?php
/**
 * Dynamic checkout style generation.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Class Styles.
 *
 * Handles dynamic CSS rendering based on user-defined plugin settings.
 *
 * Generates and injects CSS custom properties (variables) and styling rules
 * based on colors and options configured in the plugin's settings.
 */
class Styles {

	/**
	 * Initialize style hooks.
	 */
	public function __construct() {
		// Enqueue custom styles right after checkout styles are enqueued.
		add_action( 'storestack_checkout_enqueue_scripts', array( $this, 'enqueue_custom_styles' ) );
		add_action( 'storestack_thankyou_enqueue_scripts', array( $this, 'enqueue_custom_styles' ) );
	}

	/**
	 * Generate the CSS rules based on the user-defined settings.
	 *
	 * @return string
	 */
	public function generate_css(): string {
		$defaults = Settings::get_default_settings();
		$settings = Settings::get_stored_settings();

		// Sanitize colors, falling back to defaults when empty or invalid.
		$primary_color       = Helpers::sanitize_color( (string) $settings['primary_color'], $defaults['primary_color'] );
		$primary_hover_color = Helpers::sanitize_color( (string) $settings['primary_hover_color'], $defaults['primary_hover_color'] );
		$primary_text_color  = Helpers::sanitize_color( (string) $settings['primary_text_color'], $defaults['primary_text_color'] );
		$accent_color        = Helpers::sanitize_color( (string) $settings['accent_color'], $defaults['accent_color'] );
		$link_color          = Helpers::sanitize_color( (string) $settings['link_color'], $defaults['link_color'] );
		$link_hover          = Helpers::sanitize_color( (string) $settings['link_hover'], $defaults['link_hover'] );
		$header_bg_color     = Helpers::sanitize_color( (string) $settings['header_bg_color'], $defaults['header_bg_color'] );
		$header_text_color   = Helpers::sanitize_color( (string) $settings['header_text_color'], $defaults['header_text_color'] );
		$footer_text_color   = Helpers::sanitize_color( (string) $settings['footer_text_color'], $defaults['footer_text_color'] );

		// Sanitize dimensions, falling back to defaults when empty or invalid.
		$button_radius = Helpers::sanitize_dimension( (string) $settings['button_radius'], $defaults['button_radius'] );
		$input_radius  = Helpers::sanitize_dimension( (string) $settings['input_radius'], $defaults['input_radius'] );

		// Sanitize custom CSS.
		$custom_css = Helpers::sanitize_custom_css( (string) $settings['custom_css'] );

		ob_start();
		?>
		:root {
			--sscfw-primary-color: <?php echo esc_attr( $primary_color ); ?>;
			--sscfw-primary-hover-color: <?php echo esc_attr( $primary_hover_color ); ?>;
			--sscfw-primary-text-color: <?php echo esc_attr( $primary_text_color ); ?>;
			--sscfw-accent-color: <?php echo esc_attr( $accent_color ); ?>;
			--sscfw-link-color: <?php echo esc_attr( $link_color ); ?>;
			--sscfw-link-hover: <?php echo esc_attr( $link_hover ); ?>;
			--sscfw-header-bg: <?php echo esc_attr( $header_bg_color ); ?>;
			--sscfw-header-text-color: <?php echo esc_attr( $header_text_color ); ?>;
			--sscfw-footer-text-color: <?php echo esc_attr( $footer_text_color ); ?>;
			--sscfw-button-radius: <?php echo esc_attr( $button_radius ); ?>;
			--sscfw-input-radius: <?php echo esc_attr( $input_radius ); ?>;
		}

		@layer base {
			/* Form inputs and controls */        
			.form-row input,
			.form-row select,
			.form-row textarea {
				border-radius: var(--sscfw-input-radius);
			}
			.form-row input:focus,
			.form-row select:focus,
			.form-row textarea:focus {
				border-color: var(--sscfw-accent-color);
				outline-color: var(--sscfw-accent-color);
			}

			/* Links */
			.woocommerce-checkout a {
				color: var(--sscfw-link-color);
			}
			.woocommerce-checkout a:hover {
				color: var(--sscfw-link-hover);
			}
		}

		<?php if ( ! empty( $custom_css ) ) : ?>
			/* User-defined Custom CSS */
			<?php echo $custom_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Custom CSS is sanitized before output. ?>
		<?php endif; ?>
		
		<?php
		$css = (string) ob_get_clean();

		// Trim per-line indentation without collapsing spaces inside quoted CSS strings.
		$css = trim( preg_replace( '/^\s+|\s+$/m', '', $css ) ?? $css );

		/**
		 * Filters the rendered CSS styles before output.
		 *
		 * Allows developers to customize or append to the generated CSS.
		 *
		 * @since 1.0.0
		 *
		 * @param string $css      Generated CSS rules.
		 * @param array  $settings Style settings array.
		 */
		$filtered_css = apply_filters( 'storestack_checkout_custom_styles', $css, $settings );

		return is_string( $filtered_css ) ? Helpers::sanitize_custom_css( $filtered_css ) : $css;
	}

	/**
	 * Enqueue dynamic custom styles onto the plugin's stylesheet handle.
	 */
	public function enqueue_custom_styles(): void {
		$css = $this->generate_css();

		if ( ! empty( $css ) && wp_style_is( Checkout::STYLE_HANDLE, 'enqueued' ) ) {
			wp_add_inline_style( Checkout::STYLE_HANDLE, $css );
		}
	}
}
