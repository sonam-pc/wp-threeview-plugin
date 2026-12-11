import { __ } from '@wordpress/i18n';

function StatCard( { label, value, sublabel, accent } ) {
	return (
		<div className={ `wp3d-stat wp3d-stat--${ accent || 'default' }` }>
			<span className="wp3d-stat__label">{ label }</span>
			<span className="wp3d-stat__value">{ value }</span>
			{ sublabel && <span className="wp3d-stat__sublabel">{ sublabel }</span> }
		</div>
	);
}

export default function StatsCards( { data } ) {
	if ( ! data ) return null;

	return (
		<div className="wp3d-stats-grid">
			<StatCard
				label={ __( 'Total published products', 'wp-3d-product-viewer' ) }
				value={ data.total_products }
				accent="neutral"
			/>
			<StatCard
				label={ __( 'Products resolved by Threeview', 'wp-3d-product-viewer' ) }
				value={ data.enabled_products }
				sublabel={ __( 'Based on product lookups so far', 'wp-3d-product-viewer' ) }
				accent="cyan"
			/>
			<StatCard
				label={ __( 'Known catalog coverage', 'wp-3d-product-viewer' ) }
				value={ `${ data.coverage_percent }%` }
				sublabel={ __( 'Updates as products are checked', 'wp-3d-product-viewer' ) }
				accent="violet"
			/>
			<StatCard
				label={ __( 'Experience page', 'wp-3d-product-viewer' ) }
				value={ data.experience_page ? data.experience_page.title : __( 'Not set', 'wp-3d-product-viewer' ) }
				sublabel={
					data.experience_page
						? data.experience_page.status
						: __( 'Configure it in Settings', 'wp-3d-product-viewer' )
				}
				accent={ data.experience_page ? 'neutral' : 'warning' }
			/>
		</div>
	);
}
