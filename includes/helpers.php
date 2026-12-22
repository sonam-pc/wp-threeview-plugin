<?php
/**
 * Global helper functions.
 * Kept procedural on purpose — these are the "public API" a theme/plugin
 * developer is meant to call from outside the plugin's own classes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetch a single settings value (or the whole settings array) with
 * sane defaults merged in, so callers never need isset() checks.
 *
 * @param string|null $key     Dot-free settings key, or null for everything.
 * @param mixed       $default Fallback if key not set.
 * @return mixed
 */
function wp3d_get_setting( $key = null, $default = null ) {
	static $settings = null;

	if ( null === $settings ) {
		$saved    = get_option( WP3D_OPTION_KEY, array() );
		$settings = wp_parse_args( $saved, WP3D_Settings::defaults() );
		// Use the current test backend when the former default was saved in WordPress.
		if ( 'https://staging-backend.threeview.ai/api/public/embed/config/store' === $settings['config_api_url'] ) {
			$settings['config_api_url'] = WP3D_Settings::defaults()['config_api_url'];
		}
	}

	if ( null === $key ) {
		return $settings;
	}

	return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
}

/**
 * A product is available when Threeview has a supported service for it.
 *
 * @param int  $product_id
 * @param bool $persist_service Whether to save the discovered service on the product.
 * @return bool
 */
function wp3d_product_has_3d( $product_id, $persist_service = true ) {
	$enabled = '' !== wp3d_product_service( $product_id, $persist_service );

	/**
	 * Filter: wp3d_product_has_3d
	 * Lets you override/extend availability logic (e.g. check an external
	 * catalog, a taxonomy term, stock status, etc.) without touching core.
	 */
	$enabled = (bool) apply_filters( 'wp3d_product_has_3d', $enabled, $product_id );
	$admin_disabled = '0' === (string) get_post_meta( $product_id, WP3D_PRODUCT_META_ENABLED, true );

	return $enabled && ! $admin_disabled;
}

/** Supported local service builds and their storefront labels. */
function wp3d_services() {
	return array(
		'3d_customizer'  => array( 'label' => __( 'Customize in 3D', WP3D_TEXT_DOMAIN ), 'file' => '3d_customizer/product-customizer.js', 'global' => 'Product3DCustomizer' ),
		'3d_visualizer'  => array( 'label' => __( 'View in 3D', WP3D_TEXT_DOMAIN ), 'file' => '3d_visualizer/product-visualizer.js', 'global' => 'Product3DVisualizer' ),
		'virtual_try_on' => array( 'label' => __( 'Try it on', WP3D_TEXT_DOMAIN ), 'file' => 'virtual-try-on/product-vto.js', 'global' => 'ProductVirtualTryOn', 'assets' => 'shared/' ),
		'product_designer' => array( 'label' => __( 'Design your product', WP3D_TEXT_DOMAIN ), 'file' => 'product-designer/product-designer.js', 'global' => 'ProductDesigner', 'assets' => 'shared/' ),
		'3d_configurator' => array( 'label' => __( 'Configure in 3D', WP3D_TEXT_DOMAIN ), 'file' => '3d-configurator/product-configurator.js', 'global' => 'Product3DConfigurator', 'assets' => 'shared/' ),
	);
}

function wp3d_product_service_lookup_url( $product_id ) {
	$config_url = wp3d_get_setting( 'config_api_url' );
	if ( ! $config_url || ! $product_id ) {
		return '';
	}

	return add_query_arg(
		array(
			'productId'    => absint( $product_id ),
			'storeUrl'     => home_url( '/' ),
			'service_only' => '1',
		),
		$config_url
	);
}

function wp3d_product_service_cache_key( $product_id ) {
	$config_url = wp3d_get_setting( 'config_api_url', '' );
	$generation = get_option( 'wp3d_config_cache_generation', '' );
	return 'wp3d_service_' . md5( $config_url . '|' . $generation ) . '_' . absint( $product_id );
}

