<?php
/**
 * Place names for points picked on the form's map, looked up by the site rather than the
 * visitor's browser: the service sees the site, not the visitor, and answers are cached. The
 * public Nominatim allows one request a second and asks for caching and an identifying
 * User-Agent: https://operations.osmfoundation.org/policies/nominatim/
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PLACE_NAMES_PER_HOUR = 60;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'spotsend/v1',
			'/place-name',
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\rest_place_name',
				'permission_callback' => '__return_true',
				'args'                => array(
					'lat' => array(
						'required' => true,
						'type'     => 'number',
						'minimum'  => -90,
						'maximum'  => 90,
					),
					'lng' => array(
						'required' => true,
						'type'     => 'number',
						'minimum'  => -180,
						'maximum'  => 180,
					),
				),
			)
		);
	}
);

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place_name( \WP_REST_Request $request ) {
	if ( ! setting( 'place_names' ) ) {
		return new \WP_Error( 'raplace_place_names_off', __( 'Place names are turned off.', 'spotsend' ), array( 'status' => 404 ) );
	}
	// About 10 m, so nearby points share a cached answer.
	$lat  = round( (float) $request['lat'], 4 );
	$lng  = round( (float) $request['lng'], 4 );
	$lang = strtolower( strtok( determine_locale(), '_' ) );
	$url  = (string) setting( 'place_names_url' );
	$key  = 'raplace_pn_' . md5( "$url|$lang|$lat,$lng" );

	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return rest_ensure_response( array( 'name' => (string) $cached ) );
	}

	$ip_key = 'raplace_pn_rl_' . md5( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	$hits   = (int) get_transient( $ip_key );
	$last   = (float) get_transient( 'raplace_pn_last' );
	if ( $hits >= PLACE_NAMES_PER_HOUR || microtime( true ) - $last < 1 ) {
		return new \WP_Error( 'raplace_place_names_busy', __( 'Too many lookups. Please try again shortly.', 'spotsend' ), array( 'status' => 429 ) );
	}
	set_transient( 'raplace_pn_last', microtime( true ), MINUTE_IN_SECONDS );
	set_transient( $ip_key, $hits + 1, HOUR_IN_SECONDS );

	$response = wp_remote_get(
		add_query_arg(
			array(
				'format'          => 'jsonv2',
				'lat'             => $lat,
				'lon'             => $lng,
				'zoom'            => 18,
				'addressdetails'  => 1,
				'accept-language' => $lang,
			),
			$url
		),
		array(
			'timeout'    => 5,
			'user-agent' => 'SpotSend/' . VERSION . ' (WordPress plugin; ' . home_url( '/' ) . ')',
			'headers'    => array( 'Referer' => home_url( '/' ) ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return new \WP_Error( 'raplace_place_names_failed', __( 'The place name could not be found.', 'spotsend' ), array( 'status' => 502 ) );
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$name = is_array( $data ) ? short_place_name( $data ) : '';
	set_transient( $key, $name, MONTH_IN_SECONDS );
	return rest_ensure_response( array( 'name' => $name ) );
}

/**
 * A short name from a Nominatim answer: the feature, the street and the settlement, such as
 * "Central Park, 5th Avenue, New York", rather than the full address down to the country.
 */
function short_place_name( array $data ): string {
	$address = (array) ( $data['address'] ?? array() );
	$pick    = static function ( array $keys ) use ( $address ): string {
		foreach ( $keys as $key ) {
			if ( ! empty( $address[ $key ] ) ) {
				return (string) $address[ $key ];
			}
		}
		return '';
	};
	$street = $pick( array( 'road', 'pedestrian', 'footway', 'path', 'cycleway' ) );
	if ( '' !== $street && ! empty( $address['house_number'] ) ) {
		$street .= ' ' . $address['house_number'];
	}
	$parts = array(
		(string) ( $data['name'] ?? '' ),
		$street,
		$pick( array( 'village', 'town', 'city', 'hamlet', 'suburb', 'municipality', 'county' ) ),
	);
	$parts = array_unique( array_filter( array_map( 'sanitize_text_field', $parts ) ) );
	return mb_substr( implode( ', ', $parts ), 0, 160 );
}
