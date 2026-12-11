export default function Tabs( { items, active, onChange } ) {
	return (
		<div className="wp3d-subtabs" role="tablist">
			{ items.map( ( item ) => (
				<button
					key={ item.id }
					role="tab"
					type="button"
					aria-selected={ active === item.id }
					className={ `wp3d-subtabs__item ${ active === item.id ? 'is-active' : '' }` }
					onClick={ () => onChange( item.id ) }
				>
					{ item.icon && <span className="wp3d-subtabs__icon">{ item.icon }</span> }
					{ item.label }
				</button>
			) ) }
		</div>
	);
}
