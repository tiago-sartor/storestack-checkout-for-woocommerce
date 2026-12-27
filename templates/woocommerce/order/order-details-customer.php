<?php
/**
 * Order Customer Details
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.7.0
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Settings;

defined( 'ABSPATH' ) || exit;


$storestack_checkout_settings = Settings::get_stored_settings();
$order_info_message_enabled   = ! empty( $storestack_checkout_settings['enable_order_info_message'] ) ? (string) $storestack_checkout_settings['enable_order_info_message'] : 'yes';
?>

<div class="woocommerce-customer-details space-y-4">

	<h2 class="text-lg font-semibold">
		<?php esc_html_e( 'Customer details', 'storestack-checkout-for-woocommerce' ); ?>
	</h2>

	<?php if ( 'yes' === $order_info_message_enabled ) : ?>
		<div class="order-info-message text-sm">
			<?php
			$order_info_message = ! empty( $storestack_checkout_settings['order_info_message'] ) ? (string) $storestack_checkout_settings['order_info_message'] : '';
			if ( ! empty( $order_info_message ) ) {
				echo wp_kses_post( $order_info_message );
			} else {
				esc_html_e( 'Review the information below carefully. If you need to correct any details, please contact us as soon as possible.', 'storestack-checkout-for-woocommerce' );
			}
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'storestack_checkout_before_order_info' ); ?>

	<div class="order-info-table overflow-x-auto rounded-lg border border-neutral-300 bg-white">
		<table class="w-full table-auto text-sm">
			<tbody class="divide-y divide-neutral-300">
				<tr>
					<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'E-mail', 'storestack-checkout-for-woocommerce' ); ?></th>
					<td class="break-all p-4 align-top"><?php echo esc_html( $order->get_billing_email() ); ?></td>
				</tr>
				<?php
				$billing_cellphone = $order->get_meta( '_billing_cellphone', true );
				$billing_phone     = $order->get_billing_phone();
				if ( $billing_cellphone ) :
					?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Mobile Phone', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo esc_html( $billing_cellphone ); ?></td>
					</tr>
				<?php elseif ( $billing_phone ) : ?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Phone', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo esc_html( $billing_phone ); ?></td>
					</tr>
				<?php endif; ?>
				<?php
				$show_shipping_address = wc_shipping_enabled()
					&& ! wc_ship_to_billing_address_only()
					&& $order->needs_shipping_address()
					&& $order->has_shipping_address();
				?>
				<tr>
					<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap">
						<?php
						if ( $show_shipping_address ) :
							esc_html_e( 'Shipping', 'storestack-checkout-for-woocommerce' );
						else :
							esc_html_e( 'Billing', 'storestack-checkout-for-woocommerce' );
						endif;
						?>
					</th>
					<td class="p-4 align-top">
						<address class="not-italic!">
							<?php
							if ( $show_shipping_address ) :
								echo wp_kses_post( $order->get_formatted_shipping_address( esc_html__( 'N/A', 'storestack-checkout-for-woocommerce' ) ) );
								do_action( 'woocommerce_order_details_after_customer_address', 'shipping', $order );
							else :
								echo wp_kses_post( $order->get_formatted_billing_address( esc_html__( 'N/A', 'storestack-checkout-for-woocommerce' ) ) );
								do_action( 'woocommerce_order_details_after_customer_address', 'billing', $order );
							endif;
							?>
						</address>
					</td>
				</tr>
				<?php if ( $order->get_customer_note() ) : ?>
					<tr>
						<th scope="row" class="w-px p-4 text-left align-top font-medium whitespace-nowrap"><?php esc_html_e( 'Additional Info', 'storestack-checkout-for-woocommerce' ); ?></th>
						<td class="p-4 align-top"><?php echo nl2br( esc_html( wc_wptexturize_order_note( $order->get_customer_note() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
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

	<?php do_action( 'woocommerce_order_details_after_customer_details', $order ); ?>

</div>