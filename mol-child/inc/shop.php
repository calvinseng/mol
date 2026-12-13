<?php
/**
 * Shop pages: product loops, archive header, single-product layout,
 * “price on request” enquiry flow and personalisation notes.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}, 20 );

// ── Loops ───────────────────────────────────────────────────────────────────
add_filter( 'woocommerce_product_loop_start', fn() => '<ul class="mol-grid mol-grid--4">', 99 );
add_filter( 'woocommerce_product_loop_end', fn() => '</ul>', 99 );
add_filter( 'loop_shop_per_page', fn() => 24, 20 );
add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );

// The IAS product points to its full landing page.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( $product && 'IAS' === $product->get_sku() ) {
		echo '<p class="mol-pdp__guide"><a class="mol-link" href="' . esc_url( home_url( '/inland-ash-scattering/' ) ) . '">Read our full guide to inland ash scattering ' . mol_icon( 'arrow', 14 ) . '</a></p>'; // phpcs:ignore
	}
}, 22 );

// No prices on the site (see mol_prices_on): blank every price, so nothing can be bought or shown —
// including product schema, the Store API and price sorting.
if ( ! mol_prices_on() ) {
	foreach ( [ 'price', 'regular_price', 'sale_price' ] as $f ) {
		add_filter( "woocommerce_product_get_{$f}", '__return_empty_string', 999 );
		add_filter( "woocommerce_product_variation_get_{$f}", '__return_empty_string', 999 );
	}
	add_filter( 'woocommerce_is_purchasable', '__return_false', 999 );
	add_filter( 'woocommerce_catalog_orderby', function ( $o ) {
		unset( $o['price'], $o['price-desc'] );
		return $o;
	} );
}
// Price HTML for products sold by enquiry.
add_filter( 'woocommerce_empty_price_html', fn() => mol_prices_on() ? '<span class="mol-price is-request">Price on request</span>' : '' );

// ── Search also matches SKUs (e.g. “PD1201”, “GL4-107”) ─────────────────────
add_filter( 'posts_search', function ( $search, $q ) {
	global $wpdb;
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || '' === $search ) {
		return $search;
	}
	$term = trim( (string) $q->get( 's' ) );
	if ( '' === $term ) {
		return $search;
	}
	$ids = $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE %s", '%' . $wpdb->esc_like( $term ) . '%' );
	return preg_replace( '/^\s*AND\s*\(/', " AND ( {$wpdb->posts}.ID IN ( $ids ) OR (", $search, 1 ) . ')';
}, 10, 2 );

// ── Archive header: eyebrow, description, sub-category chips ───────────────
add_action( 'woocommerce_archive_description', function () {
	$term  = get_queried_object();
	$chips = '';
	if ( is_shop() || ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) ) {
		$parent = ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) ? $term : null;
		$kids   = get_terms( [ 'taxonomy' => 'product_cat', 'parent' => $parent ? $parent->term_id : 0, 'hide_empty' => true, 'exclude' => [ (int) get_option( 'default_product_cat' ) ] ] );
		if ( $parent && ! $kids && $parent->parent ) {
			$kids = get_terms( [ 'taxonomy' => 'product_cat', 'parent' => $parent->parent, 'hide_empty' => true ] );
		}
		foreach ( (array) $kids as $k ) {
			$on     = $parent && $parent->term_id === $k->term_id;
			$chips .= '<li><a class="mol-chip' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( get_term_link( $k ) ) . '">' . esc_html( $k->name ) . ' <span>' . (int) $k->count . '</span></a></li>';
		}
	}
	if ( $term instanceof WP_Term && 'product_tag' === $term->taxonomy ) {
		foreach ( [ 'buddhist-taoist', 'christian-catholic', 'free-thinker' ] as $slug ) {
			$k = get_term_by( 'slug', $slug, 'product_tag' );
			if ( $k ) {
				$chips .= '<li><a class="mol-chip' . ( $k->term_id === $term->term_id ? ' is-on' : '' ) . '" href="' . esc_url( get_term_link( $k ) ) . '">' . esc_html( $k->name ) . ' <span>' . (int) $k->count . '</span></a></li>';
			}
		}
	}
	if ( $chips ) {
		echo '<ul class="mol-chips">' . $chips . '</ul>'; // phpcs:ignore
	}
}, 20 );

add_filter( 'woocommerce_page_title', function ( $title ) {
	if ( is_search() ) {
		return 'Search: ' . esc_html( get_search_query() );
	}
	return $title;
} );

add_filter( 'woocommerce_show_page_title', '__return_true' );

add_action( 'woocommerce_before_main_content', function () {
	if ( is_product() ) {
		return;
	}
	$label = 'Collection';
	$term  = get_queried_object();
	if ( $term instanceof WP_Term && 'product_tag' === $term->taxonomy ) {
		$label = 'Urns by faith';
	} elseif ( $term instanceof WP_Term && $term->parent ) {
		$parent = get_term( $term->parent, 'product_cat' );
		$label  = $parent && ! is_wp_error( $parent ) ? $parent->name : $label;
	} elseif ( is_search() ) {
		$label = 'Search';
	}
	echo '<p class="mol-eyebrow mol-archive__eyebrow">' . esc_html( $label ) . '</p>';
}, 25 );

// Shop page and tag archives have no description of their own.
add_action( 'woocommerce_archive_description', function () {
	if ( is_shop() && ! is_search() ) {
		echo '<div class="term-description"><p>Cremation urns, keepsakes, jewellery and memorial plaques — chosen and made with care. Many pieces are personalised or made to order — send us a message and we will reply with details.</p></div>';
	}
}, 5 );

// Keepsake jewellery archives point to the art glass range on GoldenFlower.
add_action( 'woocommerce_after_main_content', function () {
	if ( ! is_product_category() ) {
		return;
	}
	$t = get_queried_object();
	$j = get_term_by( 'slug', 'keepsake-jewellery', 'product_cat' );
	if ( $j && ( $t->term_id === $j->term_id || term_is_ancestor_of( $j, $t, 'product_cat' ) ) ) {
		echo mol_artglass_band(); // phpcs:ignore
	}
}, 5 );

// ── Single product ──────────────────────────────────────────────────────────
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
// Related products go after div.product, so the sticky summary can't slide over them.
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
add_action( 'woocommerce_after_single_product', 'woocommerce_output_related_products', 10 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	echo '<p class="mol-eyebrow mol-pdp__kind">' . esc_html( mol_product_kind( $product ) ) . '</p>';
}, 4 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( $product->get_sku() ) {
		echo '<p class="mol-pdp__sku">Ref. ' . esc_html( $product->get_sku() ) . '</p>';
	}
	echo mol_rule(); // phpcs:ignore
}, 6 );

// Enquiry block replaces add-to-cart for products without a price.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! mol_is_enquiry( $product ) ) {
		return;
	}
	$phone = mol_opt( 'phone' );
	echo '<div class="mol-enquire">'
		. '<p>' . esc_html( 'service' === mol_service_kind( $product )
			? 'Every family’s situation is different. Message us and we will explain the steps, costs and timing — we usually reply within the day.'
			: ( 'commission' === mol_service_kind( $product )
				? 'Each plaque is made to your wording and site. Message us for a proposal, price and lead time — we usually reply within the day.'
				: 'This piece is personalised or made to order. Message us for the price, sizes and lead time — we usually reply within the day.' ) ) . '</p>'
		. '<div class="mol-actions">'
		. '<a class="mol-btn" href="' . esc_url( mol_wa( mol_enquiry_text( $product ) ) ) . '" target="_blank" rel="noopener">' . mol_icon( 'whatsapp', 18 ) . ' Enquire on WhatsApp</a>'
		. ( $phone ? '<a class="mol-btn mol-btn--ghost" href="' . esc_attr( mol_tel( $phone ) ) . '">' . mol_icon( 'phone', 18 ) . ' Call ' . esc_html( $phone ) . '</a>' : '' )
		. '</div></div>'; // phpcs:ignore
}, 30 );

// Personalisation / instructions note on purchasable products.
add_action( 'woocommerce_before_add_to_cart_button', function () {
	global $product;
	$is_jewel = has_term( 'keepsake-jewellery', 'product_cat', $product->get_id() );
	$help     = $is_jewel
		? 'E.g. “Please fill with ashes — I will bring them to the showroom.”'
		: 'Names, dates, preferred appointment date or anything our team should know.';
	echo '<div class="mol-note-field"><label for="mol-note">Notes for our team <span>(optional)</span></label>'
		. '<textarea id="mol-note" name="mol_note" rows="2" maxlength="400" placeholder="' . esc_attr( $help ) . '"></textarea></div>';
} );

add_filter( 'woocommerce_add_cart_item_data', function ( $data ) {
	$note = sanitize_textarea_field( wp_unslash( $_POST['mol_note'] ?? '' ) ); // phpcs:ignore
	if ( '' !== $note ) {
		$data['mol_note'] = $note;
		$data['mol_uid']  = md5( $note . microtime() );
	}
	return $data;
} );

add_filter( 'woocommerce_get_item_data', function ( $item_data, $cart_item ) {
	if ( ! empty( $cart_item['mol_note'] ) ) {
		$item_data[] = [ 'key' => 'Notes', 'value' => esc_html( $cart_item['mol_note'] ) ];
	}
	return $item_data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	if ( ! empty( $values['mol_note'] ) ) {
		$item->add_meta_data( 'Notes', $values['mol_note'] );
	}
}, 10, 3 );

add_filter( 'woocommerce_product_single_add_to_cart_text', fn() => 'Add to cart' );

// Reassurance list under the buy box.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$jewel = has_term( 'keepsake-jewellery', 'product_cat', $product->get_id() );
	$kind  = mol_service_kind( $product );
	$items = 'IAS' === $product->get_sku()
		? [ [ 'shield', 'Authorised NEA contractor' ], [ 'clock', 'Complimentary canister storage' ], [ 'heart', 'Our staff guide your family on the day' ] ]
		: ( 'service' === $kind
			? [ [ 'shield', 'Authorised NEA contractor' ], [ 'heart', 'Our team beside your family at every step' ], [ 'phone', 'Call or WhatsApp — we explain the steps and costs' ] ]
		: ( 'commission' === $kind
			? [ [ 'chisel', 'English and Chinese text, symbols and logos' ], [ 'feather', 'Proof sent for approval before engraving' ], [ 'truck', 'Delivered, or installed on site' ] ]
		: ( $jewel
			? [ [ 'heart', 'Filled and sealed for you, free of charge' ], [ 'truck', 'Delivery across Singapore, or collect from us' ], [ 'shield', 'Secure checkout' ] ]
			: [ [ 'chisel', 'Engraving and personalisation available' ], [ 'feather', 'Proof sent for approval before production' ], [ 'truck', 'Delivered with care, or installed at the columbarium' ] ] ) ) );
	echo '<ul class="mol-assure">';
	foreach ( $items as [ $i, $t ] ) {
		echo '<li>' . mol_icon( $i, 20 ) . '<span>' . esc_html( $t ) . '</span></li>'; // phpcs:ignore
	}
	echo '</ul>';
}, 45 );

// Details accordions after the summary.
add_action( 'woocommerce_after_single_product_summary', function () {
	global $product;
	$desc = apply_filters( 'the_content', $product->get_description() );
	$jewel = has_term( 'keepsake-jewellery', 'product_cat', $product->get_id() );
	if ( mol_service_kind( $product ) ) {
		$phone    = mol_opt( 'phone' );
		$sections = [
			[ 'About this service', $desc, true ],
			[ 'Speak with us', '<p>Call us' . ( $phone ? ' on ' . esc_html( $phone ) : '' ) . ' or send a WhatsApp message. We will listen, explain what is involved and give you a clear quote — there is no obligation.</p>', false ],
		];
	} else {
	$sections = [
		[ 'About this piece', $desc, true ],
		[ $jewel ? 'Filling & care' : 'Personalisation', $jewel
			? '<p>Bring the ashes or hair to our showroom and we will fill and seal the keepsake for you, or we can send a filling kit with simple instructions. Wipe gently with a soft dry cloth; avoid perfume, chlorine and salt water.</p>'
			: '<p>Most urns and plaques can be engraved with names in English and Chinese, dates, a short verse or a religious motif, and many can carry a porcelain photo. We send the artwork for your approval before production.</p>', false ],
		[ 'Delivery & collection', '<p>We deliver across Singapore by Lalamove or Speedy. The delivery charge depends on the address and the piece, so we will confirm it with you before sending. You are also welcome to collect from our showroom at Trade Hub 21, Boon Lay.</p><p>For columbarium plaques and urn placement, our team can coordinate with the columbarium on your behalf. Lead times for personalised pieces vary — we will confirm when you order.</p>', false ],
	];
	}
	echo '<div class="mol-accordions">';
	foreach ( $sections as [ $t, $body, $open ] ) {
		if ( ! trim( wp_strip_all_tags( $body ) ) ) {
			continue;
		}
		echo '<details class="mol-acc"' . ( $open ? ' open' : '' ) . '><summary><span>' . esc_html( $t ) . '</span>' . mol_icon( 'plus', 18 ) . '</summary><div class="mol-acc__body">' . wp_kses_post( $body ) . '</div></details>'; // phpcs:ignore
	}
	echo '</div>';
}, 5 );

add_filter( 'woocommerce_product_related_products_heading', fn() => 'You may also consider' );

// ── Breadcrumb styling ──────────────────────────────────────────────────────
add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) {
	$d['delimiter'] = '<span class="sep" aria-hidden="true">/</span>';
	return $d;
} );

// ── Store-wide ──────────────────────────────────────────────────────────────
// Delivery is quoted after the order: show the rate without “Free” or a price.
add_filter( 'woocommerce_cart_shipping_method_full_label', function ( $label, $method ) {
	return in_array( $method->get_method_id(), [ 'flat_rate', 'local_pickup' ], true ) && 0.0 === (float) $method->get_cost() ? esc_html( $method->get_label() ) : $label;
}, 10, 2 );

// Once free delivery applies, don't also offer the paid rate.
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$free = array_filter( $rates, fn( $r ) => 'free_shipping' === $r->get_method_id() );
	return $free ? array_filter( $rates, fn( $r ) => 'flat_rate' !== $r->get_method_id() ) : $rates;
}, 100 );

add_filter( 'woocommerce_currency_symbol', fn( $sym, $cur ) => 'SGD' === $cur ? 'S$' : $sym, 10, 2 );
add_filter( 'woocommerce_sale_flash', '__return_empty_string', 1000 );
