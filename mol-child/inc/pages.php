<?php
/**
 * Landing pages: The Memorial Hub (showroom), Family Guidance Centre,
 * Inland Ash Scattering, Porcelain Photos, plus Google reviews and the
 * visit-booking form they share.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mol_page_url( string $slug ): string {
	return home_url( '/' . $slug . '/' );
}

/** Showroom photos: drop JPGs into assets/img/hub/ (hub-01.jpg, hub-02.jpg …). */
function mol_hub_photos(): array {
	$files = glob( MOL_DIR . '/assets/img/hub/*.{jpg,jpeg,png,webp}', GLOB_BRACE ) ?: [];
	sort( $files );
	return array_map( fn( $f ) => 'hub/' . basename( $f ), $files );
}

/** Short showroom clips in assets/video/hub-NN.mp4, each with a hub-NN.jpg poster. */
function mol_hub_videos(): array {
	$labels = [
		'hub-01' => 'The reflection wall and corridor',
		'hub-02' => 'Marble and onyx urns',
		'hub-03' => 'Urns with gilded Buddhist motifs',
		'hub-04' => 'Contemporary urns',
	];
	$files = glob( MOL_DIR . '/assets/video/hub-*.mp4' ) ?: [];
	sort( $files );
	$out = [];
	foreach ( $files as $f ) {
		$key   = basename( $f, '.mp4' );
		$out[] = [
			'src'    => MOL_URI . '/assets/video/' . $key . '.mp4?v=' . filemtime( $f ),
			'poster' => file_exists( MOL_DIR . '/assets/video/' . $key . '.jpg' ) ? MOL_URI . '/assets/video/' . $key . '.jpg' : '',
			'label'  => $labels[ $key ] ?? 'Inside The Memorial Hub',
		];
	}
	return $out;
}

function mol_maps_url(): string {
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( 'Memories Of Life, ' . str_replace( "\n", ', ', mol_opt( 'address' ) ) );
}

function mol_reviews_url(): string {
	return mol_opt( 'reviews_url' ) ?: ( mol_google_reviews()['url'] ?? '' ) ?: mol_maps_url();
}

