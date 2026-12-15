<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects the Product Designer preview to WooCommerce's native cart/order flow.
 */
class WP3D_Cart_Controller {

	public function register_routes() {
		register_rest_route(
			WP3D_REST_NAMESPACE,
			'/cart/add-customized',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_customized_to_cart' ),
				'permission_callback' => array( $this, 'verify_rest_nonce' ),
			)
		);
	}

	public function verify_rest_nonce( $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return true;
		}

		return new WP_Error( 'wp3d_invalid_nonce', __( 'Please refresh the experience page and try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 403 ) );
	}

	public function add_customized_to_cart( WP_REST_Request $request ) {
		$product_id = absint( $request->get_param( 'productId' ) );
		$service    = sanitize_key( $request->get_param( 'serviceKey' ) );
		$selection  = $request->get_param( 'selection' );
		$screenshot = $request->get_param( 'screenshot' );
		$displayed_total = $request->get_param( 'displayedTotal' );

		if ( ! $product_id || ! wp3d_product_has_3d( $product_id ) || wp3d_product_service( $product_id ) !== $service ) {
			return new WP_Error( 'wp3d_product_unavailable', __( 'This 3D product is no longer available.', WP3D_TEXT_DOMAIN ), array( 'status' => 404 ) );
		}
		if ( ! is_array( $selection ) || ! is_string( $screenshot ) || strlen( $screenshot ) > 5600000 ) {
			return new WP_Error( 'wp3d_invalid_customization', __( 'The design preview is missing or too large. Please try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
		}

		unset( $selection['screenshot'] );
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_purchasable() ) {
			return new WP_Error( 'wp3d_product_not_purchasable', __( 'This product cannot currently be purchased.', WP3D_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}

		$variation_id         = absint( $request->get_param( 'variationId' ) );
		$variation_attributes = $this->sanitize_variation_attributes( $request->get_param( 'variationAttributes' ) );
		if ( is_wp_error( $variation_attributes ) ) {
			return $variation_attributes;
		}
		if ( $product->is_type( 'variable' ) ) {
			$variation = $variation_id ? wc_get_product( $variation_id ) : false;
			if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== $product_id || ! $variation->is_purchasable() ) {
				return new WP_Error( 'wp3d_variation_required', __( 'Please select the product options on the product page before adding this design to your cart.', WP3D_TEXT_DOMAIN ), array( 'status' => 409 ) );
			}
		} elseif ( $variation_id ) {
			return new WP_Error( 'wp3d_invalid_variation', __( 'The selected product option is invalid.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
		}

		if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( ! WC()->cart ) {
			return new WP_Error( 'wp3d_cart_unavailable', __( 'The shopping cart is unavailable. Please try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 503 ) );
		}

		$preview_url = $this->api_url( '/api/orders/woocommerce/previews' );
		if ( ! $preview_url ) {
			return new WP_Error( 'wp3d_preview_service_unavailable', __( 'The Threeview preview service is not configured.', WP3D_TEXT_DOMAIN ), array( 'status' => 503 ) );
		}
		$attempt_id = wp_generate_uuid4();
		$existing_cart_keys = array_keys( WC()->cart->get_cart() );
		$preview_request_started = microtime( true );
		error_log( sprintf( 'WP 3D Product Viewer: Preview request started for product %d (attempt %s).', $product_id, $attempt_id ) );
		$response   = wp_remote_post(
			$preview_url,
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'storeUrl'  => home_url( '/' ),
						'productId' => (string) $product_id,
						'attemptId' => $attempt_id,
						'serviceKey' => $service,
						'selection' => $selection,
						'screenshot' => $screenshot,
						'displayedTotal' => $displayed_total,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( sprintf( 'WP 3D Product Viewer: Preview request failed after %.2f seconds (attempt %s): %s', microtime( true ) - $preview_request_started, $attempt_id, $response->get_error_message() ) );
			return new WP_Error( 'wp3d_preview_upload_failed', __( 'The design preview could not be saved. Please retry.', WP3D_TEXT_DOMAIN ), array( 'status' => 502 ) );
		}
		$api_status = (int) wp_remote_retrieve_response_code( $response );
		error_log( sprintf( 'WP 3D Product Viewer: Preview API responded with HTTP %d after %.2f seconds (attempt %s).', $api_status, microtime( true ) - $preview_request_started, $attempt_id ) );
		$preview_response = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 201 !== $api_status || empty( $preview_response['success'] ) || empty( $preview_response['data']['previewId'] ) || empty( $preview_response['data']['screenshotUrl'] ) ) {
			$api_error = is_array( $preview_response ) && ! empty( $preview_response['error'] ) && is_string( $preview_response['error'] )
				? sanitize_text_field( $preview_response['error'] )
				: 'Unexpected response from the preview service.';
			error_log(
				sprintf(
					'WP 3D Product Viewer: WooCommerce preview service returned HTTP %d: %s',
					$api_status,
					$api_error
				)
			);
			if ( $api_status >= 400 && $api_status < 500 && is_array( $preview_response ) && ! empty( $preview_response['error'] ) && is_string( $preview_response['error'] ) ) {
				return new WP_Error(
					'wp3d_preview_rejected',
					sanitize_text_field( $preview_response['error'] ),
					array( 'status' => $api_status )
				);
			}
			return new WP_Error( 'wp3d_preview_upload_failed', __( 'The design preview could not be saved. Please retry.', WP3D_TEXT_DOMAIN ), array( 'status' => 502 ) );
		}
		$quote = $preview_response['data'];
		if ( ! isset( $quote['customizedPrice'], $quote['currency'] ) || ! is_numeric( $quote['customizedPrice'] ) || ! is_finite( (float) $quote['customizedPrice'] ) || (float) $quote['customizedPrice'] < 0 || ! is_string( $quote['currency'] ) || ! preg_match( '/^[A-Z]{3}$/', strtoupper( $quote['currency'] ) ) ) {
			return new WP_Error( 'wp3d_price_unavailable', __( 'The customized price could not be verified. Please refresh the experience and try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 502 ) );
		}
		$currency = strtoupper( sanitize_text_field( $quote['currency'] ) );
		if ( $currency !== get_woocommerce_currency() ) {
			return new WP_Error( 'wp3d_price_currency_mismatch', __( 'The customized price currency does not match the store currency. Please contact the store owner.', WP3D_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}

		$cart_item_data = array(
			'wp3d_customization' => array(
				'preview_id'    => sanitize_text_field( $preview_response['data']['previewId'] ),
				'screenshot_url' => esc_url_raw( $preview_response['data']['screenshotUrl'] ),
				'service_key'   => $service,
				'selection'     => $selection,
				'price'         => wc_format_decimal( $quote['customizedPrice'] ),
				'currency'      => $currency,
				'summary'       => $this->sanitize_quote_summary( $quote['summary'] ?? array() ),
			),
		);

		$cart_item_key = WC()->cart->add_to_cart( $product_id, 1, $variation_id, $variation_attributes, $cart_item_data );
		if ( ! $cart_item_key ) {
			return new WP_Error( 'wp3d_add_to_cart_failed', __( 'The product could not be added to your cart. Please check its options and try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}
		error_log( sprintf( 'WP 3D Product Viewer: Cart item added (attempt %s).', $attempt_id ) );
		WC()->cart->calculate_totals();
		if ( WC()->session ) {
			if ( method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
				WC()->session->set_customer_session_cookie( true );
			}
			WC()->session->save_data();
		}
		error_log( sprintf( 'WP 3D Product Viewer: Cart session saved (attempt %s).', $attempt_id ) );
		$cart = WC()->cart->get_cart();
		if ( ! isset( $cart[ $cart_item_key ] ) ) {
			return new WP_Error( 'wp3d_cart_persistence_failed', __( 'The customized product could not be saved to your cart. Please try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 500 ) );
		}
		foreach ( $existing_cart_keys as $existing_cart_key ) {
			if ( ! isset( $cart[ $existing_cart_key ] ) ) {
				return new WP_Error( 'wp3d_cart_persistence_failed', __( 'Your existing cart items could not be preserved. Please refresh the cart and try again.', WP3D_TEXT_DOMAIN ), array( 'status' => 500 ) );
			}
		}

		return new WP_REST_Response(
			array(
				'success'       => true,
				'cartUrl'       => wc_get_cart_url(),
				'cartItem'      => $cart_item_key,
				'cartItemCount' => WC()->cart->get_cart_contents_count(),
			),
			201
		);
	}

	public function set_customized_price( $cart ) {
		if ( ! $cart instanceof WC_Cart ) {
			return;
		}
		foreach ( $cart->get_cart() as $cart_item ) {
			$customization = $cart_item['wp3d_customization'] ?? array();
			if ( ! isset( $customization['price'] ) || ! is_numeric( $customization['price'] ) || ! isset( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
				continue;
			}
			$cart_item['data']->set_price( (float) $customization['price'] );
		}
	}

	public function add_cart_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['wp3d_customization'] ) ) {
			return $item_data;
		}

		$customization = $cart_item['wp3d_customization'];
		$service_label = $this->service_label( $customization['service_key'] ?? '' );
		$summary       = $customization['summary'] ?? array();
		if ( $service_label ) {
			$item_data[] = array( 'key' => __( '3D service', WP3D_TEXT_DOMAIN ), 'value' => esc_html( $service_label ) );
		}
		if ( isset( $customization['price'], $customization['currency'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Customized price', WP3D_TEXT_DOMAIN ),
				'value' => wp_kses_post( wc_price( (float) $customization['price'], array( 'currency' => $customization['currency'] ) ) ),
			);
		}
		if ( $summary ) {
			$item_data[] = array( 'key' => __( 'Customization details', WP3D_TEXT_DOMAIN ), 'value' => $this->summary_html( $summary ) );
		}

		return $item_data;
	}

	/** Show the captured design in classic cart and mini-cart thumbnails. */
	public function cart_item_thumbnail( $thumbnail, $cart_item, $cart_item_key ) {
		$url = $this->cart_preview_url( $cart_item );
		if ( ! $url ) {
			return $thumbnail;
		}

		return sprintf(
			'<img src="%1$s" alt="%2$s" class="attachment-woocommerce_thumbnail size-woocommerce_thumbnail" loading="lazy" decoding="async" />',
			esc_url( $url ),
			esc_attr__( 'Customized product preview', WP3D_TEXT_DOMAIN )
		);
	}

	/** Show the same preview in the Cart and Checkout blocks. */
	public function cart_item_images( $images, $cart_item, $cart_item_key ) {
		$url = $this->cart_preview_url( $cart_item );
		if ( ! $url ) {
			return $images;
		}

		$label = __( 'Customized product preview', WP3D_TEXT_DOMAIN );
		return array(
			(object) array(
				'id'               => 0,
				'src'              => $url,
				'thumbnail'        => $url,
				'srcset'           => '',
				'sizes'            => '',
				'thumbnail_srcset' => '',
				'thumbnail_sizes'  => '',
				'name'             => $label,
				'alt'              => $label,
			),
		);
	}

	private function cart_preview_url( $cart_item ) {
		$url = $cart_item['wp3d_customization']['screenshot_url'] ?? '';
		return is_string( $url ) && 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ? esc_url_raw( $url ) : '';
	}

	public function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['wp3d_customization'] ) ) {
			return;
		}

		$customization = $values['wp3d_customization'];
		$item->add_meta_data( '_threeview_preview_id', $customization['preview_id'], true );
		$item->add_meta_data( 'threeview_preview_id', $customization['preview_id'], true );
		$item->add_meta_data( '_threeview_preview_image', $customization['screenshot_url'], true );
		$item->add_meta_data( '_threeview_service_key', $customization['service_key'], true );
		$item->add_meta_data( 'Threeview service', $this->service_label( $customization['service_key'] ), true );
		$item->add_meta_data( 'Threeview customized price', wc_format_decimal( $customization['price'] ?? 0 ) . ' ' . sanitize_text_field( $customization['currency'] ?? '' ), true );
		$item->add_meta_data( 'Threeview customization', $this->selection_summary( $customization ), true );
		$item->add_meta_data( 'Threeview preview', $customization['screenshot_url'], true );
	}

	public function queue_checkout_order_sync( $order_id ) {
		$this->queue_order_sync_if_customized( $order_id );
	}

	public function queue_store_api_order_sync( $order ) {
		$order_id = is_object( $order ) && is_a( $order, 'WC_Order' ) ? $order->get_id() : absint( $order );
		$this->queue_order_sync_if_customized( $order_id );
	}

	public function queue_status_order_sync( $order_id ) {
		$this->queue_order_sync_if_customized( $order_id );
	}

	public function sync_order_to_threeview( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $this->order_has_customization( $order ) ) {
			return;
		}

		$sync_url = $this->api_url( '/api/orders/woocommerce/sync' );
		if ( ! $sync_url ) {
			error_log( 'WP 3D Product Viewer: WooCommerce order sync URL is not configured.' );
			return;
		}
		$response = wp_remote_post(
			$sync_url,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'storeUrl' => home_url( '/' ), 'orderId' => (string) $order->get_id() ) ),
			)
		);
		$status = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body   = is_wp_error( $response ) ? '' : wp_remote_retrieve_body( $response );
		$result = json_decode( $body, true );
		$synced = is_array( $result ) ? (int) ( $result['data']['synced'] ?? 0 ) : 0;
		if ( is_wp_error( $response ) || $status >= 400 || $synced < 1 ) {
			error_log(
				sprintf(
					'WP 3D Product Viewer: Customized order %s could not be synchronized with Threeview (HTTP %s): %s',
					$order_id,
					is_wp_error( $response ) ? $response->get_error_message() : (string) $status,
					is_array( $result ) && ! empty( $result['error'] ) ? $result['error'] : $body
				)
			);
			$this->schedule_order_sync( $order_id );
		}
	}

	private function sanitize_variation_attributes( $attributes ) {
		if ( null === $attributes || '' === $attributes ) {
			return array();
		}
		if ( ! is_array( $attributes ) ) {
			return new WP_Error( 'wp3d_invalid_variation', __( 'The selected product options are invalid.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
		}

		$clean = array();
		foreach ( $attributes as $key => $value ) {
			if ( ! is_string( $key ) || ! preg_match( '/^attribute_[a-z0-9_-]+$/i', $key ) ) {
				return new WP_Error( 'wp3d_invalid_variation', __( 'The selected product options are invalid.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
			}
			$clean[ sanitize_key( $key ) ] = sanitize_text_field( $value );
		}
		return $clean;
	}

	private function service_label( $service_key ) {
		$services = wp3d_services();
		return isset( $services[ $service_key ]['label'] ) ? $services[ $service_key ]['label'] : '';
	}

	private function sanitize_quote_summary( $summary ) {
		if ( ! is_array( $summary ) ) {
			return array();
		}
		$clean = array();
		foreach ( array_slice( $summary, 0, 100 ) as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry[0], $entry[1] ) || ! is_scalar( $entry[0] ) || ! is_scalar( $entry[1] ) ) {
				continue;
			}
			$clean[] = array(
				sanitize_text_field( (string) $entry[0] ),
				sanitize_text_field( (string) $entry[1] ),
			);
		}
		return $clean;
	}

	private function summary_html( $summary ) {
		if ( ! is_array( $summary ) || ! $summary ) {
			return '';
		}
		$html = '<ul class="wp3d-customization-details">';
		foreach ( $summary as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry[0], $entry[1] ) ) {
				continue;
			}
			$html .= sprintf(
				'<li><strong>%1$s:</strong> %2$s</li>',
				esc_html( $entry[0] ),
				esc_html( $entry[1] )
			);
		}
		return $html . '</ul>';
	}

	private function selection_summary( $customization ) {
		$lines = array();
		foreach ( $customization['summary'] ?? array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry[0], $entry[1] ) ) {
				$lines[] = sanitize_text_field( $entry[0] ) . ': ' . sanitize_text_field( $entry[1] );
			}
		}
		if ( ! $lines ) {
			$selection = $customization['selection'] ?? array();
			$visible   = is_array( $selection ) && isset( $selection['orderSummary'] ) && is_array( $selection['orderSummary'] )
				? $selection['orderSummary']
				: $selection;
			$json = wp_json_encode( $visible, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$json = is_string( $json ) ? wp_strip_all_tags( $json ) : '';
			return function_exists( 'mb_substr' ) ? mb_substr( $json, 0, 1500 ) : substr( $json, 0, 1500 );
		}
		return implode( "\n", $lines );
	}

	private function order_has_customization( $order ) {
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( $item->get_meta( '_threeview_preview_id', true ) || $item->get_meta( 'threeview_preview_id', true ) ) {
				return true;
			}
		}
		return false;
	}

	private function schedule_order_sync( $order_id ) {
		if ( ! wp_next_scheduled( 'wp3d_sync_customized_order', array( (int) $order_id ) ) ) {
			wp_schedule_single_event( time() + 30, 'wp3d_sync_customized_order', array( (int) $order_id ) );
			if ( function_exists( 'spawn_cron' ) ) {
				spawn_cron();
			}
		}
	}

	private function queue_order_sync_if_customized( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $this->order_has_customization( $order ) ) {
			return;
		}
		$this->sync_order_to_threeview( $order_id );
	}

	private function api_url( $endpoint ) {
		$config_url = wp3d_get_setting( 'config_api_url' );
		$parts      = wp_parse_url( $config_url );
		if ( empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || empty( $parts['host'] ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
			return '';
		}
		$path = isset( $parts['path'] ) ? $parts['path'] : '';
		if ( ! preg_match( '~/api/public/embed/config/store/?$~', $path ) ) {
			return '';
		}
		$path = preg_replace( '~/api/public/embed/config/store/?$~', $endpoint, $path );
		return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' ) . $path;
	}
}
