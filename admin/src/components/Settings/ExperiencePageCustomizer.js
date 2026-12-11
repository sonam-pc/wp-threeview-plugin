import { __ } from '@wordpress/i18n';
import Card from '../common/Card';

const PRESETS = {
	theme: {
		experience_appearance: 'theme',
		experience_width: 1440,
		experience_height: 600,
		experience_spacing: 28,
		experience_radius: 16,
		experience_panel_position: 'right',
		experience_background: '',
		experience_text: '',
		experience_accent: '',
		experience_accent_text: '',
		experience_font: 'theme',
	},
	full: {
		experience_appearance: 'theme',
		experience_width: 0,
		experience_height: 720,
		experience_spacing: 16,
		experience_radius: 16,
		experience_panel_position: 'right',
		experience_background: '',
		experience_text: '',
		experience_accent: '',
		experience_accent_text: '',
		experience_font: 'theme',
	},
	compact: {
		experience_appearance: 'theme',
		experience_width: 1100,
		experience_height: 500,
		experience_spacing: 20,
		experience_radius: 8,
		experience_panel_position: 'right',
		experience_background: '',
		experience_text: '',
		experience_accent: '',
		experience_accent_text: '',
		experience_font: 'theme',
	},
};

const PRESET_LABELS = {
	theme: __( 'Theme default', 'wp-3d-product-viewer' ),
	full: __( 'Full width', 'wp-3d-product-viewer' ),
	compact: __( 'Compact', 'wp-3d-product-viewer' ),
};

const COLOR_FIELDS = [
	[
		'experience_background',
		__( 'Panel background', 'wp-3d-product-viewer' ),
		'#ffffff',
	],
	[
		'experience_text',
		__( 'Text color', 'wp-3d-product-viewer' ),
		'#202223',
	],
	[
		'experience_accent',
		__( 'Button background', 'wp-3d-product-viewer' ),
		'#202223',
	],
	[
		'experience_accent_text',
		__( 'Button text', 'wp-3d-product-viewer' ),
		'#ffffff',
	],
];

const LAYOUT_FIELDS = [
	[
		'experience_width',
		__( 'Maximum page width', 'wp-3d-product-viewer' ),
		640,
		2400,
	],
	[
		'experience_height',
		__( 'Viewer height', 'wp-3d-product-viewer' ),
		360,
		1000,
	],
	[
		'experience_spacing',
		__( 'Page spacing', 'wp-3d-product-viewer' ),
		0,
		80,
	],
	[
		'experience_radius',
		__( 'Corner radius', 'wp-3d-product-viewer' ),
		0,
		48,
	],
];

function RangeField( { setting, label, min, max, value, onChange } ) {
	const controlId = `wp3d-${ setting }`;

	return (
		<div className="wp3d-field">
			<label className="wp3d-field__label" htmlFor={ controlId }>
				{ label } <output>{ value } px</output>
			</label>
			<input
				id={ controlId }
				className="wp3d-range"
				type="range"
				min={ min }
				max={ max }
				value={ value }
				onChange={ ( event ) =>
					onChange( { [ setting ]: Number( event.target.value ) } )
				}
			/>
			<span className="wp3d-hint">
				{ min }–{ max } px
			</span>
		</div>
	);
}

function ColorField( { setting, label, initial, value, onChange } ) {
	const modeId = `wp3d-${ setting }-mode`;

	return (
		<div className="wp3d-field">
			<label className="wp3d-field__label" htmlFor={ modeId }>
				{ label }
			</label>
			<div className="wp3d-color-field">
				<select
					id={ modeId }
					className="wp3d-select"
					value={ value ? 'custom' : 'automatic' }
					onChange={ ( event ) =>
						onChange( {
							[ setting ]:
								event.target.value === 'custom' ? initial : '',
						} )
					}
				>
					<option value="automatic">
						{ __( 'Automatic', 'wp-3d-product-viewer' ) }
					</option>
					<option value="custom">
						{ __( 'Custom color', 'wp-3d-product-viewer' ) }
					</option>
				</select>
				{ value && (
					<input
						type="color"
						value={ value }
						aria-label={ label }
						onChange={ ( event ) =>
							onChange( { [ setting ]: event.target.value } )
						}
					/>
				) }
			</div>
		</div>
	);
}

