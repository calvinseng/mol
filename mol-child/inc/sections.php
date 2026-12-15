<?php
/**
 * Header, footer and home-page sections (shortcodes used by templates and page content).
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// Navigation
// ─────────────────────────────────────────────────────────────────────────────

function mol_nav_tree(): array {
	return [
		[ 'Cremation Urns', mol_cat_link( 'cremation-urns' ), [
			'By material' => [
				[ 'Marble & Onyx Urns', mol_cat_link( 'marble-onyx-urns' ) ],
				[ 'Italian Designer Urns', mol_cat_link( 'italian-designer-urns' ) ],
				[ 'Contemporary Urns', mol_cat_link( 'contemporary-urns' ) ],
				[ 'Keepsake Urns', mol_cat_link( 'keepsake-urns' ) ],
			],
			'By faith' => [
				[ 'Buddhist & Taoist', mol_tag_link( 'buddhist-taoist' ) ],
				[ 'Christian & Catholic', mol_tag_link( 'christian-catholic' ) ],
				[ 'Free Thinker', mol_tag_link( 'free-thinker' ) ],
			],
		] ],
		[ 'Keepsake Jewellery', mol_cat_link( 'keepsake-jewellery' ), [
			'Jewellery' => [
				[ 'Pendants', mol_cat_link( 'pendants' ) ],
				[ 'Bracelet Charms', mol_cat_link( 'bracelet-charms' ) ],
				[ 'Stainless Steel', mol_cat_link( 'stainless-steel' ) ],
				[ 'For Gentlemen', mol_cat_link( 'for-gentlemen' ) ],
			],
			'Art glass' => [
				[ 'Art Glass Jewellery', mol_artglass_url() ],
			],
		] ],
		[ 'Memorial Plaques', mol_cat_link( 'memorial-plaques' ), [
			'Plaques' => [
				[ 'Columbarium Marble Plaques', mol_sku_link( 'MP', 'memorial-plaques' ) ],
				[ 'Italian Porcelain Plaques', mol_sku_link( 'IMP', 'memorial-plaques' ) ],
				[ 'PURA Photoceramic', mol_sku_link( 'PURA', 'memorial-plaques' ) ],
				[ 'Porcelain Photos', home_url( '/porcelain-photos/' ) ],
			],
			'By faith' => [
				[ 'Buddhist & Taoist', mol_sku_link( 'MP-BT', 'memorial-plaques' ) ],
				[ 'Christian & Catholic', mol_sku_link( 'MP-CC', 'memorial-plaques' ) ],
				[ 'Free Thinker', mol_sku_link( 'MP-FT', 'memorial-plaques' ) ],
			],
			'Commissions' => [
				[ 'Opening Ceremony Plaques', mol_sku_link( 'OCP', 'memorial-plaques' ) ],
				[ 'Commemorative Plaques', mol_sku_link( 'CMP', 'memorial-plaques' ) ],
			],
		] ],
		[ 'Services', mol_cat_link( 'memorial-services' ), [
			'Other services' => [
				[ 'Exhumation', mol_sku_link( 'EXH', 'memorial-services' ) ],
				[ 'Sea Burial', mol_sku_link( 'SEA', 'memorial-services' ) ],
				[ 'Inland Ash Scattering', home_url( '/inland-ash-scattering/' ) ],
				[ 'Monk Prayer Services', mol_sku_link( 'MNK', 'memorial-services' ) ],
				[ 'Removal of Niches', mol_sku_link( 'NIC', 'memorial-services' ) ],
			],
			'Plaques' => [
				[ 'Opening Ceremony Plaque', mol_sku_link( 'OCP', 'memorial-services' ) ],
				[ 'Commemorative Plaque', mol_sku_link( 'CMP', 'memorial-services' ) ],
			],
		] ],
		[ 'Memorial Hub', home_url( '/memorial-hub/' ), [
			'Visit us' => [
				[ 'The Memorial Hub', home_url( '/memorial-hub/' ) ],
				[ 'Book a visit', home_url( '/memorial-hub/#book' ) ],
				[ 'Contact', home_url( '/contact/' ) ],
			],
			'Guidance' => [
				[ 'Family Guidance Centre', home_url( '/family-guidance/' ) ],
				[ 'Our Story', home_url( '/our-story/' ) ],
			],
			'For professionals' => [
				[ 'Professional Partnerships', home_url( '/partnerships/' ) ],
			],
		] ],
	];
}

function mol_nav( string $mode = 'bar' ): string {
	$html = '';
	foreach ( mol_nav_tree() as $i => [ $label, $url, $groups ] ) {
		if ( 'list' === $mode ) {
			$sub = '';
			foreach ( $groups as $g => $links ) {
				$sub .= '<li class="mol-menu__group">' . esc_html( $g ) . '</li>';
				foreach ( $links as [ $l, $u ] ) {
					$sub .= '<li><a href="' . esc_url( $u ) . '"' . mol_ext( $u ) . '>' . esc_html( $l ) . ( mol_ext( $u ) ? ' <span class="mol-ext">' . mol_icon( 'arrow', 12 ) . '</span>' : '' ) . '</a></li>';
				}
			}
			$html .= $groups
				? '<li><details><summary>' . esc_html( $label ) . mol_icon( 'chevd', 16 ) . '</summary><ul><li><a href="' . esc_url( $url ) . '">View all</a></li>' . $sub . '</ul></details></li>'
				: '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
			continue;
		}
		$drop = '';
		if ( $groups ) {
			$cols = '';
			foreach ( $groups as $g => $links ) {
				$cols .= '<div><p>' . esc_html( $g ) . '</p><ul>';
				foreach ( $links as [ $l, $u ] ) {
					$cols .= '<li><a href="' . esc_url( $u ) . '"' . mol_ext( $u ) . '>' . esc_html( $l ) . ( mol_ext( $u ) ? ' <span class="mol-ext">' . mol_icon( 'arrow', 12 ) . '</span>' : '' ) . '</a></li>';
				}
				$cols .= '</ul></div>';
			}
			$drop = '<div class="mol-nav__drop">' . $cols . '<a class="mol-nav__all" href="' . esc_url( $url ) . '">View all ' . esc_html( strtolower( $label ) ) . ' ' . mol_icon( 'arrow', 14 ) . '</a></div>';
		}
		$html .= '<li class="mol-nav__item' . ( $groups ? ' has-drop' : '' ) . '"><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' . $drop . '</li>';
	}
	return $html;
}

// ─────────────────────────────────────────────────────────────────────────────
// Header
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_header', function () {
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$phone = mol_opt( 'phone' );
	ob_start();
	?>
	<div class="mol-topbar">
		<div class="mol-wrap">
			<p><a href="<?php echo esc_url( home_url( '/memorial-hub/' ) ); ?>">Visit The Memorial Hub · Trade Hub 21, Boon Lay</a></p>
			<ul>
				<?php if ( $phone ) : ?><li><a href="<?php echo esc_attr( mol_tel( $phone ) ); ?>"><?php echo mol_icon( 'phone', 14 ); ?> <?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
				<?php if ( mol_opt( 'whatsapp' ) ) : ?><li><a href="<?php echo esc_url( mol_wa() ); ?>" target="_blank" rel="noopener"><?php echo mol_icon( 'whatsapp', 14 ); ?> WhatsApp</a></li><?php endif; ?>
				<?php if ( mol_opt( 'instagram' ) ) : ?><li><a href="https://www.instagram.com/<?php echo esc_attr( mol_opt( 'instagram' ) ); ?>/" target="_blank" rel="noopener" aria-label="Instagram"><?php echo mol_icon( 'instagram', 14 ); ?></a></li><?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="mol-masthead" data-mol-masthead>
		<div class="mol-wrap mol-masthead__row">
			<button type="button" class="mol-iconbtn mol-masthead__menu" data-mol-open="mol-menu" aria-label="Open menu"><?php echo mol_icon( 'menu', 22 ); ?></button>
			<a class="mol-masthead__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Memories Of Life — home"><?php echo mol_logo(); ?></a>
			<nav class="mol-nav" aria-label="Main"><ul><?php echo mol_nav(); ?></ul></nav>
			<div class="mol-masthead__tools">
				<button type="button" class="mol-iconbtn" data-mol-open="mol-search" aria-label="Search"><?php echo mol_icon( 'search', 21 ); ?></button>
				<?php if ( function_exists( 'wc_get_page_permalink' ) && mol_prices_on() ) : ?>
				<a class="mol-iconbtn is-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="My account"><?php echo mol_icon( 'user', 21 ); ?></a>
				<button type="button" class="mol-iconbtn" data-mol-open="mol-drawer" aria-label="Cart, <?php echo (int) $count; ?> items"><?php echo mol_icon( 'bag', 21 ); ?><span class="mol-count" data-mol-count data-count="<?php echo (int) $count; ?>"><?php echo (int) $count; ?></span></button>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
	return mol_min( ob_get_clean() );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Footer
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_footer', function () {
	$phone  = mol_opt( 'phone' );
	$mobile = mol_opt( 'mobile' );
	$email  = mol_opt( 'email' );
	$addr   = mol_opt( 'address' );
	$link   = fn( $label, $url ) => '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	ob_start();
	?>
	<div class="mol-foot">
		<div class="mol-wrap">
			<div class="mol-foot__top">
				<div class="mol-foot__brand">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Memories Of Life — home"><?php echo mol_logo(); ?></a>
					<p>Third-generation memorial specialists in Singapore. We make columbarium marble plaques and supply cremation urns, keepsake jewellery, porcelain photos and Italian memorial plaques — with care, and without hurry.</p>
				</div>
				<nav class="mol-foot__col" aria-label="Collections"><h2>Collections</h2><ul>
					<?php echo $link( 'Marble & Onyx Urns', mol_cat_link( 'marble-onyx-urns' ) ) . $link( 'Italian Designer Urns', mol_cat_link( 'italian-designer-urns' ) ) . $link( 'Contemporary Urns', mol_cat_link( 'contemporary-urns' ) ) . $link( 'Keepsake Urns', mol_cat_link( 'keepsake-urns' ) ) . $link( 'Keepsake Jewellery', mol_cat_link( 'keepsake-jewellery' ) ); ?>
				</ul></nav>
				<nav class="mol-foot__col" aria-label="Services"><h2>Services</h2><ul>
					<?php echo $link( 'Columbarium Marble Plaques', mol_cat_link( 'memorial-plaques' ) ) . $link( 'Italian Porcelain Plaques', mol_cat_link( 'memorial-plaques' ) ) . $link( 'Inland Ash Scattering', home_url( '/inland-ash-scattering/' ) ) . $link( 'Our Story', home_url( '/our-story/' ) ) . $link( 'Professional Partnerships', home_url( '/partnerships/' ) ) . $link( 'Contact', home_url( '/contact/' ) ); ?>
				</ul></nav>
				<div class="mol-foot__col"><h2>Speak with us</h2><ul class="mol-foot__contact">
					<?php if ( $phone ) : ?><li><?php echo mol_icon( 'phone', 16 ); ?><a href="<?php echo esc_attr( mol_tel( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
					<?php if ( $mobile ) : ?><li><?php echo mol_icon( 'whatsapp', 16 ); ?><a href="<?php echo esc_url( mol_wa() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '/\D/', '', $mobile ) === preg_replace( '/\D/', '', (string) $phone ) ? 'WhatsApp us' : $mobile . ' (WhatsApp)' ); ?></a></li><?php endif; ?>
					<?php if ( $email ) : ?><li><?php echo mol_icon( 'mail', 16 ); ?><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
					<li><?php echo mol_icon( 'pin', 16 ); ?><span><?php echo $addr ? nl2br( esc_html( $addr ) ) : 'Showroom visits by appointment'; ?></span></li>
					<?php if ( mol_opt( 'hours' ) ) : ?><li><?php echo mol_icon( 'clock', 16 ); ?><span><?php echo esc_html( mol_opt( 'hours' ) ); ?></span></li><?php endif; ?>
				</ul></div>
			</div>
			<div class="mol-foot__base">
				<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Memories Of Life Pte Ltd. All rights reserved.</p>
				<ul>
					<?php if ( mol_opt( 'instagram' ) ) : ?><li><a href="https://www.instagram.com/<?php echo esc_attr( mol_opt( 'instagram' ) ); ?>/" target="_blank" rel="noopener"><?php echo mol_icon( 'instagram', 16 ); ?> @<?php echo esc_html( mol_opt( 'instagram' ) ); ?></a></li><?php endif; ?>
					<?php if ( mol_opt( 'facebook' ) ) : ?><li><a href="<?php echo esc_url( mol_opt( 'facebook' ) ); ?>" target="_blank" rel="noopener"><?php echo mol_icon( 'facebook', 16 ); ?> Facebook</a></li><?php endif; ?>
					<li><a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ); ?>">Privacy</a></li>
				</ul>
			</div>
		</div>
	</div>
	<?php
	return mol_min( ob_get_clean() );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Home sections
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_hero', function () {
	ob_start();
	?>
	<section class="mol-hero">
		<div class="mol-wrap mol-hero__grid">
			<div class="mol-hero__copy">
				<p class="mol-eyebrow">~ The Memorial Specialist ~</p>
				<h1 class="mol-hero__title">A gentle place<br>to keep <em>a life</em><br>well remembered</h1>
				<p class="mol-lead">Cremation urns carved from natural stone and finished by hand in Italy, keepsake jewellery that stays close to the heart, and memorial plaques made with care in Singapore.</p>
				<div class="mol-actions">
					<a class="mol-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Explore the collection</a>
					<a class="mol-btn mol-btn--ghost" href="<?php echo esc_url( mol_wa( 'Hello Memories Of Life, I would like some advice.' ) ); ?>" target="_blank" rel="noopener"><?php echo mol_icon( 'whatsapp', 16 ); ?> Speak with us</a>
				</div>
			</div>
			<div class="mol-hero__art">
				<figure class="mol-arch mol-arch--hero">
					<img src="<?php echo mol_img( 'hero-orchid.jpg' ); ?>" alt="White sphere urn with a single orchid, on a pale stone shelf" width="1200" height="1200" fetchpriority="high">
				</figure>
				<figure class="mol-arch mol-arch--small">
					<img src="<?php echo mol_img( 'scene-calla.jpg' ); ?>" alt="" width="600" height="600" loading="lazy">
				</figure>
				<span class="mol-hero__swoosh" aria-hidden="true"></span>
			</div>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() );
} );

add_shortcode( 'mol_pillars', function () {
	return '<section class="mol-creed"><div class="mol-wrap">' . mol_rule()
		. '<p>An authorised NEA contractor for columbarium and burial services. Our columbarium plaques are made and engraved '
		. 'in our own workshop, and our urns are carved from natural onyx and marble, or hand-decorated in Italy — '
		. '<em>each one personalised for the life it remembers.</em></p>'
		. '</div></section>';
} );

add_shortcode( 'mol_collections', function () {
	$tiles = [
		[ 'marble-onyx-urns', 'Marble & Onyx Urns', 'Carved from a single stone', 'scene-onyx.jpg' ],
		[ 'italian-designer-urns', 'Italian Designer Urns', 'Hand-decorated in Italy', 'scene-lavender.jpg' ],
		[ 'contemporary-urns', 'Contemporary Urns', 'Quietly modern forms', 'modern-a270.jpg' ],
		[ 'keepsake-urns', 'Keepsake Urns', 'To share among family', 'keep-k-0021.jpg' ],
		[ 'keepsake-jewellery', 'Keepsake Jewellery', 'Close to the heart', '' ],
		[ 'memorial-plaques', 'Memorial Plaques', 'Marble & Italian porcelain', 'scene-plaque.jpg' ],
	];
	$html = '';
	foreach ( $tiles as $n => [ $slug, $name, $line, $img ] ) {
		$t   = get_term_by( 'slug', $slug, 'product_cat' );
		$src = $img && file_exists( MOL_DIR . '/assets/img/' . $img ) ? mol_img( $img ) : '';
		if ( ! $src && $t && ( $tid = get_term_meta( $t->term_id, 'thumbnail_id', true ) ) ) {
			$src = esc_url( (string) wp_get_attachment_image_url( (int) $tid, 'large' ) );
		}
		$html .= '<li><a class="mol-tile" href="' . esc_url( mol_cat_link( $slug ) ) . '">'
			. '<span class="mol-tile__img"><img src="' . $src . '" alt="" loading="lazy" width="600" height="750"></span>'
			. '<span class="mol-tile__num">' . sprintf( '%02d', $n + 1 ) . '</span>'
			. '<span class="mol-tile__name">' . esc_html( $name ) . '</span>'
			. '<span class="mol-tile__line">' . esc_html( $line ) . ( $t ? ' · ' . (int) $t->count . ' pieces' : '' ) . '</span>'
			. '</a></li>';
	}
	return '<section class="mol-section mol-collections"><div class="mol-wrap">'
		. mol_heading( 'Our collections', 'Every life, honoured in its own way', 'From hand-carved onyx to porcelain painted in Italy — each piece is chosen to give families a place for remembrance that feels right.' )
		. '<ul class="mol-tiles">' . $html . '</ul></div></section>';
} );

add_shortcode( 'mol_featured', function ( $atts ) {
	$a   = shortcode_atts( [ 'title' => 'Selected pieces', 'eyebrow' => 'From the showroom', 'cat' => '', 'priced' => '', 'limit' => 30 ], $atts );
	$q   = [ 'status' => 'publish', 'limit' => (int) $a['limit'], 'orderby' => 'menu_order', 'order' => 'ASC' ];
	if ( $a['cat'] ) {
		$q['category'] = array_map( 'trim', explode( ',', $a['cat'] ) );
	} else {
		$q['featured'] = true;
	}
	$products = wc_get_products( $q );
	if ( ! $a['cat'] ) {
		// Jewellery has its own section; keep this rail for urns, keepsakes and plaques.
		$products = array_values( array_filter( $products, fn( $p ) => ! has_term( 'keepsake-jewellery', 'product_cat', $p->get_id() ) ) );
	}
	if ( $a['priced'] ) {
		$products = array_values( array_filter( $products, fn( $p ) => ! mol_is_enquiry( $p ) ) );
	}
	return '<section class="mol-section mol-featured"><div class="mol-wrap">'
		. '<div class="mol-split-head">' . mol_heading( $a['eyebrow'], esc_html( $a['title'] ), '', 'h2', 'left' )
		. '<a class="mol-link" href="' . esc_url( $a['cat'] ? mol_cat_link( explode( ',', $a['cat'] )[0] ) : wc_get_page_permalink( 'shop' ) ) . '">View all ' . mol_icon( 'arrow', 16 ) . '</a></div>'
		. mol_rail( $products, $a['title'] ) . '</div></section>';
} );

add_shortcode( 'mol_jewellery', function () {
	$products = wc_get_products( [ 'status' => 'publish', 'limit' => 8, 'category' => [ 'pendants' ], 'featured' => true ] );
	$cards    = '';
	foreach ( array_slice( $products, 0, 4 ) as $p ) {
		$cards .= '<li>' . mol_card( $p ) . '</li>';
	}
	ob_start();
	?>
	<section class="mol-section mol-story">
		<div class="mol-wrap mol-story__grid">
			<figure class="mol-arch mol-story__img"><img src="<?php echo mol_img( 'scene-jewellery.jpg' ); ?>" alt="Keepsake pendant and bracelet displayed in our showroom" loading="lazy" width="1000" height="1000"></figure>
			<div class="mol-story__copy">
				<?php echo mol_heading( 'Keepsake jewellery', 'Keep your loved one <em>close to your heart</em>', '', 'h2', 'left' ); ?>
				<p>Each pendant and charm holds a small sealed chamber for a portion of ashes, a lock of hair or a little soil from a place that mattered. Worn every day, quietly — a memory you can carry.</p>
				<blockquote class="mol-pullquote"><p>A part of them, forever with you — in every keepsake, their love lives on.</p><cite>From the wall at The Memorial Hub</cite></blockquote>
				<ul class="mol-ticks">
					<li><?php echo mol_icon( 'check', 18 ); ?> We fill and seal your keepsake for you</li>
					<li><?php echo mol_icon( 'check', 18 ); ?> Sterling, gold-tone and stainless steel finishes</li>
					<li><?php echo mol_icon( 'check', 18 ); ?> Pendants, bracelet charms and gentlemen’s bracelets</li>
				</ul>
				<div class="mol-actions">
					<a class="mol-btn" href="<?php echo esc_url( mol_cat_link( 'keepsake-jewellery' ) ); ?>">View keepsake jewellery</a>
					<a class="mol-btn mol-btn--ghost" href="<?php echo esc_url( mol_artglass_url() ); ?>" target="_blank" rel="noopener">Art glass jewellery <span class="mol-ext"><?php echo mol_icon( 'arrow', 14 ); ?></span></a>
				</div>
			</div>
		</div>
		<div class="mol-wrap"><ul class="mol-grid mol-grid--4"><?php echo $cards; ?></ul></div>
	</section>
	<?php
	return mol_min( ob_get_clean() );
} );

/** Art glass keepsake jewellery is browsed on GoldenFlower; this band points there. */
function mol_artglass_band(): string {
	$url = mol_artglass_url();
	return mol_min( '<section class="mol-section mol-artglass"><div class="mol-wrap mol-story__grid">'
		. '<figure class="mol-arch mol-story__img"><img src="' . mol_img( 'scene-artglass.jpg' ) . '" alt="Art glass colours, from translucent to matt, starry sky and lavender" loading="lazy" width="1000" height="1150"></figure>'
		. '<div class="mol-story__copy">'
		. mol_heading( 'Art glass keepsake jewellery', 'Their memory, <em>held in glass</em>', '', 'h2', 'left' )
		. '<p>A small portion of ashes or hair is fused into art glass and set into necklaces, bracelets, rings, earrings and beads — in dozens of colours, from translucent and matt to starry sky and lavender.</p>'
		. '<p>The full art glass collection is on our GoldenFlower website, where you can browse every design and chat with the same team.</p>'
		. '<div class="mol-actions"><a class="mol-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Browse art glass jewellery <span class="mol-ext">' . mol_icon( 'arrow', 14 ) . '</span></a>'
		. '<a class="mol-btn mol-btn--ghost" href="' . esc_url( mol_wa( 'Hello, I would like to ask about art glass keepsake jewellery.' ) ) . '" target="_blank" rel="noopener">Ask us on WhatsApp</a></div>'
		. '</div></div></section>' );
}
add_shortcode( 'mol_artglass', 'mol_artglass_band' );

