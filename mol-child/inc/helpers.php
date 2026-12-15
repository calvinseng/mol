<?php
/**
 * Shared helpers: logo, icons, contact links, product card.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Collapse whitespace between tags so wpautop can't inject <p>/<br> into shortcode output. */
function mol_min( string $html ): string {
	return trim( preg_replace( '/>\s+</', '><', $html ) );
}

/** Inline logo (white text follows currentColor; teal/sky swoosh keeps brand colours). */
function mol_logo( string $class = 'mol-logo' ): string {
	static $svg = null;
	if ( null === $svg ) {
		$svg = (string) file_get_contents( MOL_DIR . '/assets/img/logo.svg' );
	}
	return str_replace( '<svg ', '<svg class="' . esc_attr( $class ) . '" focusable="false" ', $svg );
}

/** Thin-line icons (stroke = currentColor). */
function mol_icon( string $name, int $size = 20 ): string {
	$p = [
		'menu'    => '<path d="M3 7h18M3 12h18M3 17h18"/>',
		'bag'     => '<path d="M5 8h14l-1.2 12.5H6.2L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'search'  => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
		'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
		'phone'   => '<path d="M5 4h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 6.1 6.1l1.4-2.3L20 15.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4Z"/>',
		'mail'    => '<rect x="3" y="5.5" width="18" height="13" rx="1"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
		'pin'     => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'clock'   => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'arrow'   => '<path d="M4 12h16M14 6l6 6-6 6"/>',
		'chev'    => '<path d="m9 6 6 6-6 6"/>',
		'chevd'   => '<path d="m6 9 6 6 6-6"/>',
		'plus'    => '<path d="M12 5v14M5 12h14"/>',
		'minus'   => '<path d="M5 12h14"/>',
		'trash'   => '<path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13"/>',
		'check'   => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'feather' => '<path d="M20 4c-7 0-13 5-13 13v3"/><path d="M7 17c5 0 9-3 10-9"/><path d="M11 13h5"/>',
		'chisel'  => '<path d="m14 4 6 6-9.5 9.5H4.5v-6L14 4Z"/><path d="m11 7 6 6"/>',
		'shield'  => '<path d="M12 3 4.5 6v6c0 4.3 3.2 8 7.5 9 4.3-1 7.5-4.7 7.5-9V6L12 3Z"/><path d="m8.8 12 2.2 2.2 4.2-4.4"/>',
		'truck'   => '<path d="M3 6.5h11v9.5H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17" cy="17.5" r="1.7"/>',
		'leaf'    => '<path d="M5 19C5 10 10 5 20 4c-1 10-6 15-15 15Z"/><path d="M5 19 13 11"/>',
		'heart'   => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10Z"/>',
		'lotus'   => '<path d="M12 19c-4 0-8-2-9-6 3 0 5.5 1 7 3M12 19c4 0 8-2 9-6-3 0-5.5 1-7 3M12 19c-2.2-2-3-4.7-3-7.5S10 6 12 4c2 2 3 4.7 3 7.5S14.2 17 12 19Z"/>',
		'cross'   => '<path d="M12 3v18M7 8.5h10"/>',
		'circle'  => '<circle cx="12" cy="12" r="7.5"/><circle cx="12" cy="12" r="2"/>',
	];
	$brand = [
		'whatsapp'  => '<path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.8 14.1c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.7-.6-3-1.3-4.9-4.3-5.1-4.5-.1-.2-1.2-1.6-1.2-3s.8-2.2 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.3 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.2.1.7-.1 1.4Z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="17.5" cy="6.5" r="1.1" fill="currentColor"/>',
		'facebook'  => '<path fill="currentColor" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.5 1.6-1.5h1.7V4.4c-.3 0-1.3-.1-2.5-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.5V14h2.7v8h3.3Z"/>',
	];
	if ( isset( $brand[ $name ] ) ) {
		return '<svg class="mol-i" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true">' . $brand[ $name ] . '</svg>';
	}
	return '<svg class="mol-i" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
}

