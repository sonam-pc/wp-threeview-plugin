import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Card from '../common/Card';
import Notice from '../common/Notice';
import Tabs from '../common/Tabs';
import PageSelector from './PageSelector';
import ButtonCustomizer from './ButtonCustomizer';
import HookLocationSelector from './HookLocationSelector';
import AvailabilityMode from './AvailabilityMode';
import ProductsPanel from './ProductsPanel';
import ViewerScriptSettings from './ViewerScriptSettings';
import ExperiencePageCustomizer from './ExperiencePageCustomizer';
import { api, strings } from '../../utils/api';

const SECTIONS = [
	{ id: 'general', label: __( 'General', 'wp-3d-product-viewer' ) },
	{ id: 'viewer', label: __( '3D viewer', 'wp-3d-product-viewer' ) },
	{
		id: 'experience',
		label: __( 'Customize view page', 'wp-3d-product-viewer' ),
	},
	{ id: 'button', label: __( 'Button customizer', 'wp-3d-product-viewer' ) },
	{ id: 'placement', label: __( 'Placement', 'wp-3d-product-viewer' ) },
	{ id: 'availability', label: __( 'Availability', 'wp-3d-product-viewer' ) },
	{ id: 'products', label: __( 'Products', 'wp-3d-product-viewer' ) },
];

export default function Settings() {
	const [ values, setValues ] = useState( null );
	const [ hooks, setHooks ] = useState( {} );
	const [ loading, setLoading ] = useState( true );
	const [ saving, setSaving ] = useState( false );
	const [ dirty, setDirty ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const [ section, setSection ] = useState( 'general' );

	useEffect( () => {
		api
			.getSettings()
			.then( ( res ) => {
				setValues( res.values );
				setHooks( res.hooks );
			} )
			.catch( () => setNotice( { type: 'error', text: strings.error } ) )
			.finally( () => setLoading( false ) );
	}, [] );

	const update = ( patch ) => {
		setValues( ( prev ) => ( { ...prev, ...patch } ) );
		setDirty( true );
	};

	const handleSave = () => {
		setSaving( true );
		api
			.saveSettings( values )
			.then( ( res ) => {
				setValues( res.values );
				setDirty( false );
				setNotice( { type: 'success', text: strings.saved || __( 'Settings saved.', 'wp-3d-product-viewer' ) } );
			} )
			.catch( () => setNotice( { type: 'error', text: strings.error || __( 'Something went wrong.', 'wp-3d-product-viewer' ) } ) )
			.finally( () => setSaving( false ) );
	};

	if ( loading || ! values ) {
		return (
			<div className="wp3d-screen wp3d-settings">
				<div className="wp3d-skeleton wp3d-skeleton--card" />
				<div className="wp3d-skeleton wp3d-skeleton--card" />
			</div>
		);
	}

	return (
		<div className="wp3d-screen wp3d-settings">
			{ notice && (
				<Notice type={ notice.type } onDismiss={ () => setNotice( null ) }>
					{ notice.text }
				</Notice>
			) }

			<div className="wp3d-settings__layout">
				<Tabs items={ SECTIONS } active={ section } onChange={ setSection } />

				<div className="wp3d-settings__content">
					{ section === 'general' && (
						<Card
							title={ __( '3D experience destination', 'wp-3d-product-viewer' ) }
							description={ __( 'Choose or create the page customers land on when they tap the trigger button. Their product ID is appended automatically.', 'wp-3d-product-viewer' ) }
						>
							<PageSelector value={ values.experience_page_id } onChange={ ( id ) => update( { experience_page_id: id } ) } />
						</Card>
					) }

					{ section === 'viewer' && (
						<Card
							title={ __( '3D viewer configuration', 'wp-3d-product-viewer' ) }
							description={ __( 'Select the available service on each product. The matching build loads from this plugin on the experience page.', 'wp-3d-product-viewer' ) }
						>
							<ViewerScriptSettings values={ values } onChange={ update } />
						</Card>
					) }

					{ section === 'experience' && (
						<ExperiencePageCustomizer values={ values } onChange={ update } />
					) }

					{ section === 'button' && (
						<Card
							title={ __( 'Trigger button appearance', 'wp-3d-product-viewer' ) }
							description={ __( 'Fully customize the button rendered on the product page — updates live in the preview.', 'wp-3d-product-viewer' ) }
						>
							<ButtonCustomizer values={ values } onChange={ update } />
						</Card>
					) }

					{ section === 'placement' && (
						<Card
							title={ __( 'Where the button appears', 'wp-3d-product-viewer' ) }
							description={ __( 'Pick the WooCommerce template hook the button attaches to, and its priority relative to other content.', 'wp-3d-product-viewer' ) }
						>
							<HookLocationSelector
								hooks={ hooks }
								value={ values.hook_location }
								priority={ values.hook_priority }
								onChange={ ( hook ) => update( { hook_location: hook } ) }
								onPriorityChange={ ( p ) => update( { hook_priority: p } ) }
							/>
						</Card>
					) }

					{ section === 'availability' && (
						<Card
							title={ __( 'Which products get a 3D button', 'wp-3d-product-viewer' ) }
								description={ __( 'A WooCommerce product receives a 3D button when it is linked to a supported service in Threeview.', 'wp-3d-product-viewer' ) }
						>
								<AvailabilityMode />
						</Card>
					) }

					{ section === 'products' && (
						<Card
								title={ __( 'Product services', 'wp-3d-product-viewer' ) }
								description={ __( 'Each product shows the service selected in Threeview.', 'wp-3d-product-viewer' ) }
						>
							<ProductsPanel />
						</Card>
					) }
				</div>
			</div>

			<div className={ `wp3d-save-bar ${ dirty ? 'is-visible' : '' }` }>
				<span>{ __( 'You have unsaved changes.', 'wp-3d-product-viewer' ) }</span>
				<button type="button" className="wp3d-btn wp3d-btn--primary" onClick={ handleSave } disabled={ saving }>
					{ saving ? __( 'Saving…', 'wp-3d-product-viewer' ) : __( 'Save changes', 'wp-3d-product-viewer' ) }
				</button>
			</div>
		</div>
	);
}