add_shortcode( 'mol_faith', function () {
	$items = [
		[ 'buddhist-taoist', 'lotus', 'Buddhist & Taoist', 'Urns with Guan Yin, Di Zang, the Heart Sutra and lotus motifs, carved in jade-green onyx and white marble.' ],
		[ 'christian-catholic', 'cross', 'Christian & Catholic', 'Divine Mercy, Rosary and cross engravings, with space for a name, dates and a favourite verse.' ],
		[ 'free-thinker', 'circle', 'Free Thinker', 'Pure forms in onyx, marble and porcelain — personal, timeless and free of symbols.' ],
	];
	$html = '';
	foreach ( $items as [ $slug, $icon, $name, $text ] ) {
		$t     = get_term_by( 'slug', $slug, 'product_tag' );
		$html .= '<li><a class="mol-faith__card" href="' . esc_url( mol_tag_link( $slug ) ) . '">' . mol_icon( $icon, 34 )
			. '<h3>' . esc_html( $name ) . '</h3><p>' . esc_html( $text ) . '</p>'
			. '<span class="mol-link">' . ( $t ? (int) $t->count . ' urns & plaques' : 'View all' ) . ' ' . mol_icon( 'arrow', 16 ) . '</span></a></li>';
	}
	return '<section class="mol-section mol-faith"><div class="mol-wrap">'
		. mol_heading( 'Choose by faith', 'Honouring every tradition', 'Many families look for an urn that reflects the beliefs of their loved one. Our team can also engrave religious texts, names in English and Chinese, and dates on most urns.' )
		. '<ul class="mol-faith__grid">' . $html . '</ul></div></section>';
} );

