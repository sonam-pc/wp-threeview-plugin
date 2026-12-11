import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { links } from '../../utils/api';

const admin = window.WP3D_ADMIN || {};

const steps = [
	{
		kicker: __( 'Welcome', 'wp-3d-product-viewer' ),
		title: __(
			'Bring interactive 3D to your store',
			'wp-3d-product-viewer'
		),
		description: __(
			'Add a 3D viewing experience to eligible WooCommerce products in a few simple steps.',
			'wp-3d-product-viewer'
		),
		bullets: [
			__( 'Connect your WooCommerce store', 'wp-3d-product-viewer' ),
			__(
				'Create or select a 3D experience page',
				'wp-3d-product-viewer'
			),
			__(
				'Enable 3D viewing for individual products',
				'wp-3d-product-viewer'
			),
		],
		icon: 'cube',
	},
	{
		kicker: __( 'Step 1', 'wp-3d-product-viewer' ),
		title: __( 'Connect WooCommerce', 'wp-3d-product-viewer' ),
		description: __(
			'Generate WooCommerce API keys and add them to your Threeview integration so your catalog can be resolved securely.',
			'wp-3d-product-viewer'
		),
		bullets: [
			__( 'Open WooCommerce API settings', 'wp-3d-product-viewer' ),
			__( 'Create a Read-only API key', 'wp-3d-product-viewer' ),
			__(
				'Add the key to your Threeview integration',
				'wp-3d-product-viewer'
			),
		],
		icon: 'plug',
		link: admin.wooApiKeysUrl,
		linkLabel: __(
			'Open WooCommerce API settings',
			'wp-3d-product-viewer'
		),
	},
	{
		kicker: __( 'Step 2', 'wp-3d-product-viewer' ),
		title: __( 'Choose an experience page', 'wp-3d-product-viewer' ),
		description: __(
			'Create or select the page customers will visit to view the 3D experience. Plain permalinks must be replaced with a working permalink structure.',
			'wp-3d-product-viewer'
		),
		bullets: [
			__(
				'Create a new page or select an existing one',
				'wp-3d-product-viewer'
			),
			__(
				'Save the experience page in Settings',
				'wp-3d-product-viewer'
			),
			__(
				'Use Settings → Permalinks if links do not resolve',
				'wp-3d-product-viewer'
			),
		],
		icon: 'page',
		link: links.settingsUrl,
		linkLabel: __(
			'Configure the experience page',
			'wp-3d-product-viewer'
		),
	},
	{
		kicker: __( 'Step 3', 'wp-3d-product-viewer' ),
		title: __( 'Enable your products', 'wp-3d-product-viewer' ),
		description: __(
			'Choose where the button appears and enable 3D viewing on the products you want to offer it for.',
			'wp-3d-product-viewer'
		),
		bullets: [
			__( 'Open a product in WooCommerce', 'wp-3d-product-viewer' ),
			__( 'Find the 3D Experience product tab', 'wp-3d-product-viewer' ),
			__(
				'Enable it and add the Threeview service and asset details',
				'wp-3d-product-viewer'
			),
		],
		icon: 'products',
		link: admin.productsUrl,
		linkLabel: __( 'Open WooCommerce products', 'wp-3d-product-viewer' ),
	},
	{
		kicker: __( 'Step 4', 'wp-3d-product-viewer' ),
		title: __( 'Customize and go live', 'wp-3d-product-viewer' ),
		description: __(
			'Match the trigger button to your theme and confirm the button placement before publishing.',
			'wp-3d-product-viewer'
		),
		bullets: [
			__(
				'Choose the button label, style, size and position',
				'wp-3d-product-viewer'
			),
			__(
				'Review the connection status on the Dashboard',
				'wp-3d-product-viewer'
			),
			__(
				'Visit a product page to confirm the experience loads',
				'wp-3d-product-viewer'
			),
		],
		icon: 'settings',
		link: links.settingsUrl,
		linkLabel: __( 'Open plugin settings', 'wp-3d-product-viewer' ),
	},
];

function Icon( { name } ) {
	const paths = {
		cube: (
			<>
				<path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z" />
				<path d="M3 7l9 5 9-5" />
				<path d="M12 12v10" />
			</>
		),
		plug: (
			<>
				<path d="M9 7V3M15 7V3M8 7h8v4a4 4 0 0 1-8 0V7ZM12 15v6" />
			</>
		),
		page: (
			<>
				<path d="M6 3h9l3 3v15H6V3Z" />
				<path d="M15 3v4h4M9 11h6M9 15h6" />
			</>
		),
		products: (
			<>
				<rect x="3" y="3" width="7" height="7" rx="1" />
				<rect x="14" y="3" width="7" height="7" rx="1" />
				<rect x="3" y="14" width="7" height="7" rx="1" />
				<rect x="14" y="14" width="7" height="7" rx="1" />
			</>
		),
		settings: (
			<>
				<circle cx="12" cy="12" r="3" />
				<path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-2.6V20a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L7.6 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 6.4 14h-.2v-2.6h.2a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L7.6 8.4l1.8-1.8.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6v-.2H15v.2a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.8 1.8-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2V14H21a1.7 1.7 0 0 0-1.6 1Z" />
			</>
		),
	};
	return (
		<svg
			width="28"
			height="28"
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.6"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
		>
			{ paths[ name ] }
		</svg>
	);
}

