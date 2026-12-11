export default function Notice( { type = 'info', children, onDismiss } ) {
	if ( ! children ) return null;

	return (
		<div className={ `wp3d-notice wp3d-notice--${ type }` } role="status">
			<span>{ children }</span>
			{ onDismiss && (
				<button
					type="button"
					className="wp3d-notice__dismiss"
					onClick={ onDismiss }
					aria-label="Dismiss"
				>
					&times;
				</button>
			) }
		</div>
	);
}