add_shortcode( 'mol_services', function () {
	$ias = wc_get_products( [ 'sku' => 'IAS', 'limit' => 1 ] );
	$ias = $ias ? $ias[0] : null;
	ob_start();
	?>
	<section class="mol-section mol-services">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Memorial services', 'Made and arranged with care', '' ); ?>
			<div class="mol-services__grid">
				<article class="mol-service">
					<figure><img src="<?php echo mol_img( 'scene-engraving.jpg' ); ?>" alt="Lotus urn engraving sample" loading="lazy" width="800" height="600"></figure>
					<div>
						<p class="mol-eyebrow">Our workshop</p>
						<h3>Columbarium marble plaques</h3>
						<p>We manufacture marble plaques for columbarium niches across Singapore — engraved names in English and Chinese, dates, religious symbols and a porcelain photo, sized to each columbarium’s requirements.</p>
						<a class="mol-link" href="<?php echo esc_url( mol_cat_link( 'memorial-plaques' ) ); ?>">Plaques &amp; porcelain photos <?php echo mol_icon( 'arrow', 16 ); ?></a>
					</div>
				</article>
				<article class="mol-service">
					<figure><img src="<?php echo mol_img( 'scene-plaque.jpg' ); ?>" alt="Italian porcelain memorial plaque with a portrait by a lake" loading="lazy" width="800" height="600"></figure>
					<div>
						<p class="mol-eyebrow">Made in Italy</p>
						<h3>Italian porcelain memorial plaques</h3>
						<p>A life story on porcelain — a portrait, favourite photographs, verses and tributes from family, designed by us from a short questionnaire and fired in Italy.</p>
						<a class="mol-link" href="<?php echo esc_url( mol_cat_link( 'memorial-plaques' ) ); ?>">See plaque designs <?php echo mol_icon( 'arrow', 16 ); ?></a>
					</div>
				</article>
				<article class="mol-service">
					<figure><img src="<?php echo mol_img( 'scene-garden.jpg' ); ?>" alt="The Garden of Serenity at Mandai" loading="lazy" width="800" height="600"></figure>
					<div>
						<p class="mol-eyebrow">Garden of Peace · Garden of Serenity</p>
						<h3>Inland ash scattering</h3>
						<p>From the application at the wake to guiding your family on the day, we handle each step — including ash collection and complimentary storage. The NEA scattering fee is included.</p>
						<a class="mol-link" href="<?php echo esc_url( home_url( '/inland-ash-scattering/' ) ); ?>">What the package includes <?php echo mol_icon( 'arrow', 16 ); ?></a>
					</div>
				</article>
			</div>
			<?php
			$more = [ 'EXH' => 'Exhumation', 'SEA' => 'Sea burial', 'MNK' => 'Monk prayer services', 'NIC' => 'Removal of niches', 'OCP' => 'Opening ceremony plaques', 'CMP' => 'Commemorative plaques' ];
			$li   = '';
			foreach ( $more as $sku => $label ) {
				$li .= '<li><a href="' . esc_url( mol_sku_link( $sku, 'memorial-services' ) ) . '">' . esc_html( $label ) . ' ' . mol_icon( 'arrow', 14 ) . '</a></li>';
			}
			?>
			<div class="mol-services__more">
				<p class="mol-eyebrow">Other services</p>
				<ul><?php echo $li; // phpcs:ignore ?></ul>
			</div>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() );
} );

