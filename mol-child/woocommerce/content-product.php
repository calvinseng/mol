<?php
/**
 * Product card in loops — one card design everywhere (see mol_card()).
 *
 * @package MOL
 */
defined( 'ABSPATH' ) || exit;
global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}
echo '<li class="mol-grid__item">' . mol_card( $product ) . '</li>'; // phpcs:ignore
