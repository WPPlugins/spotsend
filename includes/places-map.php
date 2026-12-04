<?php
/**
 * With KML Places Map active: a resolved report in a chosen category becomes a place on the map,
 * with the report's title, coordinates and first photo. The description and the reporter stay private.
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CommerceConsulting\KmlPlacesMap;

// The map_layers key for reports sent without a category.
const NO_CATEGORY = '*';

function places_map_active(): bool {
	return function_exists( 'CommerceConsulting\KmlPlacesMap\create_place' );
}

/**
 * The layer a report with these categories goes to: the first category, in settings order, that
 * has one. Reports without a category use the NO_CATEGORY choice. Empty when it is not added.
 *
 * @param string[] $report_categories
 */
function map_layer_for( array $report_categories ): string {
	$layers = (array) setting( 'map_layers' );
	if ( ! $report_categories ) {
		return (string) ( $layers[ NO_CATEGORY ] ?? '' );
	}
	foreach ( categories() as $category ) {
		if ( in_array( $category, $report_categories, true ) && ! empty( $layers[ $category ] ) ) {
			return (string) $layers[ $category ];
		}
	}
	return '';
}

add_action(
	'spotsend_resolved',
	static function ( int $report_id ) {
		if ( ! places_map_active() ) {
			return;
		}
		$report = get_report( $report_id );
		$layer  = map_layer_for( $report['categories'] );
		if ( '' === $layer ) {
			return;
		}
		$has_geo  = '' !== $report['lat'] && '' !== $report['lng'];
		$place_id = KmlPlacesMap\create_place(
			array(
				'title' => get_the_title( $report_id ),
				'lat'   => $has_geo ? (float) $report['lat'] : null,
				'lng'   => $has_geo ? (float) $report['lng'] : null,
				'photo' => $report['photo'],
				'layer' => $layer,
				'date'  => current_time( 'Y-m-d' ),
			)
		);
		// Without coordinates the place is a draft: open it so they can be added.
		if ( ! is_wp_error( $place_id ) && ! $has_geo ) {
			wp_safe_redirect( add_query_arg( 'raplace_no_location', 1, get_edit_post_link( $place_id, 'url' ) ) );
			exit;
		}
	}
);

// Says on the draft place why the editor landed there and what is left to do.
add_action(
	'admin_notices',
	static function () {
		$screen = get_current_screen();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a display flag only.
		if ( ! isset( $_GET['raplace_no_location'] ) || ! places_map_active() || ! $screen || KmlPlacesMap\POST_TYPE !== $screen->post_type ) {
			return;
		}
		/* translators: %s: what a resolved report is called, e.g. "Resolved" */
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( sprintf( __( 'Report status changed to "%s". The report had no location, so this place is a draft: set the location, then publish.', 'spotsend' ), done_label() ) ) . '</p></div>';
	}
);

function render_map_layer_settings( string $field ): void {
	if ( ! places_map_active() ) {
		return;
	}
	$layers = KmlPlacesMap\layer_names();
	$saved  = (array) setting( 'map_layers' );
	$rows   = array_merge( categories(), array( NO_CATEGORY ) );
	?>
	<h2><?php esc_html_e( 'Adding resolved reports to the map', 'spotsend' ); ?></h2>
	<p><?php esc_html_e( 'A resolved report becomes a place in the layer chosen for its category. Rows follow the saved categories.', 'spotsend' ); ?></p>
	<?php if ( ! $layers ) : ?>
		<p><?php esc_html_e( 'Add a layer under Places → Layers first.', 'spotsend' ); ?></p>
		<?php
		return;
	endif;
	?>
	<table class="form-table" role="presentation">
		<?php foreach ( $rows as $i => $category ) : ?>
			<tr>
				<th scope="row"><label for="raplace-map-layer-<?php echo (int) $i; ?>"><?php echo esc_html( NO_CATEGORY !== $category ? $category : __( 'Reports without a category', 'spotsend' ) ); ?></label></th>
				<td>
					<select id="raplace-map-layer-<?php echo (int) $i; ?>" name="<?php echo esc_attr( $field . '[' . $category . ']' ); ?>">
						<option value=""><?php esc_html_e( 'Do not add', 'spotsend' ); ?></option>
						<?php foreach ( $layers as $slug => $layer_name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $saved[ $category ] ?? '', $slug ); ?>><?php echo esc_html( $layer_name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'The layer for resolved reports in this category.', 'spotsend' ); ?></p>
				</td>
			</tr>
		<?php endforeach; ?>
	</table>
	<?php
}
