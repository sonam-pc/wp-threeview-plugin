<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for plugin settings: defaults, sanitization,
 * and registration with the WP Settings API (so options.php / REST /
 * the React app all agree on one shape).
 */
class WP3D_Settings {

	/**
	 * Default values for every setting the React admin app edits.
	 * Grouped loosely: general | experience page | button customizer | placement.
	 */
	public static function defaults() {
		return array(
			// --- General -------------------------------------------------
			'experience_page_id' => 0,      // WP page ID hosting the 3D experience.
			'open_in'            => 'same_tab', // same_tab | new_tab | modal.

			// --- Button customizer ---------------------------------------
			'button_label'       => __( 'View in 3D', WP3D_TEXT_DOMAIN ),
			'button_icon'        => 'cube', // cube | rotate | eye | none.
			'button_shape'       => 'rounded', // rounded | pill | square.
			'button_size'        => 'medium', // small | medium | large.
			'button_bg_color'    => '#12172B',
			'button_text_color'  => '#FFFFFF',
			'button_hover_color' => '#00D9C0',
			'button_border_width' => 0,
			'button_border_color' => '#12172B',
			'button_full_width'  => false,

			// --- 3D experience page appearance ----------------------------
			'experience_appearance'      => 'theme',
			'experience_width'           => 1440,
			'experience_height'          => 600,
			'experience_spacing'         => 28,
			'experience_radius'          => 16,
			'experience_panel_position'  => 'right',
			'experience_background'      => '',
			'experience_text'            => '',
			'experience_accent'          => '',
			'experience_accent_text'     => '',
			'experience_font'            => 'theme',

			// --- Placement (hook) -----------------------------------------
			'hook_location'      => 'woocommerce_single_product_summary',
			'hook_priority'      => 35,
			'show_on_shop_loop'  => false,

			// --- Filtering (placeholder for the availability logic) -------
			'availability_mode'  => 'manual', // manual | category | attribute.
			'availability_term'  => '',

			// --- Product configuration and local renderer mount ------------
			'config_api_url'         => 'https://bdfb-112-196-76-181.ngrok-free.app/api/public/embed/config/store',
			'product_id_param'       => 'product_id', // query string key your bundle reads.
			'viewer_container_id'    => 'wp3d-viewer', // optional mount element the shortcode outputs.
		);
	}

	/**
	 * Allowed values for select-type fields, exposed to the REST API so
	 * the React UI can render dropdowns without hard-coding options twice.
	 */
	public static function schema() {
		return array(
			'open_in'        => array( 'same_tab', 'new_tab', 'modal' ),
			'button_icon'    => array( 'cube', 'rotate', 'eye', 'none' ),
			'button_shape'   => array( 'rounded', 'pill', 'square' ),
			'button_size'    => array( 'small', 'medium', 'large' ),
			'hook_location'  => self::available_hooks(),
			'availability_mode' => array( 'manual', 'category', 'attribute' ),
			'experience_appearance' => array( 'theme', 'light', 'dark' ),
			'experience_panel_position' => array( 'left', 'right' ),
			'experience_font' => array( 'theme', 'system' ),
		);
	}

	/**
	 * Curated list of common WooCommerce single-product template hooks an
	 * admin can pick from, with a human label for the UI.
	 */
	public static function available_hooks() {
		return array(
			'woocommerce_before_single_product_summary' => __( 'Before product summary', WP3D_TEXT_DOMAIN ),
			'woocommerce_single_product_summary'        => __( 'Within product summary (price/short description area)', WP3D_TEXT_DOMAIN ),
			'woocommerce_before_add_to_cart_form'       => __( 'Before add-to-cart form', WP3D_TEXT_DOMAIN ),
			'woocommerce_after_add_to_cart_form'        => __( 'After add-to-cart form', WP3D_TEXT_DOMAIN ),
			'woocommerce_product_meta_start'            => __( 'Start of product meta row', WP3D_TEXT_DOMAIN ),
			'woocommerce_product_meta_end'              => __( 'End of product meta row', WP3D_TEXT_DOMAIN ),
			'woocommerce_after_single_product_summary'  => __( 'After product summary', WP3D_TEXT_DOMAIN ),
		);
	}

