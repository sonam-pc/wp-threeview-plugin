<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the button-customizer settings into actual markup + CSS.
 * Kept separate from WP3D_Frontend so it's easy to reuse from the
 * [wp3d_button] shortcode, widgets, or theme template calls.
 */
class WP3D_Button_Renderer {

	private static $icons = array(
		'cube'   => '<path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"/><path d="M3 7l9 5 9-5"/><path d="M12 12v10"/>',
		'rotate' => '<path d="M21 12a9 9 0 1 1-3.5-7.1"/><path d="M21 3v6h-6"/>',
		'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/>',
		'none'   => '',
	);

	/**
	 * @param int   $product_id
	 * @param array $overrides  Optional per-call overrides of the global settings.
	 * @return string HTML markup, empty string if no experience page configured.
	 */
	public static function render( $product_id, $overrides = array() ) {
		$settings = wp_parse_args( $overrides, wp3d_get_setting() );
		$url      = wp3d_get_experience_url( $product_id );

		if ( ! $url ) {
			return '';
		}
		$service = wp3d_product_service( $product_id );
		$services = wp3d_services();
		if ( ! $service || ! wp3d_product_has_3d( $product_id ) ) {
			return '';
		}
		$service_labels = array_column( $services, 'label' );
		$label = in_array( $settings['button_label'], $service_labels, true )
			? $services[ $service ]['label'] : $settings['button_label'];

		$classes = array(
			'wp3d-trigger-btn',
			'wp3d-shape-' . sanitize_html_class( $settings['button_shape'] ),
			'wp3d-size-' . sanitize_html_class( $settings['button_size'] ),
		);

		if ( ! empty( $settings['button_full_width'] ) ) {
			$classes[] = 'wp3d-full-width';
		}

		$target = 'new_tab' === $settings['open_in'] ? ' target="_blank" rel="noopener noreferrer"' : '';
		$modal_attr = 'modal' === $settings['open_in'] ? ' data-wp3d-modal="1"' : '';

		$style_vars = sprintf(
			'--wp3d-btn-bg:%1$s;--wp3d-btn-text:%2$s;--wp3d-btn-hover:%3$s;--wp3d-btn-border-width:%4$dpx;--wp3d-btn-border-color:%5$s;',
			esc_attr( $settings['button_bg_color'] ),
			esc_attr( $settings['button_text_color'] ),
			esc_attr( $settings['button_hover_color'] ),
			(int) $settings['button_border_width'],
			esc_attr( $settings['button_border_color'] )
		);

		$icon_svg = '';
		if ( 'none' !== $settings['button_icon'] && isset( self::$icons[ $settings['button_icon'] ] ) ) {
			$icon_svg = '<svg class="wp3d-btn-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . self::$icons[ $settings['button_icon'] ] . '</svg>';
		}

		return sprintf(
			'<a href="%1$s" class="%2$s" style="%3$s" data-wp3d-product-id="%4$d"%5$s%6$s>%7$s<span class="wp3d-btn-label">%8$s</span></a>',
			esc_url( $url ),
			esc_attr( implode( ' ', $classes ) ),
			$style_vars,
			(int) $product_id,
			$target,
			$modal_attr,
			$icon_svg,
			esc_html( $label )
		);
	}
}
