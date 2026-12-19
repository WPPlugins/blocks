/**
 * Conditional geolocation initialization for localized Blocks consumers.
 *
 * @package
 */

/* global blocksGeoConfig */

( function () {
	'use strict';

	function buildRequestUrl( endpoint ) {
		const url = new URL( endpoint, window.location.origin );
		const requestId =
			window.crypto && typeof window.crypto.randomUUID === 'function'
				? window.crypto.randomUUID()
				: Date.now() + '-' + Math.random().toString( 36 ).slice( 2 );

		url.searchParams.set( 'request_id', requestId );
		return url.toString();
	}

	function initialize() {
		if (
			typeof blocksGeoConfig === 'undefined' ||
			! blocksGeoConfig.initUrl
		) {
			return Promise.resolve( false );
		}

		return fetch( buildRequestUrl( blocksGeoConfig.initUrl ), {
			method: 'GET',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: { Accept: 'application/json' },
		} )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error(
						'Geo initialization failed with status ' +
							response.status
					);
				}

				return response.json();
			} )
			.then( function ( data ) {
				const classes =
					data.locale && typeof data.locale.classes === 'string'
						? data.locale.classes.split( /\s+/ ).filter( Boolean )
						: [];

				[ document.documentElement, document.body ].forEach(
					function ( element ) {
						if ( element && classes.length ) {
							element.classList.add.apply(
								element.classList,
								classes
							);
						}
					}
				);

				if (
					data.popup &&
					typeof data.popup.html === 'string' &&
					data.popup.html
				) {
					document
						.querySelectorAll( '.visitor-locale' )
						.forEach( function ( element ) {
							element.innerHTML = data.popup.html;
						} );
				}

				if ( data.hours && typeof data.hours.html === 'string' ) {
					document
						.querySelectorAll( '[data-blocks-support-hours]' )
						.forEach( function ( element ) {
							element.innerHTML = data.hours.html;
						} );
				}

				document.dispatchEvent(
					new CustomEvent( 'blocks:geo-ready', { detail: data } )
				);
				return data;
			} )
			.catch( function () {
				document.dispatchEvent( new CustomEvent( 'blocks:geo-error' ) );
				return null;
			} );
	}

	window.blocksGeoReady = initialize();
} )();
