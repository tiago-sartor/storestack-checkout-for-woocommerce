<?php
/**
 * Order details
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.9.0
 *
 * @var bool $show_downloads Controls whether the downloads table should be rendered.
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

$order = wc_get_order( $order_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

if ( ! $order ) {
	return;
}

$order_items        = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
$show_purchase_note = $order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', array( 'completed', 'processing' ) ) );
?>

<div class="woocommerce-order-details">

	<h2 class="woocommerce-order-details__title mb-4 flex items-center justify-start gap-2 text-lg font-semibold lg:my-6">
		<svg class="mb-0.75 size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
			<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
		</svg>
		<?php esc_html_e( 'Order details', 'woocommerce' ); ?>
	</h2>

	<?php do_action( 'woocommerce_order_details_before_order_table', $order ); ?>

	<div class="border border-neutral-300 divide-y divide-neutral-300 rounded-xl">
		<ul class="pt-3 px-4 woocommerce-table woocommerce-table--order-details shop_table order_details">
			<?php
			do_action( 'woocommerce_order_details_before_order_table_items', $order );

			foreach ( $order_items as $item_id => $item ) :
				$_product          = $item->get_product();
				$product_thumbnail = $_product ? apply_filters( 'woocommerce_order_item_thumbnail', $_product->get_image(), $item ) : '';
				?>

				<li class="woocommerce-table__line-item order_item flex py-3.5 text-sm gap-6">
					<div class="relative flex size-16 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white p-0.5 shadow-xs lg:size-20">
						<div class="flex size-full items-center justify-center overflow-clip rounded-md [&_img]:size-full [&_img]:object-cover">
							<?php echo wp_kses_post( $product_thumbnail ); ?>
						</div>
						<span class="absolute top-0 right-0 z-10 flex size-5.5 translate-x-11/25 -translate-y-11/25 items-center justify-center rounded-full bg-neutral-800 px-1 text-xs font-semibold text-white">
							<?php echo esc_html( $item->get_quantity() ); ?>
						</span>
					</div>

					<div class="flex flex-1 flex-nowrap items-start justify-between gap-4">

						<div class="flex flex-col">
							<h4 class="truncate font-medium text-wrap">
								<?php echo wp_kses_post( $item->get_name() ); ?>
							</h4>

							<?php
							$meta_data = $item->get_all_formatted_meta_data();
							if ( $meta_data ) :
								?>
								<div class="mt-0.5 space-y-0.5">
									<?php do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false ); ?>

									<?php foreach ( $meta_data as $meta_id => $meta ) : ?>
										<p class="text-xs font-medium">
											<span class="text-neutral-500"><?php echo esc_html( $meta->display_key ); ?>:</span>
											<span><?php echo esc_html( wp_strip_all_tags( $meta->display_value ) ); ?></span>
										</p>
									<?php endforeach; ?>

									<?php do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false ); ?>
								</div>
							<?php endif; ?>
						</div>

						<p class="font-medium whitespace-nowrap shrink-0">
							<?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?>
						</p>

					</div>
				</li>

				<?php
			endforeach;
			do_action( 'woocommerce_order_details_after_order_table_items', $order );
			?>
		</ul>

		<div class="text-sm p-4 space-y-3">

			<?php
			$totals = $order->get_order_item_totals();

			$exclude_taxes = \Automattic\WooCommerce\Enums\TaxDisplayMode::EXCLUSIVE === get_option( 'woocommerce_tax_display_cart' );

			$ordered_rows = array(
				'subtotal',
				'discount',
				'fees',
				'shipping',
				'taxes',
				'other', // gateway fees, gift cards, store credit, etc.
				'refunds',
				'total',
			);
			?>

			<div class="subtotal flex items-center justify-between">
				<span class="text-left"><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></span>
				<span class="text-right font-medium whitespace-nowrap"><?php echo wp_kses_post( $order->get_subtotal_to_display() ); ?></span>
			</div>

			<?php if ( (float) $order->get_discount_total() > 0 ) : ?>
				<div class="discount flex items-center justify-between">
					<span class="text-left"><?php esc_html_e( 'Discount', 'woocommerce' ); ?></span>
					<span class="text-right font-medium whitespace-nowrap text-emerald-600"><?php echo wp_kses_post( '-' . $order->get_discount_to_display() ); ?></span>
				</div>
			<?php endif; ?>

			<?php foreach ( $order->get_fees() as $fee ) : ?>
				<?php $fee_value = $exclude_taxes ? (float) $fee->get_total() : (float) $fee->get_total() + (float) $fee->get_total_tax(); ?>
				<div class="fee <?php echo 'fee_' . esc_attr( $fee->get_id() ); ?> flex items-center justify-between">
					<span class="text-left"><?php echo esc_html( $fee->get_name() ); ?></span>
					<span class="text-right font-medium whitespace-nowrap <?php echo $fee_value < 0 ? 'text-emerald-600' : ''; ?>"><?php echo wp_kses_post( wc_price( $fee_value, array( 'currency' => $order->get_currency() ) ) ); ?></span>
				</div>
			<?php endforeach; ?>
			
			<?php $shipping_method = $order->get_shipping_method(); ?>
			<?php if ( $shipping_method ) : ?>
				<?php $shipping_total = $exclude_taxes ? (float) $order->get_shipping_total() : (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(); ?>
				<div class="shipping flex flex-col">
					<div class="flex items-center justify-between">
						<span class="text-left"><?php esc_html_e( 'Shipping', 'woocommerce' ); ?></span>
						<span class="text-right font-medium whitespace-nowrap"><?php echo wp_kses_post( $shipping_total > 0 ? $order->get_shipping_to_display() : __( 'Free', 'woocommerce' ) ); ?></span>
					</div>
					<span class="shipping_method mt-1.5 w-fit border border-neutral-200 bg-amber-50 px-1.5 py-0.5 text-xs rounded-sm"><?php echo esc_html( $shipping_method ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( wc_tax_enabled() && $exclude_taxes ) : // When taxes are excluded they need to be listed separately. ?>
				<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
					<?php foreach ( $order->get_tax_totals() as $code => $tax ) : ?>
						<div class="tax <?php echo esc_attr( 'tax-' . sanitize_title( $code ) ); ?> flex items-center justify-between">
							<span class="text-left"><?php echo esc_html( $tax->label ); ?></span>
							<span class="text-right font-medium whitespace-nowrap"><?php echo wp_kses_post( $tax->formatted_amount ); ?></span>
						</div>
					<?php endforeach; ?>
				<?php else : ?>
					<div class="tax-total flex items-center justify-between">
						<span class="text-left"><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
						<span class="text-right font-medium whitespace-nowrap"><?php echo wp_kses_post( wc_price( $order->get_total_tax( 'edit' ), array( 'currency' => $order->get_currency() ) ) ); ?></span>
					</div>
				<?php endif; ?>
			<?php endif; ?>

		</div>
        
		<?php
		$refunds = $order->get_refunds();
		if ( $refunds ) :
		?>
		<div class="refunds text-sm p-4 space-y-3">
			<?php foreach ( $order->get_refunds() as $id => $refund ) : ?>
            <div class="flex flex-col">
				<div class="refund <?php echo esc_attr( 'refund_' . $id ); ?> flex items-center justify-between">
					<span><?php esc_html_e( 'Refund', 'woocommerce' ); ?></span>
					<span class="text-right font-medium whitespace-nowrap text-emerald-600"><?php echo wp_kses_post( wc_price( '-' . $refund->get_amount(), array( 'currency' => $order->get_currency() ) ) ); ?></span>
				</div>                
                <?php if ( $refund->get_reason() ) : ?>
                    <span class="refund_reason mt-1.5 w-fit border border-neutral-200 bg-green-50 px-1.5 py-0.5 text-xs rounded-sm"><?php echo wp_kses_post( trim( $refund->get_reason() ) ); ?></span>
                <?php endif; ?>
            </div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		

		<div class="order-total flex items-center justify-between p-4 font-semibold">
			<span class="text-base"><?php esc_html_e( 'Total', 'woocommerce' ); ?></span>

			<div class="flex items-baseline gap-1.5">
				<span class="text-xs text-neutral-500 uppercase tracking-wider"><?php echo esc_html( $order->get_currency() ); ?></span>
				<span class="text-lg tracking-tight whitespace-nowrap [&_del]:text-sm [&_ins]:no-underline">
					<?php echo wp_kses_post( $order->get_formatted_order_total( get_option( 'woocommerce_tax_display_cart' ) ) ); ?>
				</span>
			</div>
		</div>
	</div>

	<?php do_action( 'woocommerce_order_details_after_order_table', $order ); ?>

</div>

<?php
/**
 * Action hook fired after the order details.
 *
 * @since 4.4.0
 * @param WC_Order $order Order data.
 */
do_action( 'woocommerce_after_order_details', $order );
