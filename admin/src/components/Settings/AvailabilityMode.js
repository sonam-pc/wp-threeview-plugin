import { __ } from '@wordpress/i18n';

export default function AvailabilityMode() {
	return (
		<p>
			{ __( 'Link a WooCommerce product and select its service in Threeview. The plugin reads that selection and shows the matching button automatically.', 'wp-3d-product-viewer' ) }
		</p>
	);
}
