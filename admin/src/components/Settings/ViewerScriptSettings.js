import { __ } from '@wordpress/i18n';

export default function ViewerScriptSettings( { values, onChange } ) {
	return (
		<div className="wp3d-viewer-settings">
			<label className="wp3d-field">
				<span className="wp3d-field__label">{ __( 'Public product configuration URL', 'wp-3d-product-viewer' ) }</span>
				<input
					type="url"
					className="wp3d-input wp3d-input--code"
					value={ values.config_api_url || '' }
					onChange={ ( event ) => onChange( { config_api_url: event.target.value } ) }
				/>
				<span className="wp3d-hint">
					{ __( 'The product ID and store URL are sent to Threeview. The service selected there determines which local renderer build loads.', 'wp-3d-product-viewer' ) }
				</span>
			</label>
		</div>
	);
}
