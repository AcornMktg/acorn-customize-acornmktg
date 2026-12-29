<?php
/**
 * Plugin Name: Acorn: keep Site Customizations active after a pull
 * Description: LOCAL only. A database pull brings the other site's list of active plugins. On the first request after it, this turns Acorn Site Customizations back on so it can restore its in-development features.
 *
 * Copy to wp-content/mu-plugins/ on the local site. Acorn Sync never syncs that folder.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

( function () {
	$role = defined( 'ACORN_SYNC_ROLE' ) ? ACORN_SYNC_ROLE : getenv( 'ACORN_SYNC_ROLE' );
	if ( strtoupper( trim( (string) $role ) ) !== 'LOCAL' || ! get_option( 'acorn_sync_finalize' ) ) {
		return;
	}
	$plugin = 'acorn-customize-acornmktg/acorn-lander.php';
	$active = (array) get_option( 'active_plugins', [] );
	if ( ! in_array( $plugin, $active, true ) && is_file( WP_PLUGIN_DIR . '/' . $plugin ) ) {
		$active[] = $plugin;
		sort( $active );
		update_option( 'active_plugins', $active );
	}
} )();