add_shortcode( 'mol_process', function () {
	$steps = [
		[ 'Speak with us', 'Call, WhatsApp or visit. There is no rush — we will listen first.' ],
		[ 'Choose & personalise', 'Select an urn, keepsake or plaque, and the names, dates and words to go with it.' ],
		[ 'Approve the proof', 'For engraving and plaques we send artwork for your approval before anything is made.' ],
		[ 'Delivered with care', 'Collected from us, delivered to you, or installed at the columbarium.' ],
	];
	$html = '';
	foreach ( $steps as $i => [ $t, $d ] ) {
		$html .= '<li><span class="mol-step__n">' . esc_html( [ 'I', 'II', 'III', 'IV' ][ $i ] ) . '</span><h3>' . esc_html( $t ) . '</h3><p>' . esc_html( $d ) . '</p></li>';
	}
	return '<section class="mol-section mol-process"><div class="mol-wrap">'
		. mol_heading( 'How we help', 'Guidance at every step', '' )
		. '<ol class="mol-steps">' . $html . '</ol></div></section>';
} );

add_shortcode( 'mol_quote', function () {
	return mol_min( '<section class="mol-quote"><div class="mol-wrap">' . mol_rule()
		. '<blockquote><p>Your love will light our way.<br>Your memory will forever be with us.</p></blockquote>'
		. mol_rule() . '</div></section>' );
} );

