<?php
/**
 * Showroom address, delivery and payment settings (safe to re-run, also on staging).
 * Usage: wp eval-file store-settings.php
 */

// ── Contact details (Appearance → Memories Of Life) ─────────────────────────
$s            = (array) get_option( 'mol_settings', [] );
$s['address'] = "24 Boon Lay Way, #01-71\nTrade Hub 21\nSingapore 609969";
update_option( 'mol_settings', $s, false );
update_option( 'woocommerce_store_address', '24 Boon Lay Way' );
update_option( 'woocommerce_store_address_2', '#01-71 Trade Hub 21' );
update_option( 'woocommerce_store_city', 'Singapore' );
update_option( 'woocommerce_store_postcode', '609969' );

// ── Payment: PayNow to UEN ──────────────────────────────────────────────────
$bacs = (array) get_option( 'woocommerce_bacs_settings', [] );
update_option( 'woocommerce_bacs_settings', array_merge( $bacs, [
	'enabled'      => 'yes',
	'title'        => 'PayNow',
	'description'  => 'PayNow to our UEN 201916068R, using your order number as the reference. Your order is prepared once payment is received.',
	'instructions' => 'Please PayNow to UEN 201916068R (Memories Of Life Pte Ltd) and use your order number as the reference. We will prepare your order once payment is received.',
] ) );

// ── Delivery: Lalamove / Speedy, charge confirmed after the order ──────────
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	$zone = new WC_Shipping_Zone( $z['id'] );
	foreach ( $zone->get_shipping_methods() as $m ) {
		$key = "woocommerce_{$m->id}_{$m->instance_id}_settings";
		$opt = (array) get_option( $key, [] );
		if ( 'flat_rate' === $m->id ) {
			update_option( $key, array_merge( $opt, [ 'title' => 'Delivery by Lalamove or Speedy (we will confirm the charge)', 'cost' => '0', 'tax_status' => 'none' ] ) );
		} elseif ( 'free_shipping' === $m->id ) {
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->prefix . 'woocommerce_shipping_zone_methods', [ 'is_enabled' => 0 ], [ 'instance_id' => $m->instance_id ] );
		} elseif ( 'local_pickup' === $m->id ) {
			update_option( $key, array_merge( $opt, [ 'title' => 'Collect from our showroom (Trade Hub 21, Boon Lay)', 'cost' => '0' ] ) );
		}
	}
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
WP_CLI::success( 'store settings updated' );
