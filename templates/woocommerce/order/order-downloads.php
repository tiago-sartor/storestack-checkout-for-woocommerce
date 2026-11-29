<?php
/**
 * Order Downloads.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.3.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

if ( ! isset( $order ) ) {
	return;
}

/**
 * Determines if the order downloads table should be shown (in the context of the order details
 * template).
 *
 * By default, this is true if the order has at least one dowloadable items and download is permitted
 * (which is partly determined by the order status). For special cases, though, this can be overridden
 * and the downloads table can be forced to render (or forced not to render).
 *
 * @since 8.5.0
 *
 * @param bool     $show_downloads If the downloads table should be shown.
 * @param WC_Order $order          The related order.
 */
$show_downloads = apply_filters( 'woocommerce_order_downloads_table_show_downloads', ( $order->has_downloadable_item() && $order->is_download_permitted() ), $order );
$downloads      = $order->get_downloadable_items();

if ( $show_downloads && ! empty( $downloads ) ) :
	?>

	<section class="woocommerce-order-downloads space-y-4">

		<h2 class="woocommerce-order-downloads__title text-lg font-semibold">
			<?php esc_html_e( 'Downloads', 'woocommerce' ); ?>
		</h2>

		<div class="order-downloads-table overflow-x-auto rounded-lg border border-neutral-300">
			<table class="woocommerce-table woocommerce-table--order-downloads shop_table shop_table_responsive order_details w-full table-auto text-left text-sm">
				<thead class="border-b border-neutral-300 bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-600">
					<tr>
						<?php foreach ( wc_get_account_downloads_columns() as $column_id => $column_name ) : ?>
							<th scope="col" class="<?php echo esc_attr( $column_id ); ?> px-4 py-3 sm:px-5 font-semibold text-neutral-600 <?php echo 'download-file' === $column_id ? 'text-right' : 'text-left'; ?>">
								<span class="nobr"><?php echo esc_html( $column_name ); ?></span>
							</th>
						<?php endforeach; ?>
					</tr>
				</thead>

				<tbody class="divide-y divide-neutral-200 bg-white">
					<?php foreach ( $downloads as $download ) : ?>
						<tr class="transition-colors hover:bg-neutral-50/60">
							<?php foreach ( wc_get_account_downloads_columns() as $column_id => $column_name ) : ?>
								<td class="<?php echo esc_attr( $column_id ); ?> px-4 py-3.5 sm:px-5 sm:py-4 align-middle text-sm <?php echo 'download-file' === $column_id ? 'text-right whitespace-nowrap' : ( 'download-remaining' === $column_id || 'download-expires' === $column_id ? 'whitespace-nowrap text-neutral-600' : 'text-neutral-900' ); ?>" data-title="<?php echo esc_attr( $column_name ); ?>">
									<?php
									if ( has_action( 'woocommerce_account_downloads_column_' . $column_id ) ) {
										do_action( 'woocommerce_account_downloads_column_' . $column_id, $download );
									} else {
										switch ( $column_id ) {
											case 'download-product':
												if ( ! empty( $download['product_url'] ) ) {
													echo '<a href="' . esc_url( $download['product_url'] ) . '" class="font-medium hover:underline">' . esc_html( $download['product_name'] ) . '</a>';
												} else {
													echo '<span class="font-medium text-neutral-900">' . esc_html( $download['product_name'] ) . '</span>';
												}
												break;
											case 'download-file':
												echo '<a href="' . esc_url( $download['download_url'] ) . '" class="woocommerce-MyAccount-downloads-file inline-flex items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-semibold text-white! shadow-xs hover:bg-neutral-800 active:bg-black transition duration-200 whitespace-nowrap" role="button">' .
													'<svg class="size-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>' .
													'<span>' . esc_html( $download['download_name'] ) . '</span>' .
												'</a>';
												break;
											case 'download-remaining':
												echo is_numeric( $download['downloads_remaining'] )
													? '<span class="font-medium text-neutral-700">' . esc_html( (string) $download['downloads_remaining'] ) . '</span>'
													: '<span class="text-base font-semibold text-neutral-500" title="' . esc_attr__( 'Unlimited', 'woocommerce' ) . '">&infin;</span>';
												break;
											case 'download-expires':
												if ( ! empty( $download['access_expires'] ) ) {
													echo '<time class="text-neutral-700" datetime="' . esc_attr( date( 'Y-m-d', strtotime( (string) $download['access_expires'] ) ) ) . '" title="' . esc_attr( (string) strtotime( (string) $download['access_expires'] ) ) . '">' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( (string) $download['access_expires'] ) ) ) . '</time>';
												} else {
													echo '<span class="text-neutral-500">' . esc_html__( 'Never', 'woocommerce' ) . '</span>';
												}
												break;
										}
									}
									?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<?php
endif;