add_shortcode( 'mol_contact_band', function () {
	$phone = mol_opt( 'phone' );
	ob_start();
	?>
	<section class="mol-section mol-cta">
		<div class="mol-wrap mol-cta__grid">
			<div>
				<?php echo mol_heading( 'We are here for you', 'Let us help you choose', 'Every family’s needs are different. Speak with our team for gentle, no-obligation advice on urns, plaques, personalisation and arrangements.', 'h2', 'left' ); ?>
			</div>
			<div class="mol-cta__actions">
				<?php if ( mol_opt( 'whatsapp' ) ) : ?><a class="mol-btn" href="<?php echo esc_url( mol_wa( 'Hello Memories Of Life, I would like some advice.' ) ); ?>" target="_blank" rel="noopener"><?php echo mol_icon( 'whatsapp', 18 ); ?> WhatsApp <?php echo esc_html( mol_opt( 'mobile' ) ); ?></a><?php endif; ?>
				<?php if ( $phone ) : ?><a class="mol-btn mol-btn--ghost" href="<?php echo esc_attr( mol_tel( $phone ) ); ?>"><?php echo mol_icon( 'phone', 18 ); ?> Call <?php echo esc_html( $phone ); ?></a><?php endif; ?>
				<p><?php echo esc_html( mol_opt( 'hours' ) ); ?></p>
			</div>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Inner pages
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_page_hero', function ( $atts ) {
	$a = shortcode_atts( [ 'eyebrow' => '', 'title' => '', 'lead' => '', 'img' => '' ], $atts );
	return mol_min( '<section class="mol-pagehero' . ( $a['img'] ? ' has-img' : '' ) . '">'
		. ( $a['img'] ? '<img class="mol-pagehero__bg" src="' . mol_img( $a['img'] ) . '" alt="" width="1600" height="900">' : '' )
		. '<div class="mol-wrap">' . mol_heading( $a['eyebrow'], esc_html( $a['title'] ), esc_html( $a['lead'] ), 'h1' ) . '</div></section>' );
} );

