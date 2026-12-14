<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API surface consumed exclusively by the React admin app
 * (admin/src). Namespace: wp3d/v1
 *
 * Routes:
 *   GET    /settings                 -> current settings + schema
 *   POST   /settings                 -> save settings (partial payload ok)
 *   GET    /dashboard                -> stats for the Dashboard page
 *   GET    /dashboard/refresh        -> refresh product services, then return dashboard stats
 *   GET    /pages                    -> list of WP pages (for the page selector)
 *   POST   /pages                    -> create a new draft page to use as the experience page
 *   GET    /products                 -> paginated product list w/ 3D status
 *   POST   /products/(?P<id>\d+)/toggle -> flip a single product's 3D flag
 */
class WP3D_Rest_Controller {

	private $namespace = WP3D_REST_NAMESPACE;

	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/dashboard',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_dashboard' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/dashboard/refresh',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'refresh_dashboard' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/pages',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_pages' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_page' ),
					'permission_callback' => array( $this, 'permissions_check' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_products' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'search'   => array( 'type' => 'string', 'default' => '' ),
					'page'     => array( 'type' => 'integer', 'default' => 1 ),
					'per_page' => array( 'type' => 'integer', 'default' => 10 ),
					'filter'   => array( 'type' => 'string', 'default' => 'all' ), // all | enabled | disabled
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/products/(?P<id>\d+)/toggle',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'toggle_product' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);
	}

	public function permissions_check() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/** ---------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------- */

	public function get_settings() {
		return rest_ensure_response(
			array(
				'values' => wp3d_get_setting(),
				'schema' => WP3D_Settings::schema(),
				'hooks'  => WP3D_Settings::available_hooks(),
			)
		);
	}

	public function update_settings( WP_REST_Request $request ) {
		$payload = $request->get_json_params();

		if ( empty( $payload ) || ! is_array( $payload ) ) {
			return new WP_Error( 'wp3d_invalid_payload', __( 'No settings payload received.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
		}

		$settings_handler = new WP3D_Settings();
		$clean             = $settings_handler->sanitize( $payload );

		update_option( WP3D_OPTION_KEY, $clean );

		return rest_ensure_response(
			array(
				'saved'  => true,
				'values' => $clean,
			)
		);
	}

	/** ---------------------------------------------------------------
	 * Dashboard
	 * ------------------------------------------------------------- */

	public function refresh_dashboard( WP_REST_Request $request ) {
		$product_ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
			)
		);

		wp3d_refresh_product_services( $product_ids );

		return $this->get_dashboard( $request );
	}

	public function get_dashboard( WP_REST_Request $request ) {
		$total_products = wp_count_posts( 'product' )->publish;

		$enabled_query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'meta_key'       => WP3D_PRODUCT_META_SERVICE,
				'meta_value'     => array_keys( wp3d_services() ),
				'meta_compare'   => 'IN',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => false,
			)
		);

		$enabled_count = $enabled_query->found_posts;
		$page_id       = (int) wp3d_get_setting( 'experience_page_id', 0 );

		$experience_page = null;
		if ( $page_id && get_post( $page_id ) ) {
			$experience_page = array(
				'id'        => $page_id,
				'title'     => get_the_title( $page_id ),
				'status'    => get_post_status( $page_id ),
				'edit_url'  => get_edit_post_link( $page_id, 'raw' ),
				'view_url'  => get_permalink( $page_id ),
			);
		}

		$recent = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'meta_key'       => WP3D_PRODUCT_META_SERVICE,
				'meta_value'     => array_keys( wp3d_services() ),
				'meta_compare'   => 'IN',
				'posts_per_page' => 5,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$recent_products = array_map(
			function ( $p ) {
				return array(
					'id'       => $p->ID,
					'title'    => get_the_title( $p ),
					'edit_url' => get_edit_post_link( $p->ID, 'raw' ),
					'product_url' => get_permalink( $p->ID ),
					'service_url' => wp3d_get_experience_url( $p->ID ),
					'thumb'    => get_the_post_thumbnail_url( $p->ID, 'thumbnail' ),
				);
			},
			$recent
		);

		return rest_ensure_response(
			array(
				'total_products'    => (int) $total_products,
				'enabled_products'  => (int) $enabled_count,
				'coverage_percent'  => $total_products ? round( ( $enabled_count / $total_products ) * 100 ) : 0,
				'experience_page'   => $experience_page,
				'hook_location'     => wp3d_get_setting( 'hook_location' ),
				'config_api_url' => wp3d_get_setting( 'config_api_url' ),
				'recent_products'   => $recent_products,
				'plugin_version'    => WP3D_VERSION,
				'connection'        => WP3D_Connection_Status::get_status( (bool) $request->get_param( 'refresh_connection' ) ),
			)
		);
	}

	/** ---------------------------------------------------------------
	 * Pages (for the "select or create 3D experience page" control)
	 * ------------------------------------------------------------- */

	public function get_pages() {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$data = array_map(
			function ( $p ) {
				return array(
					'id'     => $p->ID,
					'title'  => get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', WP3D_TEXT_DOMAIN ),
					'status' => get_post_status( $p ),
				);
			},
			$pages
		);

		return rest_ensure_response( $data );
	}

	public function create_page( WP_REST_Request $request ) {
		$title = sanitize_text_field( $request->get_param( 'title' ) );

		if ( empty( $title ) ) {
			$title = __( '3D Experience', WP3D_TEXT_DOMAIN );
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_content' => "<!-- wp:shortcode -->[wp3d_experience]<!-- /wp:shortcode -->",
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}

		return rest_ensure_response(
			array(
				'id'     => $page_id,
				'title'  => get_the_title( $page_id ),
				'status' => get_post_status( $page_id ),
			)
		);
	}

	/** ---------------------------------------------------------------
	 * Products (list + toggle 3D availability)
	 * ------------------------------------------------------------- */

	public function get_products( WP_REST_Request $request ) {
		$search   = $request->get_param( 'search' );
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 50, max( 1, (int) $request->get_param( 'per_page' ) ) );

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $search,
			'paged'          => $page,
			'posts_per_page' => $per_page,
		);

		$query = new WP_Query( $args );
		wp3d_prefetch_product_services( wp_list_pluck( $query->posts, 'ID' ), false );

		$items = array_map(
			function ( $p ) {
				$service = wp3d_product_service( $p->ID, false );
				$services = wp3d_services();
				return array(
					'id'      => $p->ID,
					'title'   => get_the_title( $p ),
					'thumb'   => get_the_post_thumbnail_url( $p->ID, 'thumbnail' ),
					'sku'     => get_post_meta( $p->ID, '_sku', true ),
					'enabled' => '' !== $service && wp3d_product_has_3d( $p->ID, false ),
					'toggle_available' => '' !== $service,
					'service_key' => $service,
					'service_label' => $service ? $services[ $service ]['label'] : '',
					'asset'   => get_post_meta( $p->ID, WP3D_PRODUCT_META_ASSET, true ),
					'edit_url'=> get_edit_post_link( $p->ID, 'raw' ),
					'product_url' => get_permalink( $p->ID ),
					'service_url' => $service ? wp3d_get_experience_url( $p->ID ) : false,
				);
			},
			$query->posts
		);

		return rest_ensure_response(
			array(
				'items'       => $items,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
				'page'        => $page,
			)
		);
	}

	public function toggle_product( WP_REST_Request $request ) {
		$product_id = (int) $request->get_param( 'id' );
		$enabled    = $request->get_param( 'enabled' );

		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			return new WP_Error( 'wp3d_invalid_product', __( 'Product not found.', WP3D_TEXT_DOMAIN ), array( 'status' => 404 ) );
		}

		if ( ! is_bool( $enabled ) ) {
			return new WP_Error( 'wp3d_invalid_toggle', __( 'A boolean availability value is required.', WP3D_TEXT_DOMAIN ), array( 'status' => 400 ) );
		}

		if ( $enabled && ! wp3d_product_service( $product_id, false ) ) {
			return new WP_Error( 'wp3d_service_unavailable', __( 'Link a supported 3D service in Threeview before enabling this product.', WP3D_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}

		$meta_value = $enabled ? '1' : '0';
		update_post_meta( $product_id, WP3D_PRODUCT_META_ENABLED, $meta_value );

		if ( (string) get_post_meta( $product_id, WP3D_PRODUCT_META_ENABLED, true ) !== $meta_value ) {
			return new WP_Error( 'wp3d_toggle_failed', __( 'Could not update product availability.', WP3D_TEXT_DOMAIN ), array( 'status' => 500 ) );
		}

		return rest_ensure_response(
			array(
				'id'      => $product_id,
				'enabled' => '' !== wp3d_product_service( $product_id, false ) && wp3d_product_has_3d( $product_id, false ),
			)
		);
	}
}