	/**
	 * Register with the Settings API mainly so options.php validation /
	 * export tools and WP-CLI still work; the React app talks to our
	 * custom REST controller instead of admin-post.php.
	 */
	public function register_setting() {
		register_setting(
			'wp3d_settings_group',
			WP3D_OPTION_KEY,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize an incoming settings payload (used by both the Settings
	 * API and the REST controller) against the known schema.
	 *
	 * @param array $input Raw incoming associative array.
	 * @return array Clean array, merged over current values.
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$current  = wp_parse_args( get_option( WP3D_OPTION_KEY, array() ), $defaults );
		$schema   = self::schema();
		$clean    = $current;

		if ( ! is_array( $input ) ) {
			return $clean;
		}

		foreach ( $defaults as $key => $default_value ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			$value = $input[ $key ];

			switch ( $key ) {
				case 'experience_page_id':
				case 'hook_priority':
					$clean[ $key ] = absint( $value );
					break;

				case 'button_border_width':
					$clean[ $key ] = max( 0, min( 10, absint( $value ) ) );
					break;

				case 'experience_width':
					$width = absint( $value );
					$clean[ $key ] = 0 === $width ? 0 : max( 640, min( 2400, $width ) );
					break;

				case 'experience_height':
					$clean[ $key ] = max( 360, min( 1000, absint( $value ) ) );
					break;

				case 'experience_spacing':
					$clean[ $key ] = max( 0, min( 80, absint( $value ) ) );
					break;

				case 'experience_radius':
					$clean[ $key ] = max( 0, min( 48, absint( $value ) ) );
					break;

				case 'button_full_width':
				case 'show_on_shop_loop':
					$clean[ $key ] = (bool) $value;
					break;

				case 'button_bg_color':
				case 'button_text_color':
				case 'button_hover_color':
				case 'button_border_color':
					$sanitized     = sanitize_hex_color( $value );
					$clean[ $key ] = $sanitized ? $sanitized : $default_value;
					break;

				case 'experience_background':
				case 'experience_text':
				case 'experience_accent':
				case 'experience_accent_text':
					$sanitized     = is_string( $value ) ? sanitize_hex_color( $value ) : false;
					$clean[ $key ] = '' === $value ? '' : ( $sanitized ? $sanitized : $default_value );
					break;

				case 'button_label':
					$clean[ $key ] = sanitize_text_field( $value );
					break;

				case 'availability_term':
					$clean[ $key ] = sanitize_text_field( $value );
					break;

				case 'config_api_url':
					$clean[ $key ] = $value ? esc_url_raw( $value ) : '';
					break;

				case 'product_id_param':
					$sanitized     = sanitize_key( $value );
					$clean[ $key ] = $sanitized ? $sanitized : $default_value;
					break;

				case 'viewer_container_id':
					$sanitized     = sanitize_html_class( $value );
					$clean[ $key ] = $sanitized ? $sanitized : $default_value;
					break;

				default:
					// Any field with a fixed set of allowed values.
					if ( isset( $schema[ $key ] ) ) {
						$allowed       = $schema[ $key ];
						$clean[ $key ] = in_array( $value, array_keys( is_assoc( $allowed ) ? $allowed : array_flip( $allowed ) ), true )
							? $value
							: $default_value;
					} else {
						$clean[ $key ] = sanitize_text_field( $value );
					}
					break;
			}
		}

		return $clean;
	}
}

/**
 * Tiny local helper (not global on purpose) to tell whether an array is
 * associative (hook list) vs a plain list of allowed values.
 */
function is_assoc( array $arr ) {
	return array_keys( $arr ) !== range( 0, count( $arr ) - 1 );
}
