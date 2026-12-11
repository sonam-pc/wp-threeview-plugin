<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP3D_I18n {

	public function load_plugin_textdomain() {
		load_plugin_textdomain(
			WP3D_TEXT_DOMAIN,
			false,
			dirname( WP3D_PLUGIN_BASENAME ) . '/languages/'
		);
	}
}
