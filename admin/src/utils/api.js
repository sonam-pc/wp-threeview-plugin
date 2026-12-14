import apiFetch from '@wordpress/api-fetch';

/**
 * Thin wrapper around the plugin's own REST namespace (wp3d/v1).
 * Nonce + root URL are localized into WP3D_ADMIN by WP3D_Admin::enqueue_assets().
 * Centralizing this here means every component just calls e.g. api.getSettings()
 * instead of re-building fetch options everywhere.
 */

const base = ( window.WP3D_ADMIN && window.WP3D_ADMIN.restUrl ) || '';

function path( endpoint ) {
	return `${ base }${ endpoint }`;
}

export const api = {
	getSettings: () => apiFetch( { path: path( '/settings' ), method: 'GET' } ),

	saveSettings: ( values ) =>
		apiFetch( {
			path: path( '/settings' ),
			method: 'POST',
			data: values,
		} ),

	getDashboard: ( refreshConnection = false ) =>
		apiFetch( {
			path: path(
				refreshConnection
					? '/dashboard?refresh_connection=1'
					: '/dashboard/refresh'
			),
			method: 'GET',
		} ),

	getPages: () => apiFetch( { path: path( '/pages' ), method: 'GET' } ),

	createPage: ( title ) =>
		apiFetch( {
			path: path( '/pages' ),
			method: 'POST',
			data: { title },
		} ),

	getProducts: ( {
		search = '',
		page = 1,
		perPage = 10,
		filter = 'all',
	} = {} ) => {
		const query = new URLSearchParams( {
			search,
			page,
			per_page: perPage,
			filter,
		} ).toString();

		return apiFetch( {
			path: path( `/products?${ query }` ),
			method: 'GET',
		} );
	},

	toggleProduct: ( id, enabled ) =>
		apiFetch( {
			path: path( `/products/${ id }/toggle` ),
			method: 'POST',
			data: { enabled },
		} ),
};

export const strings = ( window.WP3D_ADMIN && window.WP3D_ADMIN.strings ) || {};
export const links = {
	dashboardUrl: window.WP3D_ADMIN?.dashboardUrl,
	settingsUrl: window.WP3D_ADMIN?.settingsUrl,
	onboardingUrl: window.WP3D_ADMIN?.onboardingUrl,
	finishOnboardingUrl: window.WP3D_ADMIN?.finishOnboardingUrl,
	newPageUrl: window.WP3D_ADMIN?.newPageUrl,
};
export const pluginVersion = window.WP3D_ADMIN?.pluginVersion || '';