add_shortcode( 'mol_story', function () {
	ob_start();
	?>
	<section class="mol-section mol-prose">
		<div class="mol-wrap mol-prose__grid">
			<figure class="mol-arch"><img src="<?php echo mol_img( 'scene-princess.jpg' ); ?>" alt="A keepsake urn displayed in a calm, light living room" loading="lazy" width="1200" height="900"></figure>
			<div>
				<p class="mol-eyebrow">Our story</p>
				<h2 class="mol-title">A legacy of craftsmanship, <em>compassion &amp; innovation</em></h2>
				<p>From our humble beginnings as Chua Chu Kang Marble Co., a family-run business specialising in traditional marble plaques and tombstone craftsmanship, we have evolved into Memories Of Life Pte Ltd, a third-generation memorial specialist in Singapore.</p>
				<p>Through the generations, our commitment has remained unchanged — to honour every life with dignity, respect and exceptional craftsmanship.</p>
				<p>Today, we bring together traditional expertise, modern technology, international craftsmanship and personalised memorial solutions to help families preserve their most precious memories.</p>
				<p>From handcrafted memorial plaques and Italian porcelain photography to contemporary cremation urns and meaningful keepsake jewellery, every creation reflects our dedication to quality and compassionate care.</p>
				<p>We believe that our work is more than creating memorials. It is about preserving stories, celebrating lives and keeping legacies alive for generations to come.</p>
				<blockquote class="mol-pullquote"><p>Memories Of Life — A Legacy Lives Forever.</p></blockquote>
			</div>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() ) . do_shortcode( '[mol_pillars][mol_process][mol_contact_band]' );
} );

