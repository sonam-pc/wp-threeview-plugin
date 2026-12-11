import { createRoot, render } from '@wordpress/element';
import App from './components/App';
import './styles/admin.scss';

document.addEventListener( 'DOMContentLoaded', () => {
	const el = document.getElementById( 'wp3d-admin-root' );
	if ( ! el ) return;

	const screen = el.getAttribute( 'data-screen' ) || 'dashboard';
	const app = <App initialScreen={ screen } />;

	// createRoot is available from WP 6.2+ (React 18); fall back to render()
	// for older sites so the boilerplate still works everywhere.
	if ( createRoot ) {
		createRoot( el ).render( app );
	} else {
		render( app, el );
	}
} );
