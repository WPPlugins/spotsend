<?php
/**
 * No-JS path: a multipart POST to admin-post.php that redirects back with ?raplace=sent|error.
 * view.js upgrades it to a fetch with ajax=1 in the URL.
 *
 * @var array $attributes
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raplace_text = array();
foreach ( default_labels() as $raplace_key => $raplace_default ) {
	$raplace_value               = trim( (string) ( $attributes[ $raplace_key ] ?? '' ) );
	$raplace_text[ $raplace_key ] = '' !== $raplace_value ? $raplace_value : $raplace_default;
}
$raplace_id     = ! empty( $attributes['anchor'] ) ? sanitize_html_class( $attributes['anchor'] ) : wp_unique_id( 'raplace-' );
$raplace_result = sanitize_key( wp_unslash( $_GET['raplace'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a display flag only.
$raplace_status = array(
	'sent'  => array( $raplace_text['successMessage'], false ),
	'error' => array( $raplace_text['failedMessage'], true ),
)[ $raplace_result ] ?? array( '', false );
$raplace_cats   = categories();
$raplace_photos = max_photos();
$raplace_msgs   = array(
	'sent'     => $raplace_text['successMessage'],
	'sending'  => $raplace_text['sendingMessage'],
	'failed'   => $raplace_text['failedMessage'],
	'locating' => $raplace_text['locatingMessage'],
	'located'  => $raplace_text['locatedMessage'],
	'noLocate' => $raplace_text['noLocateMessage'],
	'picked'   => $raplace_text['pickedMessage'],
	'tooLarge' => photos_too_large(),
	/* translators: %d: how many photos a report takes */
	'tooMany'  => sprintf( _n( 'A report takes up to %d photo.', 'A report takes up to %d photos.', $raplace_photos, 'spotsend' ), $raplace_photos ),
	/* translators: %d: the photo's number in the list, starting at 1 */
	'remove'   => __( 'Remove photo %d', 'spotsend' ),
	'addPhoto' => _n( 'Add a photo', 'Add photos', $raplace_photos, 'spotsend' ),
	/* translators: %d: how many photos the visitor has added so far */
	'added'    => array_map( static fn( $n ) => sprintf( _n( '%d photo added', '%d photos added', $n, 'spotsend' ), $n ), range( 1, max( 1, $raplace_photos ) ) ),
);
$raplace_view   = picker_view();
$raplace_picker = array(
	'js'          => RAPLACE_URL . 'vendor/leaflet/leaflet.js?ver=1.9.4',
	'css'         => RAPLACE_URL . 'vendor/leaflet/leaflet.css?ver=1.9.4',
	'tiles'       => (string) setting( 'tiles' ),
	'attribution' => (string) setting( 'tiles_attribution' ),
	'center'      => $raplace_view['center'],
	'zoom'        => $raplace_view['zoom'],
	'placeNames'  => setting( 'place_names' ) ? rest_url( 'spotsend/v1/place-name' ) : '',
);
$raplace_attrs  = get_block_wrapper_attributes(
	array(
		'class' => 'raplace-form' . ( 'sent' === $raplace_result ? ' is-sent' : '' ),
		'id'    => $raplace_id,
	)
);
?>
<form <?php echo $raplace_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- core-escaped. ?>
	action="<?php echo esc_url( admin_url( 'admin-post.php?action=raplace_submit' ) ); ?>" method="post" enctype="multipart/form-data"
	data-messages="<?php echo esc_attr( wp_json_encode( $raplace_msgs ) ); ?>"
	data-picker="<?php echo esc_attr( wp_json_encode( $raplace_picker ) ); ?>">
	<input type="hidden" name="form_id" value="<?php echo esc_attr( $raplace_id ); ?>">
	<input type="hidden" name="t" value="<?php echo esc_attr( token() ); ?>">
	<input type="hidden" name="lat" value="">
	<input type="hidden" name="lng" value="">
	<p class="raplace-trap" aria-hidden="true"><label><?php esc_html_e( 'Website', 'spotsend' ); ?> <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>

	<div class="raplace-field">
		<label for="<?php echo esc_attr( $raplace_id ); ?>-place"><?php echo esc_html( $raplace_text['placeLabel'] ); ?></label>
		<div class="raplace-field__row">
			<input id="<?php echo esc_attr( $raplace_id ); ?>-place" name="place" type="text" required maxlength="200" autocomplete="off"
				aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-place-help <?php echo esc_attr( $raplace_id ); ?>-place-error"
				placeholder="<?php echo esc_attr( $raplace_text['placePlaceholder'] ); ?>">
			<button type="button" class="raplace-locate wp-element-button" hidden><?php echo esc_html( $raplace_text['locateLabel'] ); ?></button>
			<button type="button" class="raplace-pick wp-element-button" aria-expanded="false" aria-controls="<?php echo esc_attr( $raplace_id ); ?>-map-wrap" hidden><?php echo esc_html( $raplace_text['pickLabel'] ); ?></button>
		</div>
		<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-place-help"><?php echo esc_html( $raplace_text['placeHelp'] ); ?></p>
		<p class="raplace-field__error" id="<?php echo esc_attr( $raplace_id ); ?>-place-error" hidden><?php esc_html_e( 'Please say where the place is.', 'spotsend' ); ?></p>
		<div class="raplace-map-wrap" id="<?php echo esc_attr( $raplace_id ); ?>-map-wrap" hidden>
			<div class="raplace-map" role="application" aria-label="<?php echo esc_attr( $raplace_text['pickLabel'] ); ?>" aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-map-help"></div>
			<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-map-help"><?php echo esc_html( $raplace_text['mapHelp'] ); ?></p>
		</div>
	</div>

	<?php if ( $raplace_cats ) : ?>
		<fieldset class="raplace-field">
			<legend><?php echo esc_html( $raplace_text['categoriesLabel'] ); ?></legend>
			<div class="raplace-chips">
				<?php foreach ( $raplace_cats as $raplace_cat ) : ?>
					<label><input type="checkbox" name="category[]" value="<?php echo esc_attr( $raplace_cat ); ?>"><span><?php echo esc_html( $raplace_cat ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
	<?php endif; ?>

	<div class="raplace-field">
		<label for="<?php echo esc_attr( $raplace_id ); ?>-description"><?php echo esc_html( $raplace_text['descriptionLabel'] ); ?></label>
		<textarea id="<?php echo esc_attr( $raplace_id ); ?>-description" name="description" rows="4" maxlength="2000"
			aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-description-help" placeholder="<?php echo esc_attr( $raplace_text['descriptionPlaceholder'] ); ?>"></textarea>
		<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-description-help"><?php echo esc_html( $raplace_text['descriptionHelp'] ); ?></p>
	</div>

	<?php if ( ! empty( $attributes['showPhoto'] ) ) : ?>
		<div class="raplace-field">
			<label for="<?php echo esc_attr( $raplace_id ); ?>-photo"><?php echo esc_html( $raplace_text['photoLabel'] ); ?></label>
			<input id="<?php echo esc_attr( $raplace_id ); ?>-photo" name="photo[]" type="file" accept="image/jpeg,image/png,image/webp"<?php echo $raplace_photos > 1 ? ' multiple' : ''; ?>
				data-max="<?php echo (int) $raplace_photos; ?>" data-max-total="<?php echo (int) max_request_bytes(); ?>"
				aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-photo-help">
			<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-photo-help">
				<?php
				/* translators: 1: how many photos a report takes, 2: largest allowed photo size, e.g. "8 MB" */
				echo esc_html( sprintf( _n( 'Optional. %1$d photo, up to %2$s.', 'Optional. Up to %1$d photos, %2$s each.', $raplace_photos, 'spotsend' ), $raplace_photos, size_format( max_bytes() ) ) );
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $attributes['showReporter'] ) ) : ?>
		<div class="raplace-field">
			<label for="<?php echo esc_attr( $raplace_id ); ?>-reporter"><?php echo esc_html( $raplace_text['reporterLabel'] ); ?></label>
			<input id="<?php echo esc_attr( $raplace_id ); ?>-reporter" name="reporter" type="text" maxlength="200" autocomplete="name"
				aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-reporter-help">
			<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-reporter-help"><?php echo esc_html( $raplace_text['reporterHelp'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $attributes['showEmail'] ) ) : ?>
		<div class="raplace-field">
			<label for="<?php echo esc_attr( $raplace_id ); ?>-email"><?php echo esc_html( $raplace_text['emailLabel'] ); ?></label>
			<input id="<?php echo esc_attr( $raplace_id ); ?>-email" name="email" type="email" maxlength="100" autocomplete="email"
				aria-describedby="<?php echo esc_attr( $raplace_id ); ?>-email-help">
			<p class="raplace-field__help" id="<?php echo esc_attr( $raplace_id ); ?>-email-help"><?php echo esc_html( $raplace_text['emailHelp'] ); ?></p>
		</div>
	<?php endif; ?>

	<button class="raplace-submit wp-element-button" type="submit"><?php echo esc_html( $raplace_text['submitLabel'] ); ?></button>
	<p class="raplace-status<?php echo $raplace_status[1] ? ' is-error' : ''; ?>" role="status" aria-live="polite"><?php echo esc_html( $raplace_status[0] ); ?></p>
</form>
