<?php
/**
 * Contact details, editable in Appearance → Memories Of Life.
 *
 * @package MOL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mol_default_settings(): array {
	return [
		'phone'     => '+65 8613 3338',
		'mobile'    => '+65 8613 3338',
		'whatsapp'  => '6586133338',
		'email'     => '',
		'address'   => "24 Boon Lay Way, #01-71\nTrade Hub 21\nSingapore 609969",
		'hours'     => '',
		'instagram' => 'memoriesoflife_sg',
		'facebook'  => '',
		'parking'   => 'Parking is available at Trade Hub 21.',
		'tour'      => '',
		'place_id'  => 'ChIJbamSYgIR2jER7UWsNBqU_Sw',
		'reviews_url' => '',
		'reviews'   => '',
	];
}

function mol_opt( string $key ): string {
	$s = wp_parse_args( (array) get_option( 'mol_settings', [] ), mol_default_settings() );
	return (string) ( $s[ $key ] ?? '' );
}

add_action( 'admin_menu', function () {
	add_theme_page( 'Memories Of Life', 'Memories Of Life', 'manage_options', 'mol-settings', 'mol_render_settings' );
} );

add_action( 'admin_post_mol_save', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'mol_save' ) ) {
		wp_die( 'Not allowed.' );
	}
	$in  = (array) wp_unslash( $_POST['mol'] ?? [] );
	$out = [];
	foreach ( array_keys( mol_default_settings() ) as $k ) {
		$v         = $in[ $k ] ?? '';
		$out[ $k ] = 'email' === $k ? sanitize_email( $v ) : ( in_array( $k, [ 'address', 'reviews' ], true ) ? sanitize_textarea_field( $v ) : ( in_array( $k, [ 'tour', 'reviews_url', 'facebook' ], true ) ? esc_url_raw( $v ) : sanitize_text_field( $v ) ) );
	}
	$out['whatsapp'] = preg_replace( '/\D/', '', $out['whatsapp'] );
	update_option( 'mol_settings', $out, false );
	wp_safe_redirect( admin_url( 'themes.php?page=mol-settings&saved=1' ) );
	exit;
} );

function mol_render_settings(): void {
	$labels = [
		'phone'     => [ 'Phone number', 'Shown on every Call button, header and footer, e.g. +65 8613 3338.' ],
		'mobile'    => [ 'WhatsApp number (display)', 'Shown next to WhatsApp buttons, e.g. +65 8613 3338.' ],
		'whatsapp'  => [ 'WhatsApp number', 'With country code, digits only (e.g. 6586133338). Powers every “Enquire” button.' ],
		'email'     => [ 'Email', '' ],
		'address'   => [ 'Showroom address', 'Leave empty to show “by appointment”.' ],
		'hours'     => [ 'Opening hours', '' ],
		'instagram' => [ 'Instagram handle', 'Without the @.' ],
		'facebook'  => [ 'Facebook page URL', '' ],
		'parking'   => [ 'Parking', 'Shown on the Memorial Hub page.' ],
		'tour'      => [ 'Virtual tour link', 'A YouTube video or 360° tour URL. Shown on the Memorial Hub page when set.' ],
		'place_id'  => [ 'Google Place ID', 'Used to pull your latest Google reviews onto the site (refreshed twice a day). The API key lives in wp-config.php as MOL_PLACES_KEY.' ],
		'reviews_url' => [ 'Google reviews link', 'Your Google Business “Read reviews” link.' ],
		'reviews'   => [ 'Google reviews to show', 'One per line: Name | stars (1–5) | review text. Copy them from your Google Business profile.' ],
	];
	?>
	<div class="wrap">
		<h1>Memories Of Life — contact details</h1>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>Saved.</p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mol_save">
			<?php wp_nonce_field( 'mol_save' ); ?>
			<table class="form-table" role="presentation">
			<?php foreach ( $labels as $k => [ $label, $help ] ) : ?>
				<tr>
					<th scope="row"><label for="mol-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td>
						<?php if ( in_array( $k, [ 'address', 'reviews' ], true ) ) : ?>
							<textarea id="mol-<?php echo esc_attr( $k ); ?>" name="mol[<?php echo esc_attr( $k ); ?>]" rows="<?php echo 'reviews' === $k ? 8 : 3; ?>" class="large-text"><?php echo esc_textarea( mol_opt( $k ) ); ?></textarea>
						<?php else : ?>
							<input id="mol-<?php echo esc_attr( $k ); ?>" name="mol[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( mol_opt( $k ) ); ?>" class="regular-text">
						<?php endif; ?>
						<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
