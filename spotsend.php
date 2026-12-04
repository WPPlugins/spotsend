<?php
/**
 * Plugin Name: SpotSend
 * Description: A public form for visitors to send you a place, a problem to fix or a spot worth seeing, with categories, photos and their location, saved as reports in the admin and emailed to you.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Commerce Consulting Services
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: spotsend
 * Domain Path: /languages
 */

namespace CommerceConsulting\SpotSend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION   = '1.0.0';
const POST_TYPE = 'raplace_report';
const OPTION    = 'raplace_settings';

define( 'RAPLACE_DIR', plugin_dir_path( __FILE__ ) );
define( 'RAPLACE_URL', plugin_dir_url( __FILE__ ) );

/**
 * The version an asset is enqueued with: the plugin version plus the file's modification time,
 * so a rebuilt file under the same plugin version still gets a new URL.
 */
function asset_version( string $relative ): string {
	$mtime = filemtime( RAPLACE_DIR . $relative );
	return $mtime ? VERSION . '.' . $mtime : VERSION;
}

require_once RAPLACE_DIR . 'includes/post-type.php';
require_once RAPLACE_DIR . 'includes/settings.php';
require_once RAPLACE_DIR . 'includes/submit.php';
require_once RAPLACE_DIR . 'includes/photo-meta.php';
require_once RAPLACE_DIR . 'includes/place-names.php';
require_once RAPLACE_DIR . 'includes/admin.php';
require_once RAPLACE_DIR . 'includes/places-map.php';
require_once RAPLACE_DIR . 'includes/privacy.php';
require_once RAPLACE_DIR . 'includes/blocks.php';
