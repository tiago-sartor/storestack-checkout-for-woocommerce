<?php

/**
 * Order Customer Details
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/order/order-details-customer.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.7.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

$sscfw_settings             = get_option( 'sscfw_settings', array() );
$order_info_message_enabled = ! empty( $sscfw_settings['enable_order_info_message'] ) ? (string) $sscfw_settings['enable_order_info_message'] : 'yes';
?>

<div class="woocommerce-customer-details space-y-4">

	<h2 class="text-lg font-semibold">
		<?php esc_html_e( 'Customer details', 'woocommerce' ); ?>
	</h2>

	<?php if ( 'yes' === $order_info_message_enabled ) : ?>
		<p class="order-info-message text-sm">
			<?php
			$order_info_message = ! empty( $sscfw_settings['order_info_message'] ) ? (string) $sscfw_settings['order_info_message'] : '';
			if ( ! empty( $order_info_message ) ) {
				echo wp_kses_post( $order_info_message );
			} else {
				esc_html_e( 'Review the information below carefully. If you need to correct any details, please contact us as soon as possible.', 'storestack-checkout-for-woocommerce' );
			}
			?>
		</p>
	<?php endif; ?>

	<?php do_action( 'storestack_checkout_before_order_info' ); ?>

	<div class="order-info-table overflow-hidden rounded-lg border border-neutral-300 bg-white">
		<table class="w-full table-auto text-sm">
			<tbody class="divide-y divide-neutral-300">
				<tr>
					<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'E-mail', 'storestack-checkout-for-woocommerce' ); ?></th>
					<td class="break-all p-4 align-top"><?php echo esc_html( $order->get_billing_email() ); ?></td>
				</tr>
				<?php
				$billing_cellphone = $order->get_meta( '_billing_cellphone', true );
				if ( $billing_cellphone ) :
					?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Mobile Phone', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo esc_html( $billing_cellphone ); ?></td>
					</tr>
				<?php else : ?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Phone', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo esc_html( $order->get_billing_phone() ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap">
						<?php
						$show_shipping = wc_shipping_enabled() && $order->needs_shipping_address();
						if ( $show_shipping ) :
							esc_html_e( 'Shipping', 'woocommerce' );
						else :
							esc_html_e( 'Billing', 'woocommerce' );
						endif;
						?>
					</th>
					<td class="p-4 align-top">
						<address class="not-italic!">
							<?php
							$show_shipping_address = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address();
							if ( $show_shipping_address ) :
								echo wp_kses_post( $order->get_formatted_shipping_address( esc_html__( 'N/A', 'woocommerce' ) ) );
								do_action( 'woocommerce_order_details_after_customer_address', 'shipping', $order );
							else :
								echo wp_kses_post( $order->get_formatted_billing_address( esc_html__( 'N/A', 'woocommerce' ) ) );
								do_action( 'woocommerce_order_details_after_customer_address', 'billing', $order );
							endif;
							?>
						</address>
					</td>
				</tr>
				<?php if ( $order->get_customer_note() ) : ?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Additional Info', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo wp_kses_post( $order->get_customer_note() ); ?></td>
					</tr>
				<?php endif; ?>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Payment', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<?php do_action( 'storestack_checkout_after_order_info' ); ?>

</div>