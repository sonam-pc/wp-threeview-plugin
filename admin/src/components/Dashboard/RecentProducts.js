import { __ } from '@wordpress/i18n';

export default function RecentProducts( { items } ) {
	if ( ! items || items.length === 0 ) {
		return (
			<p className="wp3d-empty">
				{ __(
					'No linked products have been checked yet. Open a product page to check its Threeview service.',
					'wp-3d-product-viewer'
				) }
			</p>
		);
	}

	return (
		<ul className="wp3d-recent-list">
			{ items.map( ( item ) => (
				<li key={ item.id } className="wp3d-recent-list__item">
					<span
						className="wp3d-recent-list__thumb"
						style={
							item.thumb
								? { backgroundImage: `url(${ item.thumb })` }
								: {}
						}
					/>
					<span className="wp3d-recent-list__title">
						{ item.title }
					</span>
					<span className="wp3d-recent-list__actions">
						{ item.product_url && (
							<a
								className="wp3d-recent-list__action"
								href={ item.product_url }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'Open product', 'wp-3d-product-viewer' ) }
							</a>
						) }
						{ item.service_url && (
							<a
								className="wp3d-recent-list__action"
								href={ item.service_url }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __(
									'Open 3D service',
									'wp-3d-product-viewer'
								) }
							</a>
						) }
						<a
							className="wp3d-recent-list__action"
							href={ item.edit_url }
						>
							{ __( 'Edit', 'wp-3d-product-viewer' ) }
						</a>
					</span>
				</li>
			) ) }
		</ul>
	);
}
