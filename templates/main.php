<?php
/**
 * Main template for the checkout and 'thank you' pages.
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;


$storestack_checkout_default_header_template = SSCFW_PLUGIN_PATH . 'templates/header.php';

/**
 * Filters the path used to render the checkout header template.
 *
 * @since 1.0.0
 *
 * @param string $template_path Path to the template file.
 */
$storestack_checkout_filtered_header_template = apply_filters( 'storestack_checkout_header_template', $storestack_checkout_default_header_template );

$storestack_checkout_use_contained_layout = is_order_received_page()
	|| ( is_checkout_pay_page() && ! Checkout::is_current_order_payable() );

$storestack_checkout_main_classes = $storestack_checkout_use_contained_layout
	? 'relative mx-auto w-full max-w-6xl px-4 py-4 sm:px-6 lg:px-10 lg:py-10'
	: 'relative size-full';
?>


<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

	<?php wp_body_open(); ?>

	<?php require_once file_exists( $storestack_checkout_filtered_header_template ) ? $storestack_checkout_filtered_header_template : $storestack_checkout_default_header_template; ?>

	<main class="<?php echo esc_attr( $storestack_checkout_main_classes ); ?>">

		<?php
		// Render the classic WooCommerce checkout/pay/order-received experience directly
		// so no additional blocks or theme content can leak into the distraction-free shell.
		echo \WC_Shortcodes::checkout( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WooCommerce checkout renderer.
		?>
        
	</main>

	<?php wp_footer(); ?>

</body>

</html>
