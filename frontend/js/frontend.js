/**
 * WP 3D Product Viewer — frontend behaviour.
 * Only does one job: when Settings > "Open in" = Modal, intercept the
 * trigger button click and load the experience page in an overlay
 * instead of navigating away. Same-tab/new-tab modes need no JS at all.
 */
( function () {
	'use strict';

	var activeCustomizerContainer = null;

	function openModal( url ) {
		var overlay = document.createElement( 'div' );
		overlay.className = 'wp3d-modal-overlay';
		overlay.innerHTML =
			'<div class="wp3d-modal-frame-wrap">' +
			'<button type="button" class="wp3d-modal-close" aria-label="Close">&times;</button>' +
			'<iframe src="' + url + '" title="3D product experience"></iframe>' +
			'</div>';

		document.body.appendChild( overlay );
		document.body.style.overflow = 'hidden';

		function close() {
			overlay.remove();
			document.body.style.overflow = '';
			document.removeEventListener( 'keydown', onKey );
		}

		function onKey( e ) {
			if ( e.key === 'Escape' ) close();
		}

		overlay.addEventListener( 'click', function ( e ) {
			if ( e.target === overlay ) close();
		} );
		overlay.querySelector( '.wp3d-modal-close' ).addEventListener( 'click', close );
		document.addEventListener( 'keydown', onKey );
	}

	window.addEventListener( 'product-customizer:add-to-cart', function ( event ) {
		if ( activeCustomizerContainer && activeCustomizerContainer.isConnected ) {
			handleCartSelection( activeCustomizerContainer, '3d_customizer', event.detail );
		}
	} );

	function withSelectedVariation( href ) {
		var form = document.querySelector( 'form.variations_form' );
		if ( ! form ) return href;

		var variationInput = form.querySelector( 'input[name="variation_id"]' );
		var variationId = variationInput ? parseInt( variationInput.value, 10 ) : 0;
		if ( ! variationId ) return href;

		var url = new URL( href, window.location.href );
		url.searchParams.set( 'wp3d_variation_id', variationId );
		form.querySelectorAll( 'select[name^="attribute_"]' ).forEach( function ( select ) {
			if ( select.value ) {
				url.searchParams.set( 'wp3d_' + select.name, select.value );
			}
		} );
		return url.href;
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-wp3d-modal="1"]' );
		var trigger = e.target.closest( '.wp3d-trigger-btn' );
		if ( trigger ) {
			trigger.href = withSelectedVariation( trigger.href );
		}
		if ( ! btn ) return;

		e.preventDefault();
		openModal( btn.getAttribute( 'href' ) );
	} );

	function loadScript( url ) {
		return new Promise( function ( resolve, reject ) {
			var script = document.createElement( 'script' );
			script.src = url;
			script.onload = resolve;
			script.onerror = reject;
			document.head.appendChild( script );
		} );
	}

	function announceCartStatus( container, message, isError ) {
		var status = container.parentNode.querySelector( '.wp3d-cart-feedback' );
		if ( ! status ) {
			status = document.createElement( 'p' );
			status.className = 'wp3d-cart-feedback';
			status.setAttribute( 'role', 'status' );
			status.setAttribute( 'aria-live', 'polite' );
			container.insertAdjacentElement( 'afterend', status );
		}
		status.textContent = message;
		status.classList.toggle( 'is-error', Boolean( isError ) );
	}

	function getDisplayedTotal( selection ) {
		if ( Number.isFinite( selection.total ) ) {
			return selection.total;
		}
		if ( Number.isFinite( selection.displayedTotal ) ) {
			return selection.displayedTotal;
		}
		var formattedPrice = selection.computedPrice ||
			( selection.orderSummary && selection.orderSummary.price );
		if ( typeof formattedPrice !== 'string' ) {
			return null;
		}
		var numericPrice = Number( formattedPrice.replace( /[^0-9.-]/g, '' ) );
		return Number.isFinite( numericPrice ) ? numericPrice : null;
	}

	async function addCustomizedProductToCart( container, serviceKey, selection ) {
		var settings = window.WP3D_FRONTEND || {};
		var data = Object.assign( {}, selection );
		var displayedTotal = getDisplayedTotal( data );
		var screenshot = data.screenshot;
		delete data.screenshot;
		if ( typeof screenshot !== 'string' || ! /^data:image\/(png|jpeg|webp);base64,/i.test( screenshot ) ) {
			throw new Error( 'Your preview is still loading. Please wait a moment and try again.' );
		}
		if ( container.querySelector( '.pc-texture-loader' ) ) {
			throw new Error( 'Your selected finish is still loading. Please wait a moment and try again.' );
		}

		var pageUrl = new URL( window.location.href );
		var variationAttributes = {};
		pageUrl.searchParams.forEach( function ( value, key ) {
			if ( key.indexOf( 'wp3d_attribute_' ) === 0 ) {
				variationAttributes[ key.slice( 'wp3d_'.length ) ] = value;
			}
		} );

		var response = await fetch( settings.cartEndpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.restNonce,
			},
			body: JSON.stringify( {
				productId: Number( container.dataset.productId ),
				serviceKey: serviceKey,
				selection: data,
				screenshot: screenshot,
				displayedTotal: displayedTotal,
				variationId: Number( pageUrl.searchParams.get( 'wp3d_variation_id' ) || 0 ),
				variationAttributes: variationAttributes,
			} ),
		} );
		var responseBody = await response.text();
		var result;
		try {
			result = JSON.parse( responseBody );
		} catch ( error ) {
			if ( response.status === 502 || response.status === 503 ) {
				throw new Error( 'The cart service is temporarily unavailable (' + response.status + '). Please try again in a moment.' );
			}
			throw new Error( 'The cart service returned an unexpected response (' + response.status + '). Please try again.' );
		}
		if ( ! response.ok || ! result.success || ! result.cartUrl ) {
			throw new Error( result.message || result.error || 'The product could not be added to your cart.' );
		}
		var referrer = document.referrer ? new URL( document.referrer ) : null;
		if ( window.parent !== window && referrer && referrer.origin === window.location.origin ) {
			window.parent.location.assign( result.cartUrl );
		} else {
			window.location.assign( result.cartUrl );
		}
	}

	function handleCartSelection( container, serviceKey, selection ) {
		if ( container.dataset.wp3dAddingToCart === '1' ) return;
		container.dataset.wp3dAddingToCart = '1';
		announceCartStatus( container, 'Saving your design and adding it to your cart...', false );
		addCustomizedProductToCart( container, serviceKey, selection ).catch( function ( error ) {
			container.dataset.wp3dAddingToCart = '0';
			announceCartStatus( container, error.message || 'The product could not be added to your cart.', true );
		} );
	}

	async function mountExperience( container ) {
		var productId = container.dataset.productId;
		var settings = window.WP3D_FRONTEND || {};
		if ( ! productId || container.dataset.enabled !== '1' || ! container.dataset.configUrl ) return;

		try {
			var configUrl = new URL( container.dataset.configUrl );
			configUrl.searchParams.set( 'productId', productId );
			configUrl.searchParams.set( 'storeUrl', settings.storeUrl );
			var response = await fetch( configUrl.href, { cache: 'no-store' } );
			var payload = await response.json();
			if ( ! response.ok || ! payload.success || ! payload.data ) {
				throw new Error( payload.error || 'Product configuration is unavailable.' );
			}
			var service = settings.services && settings.services[ payload.serviceKey ];
			if ( ! service || ! settings.rendererBase ) {
				throw new Error( 'The selected service is not available in this plugin.' );
			}
			if ( payload.serviceKey === '3d_customizer' ) {
				container.classList.add( 'tv-customizer-host' );
				activeCustomizerContainer = container;
			}
			if ( payload.serviceKey === '3d_visualizer' ) {
				container.classList.add( 'tv-visualizer-host' );
			}
			var rendererUrl = new URL( service.file, settings.rendererBase );
			rendererUrl.searchParams.set( 'ver', service.version || settings.version );
			var globalName = service.global;
			await loadScript( rendererUrl.href );
			if ( ! window[ globalName ] || typeof window[ globalName ].init !== 'function' ) {
				throw new Error( 'The service build could not start.' );
			}
			container.replaceChildren();
			container.classList.add( 'wp3d-experience-loaded' );
			var options = { container: container, data: payload.data };
			if ( service.assets ) {
				options.assetsBaseUrl = new URL( service.assets, settings.rendererBase ).href;
			}
			if ( payload.serviceKey === 'product_designer' || payload.serviceKey === '3d_configurator' ) {
				options.captureCheckoutPreview = true;
				options.onAddToCart = function ( selection ) {
					handleCartSelection( container, payload.serviceKey, selection );
				};
			}
			window[ globalName ].init( options );
		} catch ( error ) {
			container.classList.remove( 'wp3d-experience-loaded' );
			container.classList.remove( 'tv-customizer-host' );
			container.classList.remove( 'tv-visualizer-host' );
			container.textContent = error.message || 'The 3D experience could not be loaded.';
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.wp3d-experience-root' ).forEach( mountExperience );
	} );
} )();
