<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired on plugin deactivation.
 * Deliberately does NOT delete settings/data — see uninstall.php for that.
 */
class WP3D_Deactivator {

	public static function deactivate() {
		flush_rewrite_rules();
	}
}
