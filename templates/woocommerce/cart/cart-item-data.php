<?php
/**
 * Cart item data (when outputting non-flat)
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     2.4.0
 */

declare(strict_types=1);
defined( 'ABSPATH' ) || exit;
?>

<div class="mt-0.5 space-y-0.5">
	<?php foreach ( $item_data as $data ) : ?>
		<p class="text-xs">
			<span class="text-neutral-500"><?php echo wp_kses_post( $data['key'] ); ?>:</span>
			<span class="font-medium text-neutral-700"><?php echo esc_html( wp_strip_all_tags( $data['display'] ) ); ?></span>
		</p>
	<?php endforeach; ?>
</div>