export default function Onboarding() {
	const [ step, setStep ] = useState( 0 );
	const current = steps[ step ];

	return (
		<div className="wp3d-onboarding">
			<div className="wp3d-onboarding__topbar">
				<div className="wp3d-onboarding__brand">
					<span className="wp3d-onboarding__brand-mark">
						<Icon name="cube" />
					</span>
					<span>
						{ __( 'WP 3D Product Viewer', 'wp-3d-product-viewer' ) }
					</span>
				</div>
				<form method="post" action={ links.finishOnboardingUrl }>
					<button type="submit" className="wp3d-onboarding__skip">
						{ __( 'Skip now', 'wp-3d-product-viewer' ) }
						<span aria-hidden="true">×</span>
					</button>
				</form>
			</div>

			<div className="wp3d-onboarding__layout">
				<aside
					className="wp3d-onboarding__sidebar"
					aria-label={ __( 'Setup steps', 'wp-3d-product-viewer' ) }
				>
					<p className="wp3d-onboarding__sidebar-label">
						{ __( 'QUICK SETUP', 'wp-3d-product-viewer' ) }
					</p>
					<ol className="wp3d-onboarding__steps">
						{ steps.map( ( item, index ) => (
							<li
								key={ item.title }
								className={
									index === step
										? 'is-active'
										: index < step
										? 'is-complete'
										: ''
								}
							>
								<button
									type="button"
									onClick={ () => setStep( index ) }
								>
									<span className="wp3d-onboarding__step-number">
										{ index < step ? '✓' : index + 1 }
									</span>
									<span>
										{ item.kicker ===
										__( 'Welcome', 'wp-3d-product-viewer' )
											? __(
													'Welcome',
													'wp-3d-product-viewer'
											  )
											: item.title }
									</span>
								</button>
							</li>
						) ) }
					</ol>
				</aside>

				<main className="wp3d-onboarding__content">
					<div className="wp3d-onboarding__progress">
						{ __( 'Step', 'wp-3d-product-viewer' ) } { step + 1 }{ ' ' }
						{ __( 'of', 'wp-3d-product-viewer' ) } { steps.length }
					</div>
					<div className="wp3d-onboarding__hero-icon">
						<Icon name={ current.icon } />
					</div>
					<p className="wp3d-onboarding__kicker">
						{ current.kicker }
					</p>
					<h1>{ current.title }</h1>
					<p className="wp3d-onboarding__description">
						{ current.description }
					</p>

					<ul className="wp3d-onboarding__checklist">
						{ current.bullets.map( ( bullet ) => (
							<li key={ bullet }>
								<span aria-hidden="true">✓</span>
								{ bullet }
							</li>
						) ) }
					</ul>

					{ current.link && (
						<a
							className="wp3d-onboarding__action-link"
							href={ current.link }
						>
							{ current.linkLabel }
							<span aria-hidden="true">→</span>
						</a>
					) }

					<div className="wp3d-onboarding__footer">
						<button
							type="button"
							className="wp3d-btn wp3d-btn--ghost"
							onClick={ () =>
								setStep( ( value ) => Math.max( 0, value - 1 ) )
							}
							disabled={ step === 0 }
						>
							{ __( 'Back', 'wp-3d-product-viewer' ) }
						</button>
						{ step < steps.length - 1 ? (
							<button
								type="button"
								className="wp3d-btn wp3d-btn--primary"
								onClick={ () =>
									setStep( ( value ) => value + 1 )
								}
							>
								{ __( 'Continue', 'wp-3d-product-viewer' ) }{ ' ' }
								<span aria-hidden="true">→</span>
							</button>
						) : (
							<form
								method="post"
								action={ links.finishOnboardingUrl }
							>
								<button
									type="submit"
									className="wp3d-btn wp3d-btn--primary"
								>
									{ __(
										'Finish setup',
										'wp-3d-product-viewer'
									) }{ ' ' }
									<span aria-hidden="true">→</span>
								</button>
							</form>
						) }
					</div>
				</main>
			</div>
		</div>
	);
}
