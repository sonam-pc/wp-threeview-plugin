/**
 * Modular "section" building block used across Dashboard and Settings —
 * every stat block, form group, and list panel is one of these, which is
 * what gives the app its componentized, ReactJS-native feel instead of
 * a monolithic WP settings form.
 */
export default function Card( { title, description, actions, children, className = '' } ) {
	return (
		<section className={ `wp3d-card ${ className }` }>
			{ ( title || actions ) && (
				<header className="wp3d-card__header">
					<div>
						{ title && <h2 className="wp3d-card__title">{ title }</h2> }
						{ description && <p className="wp3d-card__description">{ description }</p> }
					</div>
					{ actions && <div className="wp3d-card__actions">{ actions }</div> }
				</header>
			) }
			<div className="wp3d-card__body">{ children }</div>
		</section>
	);
}
