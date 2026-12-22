<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the "3D Experience" panel to the WooCommerce product data metabox
 * (Product data > 3D Experience tab) to show the service selected in Threeview.
 */
class WP3D_Product_Meta {

	public function add_product_data_tab( $tabs ) {
		$tabs['wp3d'] = array(
			'label'    => __( '3D Experience', WP3D_TEXT_DOMAIN ),
			'target'   => 'wp3d_product_data',
			'class'    => array(),
			'priority' => 21,
		);

		return $tabs;
	}

	public function render_product_data_panel() {
		global $post;

		$asset   = get_post_meta( $post->ID, WP3D_PRODUCT_META_ASSET, true );
		$service = wp3d_product_service( $post->ID );

		wp_nonce_field( 'wp3d_save_product_meta', 'wp3d_product_meta_nonce' );
		?>
		<div id="wp3d_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<?php
				woocommerce_wp_select(
					array(
						'id' => WP3D_PRODUCT_META_SERVICE,
					'label' => __( 'Threeview service', WP3D_TEXT_DOMAIN ),
					'options' => array_merge(
						array( '' => __( 'Not available from Threeview', WP3D_TEXT_DOMAIN ) ),
						array_map( function ( $item ) { return $item['label']; }, wp3d_services() )
					),
						'value' => $service,
					'description' => __( 'Selected in Threeview and synced automatically for this product.', WP3D_TEXT_DOMAIN ),
					'desc_tip' => true,
					'custom_attributes' => array( 'disabled' => 'disabled' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => '_wp3d_model_asset',
						'label'       => __( '3D asset reference', WP3D_TEXT_DOMAIN ),
						'description' => __( 'Optional. A model URL, file ID, or external reference your 3D experience page will use to know what to load for this product.', WP3D_TEXT_DOMAIN ),
						'value'       => $asset,
						'desc_tip'    => true,
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	public function save_product_meta( $post_id ) {
		if ( ! isset( $_POST['wp3d_product_meta_nonce'] ) ||
			! wp_verify_nonce( sanitize_key( $_POST['wp3d_product_meta_nonce'] ), 'wp3d_save_product_meta' ) ) {
			return;
		}

		if ( isset( $_POST['_wp3d_model_asset'] ) ) {
			update_post_meta(
				$post_id,
				WP3D_PRODUCT_META_ASSET,
				sanitize_text_field( wp_unslash( $_POST['_wp3d_model_asset'] ) )
			);
		}
	}

	/**
	 * Small badge in the products list table so admins can scan which
	 * products have 3D enabled without opening each one.
	 */
	public function add_admin_column( $columns ) {
		$columns['wp3d_3d'] = __( '3D', WP3D_TEXT_DOMAIN );
		return $columns;
	}

	public function render_admin_column( $column, $post_id ) {
		if ( 'wp3d_3d' !== $column ) {
			return;
		}

		if ( wp3d_product_has_3d( $post_id ) ) {
			echo '<span style="color:#00A389;font-weight:600;">&#10003; ' . esc_html__( 'Enabled', WP3D_TEXT_DOMAIN ) . '</span>';
		} else {
			echo '<span style="color:#9aa0a6;">&#8212;</span>';
		}
	}
}