add_shortcode( 'mol_contact', function () {
	$phone  = mol_opt( 'phone' );
	$mobile = mol_opt( 'mobile' );
	$email  = mol_opt( 'email' );
	$addr   = mol_opt( 'address' );
	$cards  = [];
	if ( $phone ) {
		$cards[] = [ 'phone', 'Call us', $phone, mol_tel( $phone ) ];
	}
	if ( mol_opt( 'whatsapp' ) ) {
		$cards[] = [ 'whatsapp', 'WhatsApp', $mobile ?: 'Message us', mol_wa( 'Hello Memories Of Life, ' ) ];
	}
	if ( $email ) {
		$cards[] = [ 'mail', 'Email', $email, 'mailto:' . $email ];
	}
	if ( mol_opt( 'instagram' ) ) {
		$cards[] = [ 'instagram', 'Instagram', '@' . mol_opt( 'instagram' ), 'https://www.instagram.com/' . mol_opt( 'instagram' ) . '/' ];
	}
	$html = '';
	foreach ( $cards as [ $i, $t, $v, $u ] ) {
		$ext   = 0 === strpos( $u, 'http' );
		$html .= '<li><a class="mol-contact__card" href="' . esc_url( $u, [ 'http', 'https', 'tel', 'mailto' ] ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . mol_icon( $i, 26 ) . '<span>' . esc_html( $t ) . '</span><b>' . esc_html( $v ) . '</b></a></li>';
	}
	return mol_min( '<section class="mol-section mol-contact"><div class="mol-wrap">'
		. '<ul class="mol-contact__grid">' . $html . '</ul>'
		. '<div class="mol-contact__visit">' . mol_icon( 'pin', 22 ) . '<div><h2>Visit our showroom</h2><p>' . ( $addr ? nl2br( esc_html( $addr ) ) : 'Visits are by appointment, so we can give your family our full attention. Message us to arrange a time.' ) . '</p>' . ( mol_opt( 'hours' ) ? '<p>' . esc_html( mol_opt( 'hours' ) ) . '</p>' : '' )
		. ( $addr ? '<a class="mol-link" href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( str_replace( "\n", ', ', $addr ) ) ) . '" target="_blank" rel="noopener">Get directions ' . mol_icon( 'arrow', 16 ) . '</a>' : '' ) . '</div></div>'
		. '</div></section>' );
} );