/** Two-column image + copy block. */
function mol_split( string $img, string $alt, string $copy, bool $flip = false ): string {
	return '<section class="mol-section mol-story' . ( $flip ? ' is-flip' : '' ) . '"><div class="mol-wrap mol-story__grid">'
		. '<figure class="mol-arch mol-story__img"><img src="' . mol_img( $img ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" width="1000" height="1200"></figure>'
		. '<div class="mol-story__copy">' . $copy . '</div></div></section>';
}

function mol_ticks( array $items ): string {
	$html = '';
	foreach ( $items as $i ) {
		$html .= '<li>' . mol_icon( 'check', 18 ) . ' ' . $i . '</li>';
	}
	return '<ul class="mol-ticks">' . $html . '</ul>';
}

function mol_steps_list( array $steps ): string {
	$html = '';
	foreach ( $steps as $i => [ $t, $d ] ) {
		$html .= '<li><span class="mol-step__n">' . esc_html( (string) ( $i + 1 ) ) . '</span><h3>' . esc_html( $t ) . '</h3><p>' . $d . '</p></li>';
	}
	return '<ol class="mol-steps mol-steps--' . count( $steps ) . '">' . $html . '</ol>';
}

function mol_wa_btn( string $label, string $text, string $class = 'mol-btn' ): string {
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( mol_wa( $text ) ) . '" target="_blank" rel="noopener">' . mol_icon( 'whatsapp', 18 ) . ' ' . esc_html( $label ) . '</a>';
}

// ─────────────────────────────────────────────────────────────────────────────
// Google reviews
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Google reviews from the Places API (New). Needs MOL_PLACES_KEY in wp-config.php
 * and a Place ID in Appearance → Memories Of Life. Cached for 12 hours; a failed
 * call is cached for an hour so a bad key never slows every page down.
 */
function mol_google_reviews(): array {
	$key   = defined( 'MOL_PLACES_KEY' ) ? (string) MOL_PLACES_KEY : '';
	$place = mol_opt( 'place_id' );
	if ( '' === $key || '' === $place ) {
		return [];
	}
	$cache = 'mol_greviews_' . md5( $place );
	$hit   = get_transient( $cache );
	if ( is_array( $hit ) ) {
		return $hit;
	}
	$res  = wp_remote_get( 'https://places.googleapis.com/v1/places/' . rawurlencode( $place ) . '?languageCode=en', [
		'timeout' => 6,
		'headers' => [
			'X-Goog-Api-Key'   => $key,
			'X-Goog-FieldMask' => 'rating,userRatingCount,googleMapsUri,reviews',
		],
	] );
	$data = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || ! is_array( $data ) ) {
		set_transient( $cache, [], HOUR_IN_SECONDS );
		return [];
	}
	$out = [
		'rating'  => (float) ( $data['rating'] ?? 0 ),
		'count'   => (int) ( $data['userRatingCount'] ?? 0 ),
		'url'     => (string) ( $data['googleMapsUri'] ?? '' ),
		'reviews' => [],
	];
	foreach ( (array) ( $data['reviews'] ?? [] ) as $r ) {
		$text = trim( (string) ( $r['originalText']['text'] ?? $r['text']['text'] ?? '' ) );
		if ( '' === $text ) {
			continue;
		}
		$out['reviews'][] = [
			'name'  => (string) ( $r['authorAttribution']['displayName'] ?? '' ),
			'link'  => (string) ( $r['authorAttribution']['uri'] ?? '' ),
			'stars' => max( 1, min( 5, (int) ( $r['rating'] ?? 5 ) ) ),
			'when'  => (string) ( $r['relativePublishTimeDescription'] ?? '' ),
			'text'  => $text,
		];
	}
	set_transient( $cache, $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

/** Reviews typed into Appearance → Memories Of Life, one per line: Name | stars | text. */
function mol_reviews(): array {
	$out = [];
	foreach ( preg_split( '/\R/', mol_opt( 'reviews' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 3 ) );
		if ( 3 === count( $parts ) && '' !== $parts[2] ) {
			$out[] = [ 'name' => $parts[0], 'link' => '', 'stars' => max( 1, min( 5, (int) $parts[1] ) ), 'when' => '', 'text' => $parts[2] ];
		}
	}
	return $out;
}

function mol_stars( int $n ): string {
	return '<span class="mol-stars" aria-label="' . $n . ' out of 5 stars">' . str_repeat( '★', $n ) . '<span>' . str_repeat( '★', 5 - $n ) . '</span></span>';
}

add_shortcode( 'mol_reviews', function () {
	$g       = mol_google_reviews();
	$reviews = $g['reviews'] ?? [];
	$from_g  = (bool) $reviews;
	if ( ! $reviews ) {
		$reviews = mol_reviews();
	}
	$url  = mol_opt( 'reviews_url' ) ?: ( $g['url'] ?? '' ) ?: mol_maps_url();
	$link = '<a class="mol-btn mol-btn--ghost" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Read all reviews on Google <span class="mol-ext">' . mol_icon( 'arrow', 14 ) . '</span></a>';
	if ( ! $reviews ) {
		return mol_min( '<section class="mol-reviews is-slim"><div class="mol-wrap"><p class="mol-eyebrow">Google reviews</p>'
			. '<p class="mol-reviews__lead">Read what families say about Memories Of Life on Google.</p>' . $link . '</div></section>' );
	}
	$summary = '';
	if ( ! empty( $g['rating'] ) && ! empty( $g['count'] ) ) {
		$summary = '<p class="mol-reviews__score"><strong>' . esc_html( number_format( $g['rating'], 1 ) ) . '</strong> '
			. mol_stars( (int) round( $g['rating'] ) ) . ' <span>' . esc_html( sprintf( _n( '%s Google review', '%s Google reviews', $g['count'] ), number_format_i18n( $g['count'] ) ) ) . '</span></p>';
	}
	$cards = '';
	foreach ( array_slice( $reviews, 0, 9 ) as $r ) {
		$text = $r['text'];
		$more = mb_strlen( $text ) > 320;
		if ( $more ) {
			$text = rtrim( mb_substr( $text, 0, 300 ), " ,.;:\n" ) . '…';
		}
		$name = esc_html( $r['name'] );
		if ( $r['link'] ) {
			$name = '<a href="' . esc_url( $r['link'] ) . '" target="_blank" rel="noopener nofollow">' . $name . '</a>';
		}
		$cards .= '<li><p class="mol-reviews__stars">' . mol_stars( $r['stars'] ) . ( $r['when'] ? ' <span class="mol-reviews__when">' . esc_html( $r['when'] ) . '</span>' : '' ) . '</p>'
			. '<blockquote>' . nl2br( esc_html( $text ) ) . '</blockquote>'
			. '<p class="mol-reviews__name">' . $name . ( $from_g ? ' <span class="mol-reviews__src">on Google</span>' : '' ) . '</p></li>';
	}
	return mol_min( '<section class="mol-section mol-reviews"><div class="mol-wrap">'
		. mol_heading( 'Google reviews', 'Words from the families we serve', '' )
		. $summary
		. '<div class="mol-carousel" data-mol-carousel>'
		. '<button class="mol-carousel__btn is-prev" type="button" aria-label="Previous reviews">' . mol_icon( 'chev', 18 ) . '</button>'
		. '<ul class="mol-reviews__grid mol-carousel__track" tabindex="0" aria-label="Google reviews">' . $cards . '</ul>'
		. '<button class="mol-carousel__btn is-next" type="button" aria-label="Next reviews">' . mol_icon( 'chev', 18 ) . '</button>'
		. '<div class="mol-carousel__dots" aria-hidden="true"></div></div>'
		. '<div class="mol-reviews__more">' . $link . '</div></div></section>' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Book a visit (sends the request by WhatsApp; no data is stored on the site)
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_booking', function ( $atts ) {
	$a      = shortcode_atts( [ 'title' => 'Book a visit to The Memorial Hub' ], $atts );
	$topics = [ 'Cremation urns', 'Columbarium plaques', 'Porcelain photos', 'Italian memorial plaques', 'Keepsake jewellery', 'Inland ash scattering', 'Not sure yet' ];
	$checks = '';
	foreach ( $topics as $t ) {
		$checks .= '<label class="mol-check"><input type="checkbox" name="topics" value="' . esc_attr( $t ) . '"><span>' . esc_html( $t ) . '</span></label>';
	}
	ob_start();
	?>
	<section class="mol-section mol-book" id="book">
		<div class="mol-wrap mol-book__grid">
			<div>
				<?php echo mol_heading( 'Appointments', esc_html( $a['title'] ), 'Let us know when you would like to come and what you would like to see, and we will set aside time for your family. Your request is sent to us on WhatsApp, and we will reply to confirm.', 'h2', 'left' ); ?>
				<p class="mol-book__alt">Prefer to call? <a href="<?php echo esc_attr( mol_tel( mol_opt( 'phone' ) ) ); ?>"><?php echo esc_html( mol_opt( 'phone' ) ); ?></a></p>
			</div>
			<form class="mol-form" data-mol-book data-wa="<?php echo esc_attr( mol_opt( 'whatsapp' ) ); ?>">
				<div class="mol-form__row">
					<label>Your name<input name="name" required autocomplete="name"></label>
					<label>Phone<input name="phone" type="tel" required autocomplete="tel"></label>
				</div>
				<div class="mol-form__row">
					<label>Preferred date<input name="date" type="date" required min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
					<label>Preferred time<select name="time"><option>Morning</option><option>Afternoon</option><option>Evening</option></select></label>
				</div>
				<label>Number of people<select name="people"><option>1</option><option selected>2</option><option>3</option><option>4</option><option>5 or more</option></select></label>
				<fieldset><legend>What would you like to see?</legend><div class="mol-form__checks"><?php echo $checks; // phpcs:ignore ?></div></fieldset>
				<label>Anything we should know? <span>(optional)</span><textarea name="note" rows="3"></textarea></label>
				<button class="mol-btn" type="submit"><?php echo mol_icon( 'whatsapp', 18 ); ?> Send request on WhatsApp</button>
			</form>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() );
} );

// ─────────────────────────────────────────────────────────────────────────────
// The Memorial Hub
// ─────────────────────────────────────────────────────────────────────────────

/** Home-page band pointing to the showroom and the guidance centre. */
add_shortcode( 'mol_hub_band', function () {
	$photos = mol_hub_photos();
	$img    = $photos ? $photos[0] : 'scene-princess.jpg';
	return mol_min( '<section class="mol-section mol-hubband"><div class="mol-wrap mol-story__grid">'
		. '<figure class="mol-arch mol-story__img"><img src="' . mol_img( $img ) . '" alt="The Memorial Hub showroom" loading="lazy" width="1000" height="1200"></figure>'
		. '<div class="mol-story__copy">'
		. mol_heading( 'The Memorial Hub · Boon Lay', 'A place for <em>meaningful remembrance</em>', '', 'h2', 'left' )
		. '<p>Our showroom at Trade Hub 21 is a calm, comfortable space where your family can see and hold our urns, compare plaque stones and porcelain photos, and talk things through with our team — without any pressure to decide.</p>'
		. mol_ticks( [ 'Urns, plaques, porcelain photos and keepsakes, all in one place', 'Time set aside for your family, by appointment', 'Engraving in English and Chinese' ] )
		. '<div class="mol-actions"><a class="mol-btn" href="' . esc_url( mol_page_url( 'memorial-hub' ) . '#book' ) . '">Book a visit</a>'
		. '<a class="mol-btn mol-btn--ghost" href="' . esc_url( mol_page_url( 'memorial-hub' ) ) . '">Explore The Memorial Hub</a></div>'
		. '<p class="mol-hubband__guide">Not sure what you need? <a href="' . esc_url( mol_page_url( 'family-guidance' ) ) . '">Start with our Family Guidance Centre ' . mol_icon( 'arrow', 14 ) . '</a></p>'
		. '</div></div></section>' );
} );

add_shortcode( 'mol_hub', function () {
	$addr    = mol_opt( 'address' );
	$photos  = mol_hub_photos();
	$tour    = mol_opt( 'tour' );
	$explore = [
		[ 'Cremation urns', 'Onyx and marble urns carved from a single stone, and Italian designer urns — to see the colour and weight in person.', mol_cat_link( 'cremation-urns' ) ],
		[ 'Columbarium plaques', 'All ten marble and granite stones, engraving and lettering samples, and layouts for every faith.', mol_cat_link( 'memorial-plaques' ) ],
		[ 'Porcelain photos', 'Oval, rectangular, heart and Bohemia shapes, with and without gold rims.', mol_page_url( 'porcelain-photos' ) ],
		[ 'Keepsake jewellery', 'Pendants, charms and bracelets that hold a small portion of ashes — and art glass pieces.', mol_cat_link( 'keepsake-jewellery' ) ],
		[ 'Italian memorial plaques', 'Porcelain plaques designed from your photographs, in many shapes and backgrounds.', mol_sku_link( 'IMP', 'memorial-plaques' ) ],
		[ 'Services', 'Inland ash scattering, sea burial, exhumation, monk prayers and niche removal — explained face to face.', mol_cat_link( 'memorial-services' ) ],
	];
	$cards = '';
	foreach ( $explore as [ $t, $d, $u ] ) {
		$cards .= '<li><a href="' . esc_url( $u ) . '"><h3>' . esc_html( $t ) . '</h3><p>' . esc_html( $d ) . '</p><span class="mol-link">View ' . mol_icon( 'arrow', 14 ) . '</span></a></li>';
	}
	$gallery = '';
	$rest    = array_slice( $photos, 1 );
	foreach ( count( $rest ) >= 2 ? $rest : [] as $f ) {
		$gallery .= '<li><img src="' . mol_img( $f ) . '" alt="The Memorial Hub showroom" loading="lazy" width="900" height="900"></li>';
	}
	$embed = '';
	if ( $tour && preg_match( '~(?:youtu\.be/|v=|embed/)([\w-]{11})~', $tour, $m ) ) {
		$embed = '<div class="mol-tour__frame"><iframe src="https://www.youtube-nocookie.com/embed/' . esc_attr( $m[1] ) . '" title="Virtual tour of The Memorial Hub" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
	} elseif ( $tour ) {
		$embed = '<a class="mol-btn" href="' . esc_url( $tour ) . '" target="_blank" rel="noopener">Start the virtual tour</a>';
	}
	$hours = mol_opt( 'hours' ) ?: 'By appointment — message us to arrange a time.';
	$clips = '';
	foreach ( mol_hub_videos() as $v ) {
		$clips .= '<li><figure><div class="mol-clips__frame"><video muted loop playsinline preload="none" data-mol-clip'
			. ( $v['poster'] ? ' poster="' . esc_url( $v['poster'] ) . '"' : '' ) . ' aria-label="' . esc_attr( $v['label'] ) . '">'
			. '<source src="' . esc_url( $v['src'] ) . '" type="video/mp4"></video></div>'
			. '<figcaption>' . esc_html( $v['label'] ) . '</figcaption></figure></li>';
	}

	ob_start();
	?>
	<section class="mol-section mol-story">
		<div class="mol-wrap mol-story__grid">
			<figure class="mol-arch mol-story__img"><img src="<?php echo mol_img( $photos ? $photos[0] : 'scene-onyx.jpg' ); ?>" alt="Inside The Memorial Hub" loading="lazy" width="1000" height="1200"></figure>
			<div class="mol-story__copy">
				<?php echo mol_heading( 'Welcome', 'Somewhere calm to <em>take your time</em>', '', 'h2', 'left' ); ?>
				<p>Choosing a memorial is not something families do often, and rarely something to rush. The Memorial Hub is our showroom in Boon Lay — a quiet, comfortable space where you can sit together, see and hold the pieces, and ask every question you have.</p>
				<p>Our team will walk you through urns, plaques, porcelain photos and keepsakes, explain what each columbarium allows, and help you weigh the options. There is never any pressure to decide on the day.</p>
				<?php echo mol_ticks( [ 'Unhurried appointments for the whole family', 'Engraving samples in English and Chinese', 'Proofs and samples you can see before anything is made' ] ); // phpcs:ignore ?>
				<div class="mol-actions"><a class="mol-btn" href="#book">Book a visit</a><a class="mol-btn mol-btn--ghost" href="<?php echo esc_url( mol_maps_url() ); ?>" target="_blank" rel="noopener">Get directions</a></div>
			</div>
		</div>
	</section>

	<?php if ( $gallery ) : ?>
	<section class="mol-gallery"><div class="mol-wrap"><ul class="mol-gallery__grid<?php echo 3 === count( $rest ) ? ' mol-gallery__grid--3' : ''; ?>"><?php echo $gallery; // phpcs:ignore ?></ul></div></section>
	<?php endif; ?>

	<section class="mol-wall">
		<figure><img src="<?php echo mol_img( 'hub-wall.jpg' ); ?>" alt="Wall lettering at The Memorial Hub: Memories — let them fill your mind, warm your heart, and lead you through." loading="lazy" width="1600" height="1200"></figure>
	</section>

	<section class="mol-section mol-explore">
		<div class="mol-wrap">
			<?php echo mol_heading( 'At The Memorial Hub', 'What you can see and compare', 'Everything we offer is on display, so your family can choose with confidence.' ); ?>
			<ul class="mol-cards"><?php echo $cards; // phpcs:ignore ?></ul>
		</div>
	</section>

	<?php if ( $clips ) : ?>
	<section class="mol-section mol-clips">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Inside The Memorial Hub', 'Take a look around', 'A few moments from our showroom — the reflection wall, and the urns you can see and hold when you visit.' ); ?>
			<ul class="mol-clips__grid"><?php echo $clips; // phpcs:ignore ?></ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $embed ) : ?>
	<section class="mol-section mol-tour"><div class="mol-wrap"><?php echo mol_heading( 'Virtual tour', 'Look around before you visit', '' ) . $embed; // phpcs:ignore ?></div></section>
	<?php endif; ?>

	<section class="mol-section mol-visit">
		<div class="mol-wrap mol-visit__grid">
			<div class="mol-visit__info">
				<?php echo mol_heading( 'Plan your visit', 'Finding us', '', 'h2', 'left' ); ?>
				<dl>
					<div><dt><?php echo mol_icon( 'pin', 20 ); ?> Address</dt><dd><?php echo nl2br( esc_html( $addr ) ); ?><br><a class="mol-link" href="<?php echo esc_url( mol_maps_url() ); ?>" target="_blank" rel="noopener">Get directions <?php echo mol_icon( 'arrow', 14 ); ?></a></dd></div>
					<div><dt><?php echo mol_icon( 'clock', 20 ); ?> Opening hours</dt><dd><?php echo nl2br( esc_html( $hours ) ); ?></dd></div>
					<?php if ( mol_opt( 'parking' ) ) : ?><div><dt><?php echo mol_icon( 'truck', 20 ); ?> Parking</dt><dd><?php echo esc_html( mol_opt( 'parking' ) ); ?></dd></div><?php endif; ?>
					<div><dt><?php echo mol_icon( 'phone', 20 ); ?> Call or WhatsApp</dt><dd><a href="<?php echo esc_attr( mol_tel( mol_opt( 'phone' ) ) ); ?>"><?php echo esc_html( mol_opt( 'phone' ) ); ?></a> · <a href="<?php echo esc_url( mol_wa( 'Hello, I would like to visit The Memorial Hub.' ) ); ?>" target="_blank" rel="noopener">WhatsApp <?php echo esc_html( mol_opt( 'mobile' ) ); ?></a></dd></div>
				</dl>
			</div>
			<div class="mol-visit__map">
				<iframe title="Map to The Memorial Hub, Trade Hub 21" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?output=embed&amp;q=<?php echo rawurlencode( str_replace( "\n", ', ', $addr ) ); ?>"></iframe>
			</div>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() ) . do_shortcode( '[mol_booking][mol_reviews]' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Family Guidance Centre
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_guide', function () {
	$a     = fn( string $label, string $url ) => '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . ' ' . mol_icon( 'arrow', 14 ) . '</a>';
	$needs = [
		[ 'columbarium', 'The ashes will rest in a columbarium niche',
			'You will need an urn that fits the niche, and a plaque for the niche front with the name, dates and a portrait. Tell us the columbarium and we will check the niche size for you.',
			[ $a( 'Cremation urns', mol_cat_link( 'cremation-urns' ) ), $a( 'Columbarium plaques', mol_cat_link( 'memorial-plaques' ) ), $a( 'Porcelain photos', mol_page_url( 'porcelain-photos' ) ) ] ],
		[ 'scatter', 'We plan to scatter the ashes',
			'Inland ash scattering at the Garden of Peace or the Garden of Serenity, or a sea burial. Many families keep a small portion in a keepsake before the scattering, so there is still something to hold on to.',
			[ $a( 'Inland ash scattering', mol_page_url( 'inland-ash-scattering' ) ), $a( 'Sea burial', mol_sku_link( 'SEA', 'memorial-services' ) ), $a( 'Keepsake jewellery', mol_cat_link( 'keepsake-jewellery' ) ) ] ],
		[ 'home', 'We would like to keep them at home',
			'A home urn can be as quiet or as personal as you wish — carved stone, an Italian design, or an urn engraved with a name and a few words.',
			[ $a( 'Italian designer urns', mol_cat_link( 'italian-designer-urns' ) ), $a( 'Marble & onyx urns', mol_cat_link( 'marble-onyx-urns' ) ), $a( 'Engraved urns', mol_cat_link( 'cremation-urns' ) ) ] ],
		[ 'share', 'Several family members want to keep a part',
			'Small keepsake urns and jewellery let each person keep a little, wherever they live — alongside a main urn, or instead of one.',
			[ $a( 'Keepsake urns', mol_cat_link( 'keepsake-urns' ) ), $a( 'Keepsake jewellery', mol_cat_link( 'keepsake-jewellery' ) ), $a( 'Art glass jewellery', mol_artglass_url() ) ] ],
		[ 'photo', 'We need a photo or plaque for a niche or tombstone',
			'A fired porcelain portrait does not fade. For something more personal, an Italian porcelain plaque is designed from your own photographs.',
			[ $a( 'Porcelain photos', mol_page_url( 'porcelain-photos' ) ), $a( 'Italian porcelain plaques', mol_sku_link( 'IMP', 'memorial-plaques' ) ), $a( 'Plaques by faith', mol_cat_link( 'memorial-plaques' ) ) ] ],
		[ 'move', 'We need to move, exhume or clear a niche',
			'When a grave is exhumed or a niche must be cleared or moved, our team handles the arrangements and guides your family through each step.',
			[ $a( 'Exhumation', mol_sku_link( 'EXH', 'memorial-services' ) ), $a( 'Removal of niches', mol_sku_link( 'NIC', 'memorial-services' ) ), $a( 'Monk prayer services', mol_sku_link( 'MNK', 'memorial-services' ) ) ] ],
	];
	$cards = '';
	foreach ( $needs as $i => [ $id, $t, $d, $links ] ) {
		$cards .= '<li id="need-' . esc_attr( $id ) . '"><span class="mol-step__n">' . ( $i + 1 ) . '</span><h3>' . esc_html( $t ) . '</h3><p>' . esc_html( $d ) . '</p><p class="mol-needs__links">' . implode( '', $links ) . '</p></li>';
	}
	$rows = [
		[ 'Cremation urn', 'The main vessel for the ashes — in stone, porcelain or metal.', 'The ashes will rest in a columbarium niche or at home.' ],
		[ 'Keepsake urn', 'A small urn for a portion of the ashes.', 'Ashes are shared among family, or most are scattered.' ],
		[ 'Keepsake jewellery', 'A pendant, charm or bracelet with a small sealed chamber.', 'Someone wants to keep their loved one close every day.' ],
		[ 'Columbarium plaque', 'The engraved marble or granite front of a niche.', 'A niche has been booked and needs its name plaque.' ],
		[ 'Porcelain photo', 'A portrait fired onto porcelain so it does not fade.', 'A photo is wanted on a niche plaque or tombstone.' ],
		[ 'Italian porcelain plaque', 'A full-colour plaque designed from your photographs.', 'The family would like a more personal, pictorial plaque.' ],
	];
	$table = '';
	foreach ( $rows as [ $n, $w, $c ] ) {
		$table .= '<tr><th scope="row">' . esc_html( $n ) . '</th><td>' . esc_html( $w ) . '</td><td>' . esc_html( $c ) . '</td></tr>';
	}
	$steps = mol_steps_list( [
		[ 'Collect the ashes', 'After the cremation, the ashes are collected — or, for inland scattering, we collect them for you.' ],
		[ 'Decide where they will rest', 'A columbarium niche, at home, scattered inland or at sea — or a mix, with a portion kept as a keepsake.' ],
		[ 'Choose the urn and keepsakes', 'We help you find an urn that fits the niche, and keepsakes for those who want one.' ],
		[ 'Plaque, photo and words', 'Names in English and Chinese, dates, a portrait and a verse — with a proof to approve first.' ],
		[ 'Placement or ceremony', 'We deliver, install the plaque at the columbarium, or stand beside you at the scattering.' ],
	] );
	ob_start();
	?>
	<section class="mol-section mol-needs">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Start here', 'Where are you now?', 'Choose what sounds closest to your family’s situation. Each answer shows the options that fit — and you are always welcome to simply ask us.' ); ?>
			<ul class="mol-needs__grid"><?php echo $cards; // phpcs:ignore ?></ul>
		</div>
	</section>
	<section class="mol-section mol-compare">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Understanding the options', 'What is the difference?', 'A short guide to the memorial pieces families most often ask us about.' ); ?>
			<div class="mol-compare__scroll"><table>
				<thead><tr><th scope="col">Option</th><th scope="col">What it is</th><th scope="col">Families usually choose it when…</th></tr></thead>
				<tbody><?php echo $table; // phpcs:ignore ?></tbody>
			</table></div>
		</div>
	</section>
	<section class="mol-section mol-process">
		<div class="mol-wrap">
			<?php echo mol_heading( 'After the cremation', 'A gentle checklist', 'There is no fixed order and no need to decide everything at once. This is simply how most families move through it.' ) . $steps; // phpcs:ignore ?>
		</div>
	</section>
	<?php
	return mol_min( ob_get_clean() ) . do_shortcode( '[mol_booking title="Talk it through with us"]' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Inland Ash Scattering
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_ias_page', function () {
	$ias   = wc_get_products( [ 'sku' => 'IAS', 'limit' => 1 ] );
	$ias   = $ias ? $ias[0] : null;
	$steps = mol_steps_list( [
		[ 'At the wake', 'A member of our team meets your family at the funeral wake and makes the inland scattering application.' ],
		[ 'Ash collection', 'We collect the cremated remains and have them pulverised on your behalf — your family does not need to wait at the Mandai collection centre.' ],
		[ 'Prepared for scattering', 'The ashes are transferred into the canister for scattering. If the appointment is on another day, we store it for you at no charge.' ],
		[ 'To the garden', 'We bring the canister to the Garden of Peace (Choa Chu Kang) or the Garden of Serenity (Mandai), where our staff meet your family.' ],
		[ 'Beside you on the day', 'We guide your family gently through the scattering, so you can be fully present.' ],
	] );
	$jewels = wc_get_products( [ 'status' => 'publish', 'limit' => 4, 'include' => array_filter( array_map( 'wc_get_product_id_by_sku', [ 'BD2121', 'PD1201', 'PD1020', 'BD2092' ] ) ) ] );
	$cards  = '';
	foreach ( $jewels as $p ) {
		$cards .= '<li>' . mol_card( $p ) . '</li>';
	}
	ob_start();
	?>
	<section class="mol-section mol-story">
		<div class="mol-wrap mol-story__grid">
			<figure class="mol-arch mol-story__img"><img src="<?php echo mol_img( 'ias-garden.jpg' ); ?>" alt="Garden paths at the Garden of Serenity, Mandai" loading="lazy" width="1000" height="1200"></figure>
			<div class="mol-story__copy">
				<?php echo mol_heading( 'Garden of Peace · Garden of Serenity', 'Returned to the earth, <em>in a place of calm</em>', '', 'h2', 'left' ); ?>
				<p>Singapore has two dedicated gardens for inland ash scattering: the Garden of Peace at Choa Chu Kang and the Garden of Serenity at Mandai — quiet, landscaped spaces where ashes are gently returned to the earth among trees and stones.</p>
				<p>Memories Of Life is an authorised NEA contractor. Our complete package takes care of every step, from the application at the wake to the scattering itself, so your family can focus on saying goodbye.</p>
				<?php echo mol_ticks( [ 'NEA scattering fee included', 'Ash collection and pulverisation handled for you', 'Complimentary storage until the scattering day', 'Our staff with your family at the garden' ] ); // phpcs:ignore ?>
				<div class="mol-actions">
					<?php echo mol_wa_btn( 'Arrange inland scattering', 'Hello Memories Of Life, I would like to arrange inland ash scattering.' ); // phpcs:ignore ?>
					<a class="mol-btn mol-btn--ghost" href="<?php echo esc_attr( mol_tel( mol_opt( 'phone' ) ) ); ?>"><?php echo mol_icon( 'phone', 18 ); ?> Call <?php echo esc_html( mol_opt( 'phone' ) ); ?></a>
				</div>
			</div>
		</div>
	</section>
	<section class="mol-section mol-process">
		<div class="mol-wrap"><?php echo mol_heading( 'Our package', 'What we take care of', 'One team, from the wake to the garden.' ) . $steps; // phpcs:ignore ?></div>
	</section>
	<section class="mol-gallery"><div class="mol-wrap"><ul class="mol-gallery__grid mol-gallery__grid--3">
		<li><img src="<?php echo mol_img( 'ias-walk.jpg' ); ?>" alt="The boardwalk into the scattering garden" loading="lazy" width="900" height="700"></li>
		<li><img src="<?php echo mol_img( 'ias-stones.jpg' ); ?>" alt="The stone beds where ashes are scattered" loading="lazy" width="900" height="700"></li>
		<li><img src="<?php echo mol_img( 'scene-garden.jpg' ); ?>" alt="A quiet bench along the garden path" loading="lazy" width="900" height="700"></li>
	</ul></div></section>
	<section class="mol-section mol-keepnote">
		<div class="mol-wrap mol-keepnote__inner">
			<?php echo mol_rule(); // phpcs:ignore ?>
			<p>For families choosing inland ash scattering, there is also the option of preserving a small portion of ashes in a personal keepsake before the scattering ceremony. Our team can assist with this arrangement during the ash collection process, <em>should you wish to do so.</em></p>
		</div>
	</section>
	<section class="mol-section mol-story is-flip">
		<div class="mol-wrap mol-story__grid">
			<figure class="mol-story__img mol-tol"><img src="<?php echo mol_img( 'tol-banner.jpg' ); ?>" alt="Tree of Life keepsake pendant in green enamel and gold, on a stone in a garden" loading="lazy" width="1024" height="670"></figure>
			<div class="mol-story__copy">
				<?php echo mol_heading( 'Optional keepsakes', 'A little part of them, <em>always with you</em>', '', 'h2', 'left' ); ?>
				<blockquote class="mol-pullquote"><p>A part of them, forever with you — in every keepsake, their love lives on.</p><cite>From the wall at The Memorial Hub</cite></blockquote>
				<p><b>Tree of Life.</b> Our Tree of Life collection was made for families who choose inland scattering — a symbol of strength, growth and lasting connection. In 925 silver, as a keepsake urn, an ashes pendant and an ashes bead, each holds a small portion of ashes safely.</p>
				<p><b>Golden Flowers art glass.</b> A little of the ashes can also be fused into art glass and set into a necklace, bracelet, ring or bead, in dozens of colours.</p>
				<div class="mol-actions">
					<a class="mol-btn" href="<?php echo esc_url( mol_cat_link( 'keepsake-jewellery' ) ); ?>">Keepsake jewellery</a>
					<a class="mol-btn mol-btn--ghost" href="<?php echo esc_url( mol_artglass_url() ); ?>" target="_blank" rel="noopener">Golden Flowers art glass <span class="mol-ext"><?php echo mol_icon( 'arrow', 14 ); ?></span></a>
				</div>
			</div>
		</div>
		<?php if ( $cards ) : ?><div class="mol-wrap"><ul class="mol-grid mol-grid--4"><?php echo $cards; // phpcs:ignore ?></ul></div><?php endif; ?>
	</section>
	<?php
	$cta = '<section class="mol-section mol-cta"><div class="mol-wrap mol-cta__grid"><div>'
		. mol_heading( 'We are here for you', 'Speak with our team', 'Call or WhatsApp us at any time during the wake. We will explain each step and make the application on your behalf.', 'h2', 'left' )
		. '</div><div class="mol-cta__actions">' . mol_wa_btn( 'WhatsApp ' . mol_opt( 'mobile' ), 'Hello Memories Of Life, I would like to ask about inland ash scattering.' )
		. '<a class="mol-btn mol-btn--ghost" href="' . esc_attr( mol_tel( mol_opt( 'phone' ) ) ) . '">' . mol_icon( 'phone', 18 ) . ' Call ' . esc_html( mol_opt( 'phone' ) ) . '</a>'
		. ( $ias ? '<a class="mol-link" href="' . esc_url( get_permalink( $ias->get_id() ) ) . '">Package details ' . mol_icon( 'arrow', 14 ) . '</a>' : '' )
		. '</div></div></section>';
	return mol_min( ob_get_clean() . $cta ) . do_shortcode( '[mol_reviews]' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Porcelain Photos
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_porcelain', function () {
	$shapes = [
		[ 'pp-oval.jpg', 'Oval', '5×7 to 18×24 cm', 'The classic niche portrait. Plain, or with a gold rim.' ],
		[ 'pp-rect.jpg', 'Rectangular', '5×7 to 18×24 cm', 'Clean and modern, with softly rounded corners.' ],
		[ 'pp-heart.jpg', 'Symmetrical heart', '8×8 or 10×10 cm', 'A gentle choice for a mother, a child or a couple.' ],
		[ 'pp-bohemia.jpg', 'Bohemia', '7×9 to 16×19 cm', 'An oval set in a raised porcelain frame, with one or two gold rims.' ],
	];
	$cards = '';
	foreach ( $shapes as [ $img, $t, $size, $d ] ) {
		$cards .= '<li><figure><img src="' . mol_img( $img ) . '" alt="' . esc_attr( $t . ' porcelain photo' ) . '" loading="lazy" width="600" height="600"></figure><h3>' . esc_html( $t ) . '</h3><p class="mol-shapes__size">' . esc_html( $size ) . '</p><p>' . esc_html( $d ) . '</p></li>';
	}
	$steps = mol_steps_list( [
		[ 'Send us a photo', 'WhatsApp is fine. The clearest, largest original you have works best — a printed photo can be scanned at our showroom.' ],
		[ 'Choose shape and size', 'We help you pick a shape and size to suit the niche plaque or tombstone, with or without a gold rim.' ],
		[ 'Approve the proof', 'We prepare the portrait and send it to you to approve before it is fired.' ],
		[ 'Fired and fitted', 'The photo is fired onto porcelain and fixed to the plaque — or installed on site.' ],
	] );
	ob_start();
	?>
	<section class="mol-section mol-story">
		<div class="mol-wrap mol-story__grid">
			<figure class="mol-arch mol-story__img mol-story__img--light"><img src="<?php echo mol_img( 'pp-oval.jpg' ); ?>" alt="Oval porcelain portrait" loading="lazy" width="1000" height="1200"></figure>
			<div class="mol-story__copy">
				<?php echo mol_heading( 'Porcelain photos', 'A portrait that <em>stays clear for years</em>', '', 'h2', 'left' ); ?>
				<p>A porcelain photo — also called a photoceramic — is a portrait fired onto porcelain at high temperature. Unlike a printed photo, it does not fade, peel or discolour in the sun and rain, so your loved one’s face stays as you remember it.</p>
				<p>Our porcelain photos are made with Italian photoceramic specialists, for columbarium niche plaques, tombstones and memorial plaques.</p>
				<?php echo mol_ticks( [ 'Four shapes and many sizes', 'Optional gold rim decoration', 'Proof sent for your approval first', 'Fitted to new or existing plaques' ] ); // phpcs:ignore ?>
				<div class="mol-actions"><?php echo mol_wa_btn( 'Send us a photo', 'Hello Memories Of Life, I would like to order a porcelain photo.' ); // phpcs:ignore ?></div>
			</div>
		</div>
	</section>
	<section class="mol-section mol-shapes">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Shapes & sizes', 'Choose a shape', 'Sizes are in centimetres. We will advise on the size that suits your niche or tombstone.' ); ?>
			<ul class="mol-shapes__grid"><?php echo $cards; // phpcs:ignore ?></ul>
			<div class="mol-shapes__rims">
				<figure><img src="<?php echo mol_img( 'pp-rim-oval.jpg' ); ?>" alt="Oval porcelain photos, standard and with gold rim" loading="lazy" width="700" height="600"></figure>
				<figure><img src="<?php echo mol_img( 'pp-rim-rect.jpg' ); ?>" alt="Rectangular porcelain photos, standard and with gold rim" loading="lazy" width="700" height="600"></figure>
				<div><h3>Gold rim decoration</h3><p>Any shape can be finished with a fine gold rim — a single rim, or a double rim on the Bohemia frame.</p></div>
			</div>
		</div>
	</section>
	<section class="mol-section mol-explore">
		<div class="mol-wrap">
			<?php echo mol_heading( 'More from porcelain', 'Beyond the portrait', '' ); ?>
			<ul class="mol-cards">
				<li><a href="<?php echo esc_url( mol_sku_link( 'PURA', 'memorial-plaques' ) ); ?>"><h3>PURA ultra-thin photoceramic</h3><p>Pure porcelain only 1 mm thin, applied straight onto marble or granite so the portrait sits flush with the stone.</p><span class="mol-link">View <?php echo mol_icon( 'arrow', 14 ); ?></span></a></li>
				<li><a href="<?php echo esc_url( mol_sku_link( 'IMP', 'memorial-plaques' ) ); ?>"><h3>Italian porcelain memorial plaques</h3><p>A full-colour plaque designed from your photographs, with names, dates and a background chosen for them.</p><span class="mol-link">View <?php echo mol_icon( 'arrow', 14 ); ?></span></a></li>
				<li><a href="<?php echo esc_url( mol_cat_link( 'memorial-plaques' ) ); ?>"><h3>Columbarium marble plaques</h3><p>Engraved marble and granite niche plaques, ready for a porcelain portrait, for every faith.</p><span class="mol-link">View <?php echo mol_icon( 'arrow', 14 ); ?></span></a></li>
			</ul>
		</div>
	</section>
	<section class="mol-section mol-process">
		<div class="mol-wrap"><?php echo mol_heading( 'How to order', 'Four simple steps', '' ) . $steps; // phpcs:ignore ?></div>
	</section>
	<?php
	return mol_min( ob_get_clean() ) . do_shortcode( '[mol_contact_band]' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Professional Partnerships (funeral directors, churches, columbaria, corporates, distributors)
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'mol_partners', function () {
	$a     = fn( string $label, string $url ) => '<a href="' . esc_url( $url ) . '"' . mol_ext( $url ) . '>' . esc_html( $label ) . ' ' . mol_icon( 'arrow', 14 ) . '</a>';
	$segs  = [
		[ 'funeral', 'Funeral service providers', 'Memorial products and coordinated fulfilment',
			'Offer your families urns, keepsakes, plaques and porcelain photos without holding stock. We supply, personalise and deliver to the wake, the columbarium or the family’s home — on your schedule, under your care.',
			[ $a( 'Cremation urns', mol_cat_link( 'cremation-urns' ) ), $a( 'Keepsakes', mol_cat_link( 'keepsake-jewellery' ) ), $a( 'Inland ash scattering', mol_page_url( 'inland-ash-scattering' ) ) ] ],
		[ 'churches', 'Churches & columbarium operators', 'Customised columbarium plaques',
			'Niche plaques made to your columbarium’s size, stone and lettering standards, with porcelain portraits and installation on site. We keep your templates on file so every family’s plaque matches.',
			[ $a( 'Columbarium plaques', mol_cat_link( 'memorial-plaques' ) ), $a( 'Porcelain photos', mol_page_url( 'porcelain-photos' ) ), $a( 'Removal of niches', mol_sku_link( 'NIC', 'memorial-services' ) ) ] ],
		[ 'corporate', 'Corporate organisations', 'Commemorative and opening ceremony plaques',
			'Foundation stones, opening ceremony and donor plaques, and commemorative tablets in marble, granite or metal — designed, engraved and installed by our own team.',
			[ $a( 'Opening ceremony plaques', mol_sku_link( 'OCP', 'memorial-services' ) ), $a( 'Commemorative plaques', mol_sku_link( 'CMP', 'memorial-services' ) ) ] ],
		[ 'distributors', 'Memorial product distributors', 'Product supply and collaborations',
			'Trade supply of urns, keepsakes and plaques, and collaborations on new memorial products for Singapore and the region. Talk to us about ranges, volumes and co-branded work.',
			[ $a( 'Browse the collection', wc_get_page_permalink( 'shop' ) ), $a( 'Visit the Memorial Hub', mol_page_url( 'memorial-hub' ) ) ] ],
	];
	$cards = '';
	foreach ( $segs as $i => [ $id, $t, $sub, $d, $links ] ) {
		$cards .= '<li id="' . esc_attr( $id ) . '"><span class="mol-step__n">' . ( $i + 1 ) . '</span><h3>' . esc_html( $t ) . '</h3>'
			. '<p class="mol-partners__sub">' . esc_html( $sub ) . '</p><p>' . esc_html( $d ) . '</p><p class="mol-needs__links">' . implode( '', $links ) . '</p></li>';
	}
	$why = mol_split( 'hub/01-showroom.jpg', 'Inside the Memorial Hub showroom in Boon Lay',
		mol_heading( 'Why partner with us', 'Three generations of <em>memorial craftsmanship</em>', '', 'h2', 'left' )
		. '<p>From Chua Chu Kang Marble Co. to Memories Of Life, our family has made memorial plaques in Singapore for three generations. We manufacture our own columbarium plaques and work with artisans in Italy for porcelain and designer urns.</p>'
		. mol_ticks( [ 'Our own plaque workshop — layouts, proofs and engraving in-house', 'Authorised NEA contractor for columbarium and burial services', 'Italian porcelain plaques and photos, fired to last', 'A showroom where your families can see every option', 'One point of contact, with clear timelines and proofs' ] )
	);
	$steps = mol_steps_list( [
		[ 'Tell us your needs', 'The kind of work, rough volumes and any standards we should follow.' ],
		[ 'Meet at the Memorial Hub', 'See the range, materials and finishes, and agree on templates.' ],
		[ 'Agree on terms', 'Trade pricing, lead times and how orders and proofs will reach us.' ],
		[ 'We fulfil, you stay in touch', 'Each order is made, proofed and delivered or installed — with updates along the way.' ],
	] );
	$msg = 'Hello Memories Of Life, I would like to discuss a professional partnership.';
	ob_start();
	?>
	<section class="mol-section mol-needs mol-partners">
		<div class="mol-wrap">
			<?php echo mol_heading( 'Who we work with', 'A trusted memorial partner', 'Alongside the families we serve directly, we work with funeral directors, churches, columbarium operators and organisations across Singapore.' ); ?>
			<ul class="mol-needs__grid mol-partners__grid"><?php echo $cards; // phpcs:ignore ?></ul>
		</div>
	</section>
	<?php echo $why; // phpcs:ignore ?>
	<section class="mol-section mol-process">
		<div class="mol-wrap"><?php echo mol_heading( 'Working together', 'How a partnership begins', 'Simple to start, and easy to grow.' ) . $steps; // phpcs:ignore ?></div>
	</section>
	<?php
	$email = mol_opt( 'email' );
	$cta   = '<section class="mol-section mol-cta" id="enquire"><div class="mol-wrap mol-cta__grid"><div>'
		. mol_heading( 'Partner enquiries', 'Let’s talk', 'Tell us a little about your organisation and what you are looking for. Our team will get back to you within one working day.', 'h2', 'left' )
		. '</div><div class="mol-cta__actions">' . mol_wa_btn( 'WhatsApp ' . mol_opt( 'mobile' ), $msg )
		. '<a class="mol-btn mol-btn--ghost" href="' . esc_attr( mol_tel( mol_opt( 'phone' ) ) ) . '">' . mol_icon( 'phone', 18 ) . ' Call ' . esc_html( mol_opt( 'phone' ) ) . '</a>'
		. ( $email ? '<a class="mol-link" href="' . esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( 'Partnership enquiry' ) ) . '">' . esc_html( $email ) . ' ' . mol_icon( 'arrow', 14 ) . '</a>' : '' )
		. '</div></div></section>';
	return mol_min( ob_get_clean() . $cta );
} );
