<?php
/**
 * Side cart drawer, search overlay, mobile menu and their wc-ajax endpoints.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mol_drawer_body(): string {
	$cart = WC()->cart;
	ob_start();
	?>
	<div class="mol-drawer__body">
	<?php if ( $cart->is_empty() ) : ?>
		<div class="mol-drawer__empty">
			<?php echo mol_icon( 'bag', 36 ); ?>
			<p>Your cart is empty.</p>
			<a class="mol-btn mol-btn--ghost" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Browse the collection</a>
		</div>
	<?php else : ?>
		<ul class="mol-lines">
		<?php foreach ( $cart->get_cart() as $key => $line ) :
			$p = $line['data'];
			if ( ! $p ) {
				continue;
			}
			$url = get_permalink( $line['product_id'] );
			?>
			<li class="mol-line" data-key="<?php echo esc_attr( $key ); ?>">
				<a class="mol-line__img" href="<?php echo esc_url( $url ); ?>"><?php echo $p->get_image( 'woocommerce_gallery_thumbnail' ); ?></a>
				<div class="mol-line__info">
					<a class="mol-line__name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $p->get_name() ); ?></a>
					<?php if ( ! empty( $line['mol_note'] ) ) : ?><p class="mol-line__note">“<?php echo esc_html( $line['mol_note'] ); ?>”</p><?php endif; ?>
					<div class="mol-line__row">
						<div class="mol-qty">
							<button type="button" data-mol-qty="-1" aria-label="Decrease quantity"><?php echo mol_icon( 'minus', 14 ); ?></button>
							<span aria-live="polite"><?php echo (int) $line['quantity']; ?></span>
							<button type="button" data-mol-qty="1" aria-label="Increase quantity"><?php echo mol_icon( 'plus', 14 ); ?></button>
						</div>
						<span class="mol-line__price"><?php echo wp_kses_post( $cart->get_product_subtotal( $p, $line['quantity'] ) ); ?></span>
					</div>
					<button type="button" class="mol-line__del" data-mol-remove>Remove</button>
				</div>
			</li>
		<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

function mol_drawer_foot(): string {
	$cart = WC()->cart;
	if ( $cart->is_empty() ) {
		return '<div class="mol-drawer__foot" hidden></div>';
	}
	return '<div class="mol-drawer__foot">'
		. '<div class="mol-drawer__sub"><span>Subtotal</span><b>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</b></div>'
		. '<p class="mol-drawer__hint">Delivery or collection is chosen at checkout.</p>'
		. '<a class="mol-btn mol-btn--block" href="' . esc_url( wc_get_checkout_url() ) . '">Checkout</a>'
		. '<a class="mol-link mol-link--center" href="' . esc_url( wc_get_cart_url() ) . '">View cart</a>'
		. '</div>';
}

function mol_cart_payload( array $extra = [] ): array {
	WC()->cart->calculate_totals();
	return array_merge( [
		'count' => WC()->cart->get_cart_contents_count(),
		'body'  => mol_drawer_body(),
		'foot'  => mol_drawer_foot(),
	], $extra );
}

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$count = WC()->cart->get_cart_contents_count();
	?>
	<div class="mol-scrim" data-mol-scrim hidden></div>
	<?php if ( ! is_checkout() ) : ?>
	<aside class="mol-drawer" id="mol-drawer" role="dialog" aria-modal="true" aria-labelledby="mol-drawer-title" hidden>
		<header class="mol-drawer__head">
			<h2 id="mol-drawer-title">Your cart <span data-mol-count data-count="<?php echo (int) $count; ?>"><?php echo (int) $count; ?></span></h2>
			<button type="button" class="mol-iconbtn" data-mol-close aria-label="Close cart"><?php echo mol_icon( 'close', 20 ); ?></button>
		</header>
		<?php echo mol_drawer_body() . mol_drawer_foot(); // phpcs:ignore ?>
	</aside>
	<?php endif; ?>

	<div class="mol-search" id="mol-search" role="dialog" aria-modal="true" aria-label="Search" hidden>
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo mol_icon( 'search', 22 ); ?>
			<label class="screen-reader-text" for="mol-q">Search products</label>
			<input id="mol-q" type="search" name="s" placeholder="Search urns, jewellery, plaques…" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button type="button" class="mol-iconbtn" data-mol-close aria-label="Close search"><?php echo mol_icon( 'close', 20 ); ?></button>
		</form>
		<p class="mol-search__hint">Try “onyx”, “Guan Yin”, “butterfly” or a reference such as “PD1201”.</p>
	</div>

	<div class="mol-menu" id="mol-menu" role="dialog" aria-modal="true" aria-label="Menu" hidden>
		<header>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Memories Of Life — home"><?php echo mol_logo(); ?></a>
			<button type="button" class="mol-iconbtn" data-mol-close aria-label="Close menu"><?php echo mol_icon( 'close', 20 ); ?></button>
		</header>
		<ul class="mol-menu__list"><?php echo mol_nav( 'list' ); // phpcs:ignore ?></ul>
		<div class="mol-menu__foot">
			<?php if ( mol_prices_on() ) : ?><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo mol_icon( 'user', 18 ); ?> My account</a><?php endif; ?>
			<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo mol_icon( 'pin', 18 ); ?> Contact</a>
			<?php if ( mol_opt( 'phone' ) ) : ?><a href="<?php echo esc_attr( mol_tel( mol_opt( 'phone' ) ) ); ?>"><?php echo mol_icon( 'phone', 18 ); ?> <?php echo esc_html( mol_opt( 'phone' ) ); ?></a><?php endif; ?>
		</div>
	</div>
	<div class="mol-toast" role="status" aria-live="polite" hidden></div>
	<?php
}, 20 );

// ── wc-ajax endpoints ───────────────────────────────────────────────────────
add_action( 'wc_ajax_mol_state', function () {
	wp_send_json_success( mol_cart_payload() );
} );

add_action( 'wc_ajax_mol_add', function () {
	$pid = absint( $_POST['product_id'] ?? 0 ); // phpcs:ignore
	$qty = max( 1, absint( $_POST['quantity'] ?? 1 ) ); // phpcs:ignore
	$product = wc_get_product( $pid );
	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( [ 'message' => 'This piece is available by enquiry.' ] );
	}
	// woocommerce_add_cart_item_data reads $_POST['mol_note'] directly.
	$key = WC()->cart->add_to_cart( $pid, $qty );
	if ( ! $key ) {
		$n = wc_get_notices( 'error' );
		wc_clear_notices();
		wp_send_json_error( [ 'message' => $n ? wp_strip_all_tags( $n[0]['notice'] ) : 'Could not add to cart.' ] );
	}
	wc_clear_notices();
	wp_send_json_success( mol_cart_payload( [ 'message' => $product->get_name() . ' added to your cart' ] ) );
} );

add_action( 'wc_ajax_mol_qty', function () {
	$key = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) ); // phpcs:ignore
	$qty = absint( $_POST['quantity'] ?? 0 ); // phpcs:ignore
	if ( $key && WC()->cart->get_cart_item( $key ) ) {
		$qty ? WC()->cart->set_quantity( $key, min( $qty, 99 ) ) : WC()->cart->remove_cart_item( $key );
	}
	wc_clear_notices();
	wp_send_json_success( mol_cart_payload() );
} );

// Keep the header count in sync with WooCommerce's own fragments (cart page updates).
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$c = WC()->cart->get_cart_contents_count();
	$f['span.mol-count'] = '<span class="mol-count" data-mol-count data-count="' . (int) $c . '">' . (int) $c . '</span>';
	return $f;
} );
