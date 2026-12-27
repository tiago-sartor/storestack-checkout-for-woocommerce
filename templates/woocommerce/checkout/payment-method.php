<?php
/**
 * Output a single payment method
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     3.5.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?> relative transition-colors">

	<input
		class="input-radio absolute top-4.75 left-4 z-10 size-4.5 cursor-pointer accent-(--sscfw-accent-color) sm:left-5"
		id="payment_method_<?php echo esc_attr( $gateway->id ); ?>"
		type="radio"
		name="payment_method"
		value="<?php echo esc_attr( $gateway->id ); ?>"
		<?php checked( $gateway->chosen, true ); ?>
		data-order_button_text="<?php echo esc_attr( (string) $gateway->order_button_text ); ?>" />

	<label class="flex cursor-pointer items-center justify-between gap-3 p-4 pl-12 text-sm font-medium select-none sm:px-5 sm:pl-13" for="payment_method_<?php echo esc_attr( $gateway->id ); ?>">
		<span class="min-w-0"><?php echo wp_kses_post( $gateway->get_title() ); ?></span>
		<span class="payment-method-icon flex shrink-0 items-center gap-2 [&_img]:h-6 [&_img]:w-auto [&_img]:object-contain">
			<?php echo $gateway->get_icon(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The base icon attributes are escaped; the public filter intentionally allows HTML. */ ?>
		</span>
	</label>

	<?php if ( $gateway->has_fields() || $gateway->get_description() ) : ?>
		<div
			class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?> px-4 pb-4 text-sm leading-relaxed text-neutral-600 sm:px-5 sm:pb-5"
			<?php if ( ! $gateway->chosen ) : ?>
				style="display:none;"
			<?php endif; ?>>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>

</li>
