<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public-facing behaviour:
 *  - Binds the trigger button to whichever WooCommerce hook the admin
 *    picked in Settings (button_location) — dynamic, so switching the
 *    hook location in the UI doesn't require touching template files.
 *  - Registers the [wp3d_experience] shortcode used on the dedicated
 *    3D experience page to read the incoming ?wp3d_product_id and give
 *    theme/plugin developers a container to hook their viewer into.
 *  - Optionally shows a badge/button on the shop loop.
 */
class WP3D_Frontend {

	public function enqueue_assets() {
		if ( ! is_product() && ! self::is_experience_page() && ! is_shop() && ! is_product_category() ) {
			return;
		}

		$frontend_style_path = WP3D_PLUGIN_DIR . 'frontend/css/frontend.css';
		$frontend_style_version = file_exists( $frontend_style_path ) ? (string) filemtime( $frontend_style_path ) : WP3D_VERSION;
		wp_enqueue_style( 'wp3d-frontend', WP3D_PLUGIN_URL . 'frontend/css/frontend.css', array(), $frontend_style_version );
		wp_enqueue_script( 'wp3d-frontend', WP3D_PLUGIN_URL . 'frontend/js/frontend.js', array(), WP3D_VERSION, true );
		$services = wp3d_services();
		foreach ( $services as &$service ) {
			$renderer_path = WP3D_PLUGIN_DIR . 'assets/renderers/' . $service['file'];
			$service['version'] = file_exists( $renderer_path ) ? (string) filemtime( $renderer_path ) : WP3D_VERSION;
		}
		unset( $service );

		wp_localize_script(
			'wp3d-frontend',
			'WP3D_FRONTEND',
			array(
				'openIn' => wp3d_get_setting( 'open_in' ),
				'storeUrl' => home_url( '/' ),
				'cartEndpoint' => esc_url_raw( rest_url( WP3D_REST_NAMESPACE . '/cart/add-customized' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'rendererBase' => WP3D_PLUGIN_URL . 'assets/renderers/',
				'version' => WP3D_VERSION,
				'services' => $services,
			)
		);

	}

	/**
	 * Attaches WP3D_Button_Renderer::render() to whatever single hook
	 * is configured in Settings. Runs on `wp` (after query is resolved)
	 * so is_product() is reliable, and only binds once per request.
	 */
	public function bind_button_hook() {
		if ( ! is_product() ) {
			return;
		}

		global $post;

		if ( ! wp3d_product_has_3d( $post->ID ) ) {
			return;
		}

		$hook     = wp3d_get_setting( 'hook_location', 'woocommerce_single_product_summary' );
		$priority = (int) wp3d_get_setting( 'hook_priority', 35 );

		add_action(
			$hook,
			function () {
				global $post;
				echo WP3D_Button_Renderer::render( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput
			},
			$priority
		);
	}

	/**
	 * [wp3d_experience] — placed on the page the admin selects/creates
	 * as the "3D Experience" destination. Reads the product id from the
	 * query string the trigger button appended and exposes it as a data
	 * attribute for your (still-to-be-built) 3D viewer JS to consume.
	 */
	public function register_shortcode() {
		add_shortcode( 'wp3d_experience', array( $this, 'render_experience_shortcode' ) );
	}

	public function add_experience_body_class( $classes ) {
		if ( self::is_experience_page() ) {
			$classes[] = 'wp3d-experience-page';
		}

		return $classes;
	}

	public function render_experience_shortcode( $atts ) {
		$param      = wp3d_get_setting( 'product_id_param', 'product_id' );
		$product_id = isset( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$product    = $product_id ? wc_get_product( $product_id ) : false;
		$enabled    = $product && wp3d_product_has_3d( $product_id );
		$container  = wp3d_get_setting( 'viewer_container_id', 'wp3d-viewer' );
		$service_key = $enabled ? wp3d_product_service( $product_id ) : '';
		$services = wp3d_services();
		$service = $service_key ? $services[ $service_key ] : null;
		$script = $service && file_exists( WP3D_PLUGIN_DIR . 'assets/renderers/' . $service['file'] )
			? WP3D_PLUGIN_URL . 'assets/renderers/' . $service['file'] : '';
		$appearance = wp3d_get_setting( 'experience_appearance', 'theme' );
		$appearance = in_array( $appearance, array( 'theme', 'light', 'dark' ), true ) ? $appearance : 'theme';
		$font = wp3d_get_setting( 'experience_font', 'theme' );
		$font = in_array( $font, array( 'theme', 'system' ), true ) ? $font : 'theme';
		$panel_position = wp3d_get_setting( 'experience_panel_position', 'right' );
		$panel_position = in_array( $panel_position, array( 'left', 'right' ), true ) ? $panel_position : 'right';
		$experience_width = absint( wp3d_get_setting( 'experience_width', 1440 ) );
		$experience_width = 0 === $experience_width ? 0 : max( 640, min( 2400, $experience_width ) );
		$experience_height = max( 360, min( 1000, absint( wp3d_get_setting( 'experience_height', 600 ) ) ) );
		$experience_spacing = min( 80, absint( wp3d_get_setting( 'experience_spacing', 28 ) ) );
		$experience_radius = min( 48, absint( wp3d_get_setting( 'experience_radius', 16 ) ) );
		$experience_style = array(
			'--wp3d-experience-width:' . ( $experience_width ? $experience_width . 'px' : 'none' ),
			'--wp3d-experience-height:' . $experience_height . 'px',
			'--wp3d-experience-spacing:' . $experience_spacing . 'px',
			'--wp3d-experience-radius:' . $experience_radius . 'px',
		);
		$experience_colors = array(
			'background' => 'experience_background',
			'text' => 'experience_text',
			'accent' => 'experience_accent',
			'accent-text' => 'experience_accent_text',
		);
		$custom_colors = array();
		foreach ( $experience_colors as $css_name => $setting_name ) {
			$raw_color = wp3d_get_setting( $setting_name, '' );
			$color = is_string( $raw_color ) ? sanitize_hex_color( $raw_color ) : '';
			$custom_colors[ $css_name ] = $color ? $color : '';
			if ( $color ) {
				$experience_style[] = '--wp3d-experience-' . $css_name . ':' . $color;
				$experience_style[] = '--wp3d-experience-' . $css_name . '-hsl:' . self::hex_to_hsl_channels( $color );
			}
		}
		$experience_style = implode( ';', $experience_style );

		ob_start();
		?>
		<section class="wp3d-experience-shell alignfull" aria-label="<?php esc_attr_e( '3D product experience', WP3D_TEXT_DOMAIN ); ?>" data-appearance="<?php echo esc_attr( $appearance ); ?>" data-has-text="<?php echo $custom_colors['text'] ? '1' : '0'; ?>" style="<?php echo esc_attr( $experience_style ); ?>">
			<div class="wp3d-experience-inner">
				<div class="wp3d-experience-topline">
					<span class="wp3d-experience-eyebrow"><?php esc_html_e( 'Threeview Studio', WP3D_TEXT_DOMAIN ); ?></span>
					<?php if ( $product ) : ?>
						<a class="wp3d-experience-back" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
							<span aria-hidden="true">&larr;</span> <?php esc_html_e( 'Back to product', WP3D_TEXT_DOMAIN ); ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="wp3d-experience-heading">
					<div>
						<p class="wp3d-experience-overline"><?php esc_html_e( 'Interactive 3D experience', WP3D_TEXT_DOMAIN ); ?></p>
						<h1><?php echo esc_html( $product ? $product->get_name() : __( 'Explore in 3D', WP3D_TEXT_DOMAIN ) ); ?></h1>
						<p class="wp3d-experience-description"><?php esc_html_e( 'Explore every detail and make it your own.', WP3D_TEXT_DOMAIN ); ?></p>
					</div>
					<?php if ( $service ) : ?>
						<span class="wp3d-experience-service"><span aria-hidden="true"></span><?php echo esc_html( $service['label'] ); ?></span>
					<?php endif; ?>
				</div>
				<div class="wp3d-experience-frame">
					<div
						id="<?php echo esc_attr( $container ); ?>"
						class="<?php echo esc_attr( $container ); ?> wp3d-experience-root"
						data-appearance="<?php echo esc_attr( $appearance ); ?>"
						data-font="<?php echo esc_attr( $font ); ?>"
						data-panel-position="<?php echo esc_attr( $panel_position ); ?>"
						data-has-background="<?php echo $custom_colors['background'] ? '1' : '0'; ?>"
						data-has-text="<?php echo $custom_colors['text'] ? '1' : '0'; ?>"
						data-has-accent="<?php echo $custom_colors['accent'] ? '1' : '0'; ?>"
						data-has-accent-text="<?php echo $custom_colors['accent-text'] ? '1' : '0'; ?>"
						data-product-id="<?php echo esc_attr( $product_id ); ?>"
						data-enabled="<?php echo $enabled ? '1' : '0'; ?>"
						data-config-url="<?php echo esc_url( wp3d_get_setting( 'config_api_url' ) ); ?>"
					>
						<?php if ( ! $product_id ) : ?>
							<p class="wp3d-experience-placeholder wp3d-experience-empty">
								<?php esc_html_e( 'No product specified. Open this page from a product’s 3D button.', WP3D_TEXT_DOMAIN ); ?>
							</p>
						<?php elseif ( ! $enabled || ! $service ) : ?>
							<p class="wp3d-experience-placeholder wp3d-experience-empty">
								<?php esc_html_e( 'The 3D service is not available for this product.', WP3D_TEXT_DOMAIN ); ?>
							</p>
						<?php elseif ( ! $script ) : ?>
							<p class="wp3d-experience-placeholder wp3d-experience-empty">
								<?php esc_html_e( 'The service build is missing from this plugin.', WP3D_TEXT_DOMAIN ); ?>
							</p>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	private static function hex_to_hsl_channels( $color ) {
		$red   = hexdec( substr( $color, 1, 2 ) ) / 255;
		$green = hexdec( substr( $color, 3, 2 ) ) / 255;
		$blue  = hexdec( substr( $color, 5, 2 ) ) / 255;
		$max   = max( $red, $green, $blue );
		$min   = min( $red, $green, $blue );
		$delta = $max - $min;
		$lightness = ( $max + $min ) / 2;
		$hue = 0;
		$saturation = 0;

		if ( $delta ) {
			$saturation = $delta / ( 1 - abs( 2 * $lightness - 1 ) );
			if ( $max === $red ) {
				$hue = 60 * fmod( ( $green - $blue ) / $delta, 6 );
			} elseif ( $max === $green ) {
				$hue = 60 * ( ( $blue - $red ) / $delta + 2 );
			} else {
				$hue = 60 * ( ( $red - $green ) / $delta + 4 );
			}
		}

		return round( fmod( $hue + 360, 360 ) ) . ' ' . round( $saturation * 100 ) . '% ' . round( $lightness * 100 ) . '%';
	}

	public static function is_experience_page() {
		$page_id = (int) wp3d_get_setting( 'experience_page_id', 0 );
		return $page_id && is_page( $page_id );
	}
}
