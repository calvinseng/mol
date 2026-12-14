<?php
/**
 * Memorial Hub, Family Guidance Centre, Inland Ash Scattering and Porcelain Photos pages,
 * plus the Memorial Hub band and Google reviews on the home page. Safe to re-run (also on staging).
 * Usage: wp eval-file landing-pages.php
 */

if ( ! function_exists( 'mol_page' ) ) {
	function mol_page( string $slug, string $title, string $content, string $template = '' ): int {
		$p  = get_page_by_path( $slug );
		$id = $p ? $p->ID : wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug ] );
		wp_update_post( [ 'ID' => $id, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ] );
		update_post_meta( $id, '_wp_page_template', $template );
		return (int) $id;
	}
}
$sc = fn( string $s ) => "<!-- wp:shortcode -->\n$s\n<!-- /wp:shortcode -->\n";

mol_page( 'memorial-hub', 'The Memorial Hub', $sc( '[mol_page_hero eyebrow="Our showroom · Boon Lay" title="The Memorial Hub" lead="A place for meaningful remembrance — where families can see, compare and talk through every memorial option, at their own pace." img="hub/02-showroom-wide.jpg"]' ) . $sc( '[mol_hub]' ), 'page-landing' );
mol_page( 'family-guidance', 'Family Guidance Centre', $sc( '[mol_page_hero eyebrow="Family Guidance Centre" title="Not sure where to begin?" lead="Many families are unsure what they need after a cremation. Tell us where you are, and we will show you the options that fit."]' ) . $sc( '[mol_guide]' ), 'page-landing' );
mol_page( 'inland-ash-scattering', 'Inland Ash Scattering', $sc( '[mol_page_hero eyebrow="Garden of Peace, Mandai" title="Inland Ash Scattering" lead="A complete, unhurried service — from the application at the wake to standing beside your family on the day." img="ias-walk.jpg"]' ) . $sc( '[mol_ias_page]' ), 'page-landing' );
mol_page( 'porcelain-photos', 'Porcelain Photos', $sc( '[mol_page_hero eyebrow="Porcelain photos" title="A portrait that lasts" lead="Fired porcelain portraits for niche plaques and tombstones, in four shapes and many sizes."]' ) . $sc( '[mol_porcelain]' ), 'page-landing' );

// Home: add the Memorial Hub band after the collections, and reviews after the services.
$home = (int) get_option( 'page_on_front' );
if ( $home ) {
	$c = get_post_field( 'post_content', $home );
	if ( false === strpos( $c, '[mol_hub_band]' ) ) {
		$c = str_replace( $sc( '[mol_collections]' ), $sc( '[mol_collections]' ) . $sc( '[mol_hub_band]' ), $c );
	}
	if ( false === strpos( $c, '[mol_reviews]' ) ) {
		$c = str_replace( $sc( '[mol_services]' ), $sc( '[mol_services]' ) . $sc( '[mol_reviews]' ), $c );
	}
	wp_update_post( [ 'ID' => $home, 'post_content' => $c ] );
}
WP_CLI::success( 'landing pages updated' );
