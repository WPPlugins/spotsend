<?php
/**
 * Removes the plugin's settings. Reports stay, as they are the site's content.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'raplace_settings' );
delete_option( 'raplace_photos_cleaned' );
