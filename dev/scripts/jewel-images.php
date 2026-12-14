<?php
/**
 * Swap keepsake jewellery photos for the supplier's (Love Urns) originals, touching only images.
 *   local:   wp eval-file /import/dev/scripts/jewel-images.php
 *   staging: MOL_IMPORT_DIR=$HOME/mol-catalogue wp eval-file $HOME/mol-catalogue/jewel-images.php
 * Reads <dir>/loveurns.json and <dir>/img/lu-*.jpg. Safe to re-run.
 */
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = rtrim( getenv( 'MOL_IMPORT_DIR' ) ?: '/import/dev/data', '/' );
$map = json_decode( (string) file_get_contents( $dir . '/loveurns.json' ), true );
if ( ! $map ) {
	WP_CLI::error( 'No loveurns.json in ' . $dir );
}

$done = 0;
foreach ( $map as $sku => $row ) {
	$pid = wc_get_product_id_by_sku( $sku );
	if ( ! $pid ) {
		WP_CLI::warning( "$sku: no product" );
		continue;
	}
	$p   = wc_get_product( $pid );
	$old = array_filter( array_merge( [ $p->get_image_id() ], $p->get_gallery_image_ids() ) );
	$ids = [];
	foreach ( $row['images'] as $file ) {
		global $wpdb;
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_mol_src' AND meta_value=%s LIMIT 1", $file ) );
		if ( ! $id ) {
			$tmp = wp_tempnam( $file );
			copy( $dir . '/img/' . $file, $tmp );
			$id = media_handle_sideload( [ 'name' => $file, 'tmp_name' => $tmp ], $pid, $p->get_name() );
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( "$file: " . $id->get_error_message() );
				continue;
			}
			update_post_meta( $id, '_mol_src', $file );
			update_post_meta( $id, '_wp_attachment_image_alt', $p->get_name() );
		}
		$ids[] = (int) $id;
	}
	if ( ! $ids ) {
		continue;
	}
	$p->set_image_id( $ids[0] );
	$p->set_gallery_image_ids( array_slice( $ids, 1 ) );
	$p->save();
	// Remove the old brochure crops if nothing else uses them.
	foreach ( array_diff( $old, $ids ) as $aid ) {
		$src = (string) get_post_meta( $aid, '_mol_src', true );
		if ( 0 === strpos( $src, 'jewel-' ) ) {
			wp_delete_attachment( $aid, true );
		}
	}
	++$done;
}
WP_CLI::success( "$done products updated" );
