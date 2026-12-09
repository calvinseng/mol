<?php
/**
 * Imports dev/data/catalogue.json into WooCommerce (idempotent by SKU).
 * Usage: docker compose exec -T cli wp eval-file /import/dev/scripts/import.php
 *
 * On staging, import only some SKUs (so edits made there to other products are kept):
 *   MOL_IMPORT_DIR=~/mol-catalogue MOL_ONLY=EXH,SEA wp eval-file import.php
 */
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$src  = rtrim( getenv( 'MOL_IMPORT_DIR' ) ?: '/import/dev/data', '/' );
$only = array_filter( explode( ',', (string) getenv( 'MOL_ONLY' ) ) );
$data = json_decode( file_get_contents( $src . '/catalogue.json' ), true );

// Category tree: parent → children.
$tree = [
	'Cremation Urns'     => [ 'Marble & Onyx Urns', 'Italian Designer Urns', 'Contemporary Urns' ],
	'Keepsake Urns'      => [],
	'Keepsake Jewellery' => [ 'Pendants', 'Bracelet Charms', 'Stainless Steel', 'For Gentlemen' ],
	'Memorial Plaques'   => [],
	'Memorial Services'  => [],
];
$desc = [
	'Cremation Urns'        => 'Full-size cremation urns in natural onyx and marble, hand-decorated Italian porcelain and contemporary metal — for home or the columbarium.',
	'Marble & Onyx Urns'    => 'Each urn is carved from a single block of natural stone, so no two are alike. Most can be engraved with names, dates and religious texts.',
	'Italian Designer Urns' => 'Porcelain urns designed and decorated by hand in Italy — gold leaf, marbled glazes and botanical reliefs.',
	'Contemporary Urns'     => 'Quietly modern forms — doves, lovebirds, tulips and teardrops — in hand-finished, lacquered metal.',
	'Keepsake Urns'         => 'Small urns that hold a portion of ashes, so the family can share — or so a loved one can stay close at home.',
	'Keepsake Jewellery'    => 'Pendants, charms and bracelets with a small sealed chamber for ashes or hair. Keep your loved one close to your heart.',
	'Pendants'              => 'Keepsake pendants in silver, gold-tone, rhodium and mother of pearl, each with a fine chain.',
	'Bracelet Charms'       => 'Keepsake charms for our snake-chain bracelet. Wear one alone, or add one for each person you hold dear.',
	'Stainless Steel'       => 'Durable stainless steel keepsake pendants with a screw-sealed chamber.',
	'For Gentlemen'         => 'Braided leather keepsake bracelets with a brushed metal cylinder — understated and made for every day.',
	'Memorial Plaques'      => 'Columbarium marble plaques made in our workshop, Italian porcelain plaques and PURA photoceramics designed from your photographs, and engraved opening ceremony and commemorative plaques.',
	'Memorial Services'     => 'Exhumation, sea burial, inland ash scattering, monk prayer services, removal of niches, and opening ceremony and commemorative plaques — arranged with care by an authorised NEA contractor.',
];
$cat_ids = [];
foreach ( $tree as $parent => $kids ) {
	foreach ( array_merge( [ $parent ], $kids ) as $name ) {
		$par  = $name === $parent ? 0 : $cat_ids[ $parent ];
		$t    = get_term_by( 'name', $name, 'product_cat' );
		$args = [ 'parent' => $par, 'description' => $desc[ $name ] ?? '' ];
		if ( $t ) {
			wp_update_term( $t->term_id, 'product_cat', $args );
			$cat_ids[ $name ] = $t->term_id;
		} else {
			$r = wp_insert_term( $name, 'product_cat', $args );
			$cat_ids[ $name ] = $r['term_id'];
		}
	}
}
$tag_desc = [
	'Buddhist & Taoist'    => 'Urns carved with Guan Yin, Di Zang, the Heart Sutra and lotus motifs, in jade-green onyx and white marble.',
	'Christian & Catholic' => 'Urns with the Divine Mercy, the Rosary, crosses and crucifixes — with space for a name, dates and a verse.',
	'Free Thinker'         => 'Pure forms in onyx, marble, porcelain and metal — personal, timeless and free of religious symbols.',
];
foreach ( $tag_desc as $name => $d ) {
	$t = get_term_by( 'name', $name, 'product_tag' );
	$t ? wp_update_term( $t->term_id, 'product_tag', [ 'description' => $d ] ) : wp_insert_term( $name, 'product_tag', [ 'description' => $d ] );
}

function mol_attach( string $file, int $post_id, string $alt ): int {
	global $wpdb;
	$existing = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_mol_src' AND meta_value=%s LIMIT 1", $file ) );
	if ( $existing ) {
		return (int) $existing;
	}
	$tmp = wp_tempnam( $file );
	copy( rtrim( getenv( 'MOL_IMPORT_DIR' ) ?: '/import/dev/data', '/' ) . '/img/' . $file, $tmp );
	$id = media_handle_sideload( [ 'name' => $file, 'tmp_name' => $tmp ], $post_id, $alt );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $file . ': ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_mol_src', $file );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

$n = 0;
foreach ( $data as $i => $row ) {
	if ( $only && ! in_array( $row['sku'], $only, true ) ) {
		continue;
	}
	$id = wc_get_product_id_by_sku( $row['sku'] );
	$p  = $id ? wc_get_product( $id ) : new WC_Product_Simple();
	$p->set_name( $row['name'] );
	$p->set_sku( $row['sku'] );
	$p->set_status( 'publish' );
	$p->set_description( $row['desc'] );
	$p->set_short_description( $row['short'] );
	$p->set_regular_price( '' === $row['price'] ? '' : (string) $row['price'] );
	$p->set_featured( (bool) $row['featured'] );
	$p->set_menu_order( $i );
	$p->set_catalog_visibility( 'visible' );
	$p->set_category_ids( array_map( fn( $c ) => $cat_ids[ $c ], $row['cats'] ) );
	$tags = [];
	foreach ( $row['tags'] as $tn ) {
		$t = get_term_by( 'name', $tn, 'product_tag' );
		if ( $t ) {
			$tags[] = $t->term_id;
		}
	}
	$p->set_tag_ids( $tags );
	if ( in_array( 'Memorial Services', $row['cats'], true ) ) {
		$p->set_virtual( true );
		$p->set_sold_individually( true );
	}
	$pid  = $p->save();
	$imgs = array_values( array_filter( array_map( fn( $f ) => mol_attach( $f, $pid, $row['name'] ), $row['images'] ) ) );
	if ( $imgs ) {
		$p->set_image_id( $imgs[0] );
		$p->set_gallery_image_ids( array_slice( $imgs, 1 ) );
		$p->save();
	}
	$n++;
}
WP_CLI::success( "imported $n products" );
