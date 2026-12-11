export default function Toggle( { label, description, checked, onChange, disabled = false } ) {
	return (
		<label className={ `wp3d-toggle ${ disabled ? 'is-disabled' : '' }` }>
			<span className="wp3d-toggle__text">
				<span className="wp3d-toggle__label">{ label }</span>
				{ description && <span className="wp3d-toggle__description">{ description }</span> }
			</span>
			<span className="wp3d-toggle__switch">
				<input
					type="checkbox"
					checked={ !! checked }
					disabled={ disabled }
					onChange={ ( e ) => onChange( e.target.checked ) }
				/>
				<span className="wp3d-toggle__track">
					<span className="wp3d-toggle__thumb" />
				</span>
			</span>
		</label>
	);
}
