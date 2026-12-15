<?php
/**
 * One-off store setup for the Memories Of Life dev site (safe to re-run).
 * Usage: docker compose exec -T cli wp eval-file /import/dev/scripts/setup.php
 */

// ── Store settings ──────────────────────────────────────────────────────────
update_option( 'blogname', 'Memories Of Life' );
update_option( 'blogdescription', 'The Memorial Specialist — cremation urns, keepsake jewellery and memorial plaques in Singapore' );
update_option( 'timezone_string', 'Asia/Singapore' );
update_option( 'woocommerce_default_country', 'SG' );
update_option( 'woocommerce_currency', 'SGD' );
update_option( 'woocommerce_currency_pos', 'left' );
update_option( 'woocommerce_price_num_decimals', 0 );
update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', [ 'SG' ] );
update_option( 'woocommerce_ship_to_countries', '' );
update_option( 'woocommerce_calc_taxes', 'no' );
update_option( 'woocommerce_enable_coupons', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_enable_reviews', 'no' );
update_option( 'woocommerce_thumbnail_cropping', 'uncropped' );
update_option( 'woocommerce_thumbnail_image_width', 600 );
update_option( 'woocommerce_single_image_width', 1000 );
update_option( 'woocommerce_default_catalog_orderby', 'menu_order' );
update_option( 'woocommerce_bacs_settings', [
	'enabled'      => 'yes',
	'title'        => 'PayNow / bank transfer',
	'description'  => 'We will send PayNow and bank details with your order confirmation. Your order is prepared once payment is received.',
	'instructions' => 'Please make payment by PayNow or bank transfer, using your order number as the reference.',
] );
update_option( 'woocommerce_cod_settings', [ 'enabled' => 'yes', 'title' => 'Pay at our showroom', 'description' => 'Pay by cash, NETS or PayNow when you collect.', 'instructions' => '', 'enable_for_methods' => [], 'enable_for_virtual' => 'yes' ] );

// ── Shipping: Singapore ─────────────────────────────────────────────────────
if ( ! WC_Shipping_Zones::get_zones() ) {
	$z = new WC_Shipping_Zone();
	$z->set_zone_name( 'Singapore' );
	$z->add_location( 'SG', 'country' );
	$z->save();
	$i = $z->add_shipping_method( 'flat_rate' );
	update_option( "woocommerce_flat_rate_{$i}_settings", [ 'title' => 'Delivery within Singapore', 'tax_status' => 'none', 'cost' => '15' ] );
	$i = $z->add_shipping_method( 'free_shipping' );
	update_option( "woocommerce_free_shipping_{$i}_settings", [ 'title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '300' ] );
	$i = $z->add_shipping_method( 'local_pickup' );
	update_option( "woocommerce_local_pickup_{$i}_settings", [ 'title' => 'Collect from our showroom (by appointment)', 'cost' => '0' ] );
}

// ── Classic cart/checkout (the side cart and notes hook into these) ─────────
wp_update_post( [ 'ID' => (int) get_option( 'woocommerce_cart_page_id' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->' ] );
wp_update_post( [ 'ID' => (int) get_option( 'woocommerce_checkout_page_id' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->' ] );
wp_update_post( [ 'ID' => (int) get_option( 'woocommerce_myaccount_page_id' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->' ] );

// ── Pages ───────────────────────────────────────────────────────────────────
function mol_page( string $slug, string $title, string $content, string $template = '' ): int {
	$p  = get_page_by_path( $slug );
	$id = $p ? $p->ID : wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug ] );
	wp_update_post( [ 'ID' => $id, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ] );
	update_post_meta( $id, '_wp_page_template', $template );
	return (int) $id;
}
$sc   = fn( string $s ) => "<!-- wp:shortcode -->\n$s\n<!-- /wp:shortcode -->\n";
$home = mol_page( 'home', 'Home', $sc( '[mol_hero]' ) . $sc( '[mol_pillars]' ) . $sc( '[mol_collections]' ) . $sc( '[mol_featured]' ) . $sc( '[mol_jewellery]' ) . $sc( '[mol_faith]' ) . $sc( '[mol_services]' ) . $sc( '[mol_quote]' ) . $sc( '[mol_process]' ) . $sc( '[mol_contact_band]' ) );
mol_page( 'our-story', 'Our Story', $sc( '[mol_page_hero eyebrow="Our story" title="A Legacy Lives Forever" lead="Three generations of memorial craftsmanship in Singapore — from Chua Chu Kang Marble Co. to Memories Of Life." img="scene-onyx.jpg"]' ) . $sc( '[mol_story]' ), 'page-landing' );
mol_page( 'contact', 'Contact', $sc( '[mol_page_hero eyebrow="Contact" title="We are here for you" lead="Call, message or visit — our team will gently guide you."]' ) . $sc( '[mol_contact]' ) . $sc( '[mol_contact_band]' ), 'page-landing' );
require __DIR__ . '/landing-pages.php';
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
$sample = get_page_by_path( 'sample-page' );
if ( $sample ) {
	wp_delete_post( $sample->ID, true );
}
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello ) {
	wp_delete_post( $hello->ID, true );
}

// ── Category thumbnails (used by tiles when no theme image is set) ──────────
foreach ( [ 'contemporary-urns' => 'A270', 'keepsake-urns' => 'K-0021', 'cremation-urns' => 'WO4-107', 'memorial-services' => 'IAS', 'pendants' => 'PD1201', 'bracelet-charms' => 'BD2121', 'stainless-steel' => 'HSSG', 'for-gentlemen' => 'GB-TAN', 'marble-onyx-urns' => 'ORG-109', 'italian-designer-urns' => 'SFE-10', 'keepsake-jewellery' => 'PD1290', 'memorial-plaques' => 'IMP' ] as $slug => $sku ) {
	$t  = get_term_by( 'slug', $slug, 'product_cat' );
	$id = wc_get_product_id_by_sku( $sku );
	if ( $t && $id && ( $img = get_post_thumbnail_id( $id ) ) ) {
		update_term_meta( $t->term_id, 'thumbnail_id', $img );
	}
}
$unc = get_term_by( 'slug', 'uncategorized', 'product_cat' );
if ( $unc ) {
	wp_update_term( $unc->term_id, 'product_cat', [ 'name' => 'Other' ] );
}

// Address, PayNow and delivery (kept separate so staging can re-run it).
require __DIR__ . '/store-settings.php';

// ── Theme ───────────────────────────────────────────────────────────────────
switch_theme( 'mol-child' );
foreach ( [ 'forme_header_style' => 'mol', 'forme_footer_columns' => 'mol', 'forme_show_search' => false, 'forme_show_theme_toggle' => false, 'forme_woo_show_cart' => false, 'forme_woo_show_account' => false, 'forme_woo_show_wishlist' => false ] as $k => $v ) {
	set_theme_mod( $k, $v );
}
flush_rewrite_rules();
WP_CLI::success( 'setup done, home=' . $home );
