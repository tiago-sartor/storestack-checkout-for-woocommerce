<?php
/**
 * Main custom checkout page template.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined( 'ABSPATH' ) || exit;


$default_header_template = SSCFW_PLUGIN_PATH . 'templates/header.php';

/**
 * Filters the path used to render the checkout header template.
 *
 * @since 1.0.0
 *
 * @param string $template_path Path to the template file.
 */
$filtered_header_template = apply_filters('storestack_checkout_header_template', $default_header_template);
?>


<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

    <?php wp_body_open(); ?>

    <?php require_once file_exists($filtered_header_template) ? $filtered_header_template : $default_header_template; ?>

    <main class="relative size-full">
        <?php
        while (have_posts()) {
            the_post();
            the_content();
        }
        ?>
    </main>

    <?php wp_footer(); ?>

</body>

</html>