function wp3d_cache_product_service_response( $product_id, $status_code, $body, $persist_service = true ) {
	if ( 200 === (int) $status_code ) {
		$body     = is_string( $body ) ? json_decode( $body, true ) : array();
		$services = wp3d_services();
		$key      = is_array( $body ) && ! empty( $body['success'] ) && isset( $body['serviceKey'] )
			? $body['serviceKey'] : '';

		if ( is_string( $key ) && isset( $services[ $key ] ) ) {
			set_transient( wp3d_product_service_cache_key( $product_id ), $key, MINUTE_IN_SECONDS );
			if ( $persist_service && get_post_meta( $product_id, WP3D_PRODUCT_META_SERVICE, true ) !== $key ) {
				update_post_meta( $product_id, WP3D_PRODUCT_META_SERVICE, $key );
			}
			return $key;
		}
	}

	if ( $persist_service && 404 === (int) $status_code ) {
		delete_post_meta( $product_id, WP3D_PRODUCT_META_SERVICE );
	}

	set_transient( wp3d_product_service_cache_key( $product_id ), 'unavailable', 15 );
	return '';
}

/**
 * Prefetch uncached service lookups concurrently for the paginated admin product list.
 */
function wp3d_prefetch_product_services( $product_ids, $persist_service = true ) {
	$requests_class = class_exists( '\WpOrg\Requests\Requests' )
		? '\WpOrg\Requests\Requests'
		: 'Requests';

	if ( ! class_exists( $requests_class ) ||
		! method_exists( $requests_class, 'request_multiple' ) ||
		! class_exists( 'WP_HTTP_Requests_Hooks' ) ||
		has_filter( 'http_request_args' ) ||
		has_filter( 'pre_http_request' ) ||
		has_filter( 'http_response' ) ||
		has_action( 'http_api_debug' ) ) {
		return;
	}

	$proxy = new WP_HTTP_Proxy();
	if ( $proxy->is_enabled() ) {
		return;
	}

	$services = wp3d_services();
	$requests = array();
	$http     = _wp_http_get_object();

	foreach ( array_unique( array_map( 'absint', (array) $product_ids ) ) as $product_id ) {
		if ( ! $product_id ) {
			continue;
		}

		$cached = get_transient( wp3d_product_service_cache_key( $product_id ) );
		if ( 'unavailable' === $cached || ( is_string( $cached ) && isset( $services[ $cached ] ) ) ) {
			continue;
		}

		$url = wp3d_product_service_lookup_url( $product_id );
		if ( ! $url || apply_filters( 'http_request_reject_unsafe_urls', false, $url ) ) {
			return;
		}

		if ( function_exists( 'wp_kses_bad_protocol' ) ) {
			$url = wp_kses_bad_protocol( $url, array( 'http', 'https', 'ssl' ) );
		}
		if ( ! $url || $http->block_request( $url ) ) {
			return;
		}

		$timeout    = apply_filters( 'http_request_timeout', 6, $url );
		$httpversion = apply_filters( 'http_request_version', '1.0', $url );
		$user_agent = apply_filters(
			'http_headers_useragent',
			'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_bloginfo( 'url' ),
			$url
		);
		$certificate_path = method_exists( $requests_class, 'get_certificate_path' )
			? call_user_func( array( $requests_class, 'get_certificate_path' ) )
			: ABSPATH . WPINC . '/certificates/ca-bundle.crt';
		$verify = apply_filters( 'https_ssl_verify', $certificate_path, $url );
		$request_args = array(
			'method'          => 'GET',
			'timeout'         => $timeout,
			'redirection'     => 0,
			'httpversion'     => $httpversion,
			'user-agent'      => $user_agent,
			'blocking'        => true,
			'headers'         => array(),
			'cookies'         => array(),
			'body'            => null,
			'sslverify'       => true,
			'sslcertificates' => $certificate_path,
		);

		$requests[ $product_id ] = array(
			'url'     => $url,
			'type'    => 'GET',
			'headers' => array(),
			'data'    => array(),
			'options' => array(
				'timeout'          => $timeout,
				'useragent'        => $user_agent,
				'blocking'         => true,
				'follow_redirects' => false,
				'verify'           => $verify,
				'hooks'            => new WP_HTTP_Requests_Hooks( $url, $request_args ),
			),
		);
	}

	foreach ( array_chunk( $requests, 8, true ) as $batch ) {
		try {
			$responses = call_user_func( array( $requests_class, 'request_multiple' ), $batch );
		} catch ( \WpOrg\Requests\Exception $error ) {
			return;
		} catch ( \Requests_Exception $error ) {
			return;
		}

		foreach ( $batch as $product_id => $request ) {
			$response = isset( $responses[ $product_id ] ) ? $responses[ $product_id ] : null;
			$status   = is_object( $response ) && isset( $response->status_code ) ? $response->status_code : false;
			$body     = is_object( $response ) && isset( $response->body ) ? $response->body : '';
			wp3d_cache_product_service_response( $product_id, $status, $body, $persist_service );
		}
	}
}

