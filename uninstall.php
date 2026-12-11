<?php
/**
 * Fires only when the plugin is deleted (not on deactivate) via the
 * WordPress admin. Cleans up options and per-product meta.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wp3d_settings' );
delete_option( 'wp3d_activated_at' );
delete_option( 'wp3d_onboarding_pending' );
delete_option( 'wp3d_onboarding_completed' );

global $wpdb;

// Remove product meta this plugin added, across all products.
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wp3d_enabled' ) );
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wp3d_model_asset' ) );
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wp3d_meta' ) );

// Note: intentionally NOT deleting the 3D experience page itself —
// it's regular user content the admin created/chose.
