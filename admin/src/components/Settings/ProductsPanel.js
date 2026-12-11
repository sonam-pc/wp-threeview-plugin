import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { api } from '../../utils/api';
import Notice from '../common/Notice';
import Toggle from '../common/Toggle';

export default function ProductsPanel() {
	const [ items, setItems ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ search, setSearch ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ totalPages, setTotalPages ] = useState( 1 );
	const [ updatingProduct, setUpdatingProduct ] = useState( null );
	const [ error, setError ] = useState( '' );

	const load = () => {
		setError( '' );
		setLoading( true );
		api
			.getProducts( { search, page, perPage: 8 } )
			.then( ( res ) => {
				setItems( res.items );
				setTotalPages( res.total_pages || 1 );
			} )
			.catch( ( requestError ) => {
				setError(
					requestError.message ||
						__( 'Could not load products.', 'wp-3d-product-viewer' )
				);
			} )
			.finally( () => setLoading( false ) );
	};

	const updateAvailability = ( product, enabled ) => {
		setError( '' );
		setUpdatingProduct( product.id );
		api.toggleProduct( product.id, enabled )
			.then( ( result ) => {
				setItems( ( currentItems ) =>
					currentItems.map( ( item ) =>
						item.id === product.id
							? { ...item, enabled: result.enabled }
							: item
					)
				);
			} )
			.catch( ( requestError ) => {
				setError(
					requestError.message ||
						__(
							'Could not update product availability.',
							'wp-3d-product-viewer'
						)
				);
			} )
			.finally( () => setUpdatingProduct( null ) );
	};

	useEffect( () => {
		const t = setTimeout( load, 300 ); // debounce search
		return () => clearTimeout( t );
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ search, page ] );

	return (
		<div className="wp3d-products-panel">
			{ error && (
				<Notice type="error" onDismiss={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }
			<div className="wp3d-products-panel__toolbar">
				<input
					type="search"
					className="wp3d-input"
					placeholder={ __( 'Search products…', 'wp-3d-product-viewer' ) }
					value={ search }
					onChange={ ( e ) => {
						setPage( 1 );
						setSearch( e.target.value );
					} }
				/>
			</div>

			{ loading ? (
				<div className="wp3d-skeleton wp3d-skeleton--list" />
			) : items.length === 0 ? (
				<p className="wp3d-empty">{ __( 'No products match.', 'wp-3d-product-viewer' ) }</p>
			) : (
				<table className="wp3d-table">
					<thead>
						<tr>
							<th></th>
							<th>{ __( 'Product', 'wp-3d-product-viewer' ) }</th>
							<th>{ __( 'SKU', 'wp-3d-product-viewer' ) }</th>
							<th>{ __( '3D experience', 'wp-3d-product-viewer' ) }</th>
							<th>{ __( 'Product page button', 'wp-3d-product-viewer' ) }</th>
						</tr>
					</thead>
					<tbody>
						{ items.map( ( product ) => (
							<tr key={ product.id }>
								<td>
									<span
										className="wp3d-recent-list__thumb"
										style={ product.thumb ? { backgroundImage: `url(${ product.thumb })` } : {} }
									/>
								</td>
								<td>
									<a href={ product.edit_url }>{ product.title }</a>
									<div className="wp3d-products-panel__links">
										{ product.product_url && (
											<a
												href={ product.product_url }
												target="_blank"
												rel="noopener noreferrer"
											>
												{ __(
													'Open product',
													'wp-3d-product-viewer'
												) }
											</a>
										) }
										{ product.service_url && (
											<a
												href={ product.service_url }
												target="_blank"
												rel="noopener noreferrer"
											>
												{ __(
													'Open 3D service',
													'wp-3d-product-viewer'
												) }
											</a>
										) }
									</div>
								</td>
								<td>{ product.sku || '—' }</td>
								<td>
									{ product.service_label || __( 'Not linked in Threeview', 'wp-3d-product-viewer' ) }
								</td>
								<td>
									<Toggle
										label={
											product.enabled
												? __(
														'Enabled',
														'wp-3d-product-viewer'
												  )
												: __(
														'Disabled',
														'wp-3d-product-viewer'
												  )
										}
										description={
											product.toggle_available
												? ''
												: __(
														'Link a service in Threeview first.',
														'wp-3d-product-viewer'
												  )
										}
										checked={ product.enabled }
										disabled={
											! product.toggle_available ||
											null !== updatingProduct
										}
										onChange={ ( enabled ) =>
											updateAvailability(
												product,
												enabled
											)
										}
									/>
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }

			{ totalPages > 1 && (
				<div className="wp3d-pagination">
					<button type="button" disabled={ page <= 1 } onClick={ () => setPage( ( p ) => p - 1 ) } className="wp3d-btn wp3d-btn--ghost wp3d-btn--sm">
						{ __( '← Prev', 'wp-3d-product-viewer' ) }
					</button>
					<span>{ page } / { totalPages }</span>
					<button type="button" disabled={ page >= totalPages } onClick={ () => setPage( ( p ) => p + 1 ) } className="wp3d-btn wp3d-btn--ghost wp3d-btn--sm">
						{ __( 'Next →', 'wp-3d-product-viewer' ) }
					</button>
				</div>
			) }
		</div>
	);
}
