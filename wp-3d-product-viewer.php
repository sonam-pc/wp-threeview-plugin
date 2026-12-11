<?php
/**
 * Plugin Name:       WP 3D Product Viewer
 * Plugin URI:        https://example.com/wp-3d-product-viewer
 * Description:       Adds a configurable "View in 3D" trigger button to WooCommerce product pages that sends customers to a dedicated 3D experience page, carrying the product ID along. Ships with a modern React-powered Dashboard and Settings screen.
 * Version:           1.1.8
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Your Name
 * Author URI:        https://example.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-3d-product-viewer
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 */

// Block direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ---------------------------------------------------------------------
 * Core constants
 * ---------------------------------------------------------------------
 * Everything downstream (admin, frontend, includes) reads from these
 * instead of hard-coding paths/URLs, so moving or renaming the plugin
 * folder never breaks anything.
 */
define( 'WP3D_VERSION', '1.1.8' );
define( 'WP3D_PLUGIN_FILE', __FILE__ );
define( 'WP3D_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP3D_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WP3D_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WP3D_TEXT_DOMAIN', 'wp-3d-product-viewer' );
define( 'WP3D_REST_NAMESPACE', 'wp3d/v1' );
define( 'WP3D_OPTION_KEY', 'wp3d_settings' );
define( 'WP3D_PRODUCT_META_ENABLED', '_wp3d_enabled' );
define( 'WP3D_PRODUCT_META_SERVICE', '_wp3d_service' );
define( 'WP3D_PRODUCT_META_ASSET', '_wp3d_model_asset' );
define( 'WP3D_PRODUCT_META_EXTRA', '_wp3d_meta' );

/**
 * Composer-style manual autoloader for the includes/ classes.
 * Kept dependency-free on purpose for a boilerplate.
 */
spl_autoload_register(
	function ( $class ) {
		if ( strpos( $class, 'WP3D_' ) !== 0 ) {
			return;
		}

		$relative = strtolower( str_replace( '_', '-', substr( $class, 5 ) ) );
		$candidates = array(
			WP3D_PLUGIN_DIR . 'includes/class-' . $relative . '.php',
			WP3D_PLUGIN_DIR . 'admin/class-' . $relative . '.php',
			WP3D_PLUGIN_DIR . 'frontend/class-' . $relative . '.php',
		);

		foreach ( $candidates as $file ) {
			if ( file_exists( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

require_once WP3D_PLUGIN_DIR . 'includes/helpers.php';

/**
 * Activation / deactivation lifecycle.
 */
register_activation_hook( __FILE__, array( 'WP3D_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WP3D_Deactivator', 'deactivate' ) );

/**
 * Bail early (with an admin notice) if WooCommerce is not active,
 * since the whole plugin hinges on WC product data.
 */
function wp3d_woocommerce_missing_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			esc_html_e(
				'WP 3D Product Viewer requires WooCommerce to be installed and active.',
				WP3D_TEXT_DOMAIN
			);
			?>
		</p>
	</div>
	<?php
}

function wp3d_run_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wp3d_woocommerce_missing_notice' );
		return;
	}

	$core = new WP3D_Core();
	$core->run();
}
add_action( 'plugins_loaded', 'wp3d_run_plugin' );
