<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires every piece (i18n, settings, admin, frontend, REST) into WordPress
 * through the shared WP3D_Loader. This is the only class instantiated
 * directly from the plugin bootstrap file.
 */
class WP3D_Core {

	protected $loader;

	public function __construct() {
		$this->loader = new WP3D_Loader();

		$this->define_i18n_hooks();
		$this->define_settings_hooks();
		$this->define_admin_hooks();
		$this->define_frontend_hooks();
		$this->define_rest_hooks();
	}

	private function define_i18n_hooks() {
		$i18n = new WP3D_I18n();
		$this->loader->add_action( 'plugins_loaded', $i18n, 'load_plugin_textdomain' );
	}

	private function define_settings_hooks() {
		$settings = new WP3D_Settings();
		$this->loader->add_action( 'admin_init', $settings, 'register_setting' );
		$this->loader->add_action( 'update_option_' . WP3D_OPTION_KEY, new WP3D_Connection_Status(), 'on_settings_updated', 10, 2 );
	}

	private function define_admin_hooks() {
		$admin = new WP3D_Admin();

		$this->loader->add_action( 'admin_menu', $admin, 'register_menu' );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_assets' );
		$this->loader->add_action( 'admin_init', $admin, 'redirect_after_activation' );
		$this->loader->add_action( 'admin_post_wp3d_finish_onboarding', $admin, 'finish_onboarding' );
		$this->loader->add_filter( 'plugin_action_links_' . WP3D_PLUGIN_BASENAME, $admin, 'add_settings_link' );

		// Per-product "3D Experience" tab in WooCommerce product data metabox.
		$product_meta = new WP3D_Product_Meta();
		$this->loader->add_filter( 'woocommerce_product_data_tabs', $product_meta, 'add_product_data_tab' );
		$this->loader->add_action( 'woocommerce_product_data_panels', $product_meta, 'render_product_data_panel' );
		$this->loader->add_action( 'woocommerce_process_product_meta', $product_meta, 'save_product_meta' );
		$this->loader->add_filter( 'manage_edit-product_columns', $product_meta, 'add_admin_column' );
		$this->loader->add_action( 'manage_product_posts_custom_column', $product_meta, 'render_admin_column', 10, 2 );
	}

	private function define_frontend_hooks() {
		$frontend = new WP3D_Frontend();
		$cart     = new WP3D_Cart_Controller();

		$this->loader->add_action( 'wp_enqueue_scripts', $frontend, 'enqueue_assets' );
		$this->loader->add_action( 'init', $frontend, 'register_shortcode' );
		$this->loader->add_filter( 'body_class', $frontend, 'add_experience_body_class' );
		$this->loader->add_action( 'rest_api_init', $cart, 'register_routes' );
		$this->loader->add_filter( 'woocommerce_get_item_data', $cart, 'add_cart_item_data', 10, 2 );
		$this->loader->add_filter( 'woocommerce_cart_item_thumbnail', $cart, 'cart_item_thumbnail', 10, 3 );
		$this->loader->add_filter( 'woocommerce_store_api_cart_item_images', $cart, 'cart_item_images', 10, 3 );
		$this->loader->add_action( 'woocommerce_before_calculate_totals', $cart, 'set_customized_price', 20, 1 );
		$this->loader->add_action( 'woocommerce_checkout_create_order_line_item', $cart, 'add_order_item_meta', 10, 4 );
		$this->loader->add_action( 'woocommerce_checkout_order_processed', $cart, 'queue_checkout_order_sync', 20, 1 );
		$this->loader->add_action( 'woocommerce_store_api_checkout_order_processed', $cart, 'queue_store_api_order_sync', 20, 1 );
		$this->loader->add_action( 'woocommerce_order_status_changed', $cart, 'queue_status_order_sync', 20, 1 );
		$this->loader->add_action( 'wp3d_sync_customized_order', $cart, 'sync_order_to_threeview', 10, 1 );

		// The trigger button is (re)bound to whatever hook is chosen in
		// Settings whenever settings are read, see WP3D_Frontend::init_hook_binding().
		$this->loader->add_action( 'wp', $frontend, 'bind_button_hook' );
	}

	private function define_rest_hooks() {
		$rest = new WP3D_Rest_Controller();
		$this->loader->add_action( 'rest_api_init', $rest, 'register_routes' );
	}

	public function run() {
		$this->loader->run();
	}
}
