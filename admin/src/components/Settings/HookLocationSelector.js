import { __ } from '@wordpress/i18n';

/**
 * Radio-card list of WooCommerce single-product hooks (fetched from
 * WP3D_Settings::available_hooks() via the /settings endpoint), plus a
 * priority number for fine control among other things hooked at the
 * same location.
 */
export default function HookLocationSelector( { hooks, value, priority, onChange, onPriorityChange } ) {
	return (
		<div className="wp3d-hook-selector">
			<div className="wp3d-hook-list">
				{ Object.entries( hooks || {} ).map( ( [ hookKey, label ] ) => (
					<label key={ hookKey } className={ `wp3d-hook-option ${ value === hookKey ? 'is-active' : '' }` }>
						<input
							type="radio"
							name="wp3d_hook_location"
							value={ hookKey }
							checked={ value === hookKey }
							onChange={ () => onChange( hookKey ) }
						/>
						<span>
							<span className="wp3d-hook-option__label">{ label }</span>
							<code className="wp3d-hook-option__code">{ hookKey }</code>
						</span>
					</label>
				) ) }
			</div>

			<label className="wp3d-field wp3d-field--inline">
				<span className="wp3d-field__label">{ __( 'Priority', 'wp-3d-product-viewer' ) }</span>
				<input
					type="number"
					className="wp3d-input wp3d-input--narrow"
					value={ priority }
					min="1"
					max="999"
					onChange={ ( e ) => onPriorityChange( Number( e.target.value ) ) }
				/>
				<span className="wp3d-hint">
					{ __( 'Lower runs earlier. Default WooCommerce hooks in this area typically use 5–30.', 'wp-3d-product-viewer' ) }
				</span>
			</label>
		</div>
	);
}
