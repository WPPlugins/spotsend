<?php
/**
 * Reports → Settings: who is notified, which categories visitors pick from, upload limits, the
 * visitor's confirmation, what resolving a report is called, and which resolved reports go on a
 * KML Places Map.
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DEFAULT_TILES       = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const DEFAULT_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const DEFAULT_PLACE_NAMES = 'https://nominatim.openstreetmap.org/reverse';

function setting_defaults(): array {
	return array(
		'recipient'         => '',
		'categories'        => array(
			__( 'Litter', 'spotsend' ),
			__( 'Damage', 'spotsend' ),
			__( 'Hazard', 'spotsend' ),
			__( 'Other', 'spotsend' ),
		),
		'map'               => 'openstreetmap',
		'max_mb'            => 8,
		'max_photos'        => 3,
		'per_hour'          => 5,
		'picker_center'     => '',
		'picker_zoom'       => 12,
		'tiles'             => DEFAULT_TILES,
		'tiles_attribution' => DEFAULT_ATTRIBUTION,
		'place_names'       => false,
		'place_names_url'   => DEFAULT_PLACE_NAMES,
		'action_label'      => '',
		'done_label'        => '',
		'map_layers'        => array(),
		'confirm'           => true,
		'confirm_subject'   => '',
		'confirm_message'   => '',
	);
}

/**
 * Subject of the confirmation a visitor gets: the setting, or "Your report to <site>".
 */
function confirm_subject(): string {
	$subject = (string) setting( 'confirm_subject' );
	/* translators: %s: the site's name */
	return '' !== $subject ? $subject : sprintf( __( 'Your report to %s', 'spotsend' ), wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
}

function confirm_message(): string {
	$message = (string) setting( 'confirm_message' );
	return '' !== $message ? $message : __( 'Thank you for your report. It has arrived, and we will look at it soon.', 'spotsend' );
}

function setting( string $key ) {
	$saved = get_option( OPTION, array() );
	return $saved[ $key ] ?? setting_defaults()[ $key ];
}

/**
 * Where notifications go: the setting, or the site admin's address when it is empty.
 */
function recipient(): string {
	$email = (string) setting( 'recipient' );
	return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
}

/**
 * @return string[]
 */
function categories(): array {
	return array_values( array_filter( array_map( 'trim', (array) setting( 'categories' ) ) ) );
}

/**
 * What a resolved report is called, for example "Resolved" or "Visited".
 */
function done_label(): string {
	$label = (string) setting( 'done_label' );
	return '' !== $label ? $label : __( 'Resolved', 'spotsend' );
}

function max_bytes(): int {
	return min( (int) setting( 'max_mb' ) * MB_IN_BYTES, (int) wp_max_upload_size() );
}

/**
 * How many photos a report takes: the setting, capped at the files PHP accepts in one request.
 */
function max_photos(): int {
	return min( (int) setting( 'max_photos' ), (int) ini_get( 'max_file_uploads' ) );
}

/**
 * The largest request PHP accepts, in bytes; 0 when there is no limit. Above it PHP drops the
 * whole form, so the photos together must stay under it.
 */
function max_request_bytes(): int {
	return wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'spotsend',
			OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'CommerceConsulting\SpotSend\sanitize_settings',
				'default'           => setting_defaults(),
			)
		);
	}
);

/**
 * Ready-made categories with the wording for closing a report, offered under Categories. Empty
 * labels fall back to "Mark as resolved" and "Resolved".
 *
 * @return array<string, array{name:string, categories:string[], action_label:string, done_label:string}>
 */
function category_sets(): array {
	return array(
		'problems'  => array(
			'name'         => __( 'Problems to deal with', 'spotsend' ),
			'categories'   => array(
				__( 'Litter', 'spotsend' ),
				__( 'Pothole', 'spotsend' ),
				/* translators: a street light or lamp that does not work */
				__( 'Broken light', 'spotsend' ),
				__( 'Fallen tree', 'spotsend' ),
				__( 'Other', 'spotsend' ),
			),
			'action_label' => '',
			'done_label'   => '',
		),
		'places'    => array(
			'name'         => __( 'Places worth a visit', 'spotsend' ),
			'categories'   => array(
				__( 'Waterfall', 'spotsend' ),
				/* translators: a notable rock or boulder in the landscape, as a category of places worth a visit */
				__( 'Rock', 'spotsend' ),
				__( 'Old building', 'spotsend' ),
				__( 'Viewpoint', 'spotsend' ),
				__( 'Other', 'spotsend' ),
			),
			'action_label' => __( 'Mark as visited', 'spotsend' ),
			/* translators: what a closed report about a place worth a visit is called */
			'done_label'   => __( 'Visited', 'spotsend' ),
		),
		'sightings' => array(
			'name'         => __( 'Sightings and finds', 'spotsend' ),
			'categories'   => array(
				/* translators: wild animals seen somewhere, as a category of sightings */
				__( 'Wildlife', 'spotsend' ),
				__( 'Rare plant', 'spotsend' ),
				__( 'Lost property', 'spotsend' ),
				__( 'Other', 'spotsend' ),
			),
			'action_label' => __( 'Mark as checked', 'spotsend' ),
			/* translators: what a closed report about a sighting or find is called */
			'done_label'   => __( 'Checked', 'spotsend' ),
		),
	);
}