/** wa.me link with a prefilled message. */
function mol_wa( string $text = '' ): string {
	$n = mol_opt( 'whatsapp' );
	return 'https://wa.me/' . rawurlencode( $n ) . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

function mol_tel( string $number ): string {
	$d = preg_replace( '/\D/', '', $number );
	return 'tel:+' . ( 10 === strlen( $d ) && 0 === strpos( $d, '65' ) ? $d : '65' . $d );
}

/** Ornamental divider echoing the “~ … ~” of the logo strapline. */
function mol_rule(): string {
	return '<span class="mol-rule" aria-hidden="true"><span></span><svg width="22" height="10" viewBox="0 0 22 10"><path d="M1 6c3-4 6-4 10 0s7 4 10 0" fill="none" stroke="currentColor" stroke-width="1.2"/></svg><span></span></span>';
}

/** Section heading block. */
function mol_heading( string $eyebrow, string $title, string $lead = '', string $tag = 'h2', string $align = 'center' ): string {
	return '<header class="mol-head mol-head--' . esc_attr( $align ) . '">'
		. ( $eyebrow ? '<p class="mol-eyebrow">' . esc_html( $eyebrow ) . '</p>' : '' )
		. '<' . $tag . ' class="mol-title">' . wp_kses_post( $title ) . '</' . $tag . '>'
		. ( $lead ? '<p class="mol-lead">' . wp_kses_post( $lead ) . '</p>' : '' )
		. '</header>';
}

function mol_money( float $v ): string {
	return 'S$' . number_format( $v, $v == floor( $v ) ? 0 : 2 );
}

/** Lowest-level product category name, for the card eyebrow. */
function mol_product_kind( WC_Product $product ): string {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	usort( $terms, fn( $a, $b ) => (int) $b->parent <=> (int) $a->parent );
	return $terms[0]->name;
}

/**
 * What sort of service a product is: 'service' (exhumation, sea burial, ash scattering…),
 * 'commission' (opening ceremony / commemorative plaques), or '' for goods.
 */
function mol_service_kind( WC_Product $product ): string {
	$id = $product->get_id();
	if ( ! has_term( 'memorial-services', 'product_cat', $id ) ) {
		return '';
	}
	return has_term( 'memorial-plaques', 'product_cat', $id ) ? 'commission' : 'service';
}

/** Whether a product is sold online (has a price) or by enquiry. */
function mol_is_enquiry( WC_Product $product ): bool {
	return '' === $product->get_price();
}

/**
 * Prices are hidden site-wide at the client's request (11 Dec 2026): every product is by enquiry.
 * The prices stay stored in WooCommerce; define MOL_SHOW_PRICES as true in wp-config.php to bring them back.
 */
function mol_prices_on(): bool {
	return defined( 'MOL_SHOW_PRICES' ) && MOL_SHOW_PRICES;
}

function mol_enquiry_text( WC_Product $product ): string {
	return sprintf( "Hello Memories Of Life, I'd like to ask about the %s (%s): %s", $product->get_name(), $product->get_sku(), get_permalink( $product->get_id() ) );
}

/** One product card used everywhere (loops, rails, related). */
function mol_card( WC_Product $product, array $args = [] ): string {
	$id   = $product->get_id();
	$url  = get_permalink( $id );
	$name = $product->get_name();
	$enq  = mol_is_enquiry( $product );
	$lazy = empty( $args['eager'] ) ? 'lazy' : 'eager';
	$img  = $product->get_image( 'woocommerce_thumbnail', [ 'loading' => $lazy, 'decoding' => 'async', 'class' => 'mol-card__img' ] );
	$alt  = '';
	$gal  = $product->get_gallery_image_ids();
	if ( $gal ) {
		$alt = wp_get_attachment_image( $gal[0], 'woocommerce_thumbnail', false, [ 'loading' => 'lazy', 'class' => 'mol-card__img mol-card__img--alt', 'alt' => '' ] );
	}
	$price = ! mol_prices_on() ? '' : ( $enq
		? '<span class="mol-price is-request">Price on request</span>'
		: '<span class="mol-price">' . esc_html( mol_money( (float) wc_get_price_to_display( $product ) ) ) . '</span>' );

	if ( $enq ) {
		$cta = '<a class="mol-card__cta" href="' . esc_url( mol_wa( mol_enquiry_text( $product ) ) ) . '" target="_blank" rel="noopener">' . mol_icon( 'whatsapp', 15 ) . '<span>Enquire</span></a>';
	} elseif ( $product->is_purchasable() && $product->is_in_stock() ) {
		$cta = '<button type="button" class="mol-card__cta" data-mol-add="' . $id . '">' . mol_icon( 'bag', 15 ) . '<span>Add to cart</span></button>';
	} else {
		$cta = '<a class="mol-card__cta" href="' . esc_url( $url ) . '"><span>View</span></a>';
	}

	return '<article class="mol-card">'
		. '<a class="mol-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . $alt . '</a>'
		. '<div class="mol-card__body">'
		. '<p class="mol-card__kind">' . esc_html( mol_product_kind( $product ) ) . '</p>'
		. '<h3 class="mol-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></h3>'
		. '<div class="mol-card__foot' . ( $price ? '' : ' is-enquiry' ) . '">' . $price . $cta . '</div>'
		. '</div></article>';
}

/** Horizontal rail of cards. */
function mol_rail( array $products, string $label ): string {
	if ( ! $products ) {
		return '';
	}
	$items = '';
	foreach ( $products as $p ) {
		$items .= '<li class="mol-rail__item">' . mol_card( $p ) . '</li>';
	}
	return '<div class="mol-rail" data-mol-rail>'
		. '<ul class="mol-rail__track" aria-label="' . esc_attr( $label ) . '">' . $items . '</ul>'
		. '<div class="mol-rail__nav"><button type="button" class="is-prev" aria-label="Previous">' . mol_icon( 'arrow', 18 ) . '</button>'
		. '<span class="mol-rail__bar"><span></span></span>'
		. '<button type="button" class="is-next" aria-label="Next">' . mol_icon( 'arrow', 18 ) . '</button></div>'
		. '</div>';
}

function mol_cat_link( string $slug ): string {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t ? (string) get_term_link( $t ) : home_url( '/shop/' );
}

/** Product permalink by SKU, falling back to a category. */
function mol_sku_link( string $sku, string $fallback_cat = '' ): string {
	$id = function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( $sku ) : 0;
	return $id ? (string) get_permalink( $id ) : mol_cat_link( $fallback_cat );
}

/** GoldenFlower partner catalogue, where the art-glass keepsake jewellery range is browsed. */
function mol_artglass_url(): string {
	return 'https://goldenflower.com.sg/en/';
}

/** target/rel attributes for links that leave the site. */
function mol_ext( string $url ): string {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	return $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ? ' target="_blank" rel="noopener"' : '';
}

function mol_tag_link( string $slug ): string {
	$t = get_term_by( 'slug', $slug, 'product_tag' );
	return $t ? (string) get_term_link( $t ) : home_url( '/shop/' );
}

function mol_img( string $file ): string {
	$path = MOL_DIR . '/assets/img/' . $file;
	return esc_url( MOL_URI . '/assets/img/' . $file . ( file_exists( $path ) ? '?v=' . filemtime( $path ) : '' ) );
}
