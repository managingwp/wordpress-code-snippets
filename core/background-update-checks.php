<?php
/**
 * Plugin Name: background-update-checks.php
 * Description: Stops plugin, theme and core update checks from running during admin page loads (Plugins, Themes, update screens, admin_init). Checks are left to the twice-daily WP-Cron events, and a "Check for updates" link with the last check time is added to the Plugins screen. Dashboard → Updates "Check again" still works.
 * Version: 1.0.0
 * Status: Untested
 * Type: mu-plugin
 */

/**
 * Unhook the update checks that run during admin page loads.
 * Runs at admin_init priority 1 so the admin_init callbacks (priority 10) are removed before they fire.
 * load-update-core.php is left hooked so Dashboard → Updates and its "Check again" button keep working.
 */
add_action( 'admin_init', function () {
	remove_action( 'admin_init', '_maybe_update_plugins' );
	remove_action( 'admin_init', '_maybe_update_themes' );
	remove_action( 'admin_init', '_maybe_update_core' );

	remove_action( 'load-plugins.php', 'wp_update_plugins' );
	remove_action( 'load-update.php', 'wp_update_plugins' );
	remove_action( 'load-themes.php', 'wp_update_themes' );
	remove_action( 'load-update.php', 'wp_update_themes' );
}, 1 );

/**
 * Add a "Check for updates" link, with the last check time, to the Plugins screen filter row.
 */
function bguc_plugins_view_link( $views ) {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return $views;
	}
	$transient = get_site_transient( 'update_plugins' );
	$when      = ! empty( $transient->last_checked ) ? human_time_diff( $transient->last_checked ) . ' ago' : 'never';
	$url       = wp_nonce_url( admin_url( 'admin-post.php?action=bguc_check' ), 'bguc_check' );

	$views['bguc'] = sprintf(
		'<a href="%s">Check for updates</a> (last: %s)',
		esc_url( $url ),
		esc_html( $when )
	);
	return $views;
}
add_filter( 'views_plugins', 'bguc_plugins_view_link' );
add_filter( 'views_plugins-network', 'bguc_plugins_view_link' );

/**
 * Handle the manual check: clear the cached result, re-check now, return to the Plugins screen.
 */
add_action( 'admin_post_bguc_check', function () {
	if ( ! current_user_can( 'update_plugins' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'bguc_check' );

	delete_site_transient( 'update_plugins' );
	wp_update_plugins();

	wp_safe_redirect( is_network_admin() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' ) );
	exit;
} );
