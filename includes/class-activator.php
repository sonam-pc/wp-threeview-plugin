<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired on plugin activation.
 */
class WP3D_Activator {

	public static function activate() {
		// Seed default settings once, without clobbering existing ones.
		if ( false === get_option( WP3D_OPTION_KEY, false ) ) {
			add_option( WP3D_OPTION_KEY, WP3D_Settings::defaults() );
		}

		// Flush rewrite rules in case future versions register CPTs/endpoints.
		flush_rewrite_rules();

		update_option( 'wp3d_activated_at', time() );
		update_option( 'wp3d_onboarding_pending', '1' );
	}
}
