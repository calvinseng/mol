<?php
/**
 * Memories Of Life — child theme of Forme.
 *
 * Generic Forme/WooCommerce behaviour lives in the parent (forme-theme);
 * this child adds the Memories Of Life storefront: header, home sections,
 * product cards, enquiry flow, side cart and product-page details.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOL_DIR', get_stylesheet_directory() );
define( 'MOL_URI', get_stylesheet_directory_uri() );

require_once MOL_DIR . '/inc/settings.php';
require_once MOL_DIR . '/inc/helpers.php';
require_once MOL_DIR . '/inc/sections.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once MOL_DIR . '/inc/shop.php';
	require_once MOL_DIR . '/inc/cart.php';
	require_once MOL_DIR . '/inc/pages.php';
}

add_action( 'wp_enqueue_scripts', function () {
	$v = fn( $f ) => (string) filemtime( MOL_DIR . $f );
	wp_enqueue_style( 'mol-fonts', 'https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600&family=EB+Garamond:ital,wght@0,400;0,500;1,400&family=Montserrat:wght@400;500;600&display=swap', [], null );
	wp_enqueue_style( 'mol', MOL_URI . '/assets/css/mol.css', [ 'forme-theme' ], $v( '/assets/css/mol.css' ) );
	wp_enqueue_script( 'mol', MOL_URI . '/assets/js/mol.js', [], $v( '/assets/js/mol.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	wp_localize_script( 'mol', 'MOL', [
		'ajax' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
	] );
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		wp_enqueue_style( 'mol-shop', MOL_URI . '/assets/css/shop.css', [ 'mol' ], $v( '/assets/css/shop.css' ) );
	}
	// The parent's icon font and theme toggle aren't used here.
	wp_dequeue_style( 'lineicons' );
}, 30 );

add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( MOL_URI . '/assets/img/favicon.svg' ) . '">' . "\n";
	echo '<meta name="theme-color" content="#161415">' . "\n";
}, 2 );

// Shoppers copy order numbers and addresses — keep right-click on.
remove_action( 'wp_footer', 'forme_disable_right_click' );
