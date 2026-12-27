<?php
/**
 * Template for additional checkout fields
 *
 * @package StoreStackCheckoutForWooCommerce
 * @version 1.0.0
 */

declare(strict_types=1);

use StoreStackCheckoutForWooCommerce\Settings;

defined( 'ABSPATH' ) || exit;


$settings            = Settings::get_stored_settings();
$order_notes_enabled = ! empty( $settings['enable_order_notes'] ) ? (string) $settings['enable_order_notes'] : 'yes';

do_action( 'woocommerce_before_order_notes', $checkout );

$order_fields = $checkout->get_checkout_fields( 'order' );
if ( ! empty( $order_fields ) ) :
	?>

	<div class="woocommerce-additional-fields__field-wrapper">
		<?php foreach ( $order_fields as $key => $field ) : ?>
			<?php
			if (
				'order_comments' === $key
				&& 'yes' === $order_notes_enabled
				&& apply_filters( 'woocommerce_enable_order_notes_field', 'yes' === get_option( 'woocommerce_enable_order_comments', 'yes' ) )
			) :
				$label       = $field['label'] ?? __( 'Order notes', 'storestack-checkout-for-woocommerce' );
				$placeholder = $field['placeholder'] ?? __( 'Notes about your order, e.g. special notes for delivery.', 'storestack-checkout-for-woocommerce' );
				$input_value = $checkout->get_value( $key ) ?? '';
				?>
				<label for="order-notes" class="peer inline-flex cursor-pointer items-center gap-3 text-sm transition-colors select-none hover:underline">
					<input
						id="order-notes"
						name="order-notes"
						class="size-4.5 cursor-pointer rounded-md border-neutral-300 accent-(--sscfw-accent-color)"
						type="checkbox"
						<?php checked( ! empty( $input_value ), true ); ?>
						value="1" />
					<span class="font-medium"><?php esc_html_e( 'Add order notes or instructions', 'storestack-checkout-for-woocommerce' ); ?></span>
				</label>

				<!-- Hidden by default; revealed when the checkbox above is checked via CSS peer pattern -->
				<div
					id="<?php echo esc_attr( $key ) . '_field'; ?>"
					class="my-4 hidden h-0 overflow-clip transition-all transition-discrete duration-300 ease-in-out [interpolate-size:allow-keywords] peer-has-[input:checked]:block! peer-has-[input:checked]:h-auto! peer-has-[input:checked]:starting:h-0!">
					<label class="sr-only" for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
					<textarea
						class="w-full p-3.5 text-base sm:text-sm bg-white border border-neutral-300 rounded-(--sscfw-input-radius) placeholder-neutral-400 focus:outline-none focus:border-(--sscfw-accent-color) focus:inset-ring-1 focus:inset-ring-(--sscfw-accent-color) transition-all shadow-2xs resize-y"
						name="<?php echo esc_attr( $key ); ?>"
						id="<?php echo esc_attr( $key ); ?>"
						rows="3"
						placeholder="<?php echo esc_attr( $placeholder ); ?>"><?php echo esc_textarea( (string) $input_value ); ?></textarea>
				</div>
				<?php
			elseif ( 'order_comments' !== $key ) :
				$field['placeholder'] = '';
				$field['label_class'] = array();
				$field['class'][]     = 'checkout-form-field';
				woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
			endif;
			?>
		<?php endforeach; ?>
	</div>

<?php endif; ?>

<?php
do_action( 'woocommerce_after_order_notes', $checkout );
