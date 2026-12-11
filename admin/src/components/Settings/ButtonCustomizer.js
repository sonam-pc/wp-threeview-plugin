import { __ } from '@wordpress/i18n';

const ICONS = {
	cube: 'M12 2 3 7v10l9 5 9-5V7l-9-5Z|M3 7l9 5 9-5|M12 12v10',
	rotate: 'M21 12a9 9 0 1 1-3.5-7.1|M21 3v6h-6',
	eye: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z',
	none: '',
};

function IconPreview( { name } ) {
	if ( name === 'none' || ! ICONS[ name ] ) return null;
	return (
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
			{ ICONS[ name ].split( '|' ).map( ( d, i ) => <path key={ i } d={ d } /> ) }
		</svg>
	);
}

function Field( { label, children } ) {
	return (
		<label className="wp3d-field">
			<span className="wp3d-field__label">{ label }</span>
			{ children }
		</label>
	);
}

function ColorField( { label, value, onChange } ) {
	return (
		<Field label={ label }>
			<div className="wp3d-color-field">
				<input
					type="color"
					value={ value }
					onChange={ ( e ) => onChange( e.target.value ) }
					aria-label={ label }
				/>
				<input
					type="text"
					className="wp3d-input wp3d-input--code"
					value={ value }
					onChange={ ( e ) => onChange( e.target.value ) }
				/>
			</div>
		</Field>
	);
}

export default function ButtonCustomizer( { values, onChange } ) {
	const set = ( key ) => ( val ) => onChange( { ...values, [ key ]: val } );

	const previewStyle = {
		'--wp3d-btn-bg': values.button_bg_color,
		'--wp3d-btn-text': values.button_text_color,
		'--wp3d-btn-hover': values.button_hover_color,
		'--wp3d-btn-border-width': `${ values.button_border_width }px`,
		'--wp3d-btn-border-color': values.button_border_color,
	};

	return (
		<div className="wp3d-customizer">
			<div className="wp3d-customizer__controls">
				<div className="wp3d-field-grid">
					<Field label={ __( 'Button label', 'wp-3d-product-viewer' ) }>
						<input
							type="text"
							className="wp3d-input"
							value={ values.button_label }
							onChange={ ( e ) => set( 'button_label' )( e.target.value ) }
							maxLength={ 40 }
						/>
					</Field>

					<Field label={ __( 'Icon', 'wp-3d-product-viewer' ) }>
						<select className="wp3d-select" value={ values.button_icon } onChange={ ( e ) => set( 'button_icon' )( e.target.value ) }>
							<option value="cube">{ __( 'Cube', 'wp-3d-product-viewer' ) }</option>
							<option value="rotate">{ __( 'Rotate', 'wp-3d-product-viewer' ) }</option>
							<option value="eye">{ __( 'Eye', 'wp-3d-product-viewer' ) }</option>
							<option value="none">{ __( 'None', 'wp-3d-product-viewer' ) }</option>
						</select>
					</Field>

					<Field label={ __( 'Shape', 'wp-3d-product-viewer' ) }>
						<div className="wp3d-segmented">
							{ [ 'rounded', 'pill', 'square' ].map( ( shape ) => (
								<button
									key={ shape }
									type="button"
									className={ `wp3d-segmented__item ${ values.button_shape === shape ? 'is-active' : '' }` }
									onClick={ () => set( 'button_shape' )( shape ) }
								>
									{ shape }
								</button>
							) ) }
						</div>
					</Field>

					<Field label={ __( 'Size', 'wp-3d-product-viewer' ) }>
						<div className="wp3d-segmented">
							{ [ 'small', 'medium', 'large' ].map( ( size ) => (
								<button
									key={ size }
									type="button"
									className={ `wp3d-segmented__item ${ values.button_size === size ? 'is-active' : '' }` }
									onClick={ () => set( 'button_size' )( size ) }
								>
									{ size }
								</button>
							) ) }
						</div>
					</Field>

					<ColorField label={ __( 'Background color', 'wp-3d-product-viewer' ) } value={ values.button_bg_color } onChange={ set( 'button_bg_color' ) } />
					<ColorField label={ __( 'Text color', 'wp-3d-product-viewer' ) } value={ values.button_text_color } onChange={ set( 'button_text_color' ) } />
					<ColorField label={ __( 'Hover color', 'wp-3d-product-viewer' ) } value={ values.button_hover_color } onChange={ set( 'button_hover_color' ) } />
					<ColorField label={ __( 'Border color', 'wp-3d-product-viewer' ) } value={ values.button_border_color } onChange={ set( 'button_border_color' ) } />

					<Field label={ __( 'Border width (px)', 'wp-3d-product-viewer' ) }>
						<input
							type="number"
							min="0"
							max="10"
							className="wp3d-input"
							value={ values.button_border_width }
							onChange={ ( e ) => set( 'button_border_width' )( Number( e.target.value ) ) }
						/>
					</Field>

					<Field label={ __( 'Full width', 'wp-3d-product-viewer' ) }>
						<label className="wp3d-checkbox-inline">
							<input
								type="checkbox"
								checked={ !! values.button_full_width }
								onChange={ ( e ) => set( 'button_full_width' )( e.target.checked ) }
							/>
							{ __( 'Stretch button to container width', 'wp-3d-product-viewer' ) }
						</label>
					</Field>

					<Field label={ __( 'Open experience in', 'wp-3d-product-viewer' ) }>
						<select className="wp3d-select" value={ values.open_in } onChange={ ( e ) => set( 'open_in' )( e.target.value ) }>
							<option value="same_tab">{ __( 'Same tab', 'wp-3d-product-viewer' ) }</option>
							<option value="new_tab">{ __( 'New tab', 'wp-3d-product-viewer' ) }</option>
							<option value="modal">{ __( 'Modal overlay', 'wp-3d-product-viewer' ) }</option>
						</select>
					</Field>
				</div>
			</div>

			<div className="wp3d-customizer__preview">
				<span className="wp3d-customizer__preview-label">{ __( 'Live preview', 'wp-3d-product-viewer' ) }</span>
				<div className="wp3d-preview-stage">
					<a
						href="#preview"
						onClick={ ( e ) => e.preventDefault() }
						className={ [
							'wp3d-trigger-btn',
							`wp3d-shape-${ values.button_shape }`,
							`wp3d-size-${ values.button_size }`,
							values.button_full_width ? 'wp3d-full-width' : '',
						].join( ' ' ).trim() }
						style={ previewStyle }
					>
						<IconPreview name={ values.button_icon } />
						<span className="wp3d-btn-label">{ values.button_label || __( 'View in 3D', 'wp-3d-product-viewer' ) }</span>
					</a>
				</div>
			<p className="wp3d-hint">{ __( 'Service names such as Customize in 3D and View in 3D follow the service selected in Threeview. Custom button text overrides them for all services.', 'wp-3d-product-viewer' ) }</p>
			</div>
		</div>
	);
}
