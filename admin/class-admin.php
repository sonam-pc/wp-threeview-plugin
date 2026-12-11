<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the plugin's own top-level admin menu with two pages
 * (Dashboard, Settings) and mounts the React app into each.
 *
 * Both pages render the SAME root div (#wp3d-admin-root); the React
 * app itself decides which screen to show based on a data attribute
 * (see admin/src/index.js), so there's only one JS bundle to maintain.
 */
class WP3D_Admin {

	const MENU_SLUG          = 'wp3d-dashboard';
	const SETTINGS_SLUG      = 'wp3d-settings';
	const ONBOARDING_SLUG    = 'wp3d-onboarding';
	const SCRIPT_HANDLE      = 'wp3d-admin-app';
	const STYLE_HANDLE       = 'wp3d-admin-style';

	public function register_menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="1.6"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"/><path d="M3 7l9 5 9-5"/><path d="M12 12v10"/></svg>'
		);

		add_menu_page(
			__( 'WP 3D Product Viewer', WP3D_TEXT_DOMAIN ),
			__( '3D Viewer', WP3D_TEXT_DOMAIN ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app_root' ),
			$icon,
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', WP3D_TEXT_DOMAIN ),
			__( 'Dashboard', WP3D_TEXT_DOMAIN ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_app_root' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', WP3D_TEXT_DOMAIN ),
			__( 'Settings', WP3D_TEXT_DOMAIN ),
			'manage_woocommerce',
			self::SETTINGS_SLUG,
			array( $this, 'render_app_root' )
		);

		add_submenu_page(
			null,
			__( 'Setup', WP3D_TEXT_DOMAIN ),
			__( 'Setup', WP3D_TEXT_DOMAIN ),
			'manage_woocommerce',
			self::ONBOARDING_SLUG,
			array( $this, 'render_app_root' )
		);
	}

	public function render_app_root() {
		$page         = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::MENU_SLUG;
		$screen       = self::SETTINGS_SLUG === $page ? 'settings' : ( self::ONBOARDING_SLUG === $page ? 'onboarding' : 'dashboard' );
		$build_exists = file_exists( WP3D_PLUGIN_DIR . 'admin/build/index.js' );

		wp3d_render_view(
			'admin/views/admin-page.php',
			array(
				'screen'       => $screen,
				'build_exists' => $build_exists,
			)
		);
	}

	public function add_settings_link( $links ) {
		$url  = admin_url( 'admin.php?page=' . self::SETTINGS_SLUG );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', WP3D_TEXT_DOMAIN ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	public function redirect_after_activation() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) || '1' !== get_option( 'wp3d_onboarding_pending', '0' ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::ONBOARDING_SLUG === $page ) {
			delete_option( 'wp3d_onboarding_pending' );
			return;
		}

		delete_option( 'wp3d_onboarding_pending' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::ONBOARDING_SLUG ) );
		exit;
	}

	public function finish_onboarding() {
		check_admin_referer( 'wp3d_finish_onboarding' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to complete setup.', WP3D_TEXT_DOMAIN ) );
		}

		update_option( 'wp3d_onboarding_completed', '1' );
		delete_option( 'wp3d_onboarding_pending' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG ) );
		exit;
	}

	/**
	 * Only load the (fairly heavy) React bundle on our own screens.
	 */
	public function enqueue_assets( $hook ) {
		if (
			strpos( $hook, self::MENU_SLUG ) === false &&
			strpos( $hook, self::SETTINGS_SLUG ) === false &&
			strpos( $hook, self::ONBOARDING_SLUG ) === false
		) {
			return;
		}

		if ( ! file_exists( WP3D_PLUGIN_DIR . 'admin/build/index.js' ) ) {
			return; // Nothing built yet — admin-page.php shows setup instructions instead.
		}

		$asset_file = WP3D_PLUGIN_DIR . 'admin/build/index.asset.php';
		$asset      = file_exists( $asset_file )
			? include $asset_file
			: array(
				'dependencies' => array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
				'version'      => WP3D_VERSION,
			);

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			WP3D_PLUGIN_URL . 'admin/build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style( 'wp-components' );

		wp_enqueue_style(
			self::STYLE_HANDLE,
			WP3D_PLUGIN_URL . 'admin/build/index.css',
			array( 'wp-components' ),
			$asset['version']
		);

		wp_set_script_translations( self::SCRIPT_HANDLE, WP3D_TEXT_DOMAIN, WP3D_PLUGIN_DIR . 'languages' );

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'WP3D_ADMIN',
			array(
				'restUrl'     => WP3D_REST_NAMESPACE,
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'dashboardUrl'=> admin_url( 'admin.php?page=' . self::MENU_SLUG ),
				'settingsUrl' => admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ),
				'onboardingUrl' => admin_url( 'admin.php?page=' . self::ONBOARDING_SLUG ),
				'finishOnboardingUrl' => admin_url( 'admin-post.php?action=wp3d_finish_onboarding&_wpnonce=' . wp_create_nonce( 'wp3d_finish_onboarding' ) ),
				'newPageUrl'  => admin_url( 'post-new.php?post_type=page' ),
				'productsUrl' => admin_url( 'edit.php?post_type=product' ),
				'wooApiKeysUrl' => admin_url( 'admin.php?page=wc-settings&tab=advanced&section=keys' ),
				'permalinksUrl' => admin_url( 'options-permalink.php' ),
				'storeUrl' => home_url( '/' ),
				'threeviewIntegrationsUrl' => 'https://staging.threeview.ai/integrations',
				'pluginVersion' => WP3D_VERSION,
				'strings'     => array(
					'saved' => __( 'Settings saved.', WP3D_TEXT_DOMAIN ),
					'error' => __( 'Something went wrong. Please try again.', WP3D_TEXT_DOMAIN ),
				),
			)
		);
	}
}
