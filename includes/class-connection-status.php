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

	public static function get_status( $refresh = false ) {
		$config_url = wp3d_get_setting( 'config_api_url', '' );
		$status_url = '';
		if ( is_string( $config_url ) && preg_match( '~^https?://[^?#]+/embed/config/store/?(?:[?#].*)?$~i', $config_url ) ) {
			$status_url = preg_replace(
				'~/embed/config/store/?(?:[?#].*)?$~i',
				'/woocommerce/connection-status',
				$config_url
			);
		}

		// Allow nonstandard API routes to provide their own status endpoint.
		$status_url = apply_filters( 'wp3d_connection_status_url', $status_url, $config_url );
		$scheme     = is_string( $status_url ) ? wp_parse_url( $status_url, PHP_URL_SCHEME ) : '';
		$host       = is_string( $status_url ) ? wp_parse_url( $status_url, PHP_URL_HOST ) : '';
		if ( ! is_string( $status_url ) || ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || ! $host ) {
			return array( 'status' => 'unknown' );
		}

		$url = add_query_arg( array( 'store_url' => home_url( '/' ) ), $status_url );
		$cache_key = self::CACHE_KEY . '_' . md5( $url );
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
