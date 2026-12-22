<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the connection state recorded by Threeview for this WooCommerce site.
 * No WooCommerce API credentials are read or stored by the plugin.
 */
class WP3D_Connection_Status {
	const CACHE_KEY = 'wp3d_connection_status';

	private static function status_url( $config_url ) {
		$status_url = '';
		if ( is_string( $config_url ) && preg_match( '~^https?://[^?#]+/embed/config/store/?(?:[?#].*)?$~i', $config_url ) ) {
			$status_url = preg_replace(
				'~/embed/config/store/?(?:[?#].*)?$~i',
				'/woocommerce/connection-status',
				$config_url
			);
		}

		// Allow nonstandard API routes to provide their own status endpoint.
		return apply_filters( 'wp3d_connection_status_url', $status_url, $config_url );
	}

	private static function cache_key( $status_url ) {
		return self::CACHE_KEY . '_' . md5( add_query_arg( array( 'store_url' => home_url( '/' ) ), $status_url ) );
	}

	public function on_settings_updated( $old_settings, $new_settings ) {
		$default_url = WP3D_Settings::defaults()['config_api_url'];
		$old_url     = is_array( $old_settings ) && isset( $old_settings['config_api_url'] ) ? $old_settings['config_api_url'] : $default_url;
		$new_url     = is_array( $new_settings ) && isset( $new_settings['config_api_url'] ) ? $new_settings['config_api_url'] : $default_url;
		if ( $old_url === $new_url ) {
			return;
		}

		update_option( 'wp3d_config_cache_generation', wp_generate_uuid4(), false );

		foreach ( array( $old_url, $new_url ) as $config_url ) {
			$status_url = self::status_url( $config_url );
			if ( is_string( $status_url ) && '' !== $status_url ) {
				delete_transient( self::cache_key( $status_url ) );
			}
		}
	}

	public static function get_status( $refresh = false ) {
		$config_url = wp3d_get_setting( 'config_api_url', '' );
		$status_url = self::status_url( $config_url );
		$scheme     = is_string( $status_url ) ? wp_parse_url( $status_url, PHP_URL_SCHEME ) : '';
		$host       = is_string( $status_url ) ? wp_parse_url( $status_url, PHP_URL_HOST ) : '';
		if ( ! is_string( $status_url ) || ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || ! $host ) {
			return array( 'status' => 'unknown' );
		}

		$url = add_query_arg( array( 'store_url' => home_url( '/' ) ), $status_url );
		$cache_key = self::cache_key( $status_url );
		if ( ! $refresh ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
			)
		);

		$status = array( 'status' => 'unknown' );
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && ! empty( $body['success'] ) && isset( $body['status'] ) && in_array( $body['status'], array( 'connected', 'disconnected', 'error' ), true ) ) {
				$status = array( 'status' => $body['status'] );
			}
		}

		set_transient( $cache_key, $status, MINUTE_IN_SECONDS );
		return $status;
	}
}
