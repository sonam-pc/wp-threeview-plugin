import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Card from '../common/Card';
import Notice from '../common/Notice';
import StatsCards from './StatsCards';
import RecentProducts from './RecentProducts';
import ConnectionCard from './ConnectionCard';
import { api } from '../../utils/api';

export default function Dashboard( { onNavigateToSettings } ) {
	const [ data, setData ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( '' );
	const [ refreshing, setRefreshing ] = useState( false );

	useEffect( () => {
		let cancelled = false;

		api
			.getDashboard()
			.then( ( res ) => {
				if ( ! cancelled ) setData( res );
			} )
			.catch( () => {
				if ( ! cancelled ) setError( __( 'Could not load dashboard data.', 'wp-3d-product-viewer' ) );
			} )
			.finally( () => {
				if ( ! cancelled ) setLoading( false );
			} );

		return () => {
			cancelled = true;
		};
	}, [] );

	const refreshConnection = () => {
		setRefreshing( true );
		api.getDashboard( true )
			.then( ( res ) => {
				setData( res );
				setError( '' );
			} )
			.catch( () => {
				setData( ( previous ) => ( { ...previous, connection: { status: 'unknown' } } ) );
				setError( __( 'Could not refresh connection status.', 'wp-3d-product-viewer' ) );
			} )
			.finally( () => setRefreshing( false ) );
	};

	const needsPage   = data && ! data.experience_page;
	const needsViewer = data && ! data.config_api_url;

	return (
		<div className="wp3d-screen wp3d-dashboard">
			{ error && <Notice type="error">{ error }</Notice> }
			<ConnectionCard connection={ data?.connection } loading={ loading } refreshing={ refreshing } onRefresh={ refreshConnection } />

			{ needsPage && (
				<Notice type="warning">
					{ __( 'No 3D experience page is configured yet, so trigger buttons won\'t link anywhere.', 'wp-3d-product-viewer' ) }{ ' ' }
					<button type="button" className="wp3d-notice__link" onClick={ onNavigateToSettings }>
						{ __( 'Set it up in Settings →', 'wp-3d-product-viewer' ) }
					</button>
				</Notice>
			) }

			{ ! needsPage && needsViewer && (
				<Notice type="warning">
					{ __( 'No public product configuration URL is set, so the experience page cannot load product data.', 'wp-3d-product-viewer' ) }{ ' ' }
					<button type="button" className="wp3d-notice__link" onClick={ onNavigateToSettings }>
						{ __( 'Add it in Settings → 3D viewer →', 'wp-3d-product-viewer' ) }
					</button>
				</Notice>
			) }

			<Card
				title={ __( 'Overview', 'wp-3d-product-viewer' ) }
				description={ __( 'A snapshot of how your catalog is using the 3D experience.', 'wp-3d-product-viewer' ) }
			>
				{ loading ? (
					<div className="wp3d-skeleton-grid">
						{ [ 1, 2, 3, 4 ].map( ( i ) => <div key={ i } className="wp3d-skeleton wp3d-skeleton--stat" /> ) }
					</div>
				) : (
					<StatsCards data={ data } />
				) }
			</Card>

			<div className="wp3d-grid-2">
				<Card
					title={ __( 'Products resolved by Threeview', 'wp-3d-product-viewer' ) }
					description={ __( 'Most recently updated products with a known Threeview service.', 'wp-3d-product-viewer' ) }
				>
					{ loading ? (
						<div className="wp3d-skeleton wp3d-skeleton--list" />
					) : (
						<RecentProducts items={ data?.recent_products } />
					) }
				</Card>

				<Card
					title={ __( 'Active placement', 'wp-3d-product-viewer' ) }
					description={ __( 'Where the trigger button is currently hooked in.', 'wp-3d-product-viewer' ) }
					actions={
						<button type="button" className="wp3d-btn wp3d-btn--ghost" onClick={ onNavigateToSettings }>
							{ __( 'Change', 'wp-3d-product-viewer' ) }
						</button>
					}
				>
					{ ! loading && (
						<div className="wp3d-placement-readout">
							<code>{ data?.hook_location }</code>
							<p>
								{ __( 'This is a WooCommerce action hook fired on the single product template. Change it any time in Settings → Placement.', 'wp-3d-product-viewer' ) }
							</p>
						</div>
					) }
				</Card>
			</div>
		</div>
	);
}