/**
 * Map services a report's coordinates can open in: key => name.
 */
function map_services(): array {
	return array(
		'openstreetmap' => 'OpenStreetMap',
		'google'        => 'Google Maps',
		'apple'         => 'Apple Maps',
	);
}

/**
 * The settings tabs in the order they are shown, each with the option keys it saves.
 *
 * @return array<string, array{label:string, keys:string[]}>
 */
function settings_tabs(): array {
	return array(
		'reports' => array(
			'label' => __( 'Reports', 'spotsend' ),
			'keys'  => array( 'recipient', 'categories', 'action_label', 'done_label', 'map_layers' ),
		),
		'texts'   => array(
			'label' => __( 'Texts', 'spotsend' ),
			'keys'  => array( 'confirm', 'confirm_subject', 'confirm_message' ),
		),
		'map'     => array(
			'label' => __( 'Map', 'spotsend' ),
			'keys'  => array( 'map', 'picker_center', 'picker_zoom', 'tiles', 'tiles_attribution', 'place_names', 'place_names_url' ),
		),
		'limits'  => array(
			'label' => __( 'Limits', 'spotsend' ),
			'keys'  => array( 'max_mb', 'max_photos', 'per_hour' ),
		),
	);
}

/**
 * Merges what was submitted over the stored option. A tab form sends its name in "_tab", and then
 * all of that tab's keys count as submitted, so an unticked checkbox is off. Without it, only the
 * keys present in the input are changed. Keys of other tabs keep their stored value.
 */
