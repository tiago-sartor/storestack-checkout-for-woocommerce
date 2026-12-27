<?php
/**
 * Thankyou page
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 *
 * @var WC_Order $order
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Settings;
use StoreStackCheckoutForWooCommerce\ThankYou;

defined( 'ABSPATH' ) || exit;


$storestack_checkout_settings = Settings::get_stored_settings();
$thankyou_message_enabled     = ! empty( $storestack_checkout_settings['enable_thankyou_message'] ) ? (string) $storestack_checkout_settings['enable_thankyou_message'] : 'no';

$status = $order->get_status();
$status_class = match ( $status ) {
    'processing'            => 'bg-emerald-50 text-emerald-700 border-emerald-700',
    'pending', 'on-hold'    => 'bg-yellow-50 text-yellow-700 border-yellow-700',
    'completed', 'refunded' => 'bg-blue-50 text-blue-700 border-blue-700',
    'cancelled', 'failed'   => 'bg-red-50 text-red-700 border-red-700',
    default                 => 'bg-neutral-50 text-neutral-700 border-neutral-700',
};
?>

<div class="woocommerce-order">

	<?php
	if ( $order ) :

		do_action( 'woocommerce_before_thankyou', $order->get_id() );
		?>
		<div class="relative grid grid-cols-1 lg:grid-cols-5 lg:items-start lg:gap-12 xl:gap-18">

			<!-- Left Column: Confirmation & Customer Details -->
			<div class="lg:col-span-3 space-y-6">

				<?php if ( $order->has_status( 'failed' ) ) : ?>

					<?php
					$default_order_failed_text = esc_html__( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'storestack-checkout-for-woocommerce' );

					/**
					 * Filters the message shown when an order has failed.
					 *
					 * @param string   $message The failed order message.
					 * @param WC_Order $order   The failed order.
					 *
					 * @since 11.2.0
					 */
					$order_failed_text = apply_filters( 'woocommerce_thankyou_order_failed_text', $default_order_failed_text, $order );
					$order_failed_text = is_string( $order_failed_text ) ? $order_failed_text : $default_order_failed_text;
					?>

					<div class="thankyou-order-failed flex flex-col items-center justify-center gap-4 rounded-2xl border border-red-300 bg-red-50 p-6 text-center">
						<div class="flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-red-700 bg-red-100 text-red-700">
							<svg class="size-6.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
								<path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
							</svg>
						</div>
						<div>
							<h1 class="text-2xl text-red-800 font-bold">
								<?php esc_html_e( 'Order Failed', 'storestack-checkout-for-woocommerce' ); ?>
							</h1>
							<span class="text-xs text-red-700 font-bold tracking-wider uppercase">
								<?php /* translators: %s: Order number. */ ?>
								<?php printf( esc_html__( 'Order #%s', 'storestack-checkout-for-woocommerce' ), esc_html( $order->get_order_number() ) ); ?>
							</span>
						</div>

						<p class="text-sm text-red-700 leading-relaxed"><?php echo wp_kses_post( $order_failed_text ); ?></p>

						<div class="flex w-full flex-col items-center justify-center gap-3 pt-2 sm:flex-row">
							<a
								class="w-full rounded-(--sscfw-button-radius) bg-red-800 px-6 py-3 text-sm font-semibold text-white! hover:bg-red-900 sm:w-auto"
								href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"
								role="button">
								<?php esc_html_e( 'Pay', 'storestack-checkout-for-woocommerce' ); ?>
							</a>
							<?php if ( is_user_logged_in() ) : ?>
								<a
									class="w-full rounded-(--sscfw-button-radius) border border-neutral-300 bg-white px-6 py-3 text-sm font-medium text-neutral-900 hover:bg-neutral-50 sm:w-auto"
									href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"
									role="button">
									<?php esc_html_e( 'My account', 'storestack-checkout-for-woocommerce' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>

				<?php else : ?>

					<!-- Header with Checkmark -->
					<div class="thankyou-header flex items-center gap-4">
						<div class="thankyou-header__checkmark flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-emerald-600 bg-emerald-50 text-emerald-600">
							<svg class="size-7" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
								<path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
							</svg>
						</div>
						<div>
							<div class="flex flex-wrap items-center gap-2.5">
								<span class="thankyou-header__order-number text-xs font-medium tracking-wide uppercase">
									<?php /* translators: %s: Order number. */ ?>
									<?php printf( esc_html__( 'Order #%s', 'storestack-checkout-for-woocommerce' ), esc_html( $order->get_order_number() ) ); ?>
								</span>
								<span class="thankyou-header__order-status inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium leading-tight <?php echo esc_attr( $status_class ) ?>">
									<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
								</span>
							</div>
							<h1 class="thankyou-header__thankyou text-2xl sm:text-3xl font-bold tracking-tight mt-0.5">
								<?php echo esc_html( ThankYou::main_greeting( $order ) ); ?>
							</h1>
						</div>
					</div>

					<!-- Optional Subheading -->
					<?php if ( 'yes' === $thankyou_message_enabled ) : ?>
						<div class="thankyou-message rounded-lg border border-neutral-300 bg-neutral-50 p-6 text-sm font-medium text-neutral-700">
							<?php
							$thankyou_message = ! empty( $storestack_checkout_settings['thankyou_message'] ) ? (string) $storestack_checkout_settings['thankyou_message'] : '';

							if ( ! empty( $thankyou_message ) ) {
								echo wp_kses_post( $thankyou_message );
							} else {
								esc_html_e( 'Your order has been received and is being processed.', 'storestack-checkout-for-woocommerce' );
							}
							?>
						</div>
					<?php endif; ?>

				<?php endif; ?>

				<?php do_action( 'storestack_checkout_before_payment_info' ); ?>

				<div class="thankyou-payment-instructions text-sm space-y-4">
					<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
				</div>

				<?php do_action( 'storestack_checkout_after_payment_info' ); ?>

				<?php
				$show_downloads = apply_filters( 'woocommerce_order_downloads_table_show_downloads', ( $order->has_downloadable_item() && $order->is_download_permitted() ), $order );
				if ( $show_downloads ) {
					wc_get_template( 'order/order-downloads.php', array( 'downloads' => $order->get_downloadable_items() ) );
				}
				?>

				<?php
				// Guest orders also reach this template from the order tracking form, so a logged-out visitor needs the order key to see the address.
				$order_key             = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$show_customer_details = $order->get_user_id() === get_current_user_id() && ( is_user_logged_in() || ( $order instanceof WC_Order && hash_equals( $order->get_order_key(), $order_key ) ) );
				if ( $show_customer_details ) {                    
                    wc_get_template( 'order/order-details-customer.php', array( 'order' => $order ) );                    
                }
                ?>

				<!-- Action Buttons -->
				<div class="flex flex-col-reverse items-center justify-between gap-4 pt-4 sm:flex-row">
					<a
						class="mr-1.5 flex w-full items-center justify-center gap-1.5 py-2.5 text-center text-sm font-medium transition-colors sm:w-auto sm:justify-start sm:text-left"
						href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"
						role="button">
						<svg class="size-4 text-neutral-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
							<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
						</svg>
						<span><?php esc_html_e( 'Return to shop', 'storestack-checkout-for-woocommerce' ); ?></span>
					</a>

					<?php if ( is_user_logged_in() ) : ?>
						<a
							class="storestack-checkout-button-primary w-full rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-6 py-3.5 text-center text-sm font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-colors hover:bg-(--sscfw-primary-hover-color) sm:w-auto"
							href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"
							role="button">
							<?php esc_html_e( 'My account', 'storestack-checkout-for-woocommerce' ); ?>
						</a>
					<?php endif; ?>
				</div>

			</div>

			<!-- Right Column: Order Details / Items Summary -->
			<div class="lg:col-span-2 mt-8 lg:mt-0">
				<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
			</div>

		</div>

	<?php else : ?>

		<?php wc_get_template( 'checkout/order-received.php', array( 'order' => false ) ); ?>

		<a
			class="storestack-checkout-button-primary inline-block mt-8 w-full rounded-(--sscfw-button-radius) bg-(--sscfw-primary-color) px-6 py-3.5 text-center text-sm font-semibold text-(--sscfw-primary-text-color) shadow-sm transition-colors hover:bg-(--sscfw-primary-hover-color) sm:w-auto"
			href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"
			role="button">
			<?php esc_html_e( 'Return to shop', 'storestack-checkout-for-woocommerce' ); ?>
		</a>

	<?php endif; ?>

</div>
