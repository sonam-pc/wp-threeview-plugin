import { __ } from '@wordpress/i18n';
import Card from '../common/Card';

const admin = window.WP3D_ADMIN || {};

export default function ConnectionCard( { connection, loading, refreshing, onRefresh } ) {
	const state = loading ? 'checking' : connection?.status || 'unknown';
	const connected = state === 'connected';
	const labels = {
		checking: __( 'Checking connection…', 'wp-3d-product-viewer' ),
		connected: __( 'Connected to Threeview', 'wp-3d-product-viewer' ),
		disconnected: __( 'Not connected to Threeview', 'wp-3d-product-viewer' ),
		error: __( 'Connection needs attention', 'wp-3d-product-viewer' ),
		unknown: __( 'Connection status unavailable', 'wp-3d-product-viewer' ),
	};
	const descriptions = {
		checking: __( 'Reading the WooCommerce integration status from Threeview.', 'wp-3d-product-viewer' ),
		connected: __( 'Threeview has an active WooCommerce integration for this store.', 'wp-3d-product-viewer' ),
		disconnected: __( 'No WooCommerce integration was found for this store in Threeview.', 'wp-3d-product-viewer' ),
		error: __( 'Threeview reports a problem with this store connection. Check the integration in Threeview.', 'wp-3d-product-viewer' ),
		unknown: __( 'The Threeview connection check could not complete. Try again or check the integration in Threeview.', 'wp-3d-product-viewer' ),
	};

	return (
		<Card
			title={ __( 'WooCommerce connection', 'wp-3d-product-viewer' ) }
			description={ __( 'Threeview needs WooCommerce REST API access to link your products and their 3D experiences.', 'wp-3d-product-viewer' ) }
			actions={ <button type="button" className="wp3d-btn wp3d-btn--ghost wp3d-btn--sm" onClick={ onRefresh } disabled={ loading || refreshing }>{ refreshing ? __( 'Checking…', 'wp-3d-product-viewer' ) : __( 'Check again', 'wp-3d-product-viewer' ) }</button> }
		>
			<div className={ `wp3d-connection-status is-${ state }` } role="status">
				<span className="wp3d-connection-status__dot" aria-hidden="true" />
				<div>
					<strong>{ labels[ state ] || labels.unknown }</strong>
					<p>{ descriptions[ state ] || descriptions.unknown }</p>
				</div>
			</div>

			{ ! connected && state !== 'checking' && (
				<>
					<ol className="wp3d-connection-steps">
						<li>
							<strong>{ __( 'Create WooCommerce API credentials', 'wp-3d-product-viewer' ) }</strong>
							<p>{ __( 'Open WooCommerce → Settings → Advanced → REST API. Add a key for a store manager or administrator and choose Read/Write permissions.', 'wp-3d-product-viewer' ) }</p>
							<a href={ admin.wooApiKeysUrl }>{ __( 'Open WooCommerce REST API settings', 'wp-3d-product-viewer' ) }</a>
						</li>
						<li>
							<strong>{ __( 'Copy the key and secret', 'wp-3d-product-viewer' ) }</strong>
							<p>{ __( 'Copy the Consumer Key and Consumer Secret when WooCommerce displays them. Keep them private.', 'wp-3d-product-viewer' ) }</p>
						</li>
						<li>
							<strong>{ __( 'Connect this store in Threeview', 'wp-3d-product-viewer' ) }</strong>
							<p>{ __( 'In Threeview, open Integrations → WooCommerce. Enter this store URL and the two credentials, then test and save the connection.', 'wp-3d-product-viewer' ) }</p>
							<div className="wp3d-connection-actions">
								<code>{ admin.storeUrl }</code>
								<a href={ admin.threeviewIntegrationsUrl } target="_blank" rel="noopener noreferrer">{ __( 'Open Threeview integrations ↗', 'wp-3d-product-viewer' ) }</a>
							</div>
						</li>
					</ol>
					<p className="wp3d-hint">{ __( 'The connection requires an HTTPS store URL. If the WooCommerce API is unavailable, check Settings → Permalinks.', 'wp-3d-product-viewer' ) } <a href={ admin.permalinksUrl }>{ __( 'Open Permalinks', 'wp-3d-product-viewer' ) }</a></p>
				</>
			) }
		</Card>
	);
}