function sanitize_settings( $input ): array {
	$input  = is_array( $input ) ? $input : array();
	$stored = get_option( OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();
	$tabs   = settings_tabs();
	$tab    = (string) ( $input['_tab'] ?? '' );
	$keys   = isset( $tabs[ $tab ] ) ? $tabs[ $tab ]['keys'] : array_keys( $input );
	// Without the layer selects (KML Places Map inactive) nothing was submitted for them.
	if ( ! isset( $input['map_layers'] ) ) {
		$keys = array_diff( $keys, array( 'map_layers' ) );
	}
	// A newline-separated string from the settings form, or an array from code.
	$lines = $input['categories'] ?? array();
	$lines = is_array( $lines ) ? $lines : preg_split( '/\R/', (string) $lines );
	// A chosen set replaces the categories and the closing wording; the choice itself is not kept.
	$set         = category_sets()[ (string) ( $input['category_set'] ?? '' ) ] ?? null;
	$categories  = $set ? $set['categories'] : array_values( array_filter( array_map( 'sanitize_text_field', $lines ) ) );
	$center      = parse_coords( (string) ( $input['picker_center'] ?? '' ) );
	$place_names = esc_url_raw( (string) ( $input['place_names_url'] ?? '' ), array( 'https' ) );
	$submitted   = array(
		'recipient'         => sanitize_email( $input['recipient'] ?? '' ),
		'categories'        => $categories,
		'max_mb'            => min( 50, max( 1, absint( $input['max_mb'] ?? 8 ) ) ),
		'max_photos'        => max( 1, absint( $input['max_photos'] ?? 3 ) ),
		'per_hour'          => min( 100, max( 1, absint( $input['per_hour'] ?? 5 ) ) ),
		'map'               => array_key_exists( $input['map'] ?? '', map_services() ) ? $input['map'] : 'openstreetmap',
		'picker_center'     => $center ? implode( ', ', $center ) : '',
		'picker_zoom'       => min( 19, max( 1, absint( $input['picker_zoom'] ?? 12 ) ) ),
		'tiles'             => sanitize_tiles( (string) ( $input['tiles'] ?? '' ) ),
		'tiles_attribution' => wp_kses( (string) ( $input['tiles_attribution'] ?? '' ), array( 'a' => array( 'href' => true ) ) ),
		'place_names'       => ! empty( $input['place_names'] ),
		'place_names_url'   => '' !== $place_names ? $place_names : DEFAULT_PLACE_NAMES,
		'action_label'      => $set ? $set['action_label'] : sanitize_text_field( (string) ( $input['action_label'] ?? '' ) ),
		'done_label'        => $set ? $set['done_label'] : sanitize_text_field( (string) ( $input['done_label'] ?? '' ) ),
		'map_layers'        => sanitize_map_layers( (array) ( $input['map_layers'] ?? array() ) ),
		'confirm'           => ! empty( $input['confirm'] ),
		'confirm_subject'   => sanitize_text_field( (string) ( $input['confirm_subject'] ?? '' ) ),
		'confirm_message'   => sanitize_textarea_field( (string) ( $input['confirm_message'] ?? '' ) ),
	);
	$merged    = array_merge( $stored, array_intersect_key( $submitted, array_flip( $keys ) ) );
	// Layers only for categories that are still there, all but "no category" when a set replaces them.
	if ( isset( $merged['map_layers'] ) ) {
		$kept                 = $set ? array() : (array) ( $merged['categories'] ?? setting_defaults()['categories'] );
		$merged['map_layers'] = array_intersect_key( (array) $merged['map_layers'], array_flip( array_merge( $kept, array( NO_CATEGORY ) ) ) );
	}
	return $merged;
}

/**
 * Category => layer slug, dropping categories that are not added to the map.
 */
function sanitize_map_layers( array $layers ): array {
	$out = array();
	foreach ( $layers as $category => $layer ) {
		$layer = sanitize_title( (string) $layer );
		if ( '' !== $layer ) {
			$out[ sanitize_text_field( (string) $category ) ] = $layer;
		}
	}
	return $out;
}

/**
 * An https tile URL template with {z}, {x} and {y}, or the OpenStreetMap default.
 */
function sanitize_tiles( string $url ): string {
	$url = trim( sanitize_text_field( $url ) );
	foreach ( array( '{z}', '{x}', '{y}' ) as $part ) {
		if ( ! str_contains( $url, $part ) ) {
			return DEFAULT_TILES;
		}
	}
	return preg_match( '#^https://[^\\s"\'<>]+$#', $url ) ? $url : DEFAULT_TILES;
}

/**
 * Where the map for choosing a place opens: the configured point, or the whole world.
 *
 * @return array{center: float[], zoom: int}
 */
function picker_view(): array {
	$center = parse_coords( (string) setting( 'picker_center' ) );
	return $center
		? array(
			'center' => $center,
			'zoom'   => (int) setting( 'picker_zoom' ),
		)
		: array(
			'center' => array( 20, 0 ),
			'zoom'   => 2,
		);
}

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'edit.php?post_type=' . POST_TYPE,
			__( 'Report settings', 'spotsend' ),
			__( 'Settings', 'spotsend' ),
			'manage_options',
			'spotsend',
			__NAMESPACE__ . '\render_settings_page'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		if ( ! str_ends_with( $hook, '_page_spotsend' ) ) {
			return;
		}
		wp_enqueue_script( 'spotsend-settings', RAPLACE_URL . 'assets/settings.js', array(), asset_version( 'assets/settings.js' ), array( 'in_footer' => true ) );
	}
);

function render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = settings_tabs();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects which tab to show only.
	$tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) );
	$tab  = isset( $tabs[ $tab ] ) ? $tab : (string) array_key_first( $tabs );
	$name = static fn( string $key ): string => OPTION . '[' . $key . ']';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Report settings', 'spotsend' ); ?></h1>
		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'spotsend' ); ?>">
			<?php foreach ( $tabs as $key => $item ) : ?>
				<a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $key, admin_url( 'edit.php?post_type=' . POST_TYPE . '&page=spotsend' ) ) ); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'spotsend' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
			<?php
			switch ( $tab ) {
				case 'texts':
					render_texts_tab( $name );
					break;
				case 'map':
					render_map_tab( $name );
					break;
				case 'limits':
					render_limits_tab( $name );
					break;
				default:
					render_reports_tab( $name );
			}
			submit_button();
			?>
		</form>
	</div>
	<?php
}