export default function ExperiencePageCustomizer( { values, onChange } ) {
	const update = ( patch ) => onChange( patch );

	return (
		<div className="wp3d-experience-customizer">
			<Card
				title={ __( 'Starting layout', 'wp-3d-product-viewer' ) }
				description={ __(
					'Choose a preset, then adjust the appearance and layout below. Changes apply to all supported 3D services.',
					'wp-3d-product-viewer'
				) }
			>
				<div className="wp3d-segmented">
					{ Object.entries( PRESETS ).map( ( [ key, preset ] ) => (
						<button
							key={ key }
							type="button"
							className={ `wp3d-segmented__item ${
								Object.keys( preset ).every(
									( setting ) =>
										preset[ setting ] === values[ setting ]
								)
									? 'is-active'
									: ''
							}` }
							onClick={ () => update( preset ) }
						>
							{ PRESET_LABELS[ key ] }
						</button>
					) ) }
				</div>
			</Card>

			<div className="wp3d-field-grid">
				<Card title={ __( 'Appearance', 'wp-3d-product-viewer' ) }>
					<div className="wp3d-field-grid">
						<div className="wp3d-field">
							<label
								className="wp3d-field__label"
								htmlFor="wp3d-experience-appearance"
							>
								{ __(
									'Base appearance',
									'wp-3d-product-viewer'
								) }
							</label>
							<select
								id="wp3d-experience-appearance"
								className="wp3d-select"
								value={ values.experience_appearance }
								onChange={ ( event ) =>
									update( {
										experience_appearance:
											event.target.value,
									} )
								}
							>
								<option value="theme">
									{ __(
										'Service default',
										'wp-3d-product-viewer'
									) }
								</option>
								<option value="light">
									{ __( 'Light', 'wp-3d-product-viewer' ) }
								</option>
								<option value="dark">
									{ __( 'Dark', 'wp-3d-product-viewer' ) }
								</option>
							</select>
						</div>
						<div className="wp3d-field">
							<label
								className="wp3d-field__label"
								htmlFor="wp3d-experience-font"
							>
								{ __( 'Font', 'wp-3d-product-viewer' ) }
							</label>
							<select
								id="wp3d-experience-font"
								className="wp3d-select"
								value={ values.experience_font }
								onChange={ ( event ) =>
									update( {
										experience_font: event.target.value,
									} )
								}
							>
								<option value="theme">
									{ __(
										'Service default font',
										'wp-3d-product-viewer'
									) }
								</option>
								<option value="system">
									{ __(
										'System font',
										'wp-3d-product-viewer'
									) }
								</option>
							</select>
						</div>
						{ COLOR_FIELDS.map( ( [ setting, label, initial ] ) => (
							<ColorField
								key={ setting }
								setting={ setting }
								label={ label }
								initial={ initial }
								value={ values[ setting ] }
								onChange={ update }
							/>
						) ) }
					</div>
				</Card>

				<Card title={ __( 'Layout', 'wp-3d-product-viewer' ) }>
					<div className="wp3d-field-grid">
						<div className="wp3d-field">
							<label
								className="wp3d-field__label"
								htmlFor="wp3d-experience-width-mode"
							>
								{ __( 'Page width', 'wp-3d-product-viewer' ) }
							</label>
							<select
								id="wp3d-experience-width-mode"
								className="wp3d-select"
								value={
									values.experience_width === 0
										? 'full'
										: 'limited'
								}
								onChange={ ( event ) =>
									update( {
										experience_width:
											event.target.value === 'full'
												? 0
												: 1440,
									} )
								}
							>
								<option value="full">
									{ __(
										'Full width',
										'wp-3d-product-viewer'
									) }
								</option>
								<option value="limited">
									{ __(
										'Custom maximum width',
										'wp-3d-product-viewer'
									) }
								</option>
							</select>
						</div>
						{ LAYOUT_FIELDS.filter(
							( [ setting ] ) =>
								setting !== 'experience_width' ||
								values.experience_width !== 0
						).map( ( [ setting, label, min, max ] ) => (
							<RangeField
								key={ setting }
								setting={ setting }
								label={ label }
								min={ min }
								max={ max }
								value={ values[ setting ] }
								onChange={ update }
							/>
						) ) }
						<div className="wp3d-field">
							<label
								className="wp3d-field__label"
								htmlFor="wp3d-experience-panel-position"
							>
								{ __(
									'Options panel position',
									'wp-3d-product-viewer'
								) }
							</label>
							<select
								id="wp3d-experience-panel-position"
								className="wp3d-select"
								value={ values.experience_panel_position }
								onChange={ ( event ) =>
									update( {
										experience_panel_position:
											event.target.value,
									} )
								}
							>
								<option value="right">
									{ __( 'Right', 'wp-3d-product-viewer' ) }
								</option>
								<option value="left">
									{ __( 'Left', 'wp-3d-product-viewer' ) }
								</option>
							</select>
						</div>
					</div>
				</Card>
			</div>
		</div>
	);
}
