<?php
/**
 * The map of resolved reports. The reports travel as JSON on the element; view.js draws them.
 *
 * @var array $attributes
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raplace_label = trim( (string) ( $attributes['label'] ?? '' ) );
$raplace_view  = picker_view();
$raplace_data  = array(
	'tiles'       => (string) setting( 'tiles' ),
	'attribution' => (string) setting( 'tiles_attribution' ),
	'center'      => $raplace_view['center'],
	'zoom'        => $raplace_view['zoom'],
	'done'        => done_label(),
	'reports'     => resolved_reports( ! empty( $attributes['showPhoto'] ) ),
);
$raplace_attrs = get_block_wrapper_attributes(
	array(
		'class' => 'raplace-reports-map',
		'style' => 'height:' . max( 200, min( 1000, (int) ( $attributes['height'] ?? 420 ) ) ) . 'px',
	)
);
?>
<div <?php echo $raplace_attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- core-escaped. ?>
	role="region" aria-label="<?php echo esc_attr( '' !== $raplace_label ? $raplace_label : __( 'Map of resolved reports', 'spotsend' ) ); ?>"
	data-map="<?php echo esc_attr( wp_json_encode( $raplace_data ) ); ?>"></div>