function render_reports_tab( callable $name ): void {
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="raplace-recipient"><?php esc_html_e( 'Send reports to', 'spotsend' ); ?></label></th>
			<td>
				<input class="regular-text" type="email" id="raplace-recipient" name="<?php echo esc_attr( $name( 'recipient' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'recipient' ) ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Each new report is emailed here. Leave empty to use the site admin email.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-categories"><?php esc_html_e( 'Categories', 'spotsend' ); ?></label></th>
			<td>
				<textarea class="large-text" rows="6" id="raplace-categories" name="<?php echo esc_attr( $name( 'categories' ) ); ?>"><?php echo esc_textarea( implode( "\n", categories() ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One per line. Visitors can tick any number of them. Leave empty to hide the question.', 'spotsend' ); ?></p>
				<p>
					<label for="raplace-category-set"><?php esc_html_e( 'Start from a set', 'spotsend' ); ?></label>
					<select id="raplace-category-set" name="<?php echo esc_attr( $name( 'category_set' ) ); ?>">
						<option value=""><?php esc_html_e( '(none)', 'spotsend' ); ?></option>
						<?php foreach ( category_sets() as $key => $set ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $set['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="description"><?php esc_html_e( 'On save, a set replaces the categories and the resolve wording below.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-action-label"><?php esc_html_e( 'Button text', 'spotsend' ); ?></label></th>
			<td>
				<input class="regular-text" type="text" id="raplace-action-label" name="<?php echo esc_attr( $name( 'action_label' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'action_label' ) ); ?>" placeholder="<?php esc_attr_e( 'Mark as resolved', 'spotsend' ); ?>">
				<p class="description"><?php esc_html_e( 'The button and link that close a report, for example "Mark as visited".', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-done-label"><?php esc_html_e( 'Resolved status', 'spotsend' ); ?></label></th>
			<td>
				<input class="regular-text" type="text" id="raplace-done-label" name="<?php echo esc_attr( $name( 'done_label' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'done_label' ) ); ?>" placeholder="<?php esc_attr_e( 'Resolved', 'spotsend' ); ?>">
				<p class="description"><?php esc_html_e( 'What a closed report is called in the list, for example "Visited".', 'spotsend' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
	render_map_layer_settings( $name( 'map_layers' ) );
}

function render_texts_tab( callable $name ): void {
	$on = (bool) setting( 'confirm' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Confirmation', 'spotsend' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name( 'confirm' ) ); ?>" value="1" data-spotsend-controls="raplace-confirm-subject-row raplace-confirm-message-row" aria-controls="raplace-confirm-subject-row raplace-confirm-message-row" <?php checked( $on ); ?>> <?php esc_html_e( 'Email visitors that their report arrived', 'spotsend' ); ?></label>
				<p class="description"><?php esc_html_e( 'Sent to visitors who give an email address, with the report number.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr id="raplace-confirm-subject-row" <?php echo $on ? '' : 'hidden'; ?>>
			<th scope="row"><label for="raplace-confirm-subject"><?php esc_html_e( 'Subject', 'spotsend' ); ?></label></th>
			<td>
				<input class="regular-text" type="text" id="raplace-confirm-subject" name="<?php echo esc_attr( $name( 'confirm_subject' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'confirm_subject' ) ); ?>" placeholder="<?php echo esc_attr( confirm_subject() ); ?>">
				<p class="description"><?php esc_html_e( 'Leave empty to use the subject shown.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr id="raplace-confirm-message-row" <?php echo $on ? '' : 'hidden'; ?>>
			<th scope="row"><label for="raplace-confirm-message"><?php esc_html_e( 'Message', 'spotsend' ); ?></label></th>
			<td>
				<textarea class="large-text" rows="4" id="raplace-confirm-message" name="<?php echo esc_attr( $name( 'confirm_message' ) ); ?>" placeholder="<?php echo esc_attr( confirm_message() ); ?>"><?php echo esc_textarea( (string) setting( 'confirm_message' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Leave empty to use the text shown. The report number, your site name and address are added below it.', 'spotsend' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

function render_map_tab( callable $name ): void {
	$lookup = (bool) setting( 'place_names' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="raplace-map"><?php esc_html_e( 'Open locations in', 'spotsend' ); ?></label></th>
			<td>
				<select id="raplace-map" name="<?php echo esc_attr( $name( 'map' ) ); ?>">
					<?php foreach ( map_services() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( setting( 'map' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'The map service that location links in report emails and the admin open.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-picker-center"><?php esc_html_e( 'Map starts at', 'spotsend' ); ?></label></th>
			<td>
				<input class="regular-text" type="text" id="raplace-picker-center" name="<?php echo esc_attr( $name( 'picker_center' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'picker_center' ) ); ?>" placeholder="48.85837, 2.29448">
				<label for="raplace-picker-zoom"><?php esc_html_e( 'Zoom', 'spotsend' ); ?></label>
				<input class="small-text" type="number" min="1" max="19" id="raplace-picker-zoom" name="<?php echo esc_attr( $name( 'picker_zoom' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'picker_zoom' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Coordinates of your area and a zoom from 1 (world) to 19 (street). Empty starts on the world.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-tiles"><?php esc_html_e( 'Map images', 'spotsend' ); ?></label></th>
			<td>
				<input class="large-text code" type="text" id="raplace-tiles" name="<?php echo esc_attr( $name( 'tiles' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'tiles' ) ); ?>">
				<p class="description"><?php esc_html_e( 'A tile URL with {z}, {x} and {y}. The default, OpenStreetMap, is meant for light use.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-tiles-attribution"><?php esc_html_e( 'Map credit', 'spotsend' ); ?></label></th>
			<td>
				<input class="large-text code" type="text" id="raplace-tiles-attribution" name="<?php echo esc_attr( $name( 'tiles_attribution' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'tiles_attribution' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Shown in the corner of the map. Links are allowed.', 'spotsend' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Place names', 'spotsend' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name( 'place_names' ) ); ?>" value="1" data-spotsend-controls="raplace-place-names-url-row" aria-controls="raplace-place-names-url-row" <?php checked( $lookup ); ?>> <?php esc_html_e( 'Fill in the street or village when a visitor picks a point', 'spotsend' ); ?></label>
				<p class="description">
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %s: link to the Nominatim usage policy */
							esc_html__( 'Looked up once and remembered; visitors\' IP addresses are not sent. Read the %s.', 'spotsend' ),
							'<a href="https://operations.osmfoundation.org/policies/nominatim/" target="_blank" rel="noopener">' . esc_html__( 'usage policy', 'spotsend' ) . '</a>'
						)
					);
					?>
				</p>
			</td>
		</tr>
		<tr id="raplace-place-names-url-row" <?php echo $lookup ? '' : 'hidden'; ?>>
			<th scope="row"><label for="raplace-place-names-url"><?php esc_html_e( 'Place name service', 'spotsend' ); ?></label></th>
			<td>
				<input class="large-text code" type="url" id="raplace-place-names-url" name="<?php echo esc_attr( $name( 'place_names_url' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'place_names_url' ) ); ?>">
				<p class="description"><?php esc_html_e( 'A Nominatim-compatible reverse lookup address, with your key if it needs one.', 'spotsend' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

function render_limits_tab( callable $name ): void {
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="raplace-max-mb"><?php esc_html_e( 'Largest photo (MB)', 'spotsend' ); ?></label></th>
			<td>
				<input class="small-text" type="number" min="1" max="50" id="raplace-max-mb" name="<?php echo esc_attr( $name( 'max_mb' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'max_mb' ) ); ?>">
				<p class="description">
					<?php
					/* translators: %s: the server's upload limit, e.g. "64 MB" */
					echo esc_html( sprintf( __( 'Capped at the server upload limit (%s).', 'spotsend' ), size_format( wp_max_upload_size() ) ) );
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-max-photos"><?php esc_html_e( 'Photos per report', 'spotsend' ); ?></label></th>
			<td>
				<input class="small-text" type="number" min="1" id="raplace-max-photos" name="<?php echo esc_attr( $name( 'max_photos' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'max_photos' ) ); ?>">
				<p class="description">
					<?php
					/* translators: %d: how many files the server accepts in one upload, e.g. 20 */
					echo esc_html( sprintf( __( 'Capped at the number of files the server accepts in one upload (%d).', 'spotsend' ), (int) ini_get( 'max_file_uploads' ) ) );
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="raplace-per-hour"><?php esc_html_e( 'Reports per visitor per hour', 'spotsend' ); ?></label></th>
			<td>
				<input class="small-text" type="number" min="1" max="100" id="raplace-per-hour" name="<?php echo esc_attr( $name( 'per_hour' ) ); ?>" value="<?php echo esc_attr( (string) setting( 'per_hour' ) ); ?>">
				<p class="description"><?php esc_html_e( 'How many reports one visitor can send in an hour.', 'spotsend' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}
