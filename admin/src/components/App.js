import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Dashboard from './Dashboard/Dashboard';
import Settings from './Settings/Settings';
import Onboarding from './Onboarding/Onboarding';
import { links, pluginVersion } from '../utils/api';

const CubeMark = () => (
	<svg
		width="26"
		height="26"
		viewBox="0 0 24 24"
		fill="none"
		stroke="currentColor"
		strokeWidth="1.6"
	>
		<path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z" />
		<path d="M3 7l9 5 9-5" />
		<path d="M12 12v10" />
	</svg>
);

export default function App( { initialScreen } ) {
	let initialState = 'dashboard';
	if ( initialScreen === 'settings' ) {
		initialState = 'settings';
	} else if ( initialScreen === 'onboarding' ) {
		initialState = 'onboarding';
	}
	const [ screen, setScreen ] = useState( initialState );

	// Keep the URL address bar in sync so refresh/back-button behave, without
	// a full page reload — nice-to-have, not required for the app to work.
	const go = ( next, url ) => {
		setScreen( next );
		if ( url && window.history?.pushState ) {
			window.history.pushState( {}, '', url );
		}
	};

	return (
		<div className="wp3d-app">
			{ screen === 'onboarding' ? (
				<Onboarding />
			) : (
				<>
					<header className="wp3d-app__header">
						<div className="wp3d-app__brand">
							<span className="wp3d-app__mark">
								<CubeMark />
							</span>
							<div>
								<h1>
									{ __(
										'WP 3D Product Viewer',
										'wp-3d-product-viewer'
									) }
								</h1>
								<span className="wp3d-app__version">
									v{ pluginVersion }
								</span>
							</div>
						</div>

						<nav
							className="wp3d-app__tabs"
							aria-label={ __(
								'Plugin navigation',
								'wp-3d-product-viewer'
							) }
						>
							<button
								type="button"
								className={ `wp3d-app__tab ${
									screen === 'dashboard' ? 'is-active' : ''
								}` }
								onClick={ () =>
									go( 'dashboard', links.dashboardUrl )
								}
							>
								{ __( 'Dashboard', 'wp-3d-product-viewer' ) }
							</button>
							<button
								type="button"
								className={ `wp3d-app__tab ${
									screen === 'settings' ? 'is-active' : ''
								}` }
								onClick={ () =>
									go( 'settings', links.settingsUrl )
								}
							>
								{ __( 'Settings', 'wp-3d-product-viewer' ) }
							</button>
						</nav>
					</header>

					<main className="wp3d-app__body">
						{ screen === 'dashboard' ? (
							<Dashboard
								onNavigateToSettings={ () =>
									go( 'settings', links.settingsUrl )
								}
							/>
						) : (
							<Settings />
						) }
					</main>
				</>
			) }
		</div>
	);
}