function wp3d_refresh_product_services( $product_ids ) {
	$product_ids = array_unique( array_filter( array_map( 'absint', (array) $product_ids ) ) );

	foreach ( $product_ids as $product_id ) {
		delete_transient( wp3d_product_service_cache_key( $product_id ) );
	}

	wp3d_prefetch_product_services( $product_ids, true );

	foreach ( $product_ids as $product_id ) {
		wp3d_product_service( $product_id, true );
	}
}

function wp3d_product_service( $product_id, $persist_service = true ) {
	$services = wp3d_services();
	$cache_key = wp3d_product_service_cache_key( $product_id );
	$cached = get_transient( $cache_key );
	if ( is_string( $cached ) && isset( $services[ $cached ] ) ) {
		if ( $persist_service && get_post_meta( $product_id, WP3D_PRODUCT_META_SERVICE, true ) !== $cached ) {
			update_post_meta( $product_id, WP3D_PRODUCT_META_SERVICE, $cached );
		}
		return $cached;
	}
	if ( 'unavailable' === $cached ) {
		return '';
	}

	$url = wp3d_product_service_lookup_url( $product_id );
	if ( ! $url ) {
		return '';
	}

	$response = wp_remote_get( $url, array( 'timeout' => 6, 'redirection' => 0 ) );
	if ( is_wp_error( $response ) ) {
		return wp3d_cache_product_service_response( $product_id, false, '', $persist_service );
	}

	return wp3d_cache_product_service_response(
		$product_id,
		wp_remote_retrieve_response_code( $response ),
		wp_remote_retrieve_body( $response ),
		$persist_service
	);
}

/**
 * Build the URL to the 3D experience page for a given product.
 *
 * @param int $product_id
 * @return string|false False if no experience page has been configured.
 */
function wp3d_get_experience_url( $product_id ) {
	$page_id = (int) wp3d_get_setting( 'experience_page_id', 0 );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return false;
	}

	$url   = get_permalink( $page_id );
	$param = wp3d_get_setting( 'product_id_param', 'product_id' );

	return add_query_arg(
		array(
			$param => $product_id,
		),
		$url
	);
}

/**
 * Escape + output a template part from /frontend/views or /admin/views.
 *
 * @param string $relative_path Path relative to the plugin root.
 * @param array  $args          Variables extracted into scope for the view.
 */
function wp3d_render_view( $relative_path, $args = array() ) {
	$file = WP3D_PLUGIN_DIR . ltrim( $relative_path, '/' );

	if ( ! file_exists( $file ) ) {
		return;
	}

	if ( ! empty( $args ) ) {
		extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	}

	include $file;
}
