import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { api } from '../../utils/api';

/**
 * Lets the admin either pick an existing WP page or spin up a new draft
 * page (pre-filled with the [wp3d_experience] shortcode) to serve as the
 * destination the trigger button sends customers to.
 */
export default function PageSelector( { value, onChange } ) {
	const [ pages, setPages ] = useState( [] );
	const [ loading, setLoading ] = useState( true );
	const [ creating, setCreating ] = useState( false );
	const [ newTitle, setNewTitle ] = useState( '' );
	const [ showCreate, setShowCreate ] = useState( false );

	const loadPages = () => {
		setLoading( true );
		api
			.getPages()
			.then( setPages )
			.finally( () => setLoading( false ) );
	};

	useEffect( loadPages, [] );

	const handleCreate = () => {
		setCreating( true );
		api
			.createPage( newTitle || __( '3D Experience', 'wp-3d-product-viewer' ) )
			.then( ( page ) => {
				setPages( ( prev ) => [ ...prev, page ] );
				onChange( page.id );
				setShowCreate( false );
				setNewTitle( '' );
			} )
			.finally( () => setCreating( false ) );
	};

	const selected = pages.find( ( p ) => p.id === Number( value ) );

	return (
		<div className="wp3d-page-selector">
			<select
				className="wp3d-select"
				value={ value || '' }
				onChange={ ( e ) => onChange( Number( e.target.value ) ) }
				disabled={ loading }
			>
				<option value="">
					{ loading ? __( 'Loading pages…', 'wp-3d-product-viewer' ) : __( '— Select a page —', 'wp-3d-product-viewer' ) }
				</option>
				{ pages.map( ( page ) => (
					<option key={ page.id } value={ page.id }>
						{ page.title } { page.status !== 'publish' ? `(${ page.status })` : '' }
					</option>
				) ) }
			</select>

			{ selected && (
				<div className="wp3d-page-selector__meta">
					<span className={ `wp3d-badge wp3d-badge--${ selected.status === 'publish' ? 'success' : 'neutral' }` }>
						{ selected.status }
					</span>
					{ selected.status !== 'publish' && (
						<span className="wp3d-hint">
							{ __( 'Publish this page so the trigger button link works for customers.', 'wp-3d-product-viewer' ) }
						</span>
					) }
				</div>
			) }

			{ ! showCreate ? (
				<button type="button" className="wp3d-btn wp3d-btn--ghost wp3d-btn--sm" onClick={ () => setShowCreate( true ) }>
					{ __( '+ Create a new page instead', 'wp-3d-product-viewer' ) }
				</button>
			) : (
				<div className="wp3d-inline-create">
					<input
						type="text"
						className="wp3d-input"
						placeholder={ __( 'Page title, e.g. "3D Product Viewer"', 'wp-3d-product-viewer' ) }
						value={ newTitle }
						onChange={ ( e ) => setNewTitle( e.target.value ) }
					/>
					<button type="button" className="wp3d-btn wp3d-btn--primary wp3d-btn--sm" onClick={ handleCreate } disabled={ creating }>
						{ creating ? __( 'Creating…', 'wp-3d-product-viewer' ) : __( 'Create draft page', 'wp-3d-product-viewer' ) }
					</button>
					<button type="button" className="wp3d-btn wp3d-btn--ghost wp3d-btn--sm" onClick={ () => setShowCreate( false ) }>
						{ __( 'Cancel', 'wp-3d-product-viewer' ) }
					</button>
				</div>
			) }

			<p className="wp3d-hint">
				{ __( 'The new page is pre-filled with the [wp3d_experience] shortcode, which exposes a #wp3d-experience-root container carrying the product ID for your 3D viewer script to read.', 'wp-3d-product-viewer' ) }
			</p>
		</div>
	);
}
