<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * @package Last_User_Orders_By_Roles
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function user_orders_by_role_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'user_orders_by_role_keep_data' ) ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'user_orders_by_role_' ) . '%' ) );

	delete_option( 'user_orders_by_role_keep_data' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $user_orders_by_role_site_id ) {
		switch_to_blog( $user_orders_by_role_site_id );
		user_orders_by_role_uninstall_site();
		restore_current_blog();
	}
} else {
	user_orders_by_role_uninstall_site();
}
