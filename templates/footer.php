<?php

/**
 * Footer for the custom checkout layout.
 *
 * @package StoreStackCheckoutForWooCommerce
 */

declare(strict_types=1);

namespace StoreStackCheckoutForWooCommerce;

defined('ABSPATH') || exit;

$sscfw_settings = get_option('sscfw_settings', array());
?>

<footer class="storestack-checkout-footer mt-6 border-t border-neutral-200 pt-4 lg:mt-10">

    <ul class="flex flex-col items-center justify-center gap-3 text-xs lg:flex-row lg:justify-start lg:gap-4">
        <?php if (get_permalink(wc_terms_and_conditions_page_id())) : ?>
            <li class="inline-flex">
                <a class="underline" href="<?php echo esc_url(get_permalink(wc_terms_and_conditions_page_id())); ?>">
                    <?php echo esc_html__('Terms and Conditions', 'storestack-checkout-for-woocommerce'); ?>
                </a>
            </li>
        <?php endif; ?>
        
        <?php if (get_privacy_policy_url()) : ?>
            <li class="inline-flex">
                <a class="underline" href="<?php echo esc_url(get_privacy_policy_url()); ?>">
                    <?php echo esc_html__('Privacy Policy', 'storestack-checkout-for-woocommerce'); ?>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <?php
    $footer_text_enabled = (is_array($sscfw_settings) && ! empty($sscfw_settings['enable_footer_text'])) ? (string) $sscfw_settings['enable_footer_text'] : 'yes';
    if ('yes' === $footer_text_enabled) :
    ?>
        <div class="flex flex-col items-center justify-center mt-6 text-xs font-light text-center lg:items-start lg:text-left">
            <?php
            $footer_text = (is_array($sscfw_settings) && ! empty($sscfw_settings['footer_text']))
                ? (string) $sscfw_settings['footer_text']
                : sprintf('&copy; %s %s. %s', gmdate('Y'), get_bloginfo('name'), __('All rights reserved.', 'storestack-checkout-for-woocommerce'));

            echo wp_kses_post($footer_text);
            ?>
        </div>
    <?php endif; ?>

</footer>